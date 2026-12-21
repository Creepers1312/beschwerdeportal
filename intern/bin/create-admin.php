<?php

declare(strict_types=1);

/**
 * Administrator anlegen oder Passwort eines Kontos neu setzen (./deploy.sh admin).
 * Aufruf: php bin/create-admin.php <email> <passwort> [Vorname] [Nachname]
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Db;

[, $email, $passwort] = $argv + [null, '', ''];
$vorname = $argv[3] ?? 'Admin';
$nachname = $argv[4] ?? 'Administrator';
$email = mb_strtolower(trim((string) $email));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $passwort) < 10) {
    fwrite(STDERR, "Aufruf: create-admin.php <email> <passwort (mind. 10 Zeichen)> [Vorname] [Nachname]\n");
    exit(1);
}
$hash = password_hash((string) $passwort, PASSWORD_DEFAULT);
$id = Db::value('SELECT id FROM mitglied WHERE lower(email) = ?', [$email]);
if ($id) {
    Db::exec("UPDATE mitglied SET passwort_hash = ?, rolle = 'admin', aktiv = true, abmelden_vor = now() WHERE id = ?", [$hash, $id]);
    echo "Konto $email: Passwort neu gesetzt, Administrator, aktiv.\n";
} else {
    $id = Db::value("INSERT INTO mitglied (vorname, nachname, email, passwort_hash, rolle) VALUES (?, ?, ?, ?, 'admin') RETURNING id", [$vorname, $nachname, $email, $hash]);
    echo "Administrator $email angelegt.\n";
}
Db::exec("INSERT INTO protokoll (aktion, objekt, objekt_id) VALUES ('admin_eingerichtet', 'mitglied', ?)", [(int) $id]);
