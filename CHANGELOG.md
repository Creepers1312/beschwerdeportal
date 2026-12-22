# Changelog

Alle nennenswerten Änderungen am Beschwerdeportal. Format nach [Keep a Changelog](https://keepachangelog.com/de/1.1.0/),
Versionen nach [Semantic Versioning](https://semver.org/lang/de/).

## [Unveröffentlicht]

### Neu
- **Rechtliche Angaben** (Einstellungen, ab Rolle „Einstellungen“): Betreiber, Anschrift, Datenschutz-Kontakt,
  Datenschutzbeauftragte(r), bearbeitende Stelle und Link zum Impressum. Das Formular zeigt das Impressum unten auf jeder
  Seite; die Datenschutzhinweise übernehmen die Angaben. Solange Impressum oder Verantwortlicher fehlen, ist die Kachel
  orange. Alternativ eigenes Impressum als `inhalte/impressum.html`.

### Geändert
- **Handy-Ansicht lebendiger** (nur CSS, kein JavaScript): Beschwerden als antippbare Karten mit Pfeil, Filter in einer
  wischbaren Zeile, Reiter als Umschalter, durchscheinende Navigation unten mit hervorgehobenem Punkt, Kacheln mit Pfeil,
  sanftes Einblenden und Drück-Effekt. Im Formular schwebt die Karte über dem Kopfband, „Nachricht senden“ bleibt beim
  Schreiben unten erreichbar. Wer „Bewegung reduzieren“ eingestellt hat, sieht keine Animationen.
- **Texte im Formular überarbeitet:** professioneller und ohne interne Angaben, weil auch Externe (Fremdfirmen,
  Anwohner) das Formular nutzen. Es nennt den Betriebsrat nicht mehr, spricht von „Nachricht“ statt „Beschwerde“ und
  weist auf sparsame Angaben zu Dritten hin.
- **Datenschutzhinweise nach Art. 13 DSGVO neu:** Verantwortlicher, Zweck und Rechtsgrundlage, Empfänger,
  Speicherdauer (aus `AUFBEWAHRUNG_MONATE`), Cookie nach § 25 TDDDG, Betroffenenrechte und Beschwerderecht.
  Das Häkchen bestätigt jetzt „Datenschutzhinweise gelesen“ statt einer (unwirksamen) Einwilligung in die
  Datenschutzerklärung. **Nach dem Update unter Einstellungen › Rechtliche Angaben die Angaben eintragen.**
- **Anleitung mit Videos** unter „Hilfe“: bebilderte Anwenderanleitung für alle Rollen (Anmelden, Bearbeiten, Suchen,
  Löschen, Formular und Anonymität, Benachrichtigung, Einstellungen, Mein Konto, Handy, häufige Fragen) mit fünf kurzen
  Videos mit Sprecher und Untertiteln. Sie übernimmt Name, Logo, Farbe und die eingestellten Fristen des Portals.
  Eine eigene `inhalte/anleitung.pdf` wird zusätzlich verlinkt.
- **Einstellungen als Übersicht mit Kacheln**, gruppiert nach „Konten und Zugriff“ und „System“, jede Kachel mit dem
  aktuellen Stand (z. B. „2 aktiv“, „Letzte: 21.12. 02:30 · 12 vorhanden“). Mitglieder und Protokoll sind jetzt
  Kacheln der Einstellungen statt eigener Menüpunkte; E-Mail-Versand, Erscheinungsbild und Datenschutz haben eigene Seiten.
- **Sicherungen in der Oberfläche:** neuer Dienst `sicherung` sichert täglich zur eingestellten Uhrzeit, löscht alte
  tägliche Sicherungen und legt auf Knopfdruck („Jetzt sichern“) eine an. Uhrzeit und Anzahl unter
  Einstellungen › Sicherungen (nur Administratoren), dazu die Liste aller Sicherungen. Verschlüsselt wie bisher mit
  `BACKUP_SCHLUESSEL`. Der cron-Eintrag `./deploy.sh backup taeglich` ist nicht mehr nötig.
- **Web-Symbol (Favicon)** lässt sich unter Einstellungen › Erscheinungsbild hochladen (oder `inhalte/symbol.png`)
  und gilt für den internen Bereich und das Formular.
- **Schönere Mails:** mit Logo, Hausfarbe, Kennzeichen („Neue Beschwerde“, „Einladung“ …), großem Knopf und dem
  Hinweis, dass Mails nie Inhalte von Beschwerden enthalten.

### Behoben
- **Mails in Outlook 2016** (und anderen Outlook-Versionen für Windows): Schrift, Knopf und Kennzeichen erscheinen jetzt
  wie gedacht statt in Times und ohne Abstände. Das Logo steht auf einem Band in der Hausfarbe – eine helle oder weiße
  Fassung war auf dem hellgrauen Hintergrund bisher kaum zu sehen.
- Nach einem Update zeigte der Browser manchmal noch das alte Aussehen (z. B. Einstellungen ohne Kacheln), bis man
  die Seite hart neu lud. Die Stylesheets tragen jetzt ihren Änderungszeitpunkt in der Adresse.
- Unter Windows erschienen neben den Reitern („Offen“/„Abgeschlossen“) kleine Pfeile zum Blättern.
- Der Hinweis zu den Rollen bei den Mitgliedern nannte noch E-Mail-Versand für die Rolle „Einstellungen“
  (ist seit der Sicherheitsprüfung Administratoren vorbehalten).

### Sicherheit (Ergebnis der Sicherheitsprüfung)
- **Mailserver nur noch für Administratoren.** Bisher konnte die Rolle „Einstellungen“ den Mailserver umlenken und
  so über „Passwort vergessen“ fremde Konten übernehmen oder das gespeicherte SMTP-Passwort abgreifen. Zusätzlich wird
  ein gespeichertes Passwort nie mehr an einen geänderten Server geschickt – es muss dann neu eingegeben werden.
- **Anonymität:** Benachrichtigungen über neue Beschwerden gehen gesammelt zu festen Uhrzeiten raus
  (`BENACHRICHTIGUNG_ZEITEN`, Vorgabe `08:00,12:00,16:00`; `sofort` = wie bisher). Checkmk gibt keine Zahlen zu neuen
  Beschwerden und Einreichungen mehr aus, der Zähler der Flutbremse behält nur die laufende Stunde. So lässt sich die
  Uhrzeit einer Beschwerde weder aus Mailserver- noch aus Checkmk-Protokollen ablesen.
- **Anmeldebremse:** Fehlversuche von fremden Adressen können ein Konto nicht mehr dauerhaft sperren.
- **„Passwort vergessen“** antwortet immer gleich schnell (Versand über den Hintergrunddienst, Link verschlüsselt
  zwischengespeichert) und ist je Adresse auf 10 Anfragen pro Stunde begrenzt – vorhandene Konten lassen sich nicht
  mehr erraten.
- Links zum Passwort setzen stehen nicht mehr im Zugriffsprotokoll; fehlgeschlagene Anmeldungen speichern im Protokoll
  nicht mehr die Eingabe (dort stand manchmal versehentlich ein Passwort).
- Sicherheitsprüfung des Formulars: Mindestzeit gilt für jedes neu geöffnete Formular, Rechenaufgabe etwas schwerer.
- HSTS-Kopfzeile, wenn die Adresse mit https beginnt. `./deploy.sh checkmk installieren` prüft, dass Projektordner
  und `deploy.sh` nur root gehören (der Check läuft als root).

### Behoben
- Logo-Upload zwischen 512 KB und 2 MB scheiterte am Webserver.
- Das Formular antwortete auf `HEAD`-Anfragen (z. B. von Überwachungen) mit „nicht gefunden“.
- `./deploy.sh checkmk` brach ab, solange es noch keinen Sicherungsordner gab.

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
- **Checkmk** wie im Besucherbuch: neue Dienste „Web“ und „Formular“ (Seiten antworten, Antwortzeit),
  „Datenbank“ mit Größe und Migrationen, „Einreichungen“ (Warnung, wenn die Obergrenze je Stunde erreicht ist –
  Spam-Welle), „Anmeldungen“ mit kritischer Schwelle. Fehlertexte enthalten keine E-Mail-Adressen.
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
