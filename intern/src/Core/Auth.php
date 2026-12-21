<?php

declare(strict_types=1);

namespace App\Core;

use App\Anmeldeschutz;

final class Auth
{
    /** Gültiger Hash eines zufälligen Passworts: unbekannte Konten kosten genauso viel Rechenzeit wie bekannte. */
    private const ATTRAPPE = '$2y$10$0UjGY1dAUkdIh.gSGuQ0b.AzJcnY/buXBJq.6zNuI2hZLnKnHXhTu';

    /** Sekunden bis zum nächsten erlaubten Versuch, wenn die Bremse gegriffen hat. */
    public static int $warten = 0;

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']) ? (int) $_SESSION['user']['id'] : null;
    }

    public static function admin(): bool
    {
        return (bool) ($_SESSION['user']['admin'] ?? false);
    }

    public static function attempt(string $email, string $passwort): bool
    {
        $kennung = Anmeldeschutz::kennung($email);
        self::$warten = Anmeldeschutz::nochWarten($kennung);
        if (self::$warten > 0) {
            return false;
        }
        $u = $kennung === '' ? null : Db::one('SELECT * FROM mitglied WHERE lower(email) = ? AND aktiv', [$kennung]);
        // Immer genau einmal password_verify: gleiche Antwortzeit, ob das Konto existiert oder nicht
        $ok = password_verify(mb_substr($passwort, 0, 1024), $u['passwort_hash'] ?? self::ATTRAPPE) && $u !== null && $u['passwort_hash'] !== null;
        Anmeldeschutz::merken($kennung, $ok);
        if (!$ok) {
            Db::log('login_fehlgeschlagen', null, null, ['kennung' => $kennung]);
            return false;
        }
        if (password_needs_rehash($u['passwort_hash'], PASSWORD_DEFAULT)) {
            Db::exec('UPDATE mitglied SET passwort_hash = ? WHERE id = ?', [password_hash($passwort, PASSWORD_DEFAULT), $u['id']]);
        }
        self::anmeldenAls($u);
        return true;
    }

    public static function anmeldenAls(array $u): void
    {
        session_regenerate_id(true);
        $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
        $_SESSION['zuletzt'] = time();
        $_SESSION['angemeldet_um'] = microtime(true);
        $_SESSION['user'] = [
            'id' => (int) $u['id'],
            'name' => $u['vorname'] . ' ' . $u['nachname'],
            'email' => $u['email'],
            'admin' => (bool) $u['admin'],
        ];
        Db::exec('UPDATE mitglied SET letzter_login = now() WHERE id = ?', [$u['id']]);
        Db::log('login', 'mitglied', (int) $u['id']);
    }

    /** Sitzung gegen die Datenbank prüfen: deaktivierte Konten, geänderte Rechte und Leerlauf greifen sofort. */
    public static function refresh(): void
    {
        if (!isset($_SESSION['user'])) {
            return;
        }
        $grenze = max(5, env_int('SITZUNG_MINUTEN', 30));
        if (isset($_SESSION['zuletzt']) && time() - (int) $_SESSION['zuletzt'] > $grenze * 60) {
            self::logout();
            flash('warn', "Sie wurden nach $grenze Minuten ohne Aktivität abgemeldet.");
            return;
        }
        $_SESSION['zuletzt'] = time();
        $u = Db::one('SELECT vorname, nachname, email, admin, aktiv, extract(epoch FROM abmelden_vor) AS abmelden_vor FROM mitglied WHERE id = ?', [$_SESSION['user']['id']]);
        if (!$u || !$u['aktiv']) {
            self::logout();
            return;
        }
        if ($u['abmelden_vor'] !== null && (float) ($_SESSION['angemeldet_um'] ?? 0) < (float) $u['abmelden_vor']) {
            self::logout();
            flash('warn', 'Das Passwort Ihres Kontos wurde geändert. Bitte neu anmelden.');
            return;
        }
        $_SESSION['user']['admin'] = (bool) $u['admin'];
        $_SESSION['user']['name'] = $u['vorname'] . ' ' . $u['nachname'];
        $_SESSION['user']['email'] = $u['email'];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
