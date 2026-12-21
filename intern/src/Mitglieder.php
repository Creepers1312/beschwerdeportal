<?php

declare(strict_types=1);

namespace App;

use App\Core\Db;

final class Mitglieder
{
    public static function alle(): array
    {
        return Db::all('SELECT id, vorname, nachname, email, rolle, aktiv, benachrichtigen, letzter_login, passwort_hash IS NOT NULL AS eingerichtet
                        FROM mitglied ORDER BY aktiv DESC, nachname, vorname');
    }

    public static function holen(int $id): ?array
    {
        return Db::one('SELECT id, vorname, nachname, email, rolle, aktiv, benachrichtigen, letzter_login, erstellt, passwort_hash IS NOT NULL AS eingerichtet
                        FROM mitglied WHERE id = ?', [$id]);
    }

    /** Anzahl aktiver Administratoren ohne das angegebene Konto. */
    public static function andereAdmins(int $ohne): int
    {
        return (int) Db::value("SELECT count(*) FROM mitglied WHERE rolle = 'admin' AND aktiv AND id <> ?", [$ohne]);
    }

    public static function emailVergeben(string $email, int $ohne = 0): bool
    {
        return (bool) Db::value('SELECT 1 FROM mitglied WHERE lower(email) = lower(?) AND id <> ?', [$email, $ohne]);
    }

    /**
     * Einladung senden. Ohne Mailserver (oder wenn der Versand scheitert) wird der Link zurückgegeben,
     * damit die Administration ihn persönlich weitergeben kann.
     */
    public static function einladen(int $id): ?string
    {
        $m = self::holen($id);
        $link = PasswortLink::erstellen($id, 'einladung');
        if (Mailer::aktiv()) {
            try {
                Mailer::senden($m['email'], 'Einladung zum ' . app_name(), 'Willkommen im ' . app_name(),
                    "Hallo {$m['vorname']},\n\nfür Sie wurde ein Zugang zum " . app_name() . " angelegt. Über den Knopf legen Sie Ihr eigenes Passwort fest – danach melden Sie sich mit Ihrer E-Mail-Adresse an.\n\nDer Link ist 7 Tage gültig und funktioniert nur einmal.",
                    'Passwort festlegen', $link, 'Einladung');
                return null;
            } catch (\Throwable $e) {
                error_log('Einladung an Mitglied ' . $id . ' nicht versendet: ' . $e->getMessage());
            }
        }
        return $link;
    }
}
