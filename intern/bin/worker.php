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

/**
 * Darf jetzt benachrichtigt werden? BENACHRICHTIGUNG_ZEITEN (z. B. „08:00,12:00,16:00“) sammelt neue Beschwerden
 * und meldet sie nur zu diesen Uhrzeiten: Sonst verrät die Uhrzeit der Mail (z. B. im Protokoll des Mailservers),
 * wann jemand eine Beschwerde abgeschickt hat. „sofort“ meldet wie früher innerhalb einer Minute.
 */
function benachrichtigungFaellig(): bool
{
    $zeiten = strtolower(trim((string) env('BENACHRICHTIGUNG_ZEITEN', '08:00,12:00,16:00')));
    if ($zeiten === 'sofort') {
        return true;
    }
    $termine = [];
    foreach (explode(',', $zeiten) as $z) {
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim($z), $m)) {
            $termine[] = (int) $m[1] * 60 + (int) $m[2];
        }
    }
    if (!$termine) {
        return true;
    }
    // Letzter Termin vor jetzt (heute oder gestern) – fällig, wenn seitdem noch nicht gemeldet wurde
    $jetzt = (int) date('G') * 60 + (int) date('i');
    $vorher = array_filter($termine, fn ($t) => $t <= $jetzt);
    $termin = $vorher ? strtotime('today') + max($vorher) * 60 : strtotime('yesterday') + max($termine) * 60;
    $zuletzt = Db::value("SELECT extract(epoch FROM zeit)::bigint FROM dienst_status WHERE name = 'Benachrichtigung'");
    return $zuletzt === null || (int) $zuletzt < $termin;
}

/** Mails aus der Warteschlange („Passwort vergessen“). */
function ausgang(): void
{
    foreach (Db::all("SELECT a.id, a.daten, a.erstellt < now() - interval '1 hour' AS alt, m.id AS mitglied_id, m.email, m.vorname
                      FROM mail_ausgang a JOIN mitglied m ON m.id = a.mitglied_id ORDER BY a.id LIMIT 50") as $a) {
        $gesendet = false;
        try {
            $gesendet = \App\Controller\PasswortController::resetMail(
                ['id' => $a['mitglied_id'], 'email' => $a['email'], 'vorname' => $a['vorname']],
                \App\Konfiguration::entschluesseln((string) $a['daten']));
        } catch (Throwable $e) {
            error_log('Warteschlange: ' . $e->getMessage());
        }
        if ($gesendet || $a['alt']) {  // nach einer Stunde ohne Erfolg verwerfen (der Link ist dann ohnehin bald abgelaufen)
            Db::exec('DELETE FROM mail_ausgang WHERE id = ?', [$a['id']]);
        }
    }
}

function benachrichtigen(): void
{
    if (!benachrichtigungFaellig()) {
        return;
    }
    $ids = array_map('intval', array_column(Db::all('SELECT id FROM beschwerde WHERE NOT benachrichtigt ORDER BY id LIMIT 500'), 'id'));
    if (!$ids) {
        status('Benachrichtigung', true, 'nichts zu melden');
        return;
    }
    $liste = '{' . implode(',', $ids) . '}';
    if (!Mailer::aktiv()) {
        Db::exec('UPDATE beschwerde SET benachrichtigt = true WHERE id = ANY(CAST(? AS bigint[]))', [$liste]);
        status('Benachrichtigung', true, 'ohne Mailserver');
        status('Mailversand', true, 'kein Mailserver eingerichtet – neue Beschwerden nicht per Mail gemeldet');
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
                . "\n\nMelden Sie sich an, um sie zu lesen und zu bearbeiten. Den Inhalt sehen Sie nur im internen Bereich.",
                'Beschwerden ansehen', app_url('/'), $n === 1 ? 'Neue Beschwerde' : 'Neue Beschwerden');
        } catch (Throwable $e) {
            $fehler[] = $e->getMessage();
            error_log('Benachrichtigung an Mitglied ' . $m['id'] . ' nicht zugestellt: ' . $e->getMessage());
        }
    }
    if ($empfaenger && count($fehler) === count($empfaenger)) {
        // Niemand erreicht: beim nächsten Durchlauf erneut versuchen
        // ohne E-Mail-Adressen (PHPMailer nennt sie in manchen Fehlermeldungen) – Checkmk liest diesen Text
        status('Mailversand', false, 'Versand fehlgeschlagen: ' . mb_substr((string) preg_replace('/\S+@\S+/', '…', $fehler[0]), 0, 300));
        return;  // Termin bleibt fällig: beim nächsten Durchlauf erneut versuchen
    }
    Db::exec('UPDATE beschwerde SET benachrichtigt = true WHERE id = ANY(CAST(? AS bigint[]))', [$liste]);
    status('Benachrichtigung', true, 'gemeldet');
    // Ohne Anzahl und Uhrzeit der Beschwerden (Checkmk liest diesen Text)
    status('Mailversand', !$fehler, $fehler
        ? 'teilweise fehlgeschlagen (' . count($fehler) . ' von ' . count($empfaenger) . ' Empfängern)'
        : 'Benachrichtigungen werden zugestellt');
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
    Db::exec("DELETE FROM einreichung_zaehler WHERE stunde < date_trunc('hour', now())");
    Db::exec("DELETE FROM anfrage WHERE zeit < now() - interval '1 day'");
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
        ausgang();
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
    sleep(15);
}
