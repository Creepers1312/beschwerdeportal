<?php

declare(strict_types=1);

/**
 * Checkmk Local Check (über ./deploy.sh checkmk). Gibt nur Zustände und Zahlen aus, keine Inhalte.
 * Aufruf im intern-Container: php bin/checkmk.php "Beschwerdeportal"
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Db;
use App\Krypto;
use App\Mailer;

$name = $argv[1] ?? 'Beschwerdeportal';
$zeile = fn (int $s, string $dienst, string $werte, string $text) => print("$s \"$name $dienst\" $werte $text\n");

try {
    Db::value('SELECT 1');
    $zeile(0, 'Datenbank', '-', 'erreichbar');
} catch (Throwable $e) {
    $zeile(2, 'Datenbank', '-', 'nicht erreichbar: ' . $e->getMessage());
    exit(0);
}

$zeile(Krypto::passtZusammen() ? 0 : 2, 'Schluessel', '-', Krypto::passtZusammen() ? 'privater und öffentlicher Schlüssel passen zusammen' : 'INHALT_SCHLUESSEL fehlt oder passt nicht zu INHALT_OEFFENTLICH');

$hd = Db::one("SELECT ok, meldung, extract(epoch FROM now() - zeit)::int AS alter FROM dienst_status WHERE name = 'Hintergrunddienst'");
if (!$hd) {
    $zeile(2, 'Hintergrunddienst', '-', 'hat noch nie gemeldet');
} else {
    $s = $hd['alter'] > 600 ? 2 : ($hd['ok'] ? 0 : 1);
    $zeile($s, 'Hintergrunddienst', 'alter=' . $hd['alter'], $s === 2 ? 'letzte Meldung vor ' . intdiv($hd['alter'], 60) . ' min' : (string) $hd['meldung']);
}

$mail = Db::one("SELECT ok, meldung FROM dienst_status WHERE name = 'Mailversand'");
if (!Mailer::aktiv()) {
    $zeile(1, 'Mailversand', '-', 'kein Mailserver eingerichtet (MAIL_HOST)');
} else {
    $zeile($mail && !$mail['ok'] ? 2 : 0, 'Mailversand', '-', $mail['meldung'] ?? 'noch nichts versendet');
}

$tage = env_int('CHECKMK_UNGELESEN_TAGE', 7);
$z = Db::one("SELECT count(*) FILTER (WHERE status = 'offen') AS offen,
                     count(*) FILTER (WHERE status = 'offen' AND eingang < current_date - CAST(? AS integer)
                                      AND NOT EXISTS (SELECT 1 FROM beschwerde_gelesen g WHERE g.beschwerde_id = beschwerde.id)) AS liegen
              FROM beschwerde", [$tage]);
$zeile((int) $z['liegen'] > 0 ? 1 : 0, 'Beschwerden', 'offen=' . (int) $z['offen'] . ' ungelesen_alt=' . (int) $z['liegen'],
    (int) $z['offen'] . ' offen' . ((int) $z['liegen'] > 0 ? ", {$z['liegen']} seit mehr als $tage Tagen von niemandem gelesen" : ''));

$fehl = (int) Db::value("SELECT count(*) FROM anmeldeversuch WHERE NOT erfolg AND zeit > now() - interval '1 hour'");
$zeile($fehl >= 50 ? 1 : 0, 'Anmeldungen', 'fehlversuche=' . $fehl, "$fehl fehlgeschlagene Anmeldungen in der letzten Stunde");
