<?php

declare(strict_types=1);

namespace App;

use App\Core\Db;

/**
 * Bremse gegen Durchprobieren von Passwörtern – je IP-Adresse UND je Anmeldename:
 * die ersten Fehlversuche sind frei, danach wächst die Wartezeit (15 s, 30 s, 1 min … bis 15 min).
 * Keine harte Kontosperre, damit ein Angreifer niemanden dauerhaft aussperren kann.
 */
final class Anmeldeschutz
{
    public const FREI = 5;
    private const FENSTER = '1 hour';
    private const MAX_SEKUNDEN = 900;

    public static function ip(): ?string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');  // hinter dem Reverse Proxy: echte Adresse über mod_remoteip
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
    }

    public static function kennung(string $eingabe): string
    {
        return mb_substr(mb_strtolower(trim($eingabe)), 0, 200);
    }

    public static function wartezeit(int $fehl): int
    {
        return $fehl < self::FREI ? 0 : min(self::MAX_SEKUNDEN, 15 * 2 ** min(10, $fehl - self::FREI));
    }

    public static function nochWarten(string $kennung): int
    {
        $z = Db::one("
            WITH ip AS (
                SELECT count(*) AS n, max(zeit) AS letzte FROM anmeldeversuch
                 WHERE ip = CAST(:ip AS inet) AND NOT erfolg AND zeit > now() - CAST(:fenster AS interval)
            ), konto AS (
                SELECT count(*) AS n, max(zeit) AS letzte FROM anmeldeversuch
                 WHERE kennung = :kennung AND NOT erfolg AND zeit > now() - CAST(:fenster AS interval)
                   AND zeit > coalesce((SELECT max(zeit) FROM anmeldeversuch WHERE kennung = :kennung AND erfolg), '-infinity')
            )
            SELECT ip.n AS ip_n, extract(epoch FROM now() - ip.letzte) AS ip_her,
                   konto.n AS konto_n, extract(epoch FROM now() - konto.letzte) AS konto_her
            FROM ip, konto", ['ip' => self::ip(), 'kennung' => $kennung, 'fenster' => self::FENSTER]) ?? [];
        $rest = 0;
        foreach (['ip', 'konto'] as $art) {
            $warten = self::wartezeit((int) ($z[$art . '_n'] ?? 0));
            if ($warten > 0 && ($z[$art . '_her'] ?? null) !== null) {
                $rest = max($rest, (int) ceil($warten - (float) $z[$art . '_her']));
            }
        }
        return max(0, $rest);
    }

    public static function merken(string $kennung, bool $erfolg): void
    {
        Db::exec('INSERT INTO anmeldeversuch (ip, kennung, erfolg) VALUES (CAST(? AS inet), ?, ?)', [self::ip(), $kennung, $erfolg]);
    }
}
