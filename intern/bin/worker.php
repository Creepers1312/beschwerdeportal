<?php

declare(strict_types=1);

/**
 * Hintergrunddienst (eigener Container „worker“, ohne privaten Schlüssel):
 *  - meldet neue Beschwerden per Mail an die Mitglieder (ohne Inhalt, nur Anzahl und Link)
 *  - löscht abgeschlossene Beschwerden nach Ablauf der Aufbewahrungsfrist
 *  - räumt Anmeldeversuche, abgelaufene Links und alte Protokolleinträge auf
 *
 * php bin/worker.php            Dauerbetrieb (prüft jede Minute)
 * php bin/worker.php --einmal   ein Durchlauf (Tests)
 * php bin/worker.php --pruefen  Healthcheck: Exit 0, wenn der letzte Durchlauf weniger als 5 Minuten her ist
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Db;
use App\Mailer;

date_default_timezone_set(env('TZ', 'Europe/Berlin'));

function status(string $name, bool $ok, string $meldung): void
{
    Db::exec('INSERT INTO dienst_status (name, zeit, ok, meldung) VALUES (?, now(), ?, ?)
              ON CONFLICT (name) DO UPDATE SET zeit = now(), ok = EXCLUDED.ok, meldung = EXCLUDED.meldung', [$name, $ok, $meldung]);
}

function benachrichtigen(): void
{
    $ids = array_map('intval', array_column(Db::all('SELECT id FROM beschwerde WHERE NOT benachrichtigt ORDER BY id LIMIT 500'), 'id'));
    if (!$ids) {
        return;
    }
    $liste = '{' . implode(',', $ids) . '}';
    if (!Mailer::aktiv()) {
        Db::exec('UPDATE beschwerde SET benachrichtigt = true WHERE id = ANY(CAST(? AS bigint[]))', [$liste]);
        status('Mailversand', true, 'kein Mailserver eingerichtet – ' . count($ids) . ' neue Beschwerde(n) nicht gemeldet');
        return;
    }
    $empfaenger = Db::all('SELECT id, email, vorname FROM mitglied WHERE aktiv AND benachrichtigen AND passwort_hash IS NOT NULL');
    $n = count($ids);
    $fehler = [];
    foreach ($empfaenger as $m) {
        try {
            Mailer::senden($m['email'],
                $n === 1 ? 'Neue Beschwerde eingegangen' : "$n neue Beschwerden eingegangen",
                $n === 1 ? 'Neue Beschwerde eingegangen' : "$n neue Beschwerden eingegangen",
                "Hallo {$m['vorname']},\n\nim " . app_name() . ($n === 1 ? ' ist eine neue Beschwerde eingegangen.' : " sind $n neue Beschwerden eingegangen.")
                . "\nMelden Sie sich an, um sie zu lesen. Aus Datenschutzgründen steht der Inhalt nicht in dieser Mail.",
                'Beschwerden ansehen', app_url('/'));
        } catch (Throwable $e) {
            $fehler[] = $m['email'] . ': ' . $e->getMessage();
        }
    }
    if ($empfaenger && count($fehler) === count($empfaenger)) {
        // Niemand erreicht: beim nächsten Durchlauf erneut versuchen
        status('Mailversand', false, 'Versand fehlgeschlagen: ' . mb_substr($fehler[0], 0, 300));
        error_log('Benachrichtigung fehlgeschlagen: ' . implode('; ', $fehler));
        return;
    }
    Db::exec('UPDATE beschwerde SET benachrichtigt = true WHERE id = ANY(CAST(? AS bigint[]))', [$liste]);
    status('Mailversand', !$fehler, $fehler
        ? 'teilweise fehlgeschlagen (' . count($fehler) . ' von ' . count($empfaenger) . ')'
        : "$n neue Beschwerde(n) an " . count($empfaenger) . ' Mitglied(er) gemeldet');
    foreach ($fehler as $f) {
        error_log('Benachrichtigung nicht zugestellt: ' . $f);
    }
}

function aufraeumen(): void
{
    $monate = env_int('AUFBEWAHRUNG_MONATE', 24);
    if ($monate > 0) {
        $geloescht = Db::all("DELETE FROM beschwerde WHERE status = 'abgeschlossen' AND abgeschlossen_am < now() - make_interval(months => ?) RETURNING id", [$monate]);
        foreach ($geloescht as $g) {
            Db::exec("INSERT INTO protokoll (aktion, objekt, objekt_id, details) VALUES ('aufbewahrung_geloescht', 'beschwerde', ?, CAST(? AS jsonb))",
                [(int) $g['id'], json_encode(['monate' => $monate])]);
        }
    }
    Db::exec("DELETE FROM anmeldeversuch WHERE zeit < now() - interval '30 days'");
    Db::exec("DELETE FROM passwort_link WHERE gueltig_bis < now() - interval '30 days'");
    Db::exec("DELETE FROM einreichung_zaehler WHERE stunde < now() - interval '2 days'");
    Db::exec('DELETE FROM protokoll WHERE zeit < now() - make_interval(days => ?)', [max(30, env_int('PROTOKOLL_TAGE', 365))]);
}

$modus = $argv[1] ?? '';
if ($modus === '--pruefen') {
    try {
        exit(Db::value("SELECT 1 FROM dienst_status WHERE name = 'Hintergrunddienst' AND zeit > now() - interval '5 minutes'") ? 0 : 1);
    } catch (Throwable) {
        exit(1);
    }
}

$letztesAufraeumen = 0;
while (true) {
    try {
        benachrichtigen();
        if (time() - $letztesAufraeumen >= 3600) {
            aufraeumen();
            $letztesAufraeumen = time();
        }
        status('Hintergrunddienst', true, 'läuft');
    } catch (Throwable $e) {
        error_log('Hintergrunddienst: ' . $e->getMessage());
        Db::reset();
        try {
            status('Hintergrunddienst', false, mb_substr($e->getMessage(), 0, 300));
        } catch (Throwable) {
        }
    }
    if ($modus === '--einmal') {
        break;
    }
    sleep(60);
}
