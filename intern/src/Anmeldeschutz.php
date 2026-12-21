<?php

declare(strict_types=1);

namespace App;

use App\Core\Db;

/**
 * Bremse gegen Durchprobieren von Passwörtern – je IP-Adresse und je Anmeldename von dieser IP-Adresse:
 * die ersten Fehlversuche sind frei, danach wächst die Wartezeit (15 s, 30 s, 1 min … bis 15 min).
 * Je Anmeldename über alle Adressen zusammen greift die Bremse erst ab KONTO_FREI Fehlversuchen und höchstens
 * KONTO_MAX Sekunden: Wer von woanders falsche Passwörter eingibt, kann niemanden dauerhaft aussperren.
 */
final class Anmeldeschutz
{
    public const FREI = 5;
    private const KONTO_FREI = 30;
    private const KONTO_MAX = 120;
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

    public static function wartezeit(int $fehl, int $frei = self::FREI, int $max = self::MAX_SEKUNDEN): int
    {
        return $fehl < $frei ? 0 : min($max, 15 * 2 ** min(10, $fehl - $frei));
    }

    public static function nochWarten(string $kennung): int
    {
        $z = Db::one("
            WITH ip AS (
                SELECT count(*) AS n, max(zeit) AS letzte FROM anmeldeversuch
                 WHERE ip = CAST(:ip AS inet) AND NOT erfolg AND zeit > now() - CAST(:fenster AS interval)
            ), konto_ip AS (
                SELECT count(*) AS n, max(zeit) AS letzte FROM anmeldeversuch
                 WHERE kennung = :kennung AND ip IS NOT DISTINCT FROM CAST(:ip AS inet) AND NOT erfolg AND zeit > now() - CAST(:fenster AS interval)
                   AND zeit > coalesce((SELECT max(zeit) FROM anmeldeversuch WHERE kennung = :kennung AND erfolg), '-infinity')
            ), konto AS (
                SELECT count(*) AS n, max(zeit) AS letzte FROM anmeldeversuch
                 WHERE kennung = :kennung AND NOT erfolg AND zeit > now() - CAST(:fenster AS interval)
                   AND zeit > coalesce((SELECT max(zeit) FROM anmeldeversuch WHERE kennung = :kennung AND erfolg), '-infinity')
            )
            SELECT ip.n AS ip_n, extract(epoch FROM now() - ip.letzte) AS ip_her,
                   konto_ip.n AS konto_ip_n, extract(epoch FROM now() - konto_ip.letzte) AS konto_ip_her,
                   konto.n AS konto_n, extract(epoch FROM now() - konto.letzte) AS konto_her
            FROM ip, konto_ip, konto", ['ip' => self::ip(), 'kennung' => $kennung, 'fenster' => self::FENSTER]) ?? [];
        $rest = 0;
        foreach (['ip' => [self::FREI, self::MAX_SEKUNDEN], 'konto_ip' => [self::FREI, self::MAX_SEKUNDEN], 'konto' => [self::KONTO_FREI, self::KONTO_MAX]] as $art => [$frei, $max]) {
            $warten = self::wartezeit((int) ($z[$art . '_n'] ?? 0), $frei, $max);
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
