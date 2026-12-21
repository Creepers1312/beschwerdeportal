<?php

declare(strict_types=1);

/**
 * Übernahme aus dem alten Beschwerdeportal (./deploy.sh import <dump>).
 *
 * Erwartet die alte Datenbank als eigene Datenbank ALT_DB auf demselben Server (legt deploy.sh an) mit den
 * Tabellen br_mitglieder, beschwerden, beschwerden_bearbeiten. Die alten Beschwerdetexte sind mit der
 * Funktion entschluesseln($text, $encrKEY) aus der alten properties.php verschlüsselt: diese Datei
 * nach ./import/properties.php kopieren (wird nur gelesen, um die Funktion und den Schlüssel zu laden).
 *
 * Übernommen werden:
 *  - Mitglieder mit ihren Passwort-Hashes (Anmeldung mit dem bisherigen Passwort funktioniert weiter)
 *  - alle nicht gelöschten Beschwerden (alte „endgültig gelöscht“ = aktiv false werden NICHT übernommen),
 *    Status offen/abgeschlossen, der Kommentar, „gesehen“ als gelesen durch das damalige Mitglied
 *
 * php bin/import-alt.php --probe   nur prüfen und zählen, nichts schreiben
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Beschwerden;
use App\Core\Bytes;
use App\Core\Db;
use App\Krypto;

$probe = in_array('--probe', $argv, true);
$importDir = env('IMPORT_DIR', '/import');

function fehler(string $text): never
{
    fwrite(STDERR, "FEHLER: $text\n");
    exit(1);
}

// --- alte Entschlüsselung laden -----------------------------------------------------------
$entschluesseln = (function () use ($importDir): ?Closure {
    foreach (['properties.php', 'entschluesseln.php'] as $datei) {
        $pfad = "$importDir/$datei";
        if (!is_file($pfad)) {
            continue;
        }
        ob_start();
        include $pfad;  // definiert entschluesseln() und $encrKEY
        ob_end_clean();
        if (!function_exists('entschluesseln')) {
            fehler("$pfad definiert keine Funktion entschluesseln().");
        }
        $key = $encrKEY ?? null;
        return fn (string $t): string => (string) entschluesseln($t, $key);
    }
    return null;
})();

// --- alte Datenbank ------------------------------------------------------------------------------
$alt = new PDO(sprintf('pgsql:host=%s;port=%s;dbname=%s', env('DB_HOST', 'db'), env('DB_PORT', '5432'), env('ALT_DB', 'alt_import')),
    env('DB_USER'), env('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$spalten = fn (string $t): array => array_column($alt->query("SELECT column_name FROM information_schema.columns WHERE table_name = " . $alt->quote($t))->fetchAll(), 'column_name');
foreach (['br_mitglieder', 'beschwerden'] as $t) {
    if (!$spalten($t)) {
        fehler("Tabelle $t fehlt in der alten Datenbank – ist das der richtige Dump?");
    }
}
$hatBearbeiten = (bool) $spalten('beschwerden_bearbeiten');
$hatAktiv = in_array('aktiv', $spalten('beschwerden'), true);

$mitglieder = $alt->query('SELECT * FROM br_mitglieder ORDER BY mitgliederid')->fetchAll();
$beschwerden = $alt->query('SELECT b.*' . ($hatBearbeiten ? ', bb.mitgliederid AS bb_mitglied, bb.gesehen, bb.kommentar, bb.bearbeitet' : '')
    . ' FROM beschwerden b' . ($hatBearbeiten ? ' LEFT JOIN beschwerden_bearbeiten bb ON bb.beschwerdeid = b.beschwerdeid' : '')
    . ($hatAktiv ? ' WHERE b.aktiv IS DISTINCT FROM false' : '') . ' ORDER BY b.beschwerdeid')->fetchAll();
$geloescht = $hatAktiv ? (int) $alt->query('SELECT count(*) FROM beschwerden WHERE aktiv = false')->fetchColumn() : 0;

echo 'Alte Datenbank: ' . count($mitglieder) . ' Mitglieder, ' . count($beschwerden) . " Beschwerden ($geloescht als gelöscht markiert, werden nicht übernommen)\n";

// --- Inhalte prüfen, bevor irgendetwas geschrieben wird -----------------------------------------
$klartext = function (?string $wert) use ($entschluesseln): string {
    $wert = (string) $wert;
    if ($wert === '') {
        return '';
    }
    if ($entschluesseln === null) {
        fehler('Die Beschwerdetexte sind verschlüsselt. Bitte die alte properties.php nach ./import/properties.php kopieren (siehe README, Abschnitt Übernahme).');
    }
    $t = $entschluesseln($wert);
    if ($t === '' || !mb_check_encoding($t, 'UTF-8')) {
        fehler('Ein Beschwerdetext lässt sich mit der alten Funktion entschluesseln() nicht lesen (falscher Schlüssel?). Es wurde nichts übernommen.');
    }
    return $t;
};
$daten = [];
foreach ($beschwerden as $b) {
    $daten[] = [
        'alt_id' => (int) $b['beschwerdeid'],
        'betreff' => mb_substr(trim((string) $b['betreff']), 0, 200) ?: '(ohne Betreff)',
        'inhalt' => $klartext($b['inhalt']),
        'eingang' => $b['datum'] ? substr((string) $b['datum'], 0, 10) : null,
        'abgeschlossen' => ($b['bearbeitet'] ?? null) === true || ($b['bearbeitet'] ?? null) === 't',
        'gesehen' => ($b['gesehen'] ?? null) === true || ($b['gesehen'] ?? null) === 't',
        'mitglied' => $b['bb_mitglied'] ?? null,
        'kommentar' => trim((string) ($b['kommentar'] ?? '')),
    ];
}
echo 'Alle ' . count($daten) . " Beschwerdetexte lesbar.\n";
if ($probe) {
    echo "Probe beendet – nichts geschrieben.\n";
    exit(0);
}
if (Db::value("SELECT 1 FROM beschwerde WHERE quelle = 'import' LIMIT 1")) {
    fehler('Es wurden bereits Daten aus dem alten Portal übernommen. Ein zweiter Import würde Beschwerden doppelt anlegen.');
}
Krypto::oeffentlich();

Db::transaction(function () use ($mitglieder, $daten) {
    $zuordnung = [];  // alte mitgliederid -> neue id
    $neu = 0;
    foreach ($mitglieder as $m) {
        $email = mb_strtolower(trim((string) $m['email']));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo "  übersprungen (keine gültige E-Mail): Mitglied {$m['mitgliederid']}\n";
            continue;
        }
        $id = Db::value('SELECT id FROM mitglied WHERE lower(email) = ?', [$email]);
        $aktiv = !in_array($m['aktiv'] ?? true, [false, 'f'], true);
        $admin = in_array($m['admin'] ?? false, [true, 't'], true);
        $hash = (string) ($m['passwort'] ?? '');
        $hash = str_starts_with($hash, '$') ? $hash : null;  // nur echte password_hash()-Werte übernehmen
        if (!$id) {
            $id = Db::value('INSERT INTO mitglied (vorname, nachname, email, passwort_hash, rolle, aktiv) VALUES (?, ?, ?, ?, ?, ?) RETURNING id',
                [trim((string) $m['vorname']) ?: '-', trim((string) $m['nachname']) ?: '-', $email, $hash, $admin ? 'admin' : 'mitglied', $aktiv]);
            $neu++;
        }
        $zuordnung[(string) $m['mitgliederid']] = (int) $id;
    }
    foreach ($daten as $d) {
        $id = Beschwerden::anlegen($d['betreff'], $d['inhalt'], $d['eingang'], 'import');
        $mitglied = $d['mitglied'] !== null ? ($zuordnung[(string) $d['mitglied']] ?? null) : null;
        if ($d['abgeschlossen']) {
            Db::exec("UPDATE beschwerde SET status = 'abgeschlossen', abgeschlossen_am = now() WHERE id = ?", [$id]);
        }
        if ($mitglied && $d['gesehen']) {
            Db::exec('INSERT INTO beschwerde_gelesen (beschwerde_id, mitglied_id) VALUES (?, ?) ON CONFLICT DO NOTHING', [$id, $mitglied]);
            if (!$d['abgeschlossen']) {
                Db::exec('UPDATE beschwerde SET zustaendig_id = ? WHERE id = ?', [$mitglied, $id]);
            }
        }
        if ($d['kommentar'] !== '') {
            Db::exec('INSERT INTO kommentar (beschwerde_id, mitglied_id, text) VALUES (?, ?, ?)', [$id, $mitglied, new Bytes(Krypto::verschluesseln($d['kommentar']))]);
        }
    }
    Db::exec("INSERT INTO protokoll (aktion, details) VALUES ('import', CAST(? AS jsonb))",
        [json_encode(['mitglieder_neu' => $neu, 'beschwerden' => count($daten)])]);
    echo "Übernommen: $neu neue Mitglieder, " . count($daten) . " Beschwerden.\n";
});
