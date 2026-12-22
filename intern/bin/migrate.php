<?php

declare(strict_types=1);

/**
 * Datenbank einrichten/aktualisieren. Läuft als Eigentümer (DB_USER) im Dienst „migrate“ vor dem Start:
 *  1. neue SQL-Dateien aus db/migrations einspielen (je Datei eine Transaktion)
 *  2. Rollen für den internen und den externen Teil anlegen, Passwörter und Rechte abgleichen
 *  3. Einstellungen, die der externe Teil nicht beeinflussen darf, in die Tabelle einstellung schreiben
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Db;

$dir = env('MIGRATIONS_DIR', dirname(__DIR__, 2) . '/db/migrations');
$benutzer = (string) env('DB_USER', 'beschwerdeportal');
if (!preg_match('/^[a-z_][a-z0-9_]{0,40}$/', $benutzer)) {
    fwrite(STDERR, "DB_USER darf nur Kleinbuchstaben, Ziffern und _ enthalten.\n");
    exit(1);
}
$intern = $benutzer . '_intern';
$extern = $benutzer . '_extern';

// Auf die Datenbank warten (beim ersten Start legt Postgres sie gerade an)
for ($i = 0; ; $i++) {
    try {
        Db::pdo();
        break;
    } catch (PDOException $e) {
        if ($i >= 60) {
            fwrite(STDERR, 'Datenbank nicht erreichbar: ' . $e->getMessage() . "\n");
            exit(1);
        }
        sleep(1);
    }
}
$pdo = Db::pdo();
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migration (version text PRIMARY KEY, ausgefuehrt timestamptz NOT NULL DEFAULT now())');
$erledigt = array_column(Db::all('SELECT version FROM schema_migration'), 'version');
$dateien = glob($dir . '/*.sql') ?: [];
sort($dateien);
foreach ($dateien as $datei) {
    $version = basename($datei, '.sql');
    if (in_array($version, $erledigt, true)) {
        continue;
    }
    Db::transaction(function () use ($pdo, $datei, $version) {
        $pdo->exec((string) file_get_contents($datei));
        Db::exec('INSERT INTO schema_migration (version) VALUES (?)', [$version]);
    });
    echo "Migration eingespielt: $version\n";
}

// Rollen und Rechte – bei jedem Start, damit Passwortänderungen in der .env greifen
$rolle = function (string $name, string $passwort) use ($pdo): void {
    if ($passwort === '') {
        fwrite(STDERR, "Passwort für die Rolle $name fehlt (.env, ./deploy.sh legt es an).\n");
        exit(1);
    }
    if (!Db::value('SELECT 1 FROM pg_roles WHERE rolname = ?', [$name])) {
        $pdo->exec("CREATE ROLE \"$name\" LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT");
    }
    $pdo->exec("ALTER ROLE \"$name\" LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT PASSWORD " . $pdo->quote($passwort));
};
$rolle($intern, (string) env('DB_INTERN_PASSWORD', ''));
$rolle($extern, (string) env('DB_EXTERN_PASSWORD', ''));

$db = '"' . str_replace('"', '', (string) env('DB_NAME', 'beschwerdeportal')) . '"';
$rechte = <<<SQL
    REVOKE ALL ON DATABASE $db FROM PUBLIC;
    GRANT CONNECT ON DATABASE $db TO "$intern", "$extern";
    REVOKE ALL ON SCHEMA public FROM PUBLIC;
    GRANT USAGE ON SCHEMA public TO "$intern", "$extern";
    REVOKE ALL ON ALL TABLES IN SCHEMA public FROM "$intern", "$extern";
    REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM "$intern", "$extern";
    REVOKE ALL ON ALL FUNCTIONS IN SCHEMA public FROM PUBLIC, "$intern", "$extern";
    GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO "$intern";
    REVOKE INSERT, UPDATE, DELETE ON schema_migration, einstellung, sicherung FROM "$intern";
    GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO "$intern";
    GRANT EXECUTE ON FUNCTION beschwerde_einreichen(bytea, bytea), erscheinungsbild(), logo_lesen(), symbol_lesen(), rechtliches() TO "$extern";
    ALTER ROLE "$extern" CONNECTION LIMIT 20;
    ALTER ROLE "$intern" CONNECTION LIMIT 50;
    SQL;
Db::transaction(fn () => $pdo->exec($rechte));

$limit = max(0, env_int('EINREICHUNG_LIMIT_STUNDE', 30));
Db::exec("INSERT INTO einstellung (name, wert) VALUES ('einreichung_limit_stunde', ?) ON CONFLICT (name) DO UPDATE SET wert = EXCLUDED.wert", [(string) $limit]);

echo "Datenbank bereit (Rollen $intern, $extern abgeglichen).\n";
