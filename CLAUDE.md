# Projektnotizen für Claude Code

Diese Datei hält fest, was für künftige Arbeiten am Beschwerdeportal wichtig ist. Bei neuen Erkenntnissen,
Entscheidungen oder Konventionen hier ergänzen (im selben PR wie die Änderung).

> **Das Repository ist öffentlich.** Keine internen Hostnamen, IP-Adressen, Domains, Firmennamen, Logos,
> Zugangsdaten oder Personendaten in Code, Doku, Commits oder PRs. Beispiele mit Platzhaltern (`beschwerde.example.com`).
> Das alte Portal (ZIP) wird nicht eingecheckt.

## Arbeitsweise mit dem Auftraggeber
- Kommunikation, Oberfläche, Doku, Commits, PRs und Changelog auf **Deutsch**; Antworten ohne Fachjargon,
  mit konkreten Schritten für den Server (`./deploy.sh …`).
- Arbeiten auf dem vorgegebenen Branch `claude/…`, als **Draft-PR** gegen `main`. Nach `main` nur auf ausdrücklichen Wunsch.
- Jede Änderung mit Wirkung für Anwender oder Betrieb in `CHANGELOG.md` unter „[Unveröffentlicht]“.
  Beim Release: Version in `CHANGELOG.md` und `SCRIPT_VERSION` in `deploy.sh` anheben.
- Betrieb über `deploy.sh`, `.env` als einzige Quelle, Betriebsarten port/proxy, Checkmk. Für andere nutzbar halten:
  keine Annahmen über eine bestimmte Firma oder Infrastruktur, alles Betriebsspezifische über die `.env` oder `inhalte/`.
- Lizenz AGPL-3.0-or-later (`LICENSE`); Symbole von Lucide (ISC, `LICENSES/ISC-Lucide.txt`). Neue fremde Bestandteile
  mit Lizenz im README-Abschnitt „Lizenz“ nennen.

## Aufbau
```
extern/   öffentliches Formular, eigenständig (src/funktionen.php, public/index.php, templates/)
intern/   Betriebsrat: public/index.php (Routen), src/Core (Db, Router, Auth, View, Bytes), src/Controller,
          src/Krypto.php (sealed box), Beschwerden, Mitglieder, PasswortLink, Anmeldeschutz, Mailer (PHPMailer)
          bin/: migrate (als Eigentümer), worker (Mails, Löschfrist), sicherung (Dienst „sicherung“), create-admin,
          mail-test, checkmk, import-alt, schluessel
db/migrations/  SQL, eingespielt von bin/migrate.php (Tabelle schema_migration); Rollen/Rechte gleicht migrate bei jedem Start ab
docker/   Dockerfile mit Zielen `intern`, `extern` und `sicherung` (intern + pg_dump 17 + age), Apache (Port 8080, www-data), php.ini
```

## Sicherheitsmodell (nicht aufweichen)
- **Inhalte** (`beschwerde.betreff`, `beschwerde.inhalt`, `kommentar.text`) sind `bytea` mit
  `sodium_crypto_box_seal`. Öffentlicher Schlüssel `INHALT_OEFFENTLICH` (extern, migrate/Import), privater
  `INHALT_SCHLUESSEL` nur im Dienst `intern` (worker bekommt ihn leer). Neue vertrauliche Felder ebenso verschlüsseln.
  deploy.sh erzeugt das Paar mit `openssl genpkey -algorithm X25519` (kompatibel zu libsodium).
- **Rollen:** `<DB_USER>` = Eigentümer/Superuser (nur migrate, Sicherung, Import); `<DB_USER>_intern` DML ohne
  Schema; `<DB_USER>_extern` nur `EXECUTE` auf `beschwerde_einreichen(bytea, bytea)`, `erscheinungsbild()`, `logo_lesen()`, `symbol_lesen()`, `rechtliches()`
  (SECURITY DEFINER, `search_path` fest). Neue Tabellen bekommen die
  Rechte automatisch über `migrate.php` (GRANT … ON ALL TABLES). Einstellungen, die extern nicht beeinflussen darf,
  stehen in Tabelle `einstellung` (von migrate aus der .env gesetzt, intern nur lesend). In der Oberfläche
  änderbare Werte (`mail.*`, `farbe`, `sicherung.*`, `recht.*` über `App\Rechtliches`) stehen in `konfiguration` (`App\Konfiguration`), Logo und
  Web-Symbol in `bild` (`App\Logo`, Art `logo`/`symbol`).
  SMTP-Passwort mit `sodium_crypto_secretbox`, Schlüssel aus `APP_KEY` (intern und worker, nicht extern).
- **Benutzerrollen** (`mitglied.rolle`): `mitglied` < `einstellungen` < `admin` (`Auth::ROLLEN`, `Auth::darf()`,
  dritter Parameter der Route = Mindestrolle). Mindestens ein aktiver Administrator bleibt. Mailserver nur `admin`
  (über ihn laufen die Reset-Links); gespeichertes SMTP-Passwort nur behalten, wenn Host/Port/User/Sicherheit gleich.
- **Zeitliche Anonymität:** nichts, was die Uhrzeit einer Einreichung verrät – keine Zahlen zu neuen Beschwerden in
  Checkmk/`dienst_status`, `einreichung_zaehler` nur laufende Stunde, Benachrichtigung gesammelt (`BENACHRICHTIGUNG_ZEITEN`).
- „Passwort vergessen“: Mail über `mail_ausgang` (Link mit `APP_KEY` verschlüsselt) im worker, Bremse je IP in
  `anfrage`. Anmeldebremse je IP, je Konto+IP und erst spät je Konto (keine Aussperrung von außen).
- Zugriffsprotokoll intern ohne Query-String (`%U`), Protokoll ohne Anmelde-Eingaben.
- **Uploads** nur intern (`docker/php-intern.ini`, eine Datei, 2 MB), Bilder mit GD neu als PNG erzeugt; GD nur im
  Image `intern`. extern hat `file_uploads = Off`.
- **Anonymität extern:** kein CustomLog, `ErrorLogFormat` ohne `%a`, `eingang` nur als `date`, keine IP-Auswertung,
  Session nur für Token und Sicherheitsprüfung, nach Erfolg gelöscht. Keine externen Ressourcen.
- **Netze:** db-intern und db-extern sind `internal`; extern hängt nur an db-extern und extern.
- Datenbank als Bind-Mount `${DATEN_DIR:-./daten}/postgres` (kein Docker-Volume); `deploy.sh` (`daten_ordner`) legt
  den Ordner an und zieht ein altes Volume `<projekt>_db-data` einmalig um. `docker compose down -v` löscht die Daten nicht.
- Container: `read_only`, `cap_drop: ALL`, `no-new-privileges`, tmpfs `/tmp` (Apache-Laufzeit, Sessions).
- Protokoll und Checkmk enthalten nie Inhalte.
- **Sicherungen:** Dienst `sicherung` (Eigentümer-Rolle, nur Netz db-intern, kein `INHALT_SCHLUESSEL`, läuft als
  Besitzer von `BACKUP_DIR` – `SICHERUNG_UID/GID/PRAEFIX` setzt deploy.sh in die .env). Nur dort ist `proc_open`
  erlaubt (`docker/php-sicherung.ini`). Er meldet die Dateien in Tabelle `sicherung` (intern nur lesend), Zeitplan/
  Anzahl/„Jetzt sichern“ über `konfiguration` (`App\Sicherungen`). Dateinamen wie `./deploy.sh backup`
  (`<projekt>_JJJJ-MM-TT_HHMMSS_<notiz>.sql.gz[.age]`), Zurückspielen nur mit `./deploy.sh restore`. Löschen aus der
  Oberfläche gibt es bewusst nicht; mindestens 3 tägliche Sicherungen bleiben.

## Gestaltung
- Einstellungen = Übersicht mit Kacheln (`.gruppe`, `.kacheln`, `a.kachel`, `.kachel.warn`) wie die Verwaltung im
  Besucherbuch; jede Kachel eine eigene Seite mit Zurück-Link (`.zurueck`). Neue Verwaltungspunkte dort als Kachel.
- Mails (`App\Mailer::senden`): Tabellenlayout mit Inline-Styles (nur in Mails erlaubt), Logo als `cid:logo` auf einem Kopfband in der Hausfarbe; Outlook-tauglich (Schrift an jedem Element, Abstände nur an `td`, `bgcolor`, Knopf per Rahmen),
  Hausfarbe, Kennzeichen `$marke`, nie Inhalte von Beschwerden.
- Design angelehnt an das Besucherbuch: Seitenleiste `.seite` in der Akzentfarbe, mobil `.oben` + `.tabbar`,
  Bausteine `.karte`, `.btn.primaer`, `table.liste.stack`, `.tabs`, `.chip`, `.zweispaltig`, extern `.kopf`.
  Formulartexte extern wie im ursprünglichen Portal, auf Deutsch und Englisch: `t('deutsch', 'english')`, Links über
  `url('/pfad')` (hängt `?sprache=` an, wenn gewählt), Sprache aus `?sprache=`/POST, sonst Accept-Language.
  Kein Sprach-Cookie (Anonymität). Texte für `pruefung.js` als `data-text-*` am Element `#pruefung`.
- **Texte im Formular** neutral und professionell: es nutzen auch Externe (Fremdfirmen, Anwohner). Keine internen
  Stellen (kein „Betriebsrat“), keine internen Abläufe; „Nachricht“ statt „Beschwerde“. Impressum-Link und
  Datenschutzhinweise (Art. 13 DSGVO, Angaben aus Einstellungen › Rechtliche Angaben) müssen bleiben (Abmahnschutz);
  das Häkchen bestätigt „gelesen“, keine Einwilligung. Zusagen in den Hinweisen (keine IP, nur Datum) nicht brechen.
- Ein Gestaltungssystem für beide Teile: CSS-Variablen in `intern/public/assets/app.css` und
  `extern/public/assets/extern.css` (gleiche Werte – bei Änderungen beide anpassen). Intern kein JavaScript (CSP ohne script-src).
- Symbole als Inline-SVG über `icon('name')` (Liste `ICONS` in `intern/src/helpers.php` bzw. `extern/src/funktionen.php`),
  Avatare über `avatar($name)` (Farbe nur per Klasse, keine Inline-Styles – CSP `style-src 'self'`).
- Einziges Skript: `extern/public/assets/pruefung.js` (Proof of Work, `POW_BITS` in `extern/src/funktionen.php`,
  CSP extern `script-src 'self'`). Ohne JavaScript greift die Rechenfrage in `<noscript>`. Keine Captcha-Dienste von
  Dritten (Anonymität).
- Akzentfarbe (Oberfläche > `AKZENT_FARBE` > CSS-Standard) wird als `/farbe.css?v=…` ausgeliefert (geprüft auf `#rrggbb`),
  Logo als `/logo.png` (Datenbank > `inhalte/logo.png`).

## Anleitung (Hilfe)
- `docs/anleitung/index.html` + `anleitung.css` + `medien/` (CC BY 4.0), im Image `intern` unter `/var/www/hilfe`
  (`.dockerignore`: `!docs/anleitung`). `HilfeController::index` liefert sie nach der Anmeldung mit Name, Logo, Symbol,
  `farbe.css`, Zurück-Link und Werten aus der .env (`<span class="wert-…">`); Apache-Alias `/hilfe-dateien/`, CSP
  `media-src 'self'`. **Kein JavaScript** in der Anleitung (Bilder als Links, `data-l` an Tabellenzellen fest eingetragen).
- Bilder/Videos erzeugt `tests/anleitung.js` (Guard `ANLEITUNG_DEMO=1`, Beispieldaten aus `tests/demo.php`, löscht
  alle Mitglieder/Beschwerden – nur Testinstanz). Nach sichtbaren Änderungen an der Oberfläche neu erzeugen und Texte
  in `index.html` anpassen. Stimme: Piper „thorsten-high“ (huggingface.co).

## Testen
- Lokal ohne Docker: Postgres-Container (`postgres:17-alpine`, über `mirror.gcr.io` falls Docker Hub limitiert),
  `php bin/migrate.php` mit Eigentümer-Zugang, dann `php -S` mit einem kleinen Router für `intern/public` und
  `extern/public` (Rollen `_intern`/`_extern`). Die Sicherheitsprüfung löst Playwright selbst (JavaScript);
  für den Weg ohne JavaScript die Rechenfrage aus der Session-Datei lesen (`frage`).
- Playwright-Ablauf: einreichen (ungültige Prüfung, ohne JavaScript, Fallenfeld, Erfolg), Anmeldung, übernehmen, kommentieren,
  abschließen, löschen, Mitglied einladen, Link einlösen, Rechte (403), CSRF (403), Passwortwechsel, Deaktivierung.
- Rollen mit `psql` prüfen (extern: jede Tabelle „permission denied“).
- Sicherungen testen: „Jetzt sichern“ in der Oberfläche (e2e wartet bis 90 s auf die Datei), Verschlüsselung mit einem
  Schlüssel aus `docker compose exec sicherung age-keygen` und Entschlüsseln per `age -d`.
- Checkmk: `./deploy.sh checkmk` – 11 Dienste, keine `@`, keine Messwerte bei „Beschwerden“/„Einreichungen“ (auch in der CI).
  „Web“/„Formular“ prüft deploy.sh mit curl im Container (PHP hat `allow_url_fopen = Off`).
- Angriffstests: nikto (git clone), sqlmap (pip), trivy als Image `mirror.gcr.io/aquasec/trivy` (ghcr.io ist gesperrt).
  Viele Fehlanmeldungen lösen die Bremse aus – danach `DELETE FROM anmeldeversuch` in der Testdatenbank.
- `bash -n deploy.sh`, `shellcheck -S warning deploy.sh` (die Warnungen zu deutschen Anführungszeichen sind gewollt).
- `tests/e2e.js` ist der Ablauf-Test im Repository (Umgebung: `INTERN_URL`, `EXTERN_URL`, `ADMIN_EMAIL`, `ADMIN_PASSWORT`,
  `SESSION_CMD`); er läuft auch in `.github/workflows/pruefung.yml` nach `./deploy.sh --yes`. Neue Funktionen dort ergänzen.
- Ist der Debian-Paketspiegel im Netz gesperrt, lässt sich das Image nicht bauen; dann lokal ohne Docker testen (s. o.).
