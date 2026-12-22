# Beschwerdeportal

Anonymes Beschwerdeportal für Betriebsräte (und andere Gremien, die vertrauliche Hinweise annehmen): Beschäftigte
reichen über ein öffentliches Formular anonym ein, die Mitglieder bearbeiten die Beschwerden in einem getrennten
internen Bereich. Läuft in einer gehärteten Docker-Umgebung, wird mit `./deploy.sh` installiert und aktualisiert
und bindet vorhandene Systeme an (Reverse Proxy, Mailserver, Checkmk, Sicherungsablage).

- **Öffentliches Formular**: Beschwerde anonym einreichen (Deutsch/Englisch), automatische Sicherheitsprüfung ohne Bilderrätsel, keine IP-Adressen,
  keine Uhrzeit, kein Zugriffsprotokoll.
- **Interner Bereich** für Betriebsratsmitglieder: offene/abgeschlossene Beschwerden, „neu“-Markierung je Mitglied,
  „gelesen von“, Zuständigkeit übernehmen, Kommentare (mehrere, mit Name und Zeit), abschließen, wieder öffnen,
  endgültig löschen, automatische Löschung nach Frist.
- **Verwaltung**: Mitglieder anlegen (Einladung per Mail, Passwort legt jedes Mitglied selbst fest), Rechte,
  deaktivieren, Protokoll (wer hat wann was getan – nie Inhalte), Zustand der Dienste.
- **Benachrichtigung**: Mail an alle Mitglieder bei neuen Beschwerden – ohne Inhalt, nur mit Link, gesammelt zu festen
  Uhrzeiten (damit die Uhrzeit der Mail nicht verrät, wann jemand eine Beschwerde abgeschickt hat).
- **Anleitung mit Videos**: bebilderte Anwenderanleitung mit kurzen Videos (Sprecher und Untertitel) für alle Rollen,
  im internen Bereich unter **Hilfe** und als Datei [`docs/anleitung/index.html`](docs/anleitung/index.html).

| | |
|---|---|
| ![Übersicht der offenen Beschwerden](docs/anleitung/medien/uebersicht.jpg) | ![Eine Beschwerde bearbeiten](docs/anleitung/medien/beschwerde.jpg) |
| ![Das anonyme Formular](docs/anleitung/medien/formular-danke.jpg) | ![Einstellungen als Kacheln](docs/anleitung/medien/einstellungen.jpg) |

Alle Namen und Beschwerden in Bildern und Videos sind erfunden.

---

## Inhalt

1. [Aufbau und Sicherheit](#aufbau-und-sicherheit)
2. [Installation](#installation)
3. [Zentrale Systeme anbinden](#zentrale-systeme-anbinden)
4. [Betrieb mit deploy.sh](#betrieb-mit-deploysh)
5. [Übernahme aus einem älteren Portal (optional)](#übernahme-aus-einem-älteren-portal-optional)
6. [Einstellungen (.env)](#einstellungen-env)
7. [Eigene Inhalte (Logo, Datenschutz, Anleitung)](#eigene-inhalte)
8. [Entwicklung und Tests](#entwicklung-und-tests)
9. [Mitmachen, Sicherheit, Lizenz](#mitmachen-sicherheit-lizenz)

---

## Aufbau und Sicherheit

Früher: ein Apache mit zwei VirtualHosts auf demselben Code, derselben Datenbank-Verbindung und demselben
Schlüssel. Heute: getrennte Container mit jeweils nur den Rechten, die sie brauchen.

```
                    Internet                                  Firmennetz
                       │                                          │
              ┌────────▼────────┐                        ┌────────▼────────┐
              │ Reverse Proxy   │  (zentral, TLS)         │ Reverse Proxy   │  Access List: nur Firmennetz
              └────────┬────────┘                        └────────┬────────┘
                       │ EXTERN_PORT                             │ INTERN_PORT
┌──────────────────────▼──────────┐          ┌──────────────────▼───────────────────────┐
│ extern  (Formular)              │          │ intern  (Betriebsrat)       worker        │
│ • nur öffentlicher Schlüssel    │          │ • privater Schlüssel        • Mails       │
│ • kein Zugriffsprotokoll        │          │ • Anmeldung, CSRF, Bremse   • Löschfrist  │
│ • DB: nur einreichen, Logo/Farbe│          │ • DB: lesen/schreiben, kein Schema        │
└──────────────┬──────────────────┘          └──────────────┬───────────────────────────┘
               │ Netz db-extern (intern)                    │ Netz db-intern (intern)
               └──────────────────────┬─────────────────────┘
                              ┌───────▼────────┐
                              │ db (Postgres)  │  kein Port nach außen
                              └────────────────┘
```

| Maßnahme | Wirkung |
|---|---|
| **Ende-zu-Ende-Verschlüsselung der Inhalte** (libsodium „sealed box“, X25519) | Betreff, Beschwerde und Kommentare stehen nur verschlüsselt in der Datenbank und in den Sicherungen. Der externe Teil kann nur verschlüsseln – selbst wenn er übernommen wird, kann er keine einzige Beschwerde lesen. |
| **Getrennte Datenbankrollen** | `…_extern` darf ausschließlich die Funktionen `beschwerde_einreichen()`, `erscheinungsbild()`, `logo_lesen()`, `symbol_lesen()` und `rechtliches()` aufrufen (kein SELECT, kein INSERT auf Tabellen) – also einreichen und Logo, Web-Symbol, Farbe und rechtliche Angaben für die Anzeige holen, sonst nichts. `…_intern` darf lesen/schreiben, aber das Schema nicht ändern. Migrationen laufen als Eigentümer im kurzlebigen Dienst `migrate`, Sicherungen im Dienst `sicherung` (nur im DB-Netz, ohne Zugang nach außen, ohne den privaten Schlüssel). |
| **Getrennte Netze** | `extern` erreicht nur die Datenbank – nicht `intern`, nicht `worker`, nicht das Internet über die DB-Netze. Die DB-Netze sind `internal`. |
| **Anonymität** | Kein Access-Log im externen Apache, Fehlerprotokoll ohne Client-IP, nur Eingangsdatum ohne Uhrzeit, kein Referrer, keine externen Schriften/Skripte, Sitzungs-Cookie nur für die Sicherheitsprüfung und nach dem Absenden gelöscht. |
| **Gehärtete Container** | `read_only`, `cap_drop: ALL`, `no-new-privileges`, Apache als `www-data` auf Port 8080, Speicher-/CPU-Grenzen, Log-Rotation, `disable_functions` für Shell-Aufrufe. Datei-Uploads nur im internen Bereich für Logo und Web-Symbol (eine Datei, höchstens 2 MB, wird als PNG neu erzeugt); das Formular nimmt keine Dateien an. |
| **Anmeldung** | Passwörter mit bcrypt (PHP `password_hash`), Bremse gegen Durchprobieren je IP und Konto (Fehlversuche von fremden Adressen sperren niemanden dauerhaft aus), „Passwort vergessen“ antwortet immer gleich schnell und verrät keine Konten, HSTS bei https, Sitzungen `HttpOnly`/`SameSite=Strict`/`Secure`, automatische Abmeldung nach Leerlauf, sofortige Abmeldung bei Deaktivierung oder Passwortwechsel, CSRF-Schutz bei jedem Formular. |
| **Passwort vergessen / Einladung** | Zufälliger Einmal-Link (in der DB nur als SHA-256), 60 Minuten bzw. 7 Tage gültig, nicht im Zugriffsprotokoll. Das alte Portal schickte den Passwort-Hash im Link mit – das ist vorbei. |
| **HTTP-Header** | strenge Content-Security-Policy (keine Inline-Skripte), `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`. |
| **Flutbremse** | höchstens `EINREICHUNG_LIMIT_STUNDE` Beschwerden je Stunde; der Wert steht in der Datenbank, der externe Teil kann ihn nicht ändern. Dazu eine Rechenaufgabe, die der Browser unbemerkt löst (Proof of Work, ohne Dienste von Dritten; ohne JavaScript eine Rechenfrage in Worten), unsichtbares Fallenfeld und Mindest-Ausfüllzeit. |

> **Wichtig – der Schlüssel `INHALT_SCHLUESSEL`:** Er liegt in der `.env` und wird bei der Installation einmal
> angezeigt. Bitte zusätzlich im Passwort-Manager bzw. Tresor aufbewahren. Ohne ihn sind alle Beschwerden –
> auch in den Sicherungen – unlesbar. Niemals neu erzeugen.

---

## Installation

Voraussetzung: Linux-Server mit Docker (installiert `deploy.sh` auf Debian/Ubuntu auf Wunsch selbst), `git`,
`openssl`, `curl`.

```bash
git clone https://github.com/Creepers1312/beschwerdeportal.git /opt/beschwerdeportal
```

```bash
cd /opt/beschwerdeportal && ./deploy.sh
```

Das Skript fragt Projektname, Betriebsart (`port` oder `proxy`), die beiden Ports, die beiden Adressen
(Formular und interner Bereich), die E-Mail des ersten Administrators und den Mailserver ab. Es erzeugt
alle Passwörter und das Schlüsselpaar, baut die Images, startet alles und zeigt am Ende:

- die Zugangsdaten des ersten Administrators (nur einmal),
- den `INHALT_SCHLUESSEL` zum Wegsichern,
- was im Reverse Proxy einzutragen ist.

Weitere Mitglieder legt der Administrator danach in der Oberfläche unter **Einstellungen → Mitglieder & Rollen** an.

### Einstellungen

Unter **Einstellungen** liegen alle Verwaltungspunkte als Kacheln, jeweils mit dem aktuellen Stand:

| Gruppe | Kachel | Inhalt | Rolle |
|---|---|---|---|
| Konten und Zugriff | Mitglieder & Rollen | Mitglieder anlegen, einladen, Rollen, deaktivieren | Administrator |
| | Anmeldeschutz | Fehlversuche der letzten 24 Stunden (Details im Protokoll) | Administrator |
| | Protokoll & Zustand | wer hat wann was getan, Zustand der Dienste | Administrator |
| System | E-Mail-Versand | Mailserver, Testmail, Uhrzeiten der Benachrichtigungen | Administrator |
| | Sicherungen | Zeitplan, Anzahl, „Jetzt sichern“, Liste der Sicherungen | Administrator |
| | Erscheinungsbild | Logo, Web-Symbol (Favicon), Akzentfarbe | Einstellungen |
| | Datenschutz | Löschfristen und Schutz der Anonymität (zur Information) | Einstellungen |

### Rollen

| Rolle | darf |
|---|---|
| Mitglied | Beschwerden lesen, übernehmen, kommentieren, abschließen und löschen |
| Einstellungen | zusätzlich unter **Einstellungen** Logo, Web-Symbol und Hausfarbe ändern |
| Administrator | zusätzlich Mailserver und Sicherungen einstellen, Mitglieder verwalten und das Protokoll ansehen |

Den Mailserver ändern bewusst nur Administratoren: Über ihn laufen auch die Links für „Passwort vergessen“.

Mindestens ein aktiver Administrator bleibt immer erhalten.

### Wo liegt was?

Alles liegt im Projektordner, z. B. `/opt/beschwerdeportal`:

| Ordner/Datei | Inhalt |
|---|---|
| `.env` | alle Einstellungen, Passwörter und der Schlüssel für die Inhalte (`chmod 600`) |
| `daten/postgres/` | die Datenbank (`DATEN_DIR`); gehört dem Datenbank-Benutzer im Container, Inhalte verschlüsselt |
| `backups/` | Sicherungen (`BACKUP_DIR`) |
| `inhalte/` | optional Logo, Web-Symbol, eigene Datenschutzhinweise, eigenes Impressum, Anleitung |

Für eine Sicherung des ganzen Servers reicht der Projektordner. Die Datenbankdateien nur bei gestoppten
Containern kopieren – im laufenden Betrieb sind die Sicherungen (oder `./deploy.sh backup`) der richtige Weg.
Ältere Installationen, deren Datenbank noch in einem Docker-Volume lag, zieht `./deploy.sh` beim nächsten
Update automatisch um; das alte Volume bleibt als Reserve stehen (`docker volume rm <projekt>_db-data`).

---

## Zentrale Systeme anbinden

### Reverse Proxy (z. B. Nginx Proxy Manager)

Zwei Proxy Hosts, beide mit SSL-Zertifikat, „Force SSL“ und HSTS:

| Proxy Host | Ziel (`port`) | Ziel (`proxy`) | Zugriff |
|---|---|---|---|
| `beschwerde.example.com` | `http://<server>:EXTERN_PORT` | `http://<projekt>-extern:8080` | öffentlich |
| `beschwerde-intern.example.com` | `http://<server>:INTERN_PORT` | `http://<projekt>-intern:8080` | **nur Firmennetz** (Access List) |

Für die Anonymität beim Formular zusätzlich das Zugriffsprotokoll des Proxys abschalten. Im Nginx Proxy Manager:
Proxy Host → *Advanced* → Custom Nginx Configuration:

```nginx
access_log off;
```

Steht der Proxy auf einem anderen Rechner, dessen IP bei `./deploy.sh config` als „IP des Reverse Proxys“
eintragen – dann sieht der interne Bereich die echten Client-IPs (Anmeldebremse, Protokoll).
Im externen Bereich wird die IP bewusst nie ausgewertet.

### Mailserver

`MAIL_HOST`, `MAIL_PORT`, `MAIL_SICHERHEIT`, `MAIL_USER`, `MAIL_PASSWORD`, `MAIL_FROM` in der `.env`
(fragt `deploy.sh` bei der Installation ab) – oder bequemer in der Oberfläche unter **Einstellungen → E-Mail-Versand**
(nur Administratoren, mit Knopf für eine Testmail). Sobald dort ein Mailserver gespeichert
ist, gelten alle Mailwerte aus der Oberfläche und die `.env` wird für Mails nicht mehr gelesen; „Werte aus der .env
verwenden“ stellt zurück. Das Passwort wird dabei mit `APP_KEY` aus der `.env` verschlüsselt gespeichert; wer Server,
Port, Benutzer oder Verschlüsselung ändert, muss es neu eingeben (es wird nie an einen anderen Server geschickt).
Über die `.env`: danach `./deploy.sh` und testen:

```bash
./deploy.sh mail-test it@example.com
```

Ohne Mailserver funktioniert alles außer Benachrichtigung und „Passwort vergessen“; Einladungslinks zeigt die
Oberfläche dann zum persönlichen Weitergeben an.

Neue Beschwerden meldet der Hintergrunddienst gesammelt zu den Uhrzeiten in `BENACHRICHTIGUNG_ZEITEN`
(Vorgabe `08:00,12:00,16:00`). Mails gehen meist über den zentralen Mailserver der Firma, dessen Protokoll die
Uhrzeit festhält – bei sofortigem Versand ließe sich daraus zusammen mit den Proxy-Protokollen der Firma unter Umständen
ablesen, wer die Beschwerde abgeschickt hat. `BENACHRICHTIGUNG_ZEITEN=sofort` meldet wie früher innerhalb einer Minute.

### Checkmk

```bash
./deploy.sh checkmk installieren
```

Legt `/usr/lib/check_mk_agent/local/300/beschwerdeportal_<projekt>` an; der Agent ruft den Check alle 5 Minuten im
Hintergrund auf (Projektordner und `deploy.sh` müssen root gehören, sonst verweigert `deploy.sh` das Eintragen).
Danach in Checkmk beim Host die Service-Erkennung ausführen. `./deploy.sh checkmk` zeigt die Ausgabe direkt,
`./deploy.sh checkmk entfernen` trägt den Check wieder aus.

| Dienst | Prüft | Warnung / kritisch |
|---|---|---|
| Container | intern, extern, worker, sicherung und Datenbank laufen (Docker-Health) | – / gestoppt oder unhealthy |
| Sicherung | Alter der neuesten Sicherung | 30 h / 72 h oder keine (`CHECKMK_SICHERUNG_STUNDEN=30;72`) |
| Web | interner Bereich antwortet, Antwortzeit | über 5 s / keine Antwort |
| Formular | öffentliches Formular antwortet (mit Datenbankzugriff), Antwortzeit | über 5 s / keine Antwort |
| Datenbank | Verbindung, Größe, alle Migrationen eingespielt | Migration fehlt / keine Verbindung |
| Schluessel | privater und öffentlicher Schlüssel der Inhalte passen zusammen | – / passen nicht |
| Hintergrunddienst | meldet sich regelmäßig (Benachrichtigungen, Löschfrist) | Fehler / seit 10 min still |
| Mailversand | Mailserver eingerichtet, letzter Versand erfolgreich | kein Mailserver / Versand fehlgeschlagen |
| Beschwerden | offene Beschwerde seit `CHECKMK_UNGELESEN_TAGE` Tagen von niemandem gelesen | ab 1 / – |
| Einreichungen | Obergrenze je Stunde erreicht (Spam-Welle?) | erreicht / – |
| Anmeldungen | fehlgeschlagene Anmeldungen in der letzten Stunde | 30 / 100 |

Ausgegeben werden nur Zustände und wenige Zahlen, nie Inhalte, Namen oder E-Mail-Adressen. Bewusst fehlen Zahlen
zu neuen Beschwerden und Einreichungen: Checkmk speichert Messwerte alle 5 Minuten, daraus ließe sich die Uhrzeit
einer Beschwerde ablesen.

### Sicherungen

Der Dienst `sicherung` sichert die Datenbank täglich (Vorgabe 02:30 Uhr, `BACKUP_ZEIT`) in den Sicherungsordner
(`BACKUP_DIR`, z. B. eine gemountete NAS-Freigabe) und hebt die letzten 14 täglichen Sicherungen auf (`BACKUP_KEEP`).
Uhrzeit und Anzahl lassen sich unter **Einstellungen → Sicherungen** ändern; dort gibt es auch „Jetzt sichern“ und
die Liste aller Sicherungen. Vor jedem Update sichert zusätzlich `deploy.sh`. Ist der Server zur eingestellten Uhrzeit
aus, holt der Dienst die Sicherung beim nächsten Start nach. Zurückgespielt wird nur auf dem Server:

```bash
./deploy.sh restore backups/DATEI.sql.gz
```

Ein früher eingerichteter cron-Eintrag (`./deploy.sh backup taeglich`) ist nicht mehr nötig und kann entfernt werden.

Die Inhalte sind in den Sicherungen ohnehin verschlüsselt; Mitgliederdaten und Protokoll nicht. Für vollständig
verschlüsselte Sicherungen (age, privater Schlüssel nicht auf dem Server):

```bash
./deploy.sh schluessel
```

---

## Betrieb mit deploy.sh

| Befehl | Wirkung |
|---|---|
| `./deploy.sh` | Update: Sicherung → `git pull` → bauen → starten → aufräumen |
| `./deploy.sh config` | Betriebsart, Proxy, Ports, Adressen, Name ändern |
| `./deploy.sh admin [E-MAIL]` | Administrator anlegen bzw. Passwort eines Kontos neu setzen |
| `./deploy.sh mail-test ADRESSE` | Testmail |
| `./deploy.sh backup [notiz]` | Sicherung jetzt (`backup taeglich` rotiert zusätzlich) |
| `./deploy.sh restore DATEI` | Sicherung zurückspielen (sichert vorher) |
| `./deploy.sh schluessel` | Sicherungen mit age verschlüsseln |
| `./deploy.sh import DUMP [--probe]` | Übernahme aus einem älteren Portal (optional) |
| `./deploy.sh status` / `logs [dienst]` / `stop` | Zustand, Logs (intern, extern, worker, sicherung, db), anhalten |
| `./deploy.sh checkmk [installieren\|entfernen]` | Checkmk Local Check |

Optionen: `--yes` (ohne Rückfragen), `--no-pull`, `--no-build`, `--no-backup`, `--no-prune`.

---

## Übernahme aus einem älteren Portal (optional)

Nur nötig, wer vorher das PHP-Portal mit den zwei VirtualHosts „extern“/„intern“ (PostgreSQL, Tabellen
`beschwerde`/`benutzer`) im Einsatz hatte, aus dem dieses Projekt hervorgegangen ist. Neue Installationen
überspringen diesen Abschnitt.

Übernommen werden alle Mitglieder **mit ihren bisherigen Passwörtern**, alle nicht gelöschten Beschwerden mit
Eingangsdatum, Status (offen/abgeschlossen), Kommentar und „gesehen/bearbeitet von“. Im alten Portal
„endgültig gelöschte“ Beschwerden (`aktiv = false`) werden nicht übernommen. Übernommene Beschwerden lösen keine
Benachrichtigung aus; die Löschfrist abgeschlossener Beschwerden beginnt mit dem Tag der Übernahme.

1. Auf dem alten Server die Datenbank sichern (Datenbankname wie im alten `dbconnect.php`):

   ```bash
   pg_dump -U postgres beschwerde > alt.sql
   ```

2. Die alten Beschwerdetexte sind mit `verschluesseln()`/`entschluesseln()` aus
   `/var/local/beschwerde_properties/properties.php` verschlüsselt. Diese Datei auf den neuen Server nach
   `/opt/beschwerdeportal/import/properties.php` kopieren (der Ordner ist von Git ausgenommen).
3. Erst prüfen, dann übernehmen:

   ```bash
   ./deploy.sh import /pfad/alt.sql --probe
   ```

   ```bash
   ./deploy.sh import /pfad/alt.sql
   ```

4. Danach den Import-Ordner löschen – er enthält den alten Schlüssel:

   ```bash
   rm -rf /opt/beschwerdeportal/import
   ```

Der Import bricht ab, ohne etwas zu ändern, wenn ein Text nicht entschlüsselt werden kann, und lässt sich nicht
versehentlich zweimal ausführen. Vorher wird automatisch gesichert.

---

## Einstellungen (.env)

Die `.env` ist die einzige Quelle der Einstellungen (Rechte 600). Nach Änderungen `./deploy.sh` ausführen.
Alle Werte mit Erklärung: [`.env.example`](.env.example). Die wichtigsten:

| Variable | Standard | Bedeutung |
|---|---|---|
| `APP_URL` / `EXTERN_URL` | – | Adressen von internem Bereich und Formular (Links in Mails, `Secure`-Cookies bei https) |
| `INTERN_PORT` / `EXTERN_PORT` | 8080 / 8081 | Ports auf dem Server |
| `INHALT_SCHLUESSEL` / `INHALT_OEFFENTLICH` | – | Schlüsselpaar der Inhalte – **nie ändern, sicher aufbewahren** |
| `AUFBEWAHRUNG_MONATE` | 24 | abgeschlossene Beschwerden danach automatisch löschen (0 = nie) |
| `SITZUNG_MINUTEN` | 30 | Abmeldung nach Leerlauf |
| `EINREICHUNG_LIMIT_STUNDE` | 30 | Flutbremse für das Formular |
| `BENACHRICHTIGUNG_ZEITEN` | 08:00,12:00,16:00 | Uhrzeiten für die Mail bei neuen Beschwerden (`sofort` = innerhalb einer Minute) |
| `MAIL_*` | – | zentraler Mailserver (die Oberfläche unter „Einstellungen“ hat Vorrang) |
| `AKZENT_FARBE` | Petrol | Hausfarbe für Seitenleiste, Knöpfe und Kopf des Formulars, z. B. `#0e7c66` (die Oberfläche hat Vorrang) |
| `APP_KEY` | – | Schlüssel für das SMTP-Passwort aus der Oberfläche; legt `./deploy.sh` an |
| `DATEN_DIR` | ./daten | Ordner der Datenbank |
| `BACKUP_DIR` / `BACKUP_KEEP` / `BACKUP_ZEIT` | ./backups / 14 / 02:30 | Sicherungen (Anzahl und Uhrzeit: die Oberfläche hat Vorrang) |

---

## Eigene Inhalte

Optional im Ordner `inhalte/` (nicht in Git, schreibgeschützt eingebunden, ohne Neustart wirksam):
`logo.png`, `symbol.png` (Web-Symbol, quadratisch), `datenschutz.html` (eigene Datenschutzhinweise als HTML-Ausschnitt, auf Englisch optional
`datenschutz.en.html`), `impressum.html` (eigenes Impressum unter `/impressum`) und `anleitung.pdf`
(eigene Anwenderdokumentation, unter „Hilfe“ zusätzlich zur eingebauten Anleitung verlinkt). Logo und Anleitung eines älteren Portals können direkt dorthin kopiert werden.

### Impressum und Datenschutzhinweise

Das Formular ist öffentlich erreichbar und richtet sich auch an Externe (z. B. Fremdfirmen oder Anwohner). Damit es
abmahnsicher ist, unter **Einstellungen → Rechtliche Angaben** den Verantwortlichen (Betreiber, Anschrift,
Datenschutz-Kontakt, ggf. Datenschutzbeauftragte(r)) und den **Link zum Impressum** eintragen. Das Impressum erscheint
dann unten auf jeder Seite, die mitgelieferten Datenschutzhinweise (Art. 13 DSGVO) übernehmen die Angaben und die
Löschfrist `AUFBEWAHRUNG_MONATE`. Solange etwas fehlt, ist die Kachel orange. Die Vorlage ist keine Rechtsberatung –
bitte von der oder dem Datenschutzbeauftragten prüfen lassen. Die Hinweise sagen zu, dass keine IP-Adressen gespeichert
werden: Ein vorgeschalteter Reverse Proxy darf für die Adresse des Formulars daher **kein Zugriffsprotokoll** führen
(im Nginx Proxy Manager z. B. unter „Advanced“: `access_log off;`).

Logo, Web-Symbol und Hausfarbe lassen sich am einfachsten unter **Einstellungen → Erscheinungsbild** setzen; sie liegen dann in
der Datenbank (und damit in den Sicherungen) und gelten sofort für Formular und internen Bereich. Ohne Eintrag dort
gelten `inhalte/logo.png`, `inhalte/symbol.png` und `AKZENT_FARBE=#rrggbb` aus der `.env` (danach `./deploy.sh`). Hell- und
Dunkelmodus folgen der Einstellung des Geräts.

Das Formular gibt es auf Deutsch und Englisch (Umschalter oben rechts). Ohne Auswahl richtet es sich nach der
Spracheinstellung des Browsers; die Auswahl wird nur im Link mitgegeben (`?sprache=en`), nicht gespeichert.

---

## Entwicklung und Tests

```
intern/                 interner Bereich (PHP 8.3, ohne Framework)
  public/index.php      Routen
  src/                  Core (Db, Router, Auth, View), Krypto, Beschwerden, Mitglieder, Mailer, Controller
  templates/            Oberfläche
  bin/                  migrate, worker, sicherung, create-admin, mail-test, checkmk, import-alt, schluessel
extern/                 öffentliches Formular (eigenständig, wenige Dateien)
db/migrations/          SQL-Schema (wird von bin/migrate.php eingespielt)
docker/                 Dockerfile (Ziele intern/extern/sicherung), Apache- und PHP-Konfiguration
docker-compose.yml      db, migrate, intern, worker, sicherung, extern – gehärtet
deploy/compose.proxy.yml  Betriebsart „proxy“
deploy.sh               Installer/Updater
tests/e2e.js            Browser-Test des ganzen Ablaufs (Playwright)
tests/anleitung.js      erzeugt Bilder und Videos der Anleitung (mit tests/demo.php als Beispieldaten)
docs/anleitung/         Anwenderanleitung mit Bildern und Videos (im internen Bereich unter /hilfe)
.github/workflows/      automatische Prüfung bei jedem Pull Request
```

Testinstanz starten, Testkonto anlegen und den Test ausführen – Schritt für Schritt in
[CONTRIBUTING.md](CONTRIBUTING.md). Der Test prüft Formular und Sicherheitsprüfung (mit und ohne JavaScript),
Fallenfeld, Anmeldung, Suche, Übernehmen, Kommentare, Abschließen, Löschen, Einladung, Rechte, CSRF-Schutz,
Passwortwechsel und die Abmeldung bei Deaktivierung. Auf GitHub laufen dazu bei jedem Pull Request
Syntaxprüfungen, `shellcheck`, eine Installation mit `./deploy.sh` und ein Test der Datenbankrollen
(das Formular darf keine Tabelle lesen).

### Anleitung neu erzeugen

Nach Änderungen an der Oberfläche die Bilder und Videos neu erzeugen – **nur gegen eine Testinstanz**: `tests/demo.php`
löscht alle Beschwerden, Mitglieder und das Protokoll und legt erfundene Beispieldaten an.

```bash
PIPER=~/piper/venv/bin/piper STIMME=~/piper/de_DE-thorsten-high.onnx ANLEITUNG_DEMO=1 node tests/anleitung.js
```

Das schreibt Screenshots, MP4-Videos mit Sprecher und Untertitel (`.vtt`) nach `docs/anleitung/medien/`
(`NUR=bilder` oder `NUR=videos` für einen Teil). Braucht Docker (die Beispieldaten werden im Dienst `intern`
eingespielt), Playwright, `ffmpeg` und für die Stimme [Piper](https://github.com/rhasspy/piper) (`pip install piper-tts`)
mit der freien Stimme „thorsten-high“ (CC0) von huggingface.co/rhasspy/piper-voices. Ohne `PIPER`/`STIMME` entstehen
die Videos ohne Ton. Die Sprechertexte stehen im Abschnitt „Videos“ von `tests/anleitung.js`. Danach für Tests wieder
ein Konto anlegen: `docker compose exec intern php bin/create-admin.php …`.

Im Portal liefert `HilfeController` die Seite nur nach der Anmeldung aus, mit Name, Logo, Web-Symbol, Akzentfarbe und
den eingestellten Fristen; Bilder, Videos und CSS liefert Apache unter `/hilfe-dateien/`. Die Anleitung kommt ohne
JavaScript aus (strenge Content-Security-Policy im internen Bereich).

---

## Mitmachen, Sicherheit, Lizenz

- Beiträge: [CONTRIBUTING.md](CONTRIBUTING.md)
- Sicherheitslücken vertraulich melden: [SECURITY.md](SECURITY.md)
- Änderungen je Version: [CHANGELOG.md](CHANGELOG.md)

### Lizenz

- **Code und Dokumentation**: [GNU Affero General Public License v3.0 oder später](LICENSE) (`AGPL-3.0-or-later`).
  Wer eine veränderte Fassung als Webanwendung für andere betreibt, muss deren Nutzern den Quellcode der
  Änderungen anbieten (§ 13). Unverändert eingesetzt genügt der Verweis auf dieses Repository.
- **Anleitung** (`docs/anleitung/` mit allen Bildern und Videos): [CC BY 4.0](LICENSES/CC-BY-4.0.txt).
  Sprecherstimme „Thorsten“ von Thorsten Müller (Thorsten-Voice, CC0), erzeugt mit Piper.
- **Symbole**: beruhen auf [Lucide](https://lucide.dev) (ISC, Teile aus Feather unter MIT), siehe
  [LICENSES/ISC-Lucide.txt](LICENSES/ISC-Lucide.txt).
- **Fremde Bestandteile** liegen nicht im Repository, sondern werden beim Bauen geladen und behalten ihre Lizenzen:
  PHPMailer (LGPL-2.1), die Basis-Images von PHP/Apache und PostgreSQL.
- Eigene Logos und Texte in `inhalte/` gehören ihren Inhabern und nicht zum Projekt.
