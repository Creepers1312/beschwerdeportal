# Betriebshandbuch Beschwerdeportal

Für die IT, die das Beschwerdeportal installiert, überwacht und wiederherstellt. Die Bedienung für den Betriebsrat
steht in der [Anleitung](anleitung/index.html) (im Portal unter **Hilfe**), Installation und alle Einstellungen
ausführlich im [README](../README.md).

Alle Adressen hier sind Beispiele (`beschwerde.example.com`, `/opt/beschwerdeportal`) – bitte durch die eigenen ersetzen.

**Inhalt:** [Steckbrief](#1-steckbrief) · [Aufbau](#2-aufbau) · [Schlüssel und Passwörter](#3-schlüssel-und-passwörter) ·
[Regelmäßige Aufgaben](#4-regelmäßige-aufgaben) · [Update](#5-update-und-zurück-auf-den-alten-stand) ·
[Sicherung und Wiederherstellung](#6-sicherung-und-wiederherstellung) · [Neuer Server](#7-notfall-umzug-auf-einen-neuen-server) ·
[Überwachung](#8-überwachung-mit-checkmk) · [Fehlersuche](#9-fehlersuche) · [Datenschutz im Betrieb](#10-datenschutz-im-betrieb) ·
[Befehle](#11-befehle-auf-einen-blick) · [Einstellungen](#12-einstellungen-env) · [Deinstallation](#13-deinstallation)

---

## 1. Steckbrief

| | |
|---|---|
| Zweck | Anonyme Beschwerden von Beschäftigten an den Betriebsrat |
| Teile | öffentliches **Formular** (ohne Anmeldung) und **interner Bereich** (Betriebsrat, mit Anmeldung) |
| Technik | Docker Compose: PHP 8.3 mit Apache, PostgreSQL 17, ohne Framework |
| Server | Linux mit Docker und Docker Compose, `git`, `openssl`, `curl`; für verschlüsselte Sicherungen `age` |
| Größe | klein: 1 CPU, 1 GB RAM und wenige GB Platte reichen (Images rund 1–2 GB, Datenbank meist unter 100 MB) |
| Ordner | ein Projektordner, z. B. `/opt/beschwerdeportal` – alles Nötige liegt dort |
| Bedienung auf dem Server | nur `./deploy.sh …` im Projektordner, als root oder Benutzer mit Docker-Rechten |
| Erreichbar | Formular öffentlich bzw. im Firmennetz, interner Bereich **nur im Firmennetz**, beide über HTTPS (Reverse Proxy) |
| Überwachung | Checkmk Local Check, 11 Dienste (`./deploy.sh checkmk installieren`) |
| Sicherung | täglich automatisch durch den Dienst `sicherung`, zusätzlich vor jedem Update |

### Ansprechpartner (bitte ausfüllen)

| Aufgabe | Name / Team | Erreichbar |
|---|---|---|
| Server und Docker | | |
| Reverse Proxy, Zertifikate | | |
| Mailserver | | |
| Fachlich (Betriebsrat, Administrator im Portal) | | |
| Aufbewahrungsort der Schlüssel (Tresor/Passwort-Manager) | | |

---

## 2. Aufbau

```
                 Internet / Firmennetz                         nur Firmennetz
                          │                                          │
                 ┌────────▼────────┐                        ┌────────▼────────┐
                 │  Reverse Proxy  │  HTTPS                 │  Reverse Proxy  │  HTTPS, Access List
                 │ (ohne Zugriffs- │                        │                 │
                 │   protokoll)    │                        │                 │
                 └────────┬────────┘                        └────────┬────────┘
                          │ :EXTERN_PORT                             │ :INTERN_PORT
                 ┌────────▼────────┐                        ┌────────▼────────┐   ┌──────────┐
                 │     extern      │                        │     intern      │   │  worker  │ Mails, Löschfristen
                 │   (Formular)    │                        │  (Betriebsrat)  │   └────┬─────┘
                 └────────┬────────┘                        └────────┬────────┘        │
                          │ Netz db-extern                           │ Netz db-intern  │
                          │ nur „Beschwerde einreichen“              │                 │   ┌───────────┐
                          └──────────────────►┌──────────────┐◄──────┴─────────────────┴───┤ sicherung │──► BACKUP_DIR
                                              │  db          │                             └───────────┘
                                              │ PostgreSQL   │──► DATEN_DIR/postgres
                                              └──────────────┘
```

| Dienst | Aufgabe | Netz | Besonderheiten |
|---|---|---|---|
| `db` | PostgreSQL 17 | db-intern, db-extern (beide ohne Internet) | Daten im Ordner `DATEN_DIR` (Bind-Mount, kein Docker-Volume) |
| `migrate` | richtet beim Start die Datenbank ein, gleicht Rollen und Rechte ab, beendet sich dann | db-intern | läuft bei jedem `./deploy.sh` |
| `intern` | interner Bereich, Port 8080 im Container | db-intern + nach außen | einziger Dienst mit dem privaten Schlüssel der Inhalte |
| `worker` | Benachrichtigungen, Einladungen, „Passwort vergessen“, Löschfristen | db-intern + nach außen (Mailserver) | |
| `sicherung` | tägliche Sicherung, „Jetzt sichern“ aus der Oberfläche | nur db-intern | schreibt nach `BACKUP_DIR`, als dessen Besitzer |
| `extern` | Formular, Port 8080 im Container | nur db-extern + nach außen | darf in der Datenbank nur Beschwerden einreichen, kein Lesen |

Alle Container laufen schreibgeschützt, ohne Linux-Sonderrechte (`cap_drop: ALL`, `no-new-privileges`) und starten
nach einem Neustart des Servers von selbst (`restart: unless-stopped`).

### Wo liegt was?

| Pfad im Projektordner | Inhalt | sichern? |
|---|---|---|
| `.env` | alle Einstellungen, Passwörter, Schlüssel (`chmod 600`) | **ja**, zusätzlich Schlüssel im Tresor (Kapitel 3) |
| `daten/postgres/` | Datenbankdateien | nein – stattdessen die Sicherungen |
| `backups/` | Sicherungen `<projekt>_JJJJ-MM-TT_HHMMSS_<notiz>.sql.gz[.age]` | **ja**, auf ein anderes System kopieren |
| `inhalte/` | optional: Logo, Web-Symbol, eigene Datenschutzerklärung, eigene Anleitung (PDF) | ja, falls genutzt |
| alles andere | Programm aus Git | nein, kommt aus dem Repository |

---

## 3. Schlüssel und Passwörter

`./deploy.sh` erzeugt bei der Installation alles selbst und schreibt es in die `.env`. **Zwei Dinge gehören zusätzlich
in einen Tresor bzw. Passwort-Manager außerhalb des Servers:**

| Was | Wo | Wofür | Wenn verloren |
|---|---|---|---|
| `INHALT_SCHLUESSEL` | `.env` (wird bei der Installation einmal angezeigt) | entschlüsselt Betreff, Text und Kommentare aller Beschwerden | **alle Beschwerden unlesbar – auch in den Sicherungen.** Nicht wiederherstellbar. |
| privater age-Schlüssel (`AGE-SECRET-KEY-…`) | **nicht** auf dem Server (bei `./deploy.sh schluessel` einmal angezeigt) | Zurückspielen verschlüsselter Sicherungen | verschlüsselte Sicherungen unbrauchbar; neuen Schlüssel mit `./deploy.sh schluessel` erzeugen und sofort neu sichern |
| `INHALT_OEFFENTLICH` | `.env` | Formular verschlüsselt neue Beschwerden | lässt sich aus dem privaten Schlüssel ableiten; mit der alten `.env` einfach mitsichern |
| `APP_KEY` | `.env` | verschlüsselt das SMTP-Passwort aus der Oberfläche und die Links in Mails | neu erzeugen; danach SMTP-Passwort unter Einstellungen › E-Mail-Versand neu eingeben |
| `DB_PASSWORD`, `DB_INTERN_PASSWORD`, `DB_EXTERN_PASSWORD` | `.env` | Datenbankrollen | mit der `.env` mitsichern; Wiederherstellung über eine Sicherung legt die Rollen neu an |
| Passwort des ersten Administrators | nur bei der Installation angezeigt | Anmeldung | `./deploy.sh admin adresse@example.com` setzt ein neues |

**Nie ändern:** `INHALT_SCHLUESSEL`/`INHALT_OEFFENTLICH` (alte Beschwerden wären unlesbar), `COMPOSE_PROJECT_NAME`,
`DB_NAME`, `DB_USER`.

**Empfehlung:** die ganze `.env` verschlüsselt (z. B. als Anhang im Passwort-Manager) aufbewahren und nach jeder
Änderung mit `./deploy.sh config` erneuern. Mit `.env` und einer Sicherung lässt sich das Portal auf jedem Server
wiederherstellen (Kapitel 7).

---

## 4. Regelmäßige Aufgaben

| Wann | Aufgabe | Wie |
|---|---|---|
| laufend | Checkmk-Meldungen bearbeiten | Kapitel 8 |
| monatlich | Updates einspielen | `./deploy.sh` (Kapitel 5), vorher [CHANGELOG](../CHANGELOG.md) lesen |
| monatlich | Betriebssystem und Docker aktualisieren | z. B. `apt update && apt upgrade`, danach `./deploy.sh status` |
| monatlich | prüfen, dass die Sicherungen auch außerhalb des Servers ankommen | Sicherungsordner auf NAS/Bandsicherung ansehen |
| halbjährlich | **Wiederherstellung üben** – auf einem Testserver, nie auf dem echten | Kapitel 7, danach anmelden und eine Beschwerde öffnen |
| halbjährlich | Mitglieder prüfen: Ausgeschiedene deaktivieren | im Portal unter Einstellungen › Mitglieder & Rollen (Administrator) |
| jährlich | Zertifikate, Access List des internen Bereichs, Mailserver-Zugang prüfen | im Reverse Proxy bzw. mit `./deploy.sh mail-test …` |
| nach Wahlen des Betriebsrats | Konten an die neue Zusammensetzung anpassen | Einstellungen › Mitglieder & Rollen |

Löschfristen (Beschwerden nach `AUFBEWAHRUNG_MONATE`, Protokoll nach `PROTOKOLL_TAGE`) und das Aufräumen alter
Sicherungen laufen automatisch.

---

## 5. Update und zurück auf den alten Stand

```bash
cd /opt/beschwerdeportal && ./deploy.sh
```

Das Skript sichert zuerst die Datenbank (Notiz `vor-Update`), holt die neue Version (`git pull`), baut die Images,
startet alles, prüft, ob das Portal antwortet, und räumt alte Images auf. Dauer: wenige Minuten; das Portal ist
dabei kurz nicht erreichbar. Ein guter Zeitpunkt ist außerhalb der Arbeitszeit.

Nach dem Update:

```bash
./deploy.sh checkmk
```

Alle Zeilen sollten mit `0` beginnen. Im Browser einmal den internen Bereich öffnen. Sieht etwas nach dem Update
ungewohnt aus, die Seite mit Strg+F5 neu laden.

**Zurück auf den vorherigen Stand**, falls ein Update Probleme macht:

```bash
git log --oneline -5
```

```bash
git checkout <vorheriger-stand>
```

```bash
./deploy.sh --no-pull
```

Hat das Update die Datenbank verändert (steht im CHANGELOG), danach zusätzlich die Sicherung von vor dem Update
zurückspielen (`./deploy.sh restore backups/<projekt>_…_vor-Update.sql.gz`). Wieder auf den neuesten Stand:
`git checkout main && ./deploy.sh`.

---

## 6. Sicherung und Wiederherstellung

### Was wird gesichert?

Die ganze Datenbank: Beschwerden (Inhalte verschlüsselt), Kommentare, Mitglieder, Protokoll, Einstellungen aus der
Oberfläche, Logo und Web-Symbol. **Nicht** in der Sicherung: die `.env` und der Ordner `inhalte/` – die bitte separat
sichern (Kapitel 2 und 3).

| Wann | Wer | Notiz im Dateinamen | Aufgehoben |
|---|---|---|---|
| täglich, Vorgabe 02:30 | Dienst `sicherung` | `taeglich` | 14 Stück (`BACKUP_KEEP` bzw. Einstellungen › Sicherungen, mindestens 3) |
| auf Knopfdruck | Administrator im Portal („Jetzt sichern“) | `Oberflaeche` | wie täglich |
| vor jedem Update | `./deploy.sh` | `vor-Update` | `BACKUP_KEEP` |
| vor jeder Wiederherstellung | `./deploy.sh restore` | `vor-Wiederherstellung` | bleibt liegen |
| von Hand | `./deploy.sh backup notiz` | eigene Notiz | bleibt liegen |

War der Server zur Sicherungszeit aus, holt der Dienst die Sicherung beim nächsten Start nach.

**Bitte den Sicherungsordner zusätzlich auf ein anderes System kopieren** (NAS, Bandsicherung). Am einfachsten zeigt
`BACKUP_DIR` direkt auf eine gemountete Freigabe; `deploy.sh` setzt den Dienst `sicherung` automatisch auf den
Besitzer dieses Ordners.

### Verschlüsselte Sicherungen

Die Inhalte der Beschwerden sind in jeder Sicherung verschlüsselt, Namen und E-Mail-Adressen der Mitglieder und das
Protokoll nicht. Für vollständig verschlüsselte Sicherungen einmalig:

```bash
./deploy.sh schluessel
```

Das erzeugt ein Schlüsselpaar mit `age`, zeigt den privaten Schlüssel **einmal** an (in den Tresor!) und trägt nur
den öffentlichen in die `.env` ein. Vorhandene Sicherungen werden auf Wunsch umgewandelt. Wer schon einen eigenen
age-Schlüssel hat: `./deploy.sh schluessel age1…`. Verschlüsselte Sicherungen enden auf `.age`.

### Zurückspielen

Immer nur auf dem Server, nie aus der Oberfläche:

```bash
./deploy.sh restore backups/<projekt>_2026-12-01_023000_taeglich.sql.gz.age
```

Das Skript prüft zuerst, ob sich die Datei lesen lässt, fragt nach (`JA` eingeben), sichert den aktuellen Stand
(`vor-Wiederherstellung`), stoppt die Dienste, spielt die Sicherung ein, gleicht die Datenbankrechte ab und startet
wieder. Bei verschlüsselten Sicherungen fragt es nach dem privaten Schlüssel (oder
`BACKUP_PRIVAT=/pfad/zur/schluesseldatei ./deploy.sh restore …`); dafür muss `age` auf dem Server installiert sein
(`apt install age`).

> Eine Sicherung ist nur mit dem `INHALT_SCHLUESSEL` lesbar, der zur Zeit der Sicherung galt – deshalb nie ändern.

---

## 7. Notfall: Umzug auf einen neuen Server

Gebraucht werden: die **`.env`** (oder mindestens `INHALT_SCHLUESSEL` und `INHALT_OEFFENTLICH`), eine **Sicherung**
und bei `.age`-Sicherungen der **private age-Schlüssel**.

1. Neuen Server mit Docker vorbereiten, Projekt holen:

   ```bash
   git clone https://github.com/Creepers1312/beschwerdeportal.git /opt/beschwerdeportal
   ```

2. Die gesicherte `.env` nach `/opt/beschwerdeportal/.env` kopieren (`chmod 600 .env`). Ändern sich Pfade
   (`BACKUP_DIR`, `DATEN_DIR`) oder Ports, jetzt anpassen. Ohne alte `.env`: `./deploy.sh` legt eine neue an – danach
   `INHALT_SCHLUESSEL` und `INHALT_OEFFENTLICH` darin durch die alten Werte ersetzen und `./deploy.sh` noch einmal
   ausführen.

3. Installieren und starten:

   ```bash
   cd /opt/beschwerdeportal && ./deploy.sh
   ```

4. Sicherung in den Sicherungsordner kopieren und zurückspielen:

   ```bash
   ./deploy.sh restore backups/<datei>
   ```

5. Falls genutzt, den Ordner `inhalte/` zurückkopieren. Reverse Proxy auf den neuen Server zeigen lassen
   (Kapitel 2), Checkmk eintragen (`./deploy.sh checkmk installieren`).

6. Prüfen: `./deploy.sh checkmk` (der Dienst „Schluessel“ muss `0` zeigen – sonst passt der Schlüssel nicht zu den
   Daten), anmelden, eine Beschwerde öffnen, Testmail senden.

Funktioniert die Anmeldung nicht mehr (z. B. weil niemand das Passwort weiß): `./deploy.sh admin adresse@example.com`.

---

## 8. Überwachung mit Checkmk

Einrichten (als root; Projektordner und `deploy.sh` müssen root gehören):

```bash
./deploy.sh checkmk installieren
```

Danach in Checkmk beim Host die Service-Erkennung ausführen. Der Check läuft alle 5 Minuten. Er gibt nur Zustände und
wenige Zahlen aus, nie Inhalte, Namen oder E-Mail-Adressen, und bewusst keine Zahlen zu neuen Beschwerden (sonst
ließe sich daraus die Uhrzeit einer Beschwerde ablesen).

| Dienst | Meldung | Was tun |
|---|---|---|
| **Container** | Container gestoppt oder „unhealthy“ | `./deploy.sh status`, `./deploy.sh logs <dienst>`; meist hilft `./deploy.sh --no-pull --no-build` |
| **Sicherung** | letzte Sicherung zu alt (30 h / 72 h) oder keine | Dienst `sicherung` läuft? (`./deploy.sh logs sicherung`) Platz und Rechte im `BACKUP_DIR`, Freigabe gemountet? Im Portal unter Einstellungen › Sicherungen „Jetzt sichern“ |
| **Web** | interner Bereich antwortet nicht oder langsam | `./deploy.sh logs intern`; Datenbank erreichbar? Server ausgelastet? |
| **Formular** | Formular antwortet nicht oder langsam | `./deploy.sh logs extern` (enthält bewusst keine Zugriffe); Datenbank erreichbar? |
| **Datenbank** | keine Verbindung oder Migration fehlt | `./deploy.sh logs db`; fehlende Migration: `./deploy.sh --no-pull` spielt sie ein |
| **Schluessel** | privater und öffentlicher Schlüssel passen nicht | `.env` prüfen: `INHALT_SCHLUESSEL` und `INHALT_OEFFENTLICH` aus dem Tresor vergleichen, danach `./deploy.sh --no-pull`. **Nicht neu erzeugen.** |
| **Hintergrunddienst** | worker meldet Fehler oder ist seit 10 min still | `./deploy.sh logs worker` |
| **Mailversand** | kein Mailserver eingerichtet oder letzter Versand fehlgeschlagen | Einstellungen › E-Mail-Versand prüfen, `./deploy.sh mail-test adresse@example.com` zeigt die Antwort des Mailservers, `./deploy.sh logs worker` den letzten Fehler |
| **Beschwerden** | eine offene Beschwerde wurde seit Tagen von niemandem gelesen | fachlich: Betriebsrat informieren (`CHECKMK_UNGELESEN_TAGE`) |
| **Einreichungen** | Obergrenze je Stunde erreicht | vermutlich Spam-Welle; weitere Einreichungen werden bis zur nächsten Stunde abgelehnt. Bei echtem Bedarf `EINREICHUNG_LIMIT_STUNDE` erhöhen |
| **Anmeldungen** | viele Fehlanmeldungen in der letzten Stunde (30 / 100) | Protokoll im Portal ansehen (Einstellungen › Protokoll & Zustand, Anmeldeschutz); bei Angriff von außen: Access List des internen Bereichs prüfen |

---

## 9. Fehlersuche

| Beobachtung | Ursache und Lösung |
|---|---|
| `502 Bad Gateway` im Browser | Reverse Proxy erreicht den Container nicht: `./deploy.sh status`; Ziel im Proxy prüfen (Betriebsart `port`: `http://<server>:INTERN_PORT`; `proxy`: `http://<projekt>-intern:8080`); läuft auf dem Port schon etwas anderes? `./deploy.sh config` ändert Ports |
| Seite sieht nach einem Update falsch aus | Browser zeigt noch alte Dateien: Strg+F5 |
| Keine Mails | `./deploy.sh mail-test adresse@example.com` zeigt die Fehlermeldung des Mailservers; Absenderadresse erlaubt? Port/Verschlüsselung richtig? Benachrichtigungen kommen absichtlich nur zu `BENACHRICHTIGUNG_ZEITEN` |
| Mitglied ausgesperrt („zu viele Fehlversuche“) | wartet einige Minuten oder ein Administrator hebt die Sperre unter Einstellungen › Anmeldeschutz auf |
| Niemand kann sich als Administrator anmelden | `./deploy.sh admin adresse@example.com` legt ein Konto an bzw. setzt ein neues Passwort |
| Beim Öffnen der Beschwerden erscheint ein Fehler, im Protokoll „lässt sich nicht entschlüsseln“ | `INHALT_SCHLUESSEL` passt nicht zu den Daten (Checkmk „Schluessel“); Wert aus dem Tresor eintragen, `./deploy.sh --no-pull` |
| Interner Bereich sieht alle Zugriffe von derselben IP | Reverse Proxy auf anderem Rechner: dessen IP mit `./deploy.sh config` als „IP des Reverse Proxys“ eintragen (`TRUSTED_PROXIES`) |
| `no space left on device` | Platz schaffen: alte Sicherungen auf ein anderes System verschieben, `docker system prune` |
| Image lässt sich nicht bauen | Server erreicht die Paketquellen nicht (Debian-Spiegel, Docker Hub, Packagist): Proxy/Firewall des Servers prüfen |

Protokolle:

```bash
./deploy.sh logs
```

zeigt intern, extern und worker (Strg+C beendet), `./deploy.sh logs db` bzw. `logs sicherung` einzelne Dienste.
Docker behält je Dienst höchstens rund 30 MB Protokoll. Das Formular schreibt bewusst kein Zugriffsprotokoll und
keine IP-Adressen; das Protokoll des internen Bereichs enthält keine Anmelde-Eingaben und keine Links aus Mails.

---

## 10. Datenschutz im Betrieb

Das Portal ist so gebaut, dass sich nicht feststellen lässt, wer eine Beschwerde abgeschickt hat. Damit das so
bleibt, bitte im Betrieb beachten:

- **Reverse Proxy des Formulars ohne Zugriffsprotokoll** (Nginx Proxy Manager: Proxy Host › Advanced › `access_log off;`).
  Ein Protokoll mit IP und Uhrzeit würde die Anonymität aufheben.
- **Kein zusätzliches Tracking**, keine Statistik-Dienste und keine Web-Application-Firewall mit Protokollierung vor
  dem Formular.
- **Benachrichtigungen gesammelt lassen** (`BENACHRICHTIGUNG_ZEITEN`). Mit `sofort` verrät die Uhrzeit im Protokoll
  des Mailservers, wann eine Beschwerde kam.
- **Checkmk-Ausgabe nicht erweitern** um Zahlen zu neuen Beschwerden.
- **Zugriff auf Server, `.env` und Sicherungen** nur für die IT; der `INHALT_SCHLUESSEL` macht alle Beschwerden lesbar.
- **Löschfristen:** abgeschlossene Beschwerden nach `AUFBEWAHRUNG_MONATE` (Vorgabe 24), Protokoll nach
  `PROTOKOLL_TAGE` (Vorgabe 365). Sicherungen enthalten gelöschte Beschwerden noch so lange, wie sie aufgehoben
  werden (`BACKUP_KEEP` Tage) – im Verzeichnis der Verarbeitungstätigkeiten so angeben.
- **Datenschutzerklärung** des Formulars: eigene Fassung als `inhalte/datenschutz.html` (und `datenschutz.en.html`).

---

## 11. Befehle auf einen Blick

Alle im Projektordner:

| Befehl | Wirkung |
|---|---|
| `./deploy.sh` | Erstinstallation bzw. Update (Sicherung → git pull → bauen → starten → aufräumen) |
| `./deploy.sh --no-pull` | neu starten ohne neue Version (z. B. nach Änderung der `.env`) |
| `./deploy.sh status` | Container und Erreichbarkeit |
| `./deploy.sh logs [dienst]` | Protokolle verfolgen (intern, extern, worker, sicherung, db) |
| `./deploy.sh stop` | alles stoppen (Daten bleiben), Start mit `./deploy.sh` |
| `./deploy.sh config` | Betriebsart, Reverse Proxy, Ports, Adressen ändern |
| `./deploy.sh admin [E-MAIL]` | Administrator anlegen bzw. neues Passwort setzen |
| `./deploy.sh mail-test ADRESSE` | Testmail |
| `./deploy.sh backup [notiz]` | Sicherung jetzt |
| `./deploy.sh restore DATEI` | Sicherung zurückspielen (sichert vorher) |
| `./deploy.sh schluessel [age1…]` | Sicherungen verschlüsseln |
| `./deploy.sh checkmk [installieren\|entfernen]` | Checkmk-Ausgabe zeigen bzw. beim Agenten ein-/austragen |
| `./deploy.sh import DUMP [--probe]` | Daten aus einem älteren Portal übernehmen (README) |
| `./deploy.sh version` | Version von deploy.sh |
| `./deploy.sh --help` | alle Befehle und Optionen |

Optionen: `--yes` (keine Rückfragen), `--no-pull`, `--no-build`, `--no-backup` (nicht empfohlen), `--no-prune`.

---

## 12. Einstellungen (.env)

Die `.env` ist die einzige Stelle für Einstellungen auf dem Server. Nach einer Änderung: `./deploy.sh --no-pull`.
Netzwerk und Adressen am bequemsten mit `./deploy.sh config`. Mailserver, Logo, Farbe und Sicherungszeitplan lassen
sich auch in der Oberfläche einstellen – dort gespeicherte Werte haben Vorrang.

| Einstellung | Vorgabe | Bedeutung |
|---|---|---|
| `COMPOSE_PROJECT_NAME` | `beschwerdeportal` | Präfix für Container und Netze – **nicht ändern** |
| `DEPLOY_MODE`, `PROXY_NETWORK` | `port` | `port`: eigene Ports · `proxy`: im Docker-Netz des Reverse Proxys |
| `INTERN_BIND`, `INTERN_PORT` | `0.0.0.0`, `8080` | Adresse/Port des internen Bereichs auf dem Server |
| `EXTERN_BIND`, `EXTERN_PORT` | `0.0.0.0`, `8081` | Adresse/Port des Formulars |
| `APP_URL`, `EXTERN_URL` | – | öffentliche Adressen (für Links in Mails; mit `https://` nur sichere Cookies) |
| `APP_NAME`, `AKZENT_FARBE` | `Beschwerdeportal`, leer | Name und Hausfarbe (Oberfläche hat Vorrang) |
| `TZ` | `Europe/Berlin` | Zeitzone |
| `TRUSTED_PROXIES` | leer | IP/Netz des Reverse Proxys auf anderem Rechner (nur interner Bereich) |
| `DB_NAME`, `DB_USER` | `beschwerdeportal` | Datenbank – **nicht ändern** |
| `DB_PASSWORD`, `DB_INTERN_PASSWORD`, `DB_EXTERN_PASSWORD` | erzeugt | Passwörter der drei Datenbankrollen |
| `INHALT_SCHLUESSEL`, `INHALT_OEFFENTLICH` | erzeugt | Schlüsselpaar der Inhalte – **nie ändern, im Tresor aufbewahren** |
| `APP_KEY` | erzeugt | verschlüsselt SMTP-Passwort und Links in Mails |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_SICHERHEIT`, `MAIL_USER`, `MAIL_PASSWORD`, `MAIL_FROM` | leer, `25`, `auto` | Mailserver (Oberfläche hat Vorrang); `MAIL_SICHERHEIT`: `auto`, `starttls`, `ssl`, `keine` |
| `SITZUNG_MINUTEN` | `30` | automatische Abmeldung |
| `PASSWORT_MIN` | `10` | Mindestlänge für Passwörter |
| `LINK_MINUTEN` | `60` | Gültigkeit der Links „Passwort vergessen“ (Einladungen: 7 Tage) |
| `AUFBEWAHRUNG_MONATE` | `24` | abgeschlossene Beschwerden danach löschen (`0` = nie) |
| `PROTOKOLL_TAGE` | `365` | Protokoll so lange aufheben |
| `BENACHRICHTIGUNG_ZEITEN` | `08:00,12:00,16:00` | Uhrzeiten für gesammelte Benachrichtigungen (`sofort` = weniger anonym) |
| `EINREICHUNG_LIMIT_STUNDE` | `30` | höchstens so viele Beschwerden je Stunde (`0` = keine Grenze) |
| `DATEN_DIR` | `./daten` | Ordner der Datenbank – nicht im laufenden Betrieb ändern |
| `BACKUP_DIR` | `./backups` | Sicherungsordner (gern eine gemountete Freigabe) |
| `BACKUP_KEEP` | `14` | so viele tägliche Sicherungen und Sicherungen vor Updates aufheben |
| `BACKUP_ZEIT` | `02:30` | Uhrzeit der täglichen Sicherung (Oberfläche hat Vorrang) |
| `BACKUP_SCHLUESSEL` | leer | öffentliche(r) age-Schlüssel; setzt `./deploy.sh schluessel` |
| `SICHERUNG_UID`, `SICHERUNG_GID`, `SICHERUNG_PRAEFIX` | automatisch | setzt `deploy.sh` passend zum Sicherungsordner |
| `CHECKMK_SICHERUNG_STUNDEN` | `30;72` | Warnung/kritisch für das Alter der letzten Sicherung |
| `CHECKMK_UNGELESEN_TAGE` | `7` | Warnung, wenn eine offene Beschwerde so lange ungelesen ist |

---

## 13. Deinstallation

```bash
cd /opt/beschwerdeportal && ./deploy.sh backup abschluss
```

```bash
./deploy.sh checkmk entfernen
```

```bash
docker compose down --rmi all
```

`docker compose down` löscht keine Daten: Datenbank (`daten/`) und Sicherungen (`backups/`) bleiben im Projektordner.
Erst wenn sie wirklich nicht mehr gebraucht werden (Aufbewahrungspflichten beachten), den Projektordner löschen und
die Einträge im Reverse Proxy entfernen.
