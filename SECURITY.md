# Sicherheit

## Schwachstellen melden

Bitte Sicherheitslücken **nicht** als öffentliches Issue melden, sondern vertraulich über
„Security → Report a vulnerability“ in diesem Repository.

## Grundsätze

- Das Repository ist öffentlich: keine internen Hostnamen, IP-Adressen, Zugangsdaten, Schlüssel,
  Logos oder Personendaten einchecken. Eigene Inhalte gehören nach `inhalte/`, Zugangsdaten in die `.env`.
- Der externe Teil darf nie mehr können als einreichen: kein privater Schlüssel, keine Leserechte in der
  Datenbank (nur die Funktionen zum Einreichen und für Logo/Farbe), keine Verbindung zum internen Teil, kein Zugriffsprotokoll.
- Inhalte von Beschwerden verlassen den internen Bereich nicht: nicht in Mails, Logs, Protokoll, Checkmk.
- Der `INHALT_SCHLUESSEL` wird nie neu erzeugt; ohne ihn sind alle Beschwerden verloren.

## Updates

`./deploy.sh` baut die Images mit `--pull` und spielt dabei die Sicherheits-Updates der Basis-Images
(Debian, PHP, PostgreSQL) ein. Regelmäßig ausführen.
