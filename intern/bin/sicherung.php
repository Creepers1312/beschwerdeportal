<?php

declare(strict_types=1);

/**
 * Sicherungsdienst (eigener Container „sicherung“): legt Sicherungen der Datenbank im Sicherungsordner an –
 * täglich zur eingestellten Uhrzeit und auf Anforderung aus der Oberfläche („Jetzt sichern“) –, löscht alte
 * tägliche Sicherungen und meldet die vorhandenen Dateien in die Tabelle sicherung (für die Oberfläche).
 *
 * Läuft mit der Eigentümer-Rolle (wie migrate), nur im Netz db-intern (kein Zugang nach außen), ohne privaten
 * Schlüssel der Beschwerden. Mit BACKUP_SCHLUESSEL werden die Dateien mit age verschlüsselt. Dateinamen wie bei
 * ./deploy.sh backup, damit ./deploy.sh restore und Checkmk sie finden.
 *
 * php bin/sicherung.php            Dauerbetrieb
 * php bin/sicherung.php --pruefen  Healthcheck
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Db;
use App\Konfiguration;
use App\Sicherungen;

date_default_timezone_set(env('TZ', 'Europe/Berlin'));
umask(077);

const ORDNER = '/sicherungen';
$praefix = preg_replace('/[^A-Za-z0-9._-]/', '', (string) env('SICHERUNG_PRAEFIX', 'beschwerdeportal')) ?: 'beschwerdeportal';

function status(bool $ok, string $meldung): void
{
    Db::exec("INSERT INTO dienst_status (name, zeit, ok, meldung) VALUES ('Sicherung', now(), ?, ?)
              ON CONFLICT (name) DO UPDATE SET zeit = now(), ok = EXCLUDED.ok, meldung = EXCLUDED.meldung", [$ok, $meldung]);
}

/** @return list<string> Sicherungsdateien dieser Instanz, neueste zuerst (optional nur eine Art) */
function dateien(string $praefix, string $notiz = ''): array
{
    $muster = ORDNER . "/{$praefix}_[0-9][0-9][0-9][0-9]-*" . ($notiz !== '' ? "_$notiz" : '') . '.sql.gz{,.age}';
    $liste = glob($muster, GLOB_BRACE) ?: [];
    usort($liste, fn ($a, $b) => filemtime($b) <=> filemtime($a));
    return $liste;
}

/** Legt eine Sicherung an und gibt den Dateinamen zurück; wirft bei Fehlern. */
function anlegen(string $praefix, string $notiz): string
{
    $schluessel = Sicherungen::schluessel();
    $name = sprintf('%s_%s_%s.sql.gz', $praefix, date('Y-m-d_His'), $notiz) . ($schluessel ? '.age' : '');
    $teil = ORDNER . "/.$name.teil";
    // awk schlägt fehl, wenn der Dump nicht vollständig ist (Prüfung vor dem Verschlüsseln) – wie in deploy.sh
    $befehl = 'pg_dump --clean --if-exists --no-owner'
        . " | awk '{ print } /PostgreSQL database dump complete/ { ok = 1 } END { exit ok ? 0 : 3 }'"
        . ' | gzip'
        . ($schluessel ? ' | age ' . implode(' ', array_map(fn ($k) => '-r ' . escapeshellarg($k), $schluessel)) : '')
        . ' > ' . escapeshellarg($teil);
    $umgebung = [
        'PATH' => '/usr/local/bin:/usr/bin:/bin',
        'PGHOST' => (string) env('DB_HOST', 'db'),
        'PGPORT' => (string) env('DB_PORT', '5432'),
        'PGUSER' => (string) env('DB_USER', ''),
        'PGDATABASE' => (string) env('DB_NAME', 'beschwerdeportal'),
        'PGPASSWORD' => (string) env('DB_PASSWORD', ''),
        'TZ' => (string) env('TZ', 'Europe/Berlin'),
    ];
    $p = proc_open(['bash', '-o', 'pipefail', '-c', $befehl], [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['pipe', 'w']], $rohre, ORDNER, $umgebung);
    if (!is_resource($p)) {
        throw new RuntimeException('pg_dump ließ sich nicht starten');
    }
    $fehler = trim((string) stream_get_contents($rohre[2]));
    fclose($rohre[2]);
    $code = proc_close($p);
    clearstatcache();
    if ($code !== 0 || !is_file($teil) || filesize($teil) === 0) {
        @unlink($teil);
        throw new RuntimeException('Sicherung fehlgeschlagen' . ($fehler !== '' ? ': ' . mb_substr($fehler, 0, 200) : " (Code $code)"));
    }
    chmod($teil, 0600);
    rename($teil, ORDNER . '/' . $name);
    return $name;
}

/** Ältere tägliche und über die Oberfläche angelegte Sicherungen löschen (die vor Updates rotiert deploy.sh). */
function aufraeumen(string $praefix): void
{
    foreach (['taeglich', 'Oberflaeche'] as $notiz) {
        foreach (array_slice(dateien($praefix, $notiz), Sicherungen::aufheben()) as $alt) {
            @unlink($alt);
        }
    }
}

/** Liste der Dateien in die Datenbank (nur bei Änderungen). */
function einlesen(string $praefix, string &$stand): int
{
    clearstatcache();
    $liste = [];
    foreach (dateien($praefix) as $f) {
        $liste[] = [basename($f), (int) filemtime($f), (int) filesize($f), str_ends_with($f, '.age')];
    }
    $neu = md5(serialize($liste));
    if ($neu !== $stand) {
        Db::transaction(function () use ($liste): void {
            Db::exec('DELETE FROM sicherung');
            foreach ($liste as [$name, $zeit, $groesse, $age]) {
                Db::exec('INSERT INTO sicherung (datei, erstellt, groesse, verschluesselt) VALUES (?, to_timestamp(?), ?, ?)', [$name, $zeit, $groesse, $age]);
            }
        });
        $stand = $neu;
    }
    return count($liste);
}

/** Ist die tägliche Sicherung fällig? (letzter Termin – heute oder gestern – noch ohne Sicherung) */
function faellig(string $praefix): bool
{
    $zeit = Sicherungen::zeit();
    if ($zeit === null) {
        return false;
    }
    [$h, $m] = array_map('intval', explode(':', $zeit));
    $termin = strtotime('today') + $h * 3600 + $m * 60;
    if ($termin > time()) {
        $termin -= 86400;
    }
    $neueste = dateien($praefix, 'taeglich')[0] ?? null;
    return $neueste === null || filemtime($neueste) < $termin;
}

if (($argv[1] ?? '') === '--pruefen') {
    try {
        exit(Db::value("SELECT 1 FROM dienst_status WHERE name = 'Sicherung' AND zeit > now() - interval '5 minutes'") ? 0 : 1);
    } catch (Throwable) {
        exit(1);
    }
}

$stand = '';
$naechsterVersuch = 0;   // nach einem Fehler die tägliche Sicherung erst nach 15 Minuten erneut versuchen
$meldung = 'bereit';
while (true) {
    try {
        Konfiguration::neuLaden();
        if (!is_dir(ORDNER) || !is_writable(ORDNER)) {
            throw new RuntimeException('Sicherungsordner nicht beschreibbar – auf dem Server ./deploy.sh ausführen');
        }
        if (Sicherungen::angefordert()) {
            Db::exec("DELETE FROM konfiguration WHERE name = 'sicherung.anfrage'");
            $name = anlegen($praefix, 'Oberflaeche');
            Db::exec("INSERT INTO protokoll (aktion, details) VALUES ('sicherung_angelegt', CAST(? AS jsonb))", [json_encode(['datei' => $name])]);
            aufraeumen($praefix);
        }
        if (time() >= $naechsterVersuch && faellig($praefix)) {
            anlegen($praefix, 'taeglich');
            aufraeumen($praefix);
        }
        $anzahl = einlesen($praefix, $stand);
        $zeit = Sicherungen::zeit();
        status(true, ($zeit ? "täglich um $zeit Uhr" : 'tägliche Sicherung aus') . ", $anzahl vorhanden" . (Sicherungen::verschluesselt() ? ', verschlüsselt' : ''));
    } catch (Throwable $e) {
        $naechsterVersuch = time() + 900;
        error_log('Sicherung: ' . $e->getMessage());
        try {
            status(false, mb_substr($e->getMessage(), 0, 300));
        } catch (Throwable) {
        }
    }
    sleep(10);
}
