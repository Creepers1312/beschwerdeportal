# Changelog

Alle nennenswerten Änderungen am Beschwerdeportal. Format nach [Keep a Changelog](https://keepachangelog.com/de/1.1.0/),
Versionen nach [Semantic Versioning](https://semver.org/lang/de/).

## [Unveröffentlicht]

### Geändert
- Design angelehnt an das Besucherbuch: Seitenleiste in der Hausfarbe, schlichte weiße Karten auf hellgrauem Grund,
  Schrift Calibri, auf dem Handy mit Kopfzeile und Leiste unten. Formular und interner Bereich sehen gleich aus.
- Texte im Formular wieder wie im ursprünglichen Portal: Info-Kasten, „Betreff“, „Beschwerde“, „Absenden“,
  Einwilligung zur Datenschutzerklärung, Erklärung „Was bedeutet anonym?“.
- Bestehende Administratoren erhalten beim Update automatisch die Rolle „Administrator“, alle anderen „Mitglied“.
- Übersicht der Beschwerden als übersichtliche Liste mit Filtern (Ungelesen, Mir zugewiesen, Ohne Zuständigkeit)
  und Suche nach Betreff oder Nummer.
- Einzelansicht mit Bearbeitungsleiste, Kommentaren als Verlauf und „Gelesen von“ mit Namen.
- Formular in drei klaren Schritten, Hinweis zur Anonymität direkt am Text.

- Sicherheitsprüfung ohne Bilderrätsel: Der Browser löst unbemerkt eine Rechenaufgabe (Proof of Work), während man
  schreibt – auf dem eigenen Server, ohne Dienste von Dritten. Ohne JavaScript erscheint eine kurze Rechenfrage.
  Das Formular-Image braucht dafür keine Bildbibliothek mehr.

- Die Datenbank liegt jetzt im Projektordner (`daten/postgres`, einstellbar mit `DATEN_DIR`) statt in einem
  Docker-Volume. Bestehende Installationen zieht `./deploy.sh` beim nächsten Update automatisch um.

### Neu
- Formular auf **Deutsch und Englisch** mit Umschalter oben rechts. Ohne Auswahl gilt die Sprache des Browsers;
  die Wahl bleibt über alle Seiten erhalten, ohne zusätzliches Cookie. Eigene englische Datenschutzerklärung
  optional als `inhalte/datenschutz.en.html` (sonst gilt die deutsche bzw. der mitgelieferte englische Text).
- Drei Rollen im internen Bereich: **Mitglied** (Beschwerden bearbeiten), **Einstellungen** (zusätzlich
  E-Mail, Logo und Farbe) und **Administrator** (zusätzlich Mitglieder und Protokoll).
- Seite **Einstellungen**: Mailserver mit Testmail, Logo hochladen (PNG, JPG oder WebP, wird verkleinert und neu
  gespeichert) und Hausfarbe – ohne die `.env` anzufassen. Werte aus der Oberfläche haben Vorrang vor der `.env`;
  „Werte aus der .env verwenden“ stellt zurück. Das SMTP-Passwort wird verschlüsselt gespeichert, dafür ergänzt
  `./deploy.sh` beim nächsten Update den Wert `APP_KEY` in der `.env`. Logo und Einstellungen sind in den
  Sicherungen enthalten.
- `AKZENT_FARBE` in der `.env`: Hausfarbe für die Oberfläche.
- Lizenz (AGPL-3.0-or-later), Anleitung für Mitwirkende (`CONTRIBUTING.md`) und Browser-Test des ganzen Ablaufs
  (`tests/e2e.js`), einstellbar auf jede Testinstanz.
- Automatische Prüfung bei jedem Pull Request: Syntax, `shellcheck`, Installation mit `./deploy.sh`, Browser-Test
  und Test der Datenbankrollen.
- Beispiele in Doku und `.env.example` durchgehend mit `example.com`; README ohne Bezug auf eine bestimmte Firma.

### Behoben
- `./deploy.sh` brach beim Aufräumen ab, wenn noch keine täglichen oder verschlüsselten Sicherungen vorhanden waren.

## [1.0.0] – 2026-12-21

Neuaufbau des alten Beschwerdeportals (zwei Apache-VirtualHosts) als Docker-Umgebung.

### Neu
- Getrennte Container für das öffentliche Formular (`extern`) und den Bereich des Betriebsrats (`intern`),
  dazu Hintergrunddienst (`worker`), Datenbank und Einrichtungsdienst (`migrate`).
- Betreff, Beschwerde und Kommentare werden verschlüsselt gespeichert; lesen kann sie nur der interne Bereich.
- Eigene Datenbankrollen: das Formular darf nur einreichen, nichts lesen.
- Formular zweisprachig (Deutsch/Englisch), neues Sicherheitsbild, eingegebener Text bleibt bei Fehlern erhalten.
- Kein Zugriffsprotokoll, keine IP-Adressen, nur Eingangsdatum ohne Uhrzeit.
- „Neu“-Markierung je Mitglied, „gelesen von“, Zuständigkeit übernehmen, mehrere Kommentare mit Name und Zeit.
- Mitglieder per Einladungslink anlegen (Passwort legt jedes Mitglied selbst fest), deaktivieren, Rechte.
- Protokoll und Zustandsübersicht für Administratoren.
- Mail an die Mitglieder bei neuen Beschwerden (ohne Inhalt).
- Automatisches Löschen abgeschlossener Beschwerden nach `AUFBEWAHRUNG_MONATE`.
- `deploy.sh`: Installation, Update mit Sicherung, Konfiguration, Admin, Mail-Test, Sicherung/Wiederherstellung
  (optional mit age verschlüsselt), Checkmk, Übernahme aus dem alten Portal.

### Geändert (gegenüber dem alten Portal)
- „Passwort vergessen“ nutzt zufällige Einmal-Links statt des Passwort-Hashes in der Adresse.
- „Endgültig löschen“ löscht wirklich (früher nur ausgeblendet).
- Anmeldebremse, CSRF-Schutz, automatische Abmeldung, strenge Sicherheits-Header.

[Unveröffentlicht]: https://github.com/Creepers1312/beschwerdeportal/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/Creepers1312/beschwerdeportal/releases/tag/v1.0.0
