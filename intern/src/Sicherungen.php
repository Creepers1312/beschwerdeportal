<?php

declare(strict_types=1);

namespace App;

use App\Core\Db;

/**
 * Sicherungen der Datenbank. Angelegt werden sie vom Dienst „sicherung“ (bin/sicherung.php, eigener Container mit
 * der Eigentümer-Rolle und dem Sicherungsordner) – der interne Bereich sieht nur die Liste (Tabelle sicherung) und
 * stellt Zeitplan, Anzahl und „Jetzt sichern“ ein (Tabelle konfiguration, sicherung.*). Zurückgespielt wird nur auf
 * dem Server mit ./deploy.sh restore.
 */
final class Sicherungen
{
    public const AUFHEBEN_MIN = 3;
    public const AUFHEBEN_MAX = 365;

    /** Uhrzeit der täglichen Sicherung („HH:MM“) oder null, wenn sie ausgeschaltet ist. */
    public static function zeit(): ?string
    {
        $z = Konfiguration::get('sicherung.zeit') ?? (string) env('BACKUP_ZEIT', '02:30');
        return self::zeitGueltig($z) ? sprintf('%05s', $z) : null;
    }

    public static function zeitGueltig(string $z): bool
    {
        return (bool) preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $z);
    }

    /** Wie viele tägliche Sicherungen aufgehoben werden (ältere löscht der Dienst). */
    public static function aufheben(): int
    {
        $n = (int) (Konfiguration::get('sicherung.aufheben') ?? env_int('BACKUP_KEEP', 14));
        return max(self::AUFHEBEN_MIN, min(self::AUFHEBEN_MAX, $n));
    }

    /** Werden die Sicherungen verschlüsselt (BACKUP_SCHLUESSEL in der .env)? */
    public static function verschluesselt(): bool
    {
        return self::schluessel() !== [];
    }

    /** @return list<string> öffentliche age-Schlüssel aus BACKUP_SCHLUESSEL */
    public static function schluessel(): array
    {
        $liste = preg_split('/[\s,]+/', trim((string) env('BACKUP_SCHLUESSEL', ''))) ?: [];
        return array_values(array_filter($liste, fn ($k) => (bool) preg_match('/^age1[0-9a-z]{20,}$/', $k)));
    }

    public static function anfordern(): void
    {
        Konfiguration::setzen('sicherung.anfrage', date('c'));
    }

    public static function angefordert(): bool
    {
        return Konfiguration::get('sicherung.anfrage') !== null;
    }

    /** @return list<array{datei: string, erstellt: string, groesse: int, verschluesselt: bool}> neueste zuerst */
    public static function liste(): array
    {
        try {
            return array_map(fn ($z) => [
                'datei' => (string) $z['datei'],
                'erstellt' => (string) $z['erstellt'],
                'groesse' => (int) $z['groesse'],
                'verschluesselt' => (bool) $z['verschluesselt'],
            ], Db::all('SELECT datei, erstellt, groesse, verschluesselt FROM sicherung ORDER BY erstellt DESC'));
        } catch (\PDOException) {
            return [];
        }
    }

    /** Zustand des Dienstes (dienst_status „Sicherung“) oder null, wenn er noch nie gelaufen ist. */
    public static function dienst(): ?array
    {
        try {
            return Db::one("SELECT ok, meldung, zeit, zeit > now() - interval '5 minutes' AS laeuft FROM dienst_status WHERE name = 'Sicherung'");
        } catch (\PDOException) {
            return null;
        }
    }

    /** Art aus dem Dateinamen: täglich, vor Update, Oberfläche, manuell … */
    public static function art(string $datei): string
    {
        $notiz = preg_replace('/^.*_\d{4}-\d\d-\d\d_\d{6}_?|\.sql\.gz(\.age)?$/', '', $datei);
        return match ($notiz) {
            'taeglich' => 'täglich',
            'vor-Update' => 'vor Update',
            'Oberflaeche' => 'über die Oberfläche',
            'vor-Wiederherstellung' => 'vor Wiederherstellung',
            'vor-Import' => 'vor Import',
            '', 'manuell' => 'auf dem Server',
            default => str_replace('-', ' ', (string) $notiz),
        };
    }
}
