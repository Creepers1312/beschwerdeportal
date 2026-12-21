<?php

declare(strict_types=1);

namespace App;

use App\Core\Bytes;
use App\Core\Db;

/** Einmal-Links zum Setzen eines Passworts (Einladung, „Passwort vergessen“). */
final class PasswortLink
{
    public static function erstellen(int $mitgliedId, string $zweck): string
    {
        $minuten = $zweck === 'einladung' ? 60 * 24 * 7 : max(10, env_int('LINK_MINUTEN', 60));
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        Db::transaction(function () use ($mitgliedId, $zweck, $minuten, $token) {
            // Ältere, noch offene Links desselben Kontos werden ungültig
            Db::exec('UPDATE passwort_link SET benutzt = now() WHERE mitglied_id = ? AND benutzt IS NULL', [$mitgliedId]);
            Db::exec("INSERT INTO passwort_link (mitglied_id, token_hash, zweck, gueltig_bis) VALUES (?, ?, ?, now() + make_interval(mins => ?))",
                [$mitgliedId, new Bytes(hash('sha256', $token, true)), $zweck, $minuten]);
        });
        return app_url('/passwort/neu?t=' . $token);
    }

    /** Gültigen Link zum Token suchen (noch nicht benutzt, nicht abgelaufen, Konto aktiv). */
    public static function finden(string $token): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/', $token)) {
            return null;
        }
        return Db::one('SELECT l.id, l.zweck, l.mitglied_id, m.email, m.vorname FROM passwort_link l JOIN mitglied m ON m.id = l.mitglied_id
                        WHERE l.token_hash = ? AND l.benutzt IS NULL AND l.gueltig_bis > now() AND m.aktiv',
            [new Bytes(hash('sha256', $token, true))]);
    }

    public static function einloesen(array $link, string $passwort): void
    {
        Db::transaction(function () use ($link, $passwort) {
            $n = Db::exec('UPDATE passwort_link SET benutzt = now() WHERE id = ? AND benutzt IS NULL', [$link['id']]);
            if ($n !== 1) {
                throw new \RuntimeException('Link wurde bereits benutzt.');
            }
            Db::exec('UPDATE mitglied SET passwort_hash = ?, abmelden_vor = now() WHERE id = ?', [password_hash($passwort, PASSWORD_DEFAULT), $link['mitglied_id']]);
        });
    }
}
