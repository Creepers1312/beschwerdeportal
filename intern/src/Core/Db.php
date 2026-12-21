<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', env('DB_HOST', 'db'), env('DB_PORT', '5432'), env('DB_NAME', 'beschwerdeportal'));
            self::$pdo = new PDO($dsn, env('DB_USER', 'beschwerdeportal'), env('DB_PASSWORD', ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
            self::$pdo->exec("SET TIME ZONE '" . str_replace("'", '', date_default_timezone_get()) . "'");
        }
        return self::$pdo;
    }

    public static function reset(): void
    {
        self::$pdo = null;
    }

    private static function run(string $sql, array $params): \PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $positional = array_is_list($params);
        foreach ($params as $k => $v) {
            $st->bindValue($positional ? $k + 1 : ':' . $k, $v instanceof Bytes ? $v->daten : $v, self::typ($v));
        }
        $st->execute();
        return $st;
    }

    private static function typ(mixed $v): int
    {
        return match (true) {
            $v instanceof Bytes => PDO::PARAM_LOB,
            is_int($v) => PDO::PARAM_INT,
            is_bool($v) => PDO::PARAM_BOOL,
            $v === null => PDO::PARAM_NULL,
            default => PDO::PARAM_STR,
        };
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function value(string $sql, array $params = []): mixed
    {
        $v = self::run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function exec(string $sql, array $params = []): int
    {
        return self::run($sql, $params)->rowCount();
    }

    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $r = $fn();
            $pdo->commit();
            return $r;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** bytea aus der Datenbank (PDO liefert einen Stream) als Zeichenkette. */
    public static function bytes(mixed $v): string
    {
        return is_resource($v) ? (string) stream_get_contents($v) : (string) $v;
    }

    public static function log(string $aktion, ?string $objekt = null, ?int $objektId = null, array $details = []): void
    {
        self::exec(
            'INSERT INTO protokoll (mitglied_id, aktion, objekt, objekt_id, details) VALUES (?, ?, ?, ?, CAST(? AS jsonb))',
            [Auth::id(), $aktion, $objekt, $objektId, $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null]
        );
    }
}
