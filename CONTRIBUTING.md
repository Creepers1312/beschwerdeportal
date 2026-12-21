# Mitmachen

Danke für das Interesse! Fehlerberichte, Verbesserungsvorschläge und Pull Requests sind willkommen.

## Fehler und Wünsche

- Erst in den vorhandenen Issues suchen.
- Schritte zum Nachstellen, erwartetes und tatsächliches Verhalten, Browser und Version angeben.
- **Keine echten Beschwerden, Namen oder Personendaten** in Issues, Screenshots oder Logs.
  Sicherheitslücken vertraulich nach [SECURITY.md](SECURITY.md) melden.

## Testinstanz

Auf einem Rechner mit Docker:

```bash
./deploy.sh --yes --no-pull
```

Das legt die `.env` mit Zufallspasswörtern und Schlüsseln an und startet alles: interner Bereich auf
<http://localhost:8080>, Formular auf <http://localhost:8081>. Ohne Mailserver (`MAIL_HOST` leer) zeigt die
Oberfläche Einladungslinks direkt an. Ein Testkonto:

```bash
docker compose exec -T intern php bin/create-admin.php admin@example.test Test-Passwort-123 Test Admin
```

Nach Änderungen am Code neu bauen:

```bash
./deploy.sh --yes --no-pull
```

## Konventionen

- PHP 8.3 ohne Framework, keine neuen Abhängigkeiten ohne guten Grund (im Browser gar keine, keine Dienste von Dritten).
- Bezeichner, Texte und Kommentare auf Deutsch, Oberfläche in der Sie-Form; das Formular zusätzlich auf Englisch.
- Datenbank nur mit Platzhaltern, Ausgaben in Templates immer mit `e()`.
- Keine Inline-Skripte oder -Styles (Content-Security-Policy). Intern gibt es kein JavaScript; extern nur
  `extern/public/assets/pruefung.js`. Farben und Abstände über die CSS-Variablen, die in `app.css` und
  `extern.css` gleich sind; das Design lehnt sich an das Besucherbuch an (Seitenleiste, Karten, Calibri).
- **Sicherheitsmodell nicht aufweichen** (siehe [SECURITY.md](SECURITY.md)): Inhalte nur verschlüsselt speichern, das
  Formular darf nur einreichen (und Logo/Farbe lesen), nirgends IP-Adressen oder Inhalte protokollieren.
- Schemaänderungen als neue Datei in `db/migrations/` (fortlaufende Nummer). Bestehende Migrationen nicht ändern:
  Installationen spielen jede Datei nur einmal ein. Vorhandene Daten dürfen nicht verloren gehen.
- Beispiele und Testdaten nur erfunden: `example.com`, `example.test`, keine echten Firmen, Personen oder Adressen.

## Vor dem Pull Request

Gegen eine **Testinstanz** (der Test legt Beschwerden und ein Testmitglied an):

```bash
npm install --no-save playwright && npx playwright install chromium
```

```bash
ADMIN_EMAIL=admin@example.test ADMIN_PASSWORT=Test-Passwort-123 node tests/e2e.js
```

```bash
bash -n deploy.sh && shellcheck -S warning -e SC1111 deploy.sh
```

Dieselben Prüfungen laufen bei jedem Pull Request automatisch auf GitHub (`.github/workflows/pruefung.yml`).
Für neue Funktionen den Test ergänzen, die README anpassen und einen Eintrag unter „Unveröffentlicht“ in
[CHANGELOG.md](CHANGELOG.md) schreiben.

Mit dem Einreichen eines Beitrags stimmt ihr zu, dass er unter der Lizenz des Projekts steht
(AGPL-3.0-or-later, siehe README, Abschnitt „Lizenz“).
