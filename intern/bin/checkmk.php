<?php

declare(strict_types=1);

/**
 * Checkmk Local Check (über ./deploy.sh checkmk). Gibt nur Zustände und Zahlen aus, nie Inhalte oder Namen.
 * Aufruf im intern-Container: php bin/checkmk.php "Beschwerdeportal"
 * Jede Zeile: Status (0 OK, 1 WARN, 2 CRIT, 3 UNKNOWN), "Dienstname", Messwerte, Text.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Db;
use App\Krypto;
use App\Mailer;

$name = $argv[1] ?? 'Beschwerdeportal';
$zeile = function (int $status, string $dienst, string $werte, string $text) use ($name): void {
    // Zeilenumbrüche und Anführungszeichen würden das Format zerstören
    $text = trim((string) preg_replace('/\s+/', ' ', $text));
    echo $status . ' "' . str_replace('"', '', "$name $dienst") . '" ' . ($werte !== '' ? $werte : '-') . ' ' . $text . "\n";
};

// „Web“ (interner Bereich) und „Formular“ prüft deploy.sh mit curl im jeweiligen Container (PHP darf hier keine URLs öffnen).

// ---- Datenbank: Verbindung, Größe, Migrationen ----
try {
    Db::value('SELECT 1');
} catch (Throwable) {
    $zeile(2, 'Datenbank', '', 'keine Verbindung zur Datenbank');
    foreach (['Schluessel', 'Hintergrunddienst', 'Mailversand', 'Beschwerden', 'Einreichungen', 'Anmeldungen'] as $d) {
        $zeile(3, $d, '', 'unbekannt – keine Verbindung zur Datenbank');
    }
    exit(0);
}
$groesse = (int) Db::value('SELECT pg_database_size(current_database())');
$dateien = array_map(fn ($f) => basename($f, '.sql'), glob((string) env('MIGRATIONS_DIR', dirname(__DIR__, 2) . '/db/migrations') . '/*.sql') ?: []);
$fehlen = array_diff($dateien, array_column(Db::all('SELECT version FROM schema_migration'), 'version'));
$zeile($fehlen ? 1 : 0, 'Datenbank', "groesse=$groesse",
    sprintf('Verbindung in Ordnung, %.1f MB, %d Migrationen', $groesse / 1048576, count($dateien) - count($fehlen))
    . ($fehlen ? ', nicht eingespielt: ' . implode(', ', $fehlen) . ' – ./deploy.sh ausführen' : ''));

// ---- Schlüssel der Inhalte ----
$passt = Krypto::passtZusammen();
$zeile($passt ? 0 : 2, 'Schluessel', '', $passt ? 'privater und öffentlicher Schlüssel passen zusammen'
    : 'INHALT_SCHLUESSEL fehlt oder passt nicht zu INHALT_OEFFENTLICH – Beschwerden sind nicht lesbar');

// ---- Hintergrunddienst (Benachrichtigungen, Löschfrist) ----
$hd = Db::one("SELECT ok, meldung, extract(epoch FROM now() - zeit)::int AS alter FROM dienst_status WHERE name = 'Hintergrunddienst'");
if (!$hd) {
    $zeile(2, 'Hintergrunddienst', '', 'hat noch nie gemeldet');
} else {
    $s = $hd['alter'] > 600 ? 2 : ($hd['ok'] ? 0 : 1);
    $zeile($s, 'Hintergrunddienst', 'alter=' . $hd['alter'] . ';300;600',
        $s === 2 ? 'letzte Meldung vor ' . intdiv((int) $hd['alter'], 60) . ' min – keine Benachrichtigungen' : (string) $hd['meldung']);
}

// ---- Mailversand ----
$mail = Db::one("SELECT ok, meldung FROM dienst_status WHERE name = 'Mailversand'");
if (!Mailer::aktiv()) {
    $zeile(1, 'Mailversand', '', 'kein Mailserver eingerichtet (Einstellungen › E-Mail oder MAIL_HOST) – keine Benachrichtigungen');
} else {
    $zeile($mail && !$mail['ok'] ? 2 : 0, 'Mailversand', '', (string) ($mail['meldung'] ?? 'noch nichts versendet'));
}

// ---- Beschwerden und Einreichungen ----
// Bewusst ohne Anzahl offener/neuer Beschwerden und ohne Einreichungen je Stunde: Checkmk speichert Messwerte
// alle 5 Minuten. Daraus ließe sich ablesen, wann eine Beschwerde einging – und zusammen mit Proxy-Protokollen
// der Firma unter Umständen, wer sie abgeschickt hat.
$tage = env_int('CHECKMK_UNGELESEN_TAGE', 7);
$liegen = (int) Db::value("SELECT count(*) FROM beschwerde WHERE status = 'offen' AND eingang < current_date - CAST(? AS integer)
                           AND NOT EXISTS (SELECT 1 FROM beschwerde_gelesen g WHERE g.beschwerde_id = beschwerde.id)", [$tage]);
$zeile($liegen > 0 ? 1 : 0, 'Beschwerden', '', $liegen > 0
    ? "$liegen offene Beschwerde(n) seit mehr als $tage Tagen von niemandem gelesen"
    : "keine Beschwerde länger als $tage Tage ungelesen");

$limit = (int) (Db::value("SELECT wert FROM einstellung WHERE name = 'einreichung_limit_stunde'") ?? 30);
$voll = $limit > 0 && (int) (Db::value("SELECT anzahl FROM einreichung_zaehler WHERE stunde = date_trunc('hour', now())") ?? 0) >= $limit;
$zeile($voll ? 1 : 0, 'Einreichungen', '', $voll
    ? "Obergrenze von $limit Einreichungen je Stunde erreicht – weitere werden bis zur nächsten Stunde abgewiesen (Spam-Welle?)"
    : ($limit > 0 ? "Formular nimmt Beschwerden an (Obergrenze $limit je Stunde)" : 'Formular nimmt Beschwerden an (ohne Obergrenze)'));

// ---- Anmeldungen: Fehlversuche (Durchprobieren von Passwörtern?) ----
$a = Db::one("SELECT count(*) FILTER (WHERE NOT erfolg) AS fehl, count(DISTINCT ip) FILTER (WHERE NOT erfolg) AS ips
              FROM anmeldeversuch WHERE zeit > now() - interval '1 hour'") ?? [];
$fehl = (int) ($a['fehl'] ?? 0);
$zeile($fehl >= 100 ? 2 : ($fehl >= 30 ? 1 : 0), 'Anmeldungen', "fehlversuche=$fehl;30;100",
    "$fehl fehlgeschlagene Anmeldungen in der letzten Stunde" . ($fehl ? ' von ' . (int) ($a['ips'] ?? 0) . ' Adresse(n)' : ''));
