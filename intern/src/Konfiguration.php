<?php

declare(strict_types=1);

namespace App;

use App\Core\Auth;
use App\Core\Db;

/**
 * Einstellungen aus der Oberfläche (Tabelle konfiguration): E-Mail-Versand und Akzentfarbe.
 * Fehlt ein Eintrag, gilt die .env. Das SMTP-Passwort liegt verschlüsselt in der Datenbank
 * (sodium secretbox, Schlüssel aus APP_KEY – nur intern und worker kennen ihn).
 */
final class Konfiguration
{
    public const SICHERHEIT = ['auto' => 'Automatisch (STARTTLS, wenn angeboten)', 'starttls' => 'STARTTLS', 'ssl' => 'SSL/TLS', 'keine' => 'Keine'];

    /** @var array<string, string>|null */
    private static ?array $werte = null;

    /** @return array<string, string> */
    private static function alle(): array
    {
        if (self::$werte === null) {
            self::$werte = [];
            try {
                foreach (Db::all('SELECT name, wert FROM konfiguration') as $z) {
                    self::$werte[(string) $z['name']] = (string) $z['wert'];
                }
            } catch (\PDOException) {
                // Tabelle fehlt noch (Migration läuft gerade): Werte aus der .env
            }
        }
        return self::$werte;
    }

    public static function get(string $name): ?string
    {
        return self::alle()[$name] ?? null;
    }

    /** Werte neu aus der Datenbank lesen (Dauerdienste). */
    public static function neuLaden(): void
    {
        self::$werte = null;
    }

    public static function setzen(string $name, ?string $wert): void
    {
        if ($wert === null) {
            Db::exec('DELETE FROM konfiguration WHERE name = ?', [$name]);
        } else {
            Db::exec('INSERT INTO konfiguration (name, wert, geaendert_von) VALUES (?, ?, ?)
                      ON CONFLICT (name) DO UPDATE SET wert = EXCLUDED.wert, geaendert = now(), geaendert_von = EXCLUDED.geaendert_von',
                [$name, $wert, Auth::id()]);
        }
        self::$werte = null;
    }

    // ------------------------------------------------------------ Farbe

    public static function farbeGueltig(string $f): bool
    {
        return (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $f);
    }

    /** Akzentfarbe: aus der Oberfläche, sonst AKZENT_FARBE aus der .env, sonst null (Standard im CSS). */
    public static function farbe(): ?string
    {
        foreach ([self::get('farbe'), env('AKZENT_FARBE')] as $f) {
            $f = trim((string) $f);
            if (self::farbeGueltig($f)) {
                return strtolower($f);
            }
        }
        return null;
    }

    // ------------------------------------------------------------ E-Mail

    /** Wurde der Mailversand in der Oberfläche eingestellt? Sonst gilt die .env. */
    public static function mailAusOberflaeche(): bool
    {
        return self::get('mail.host') !== null;
    }

    /** @return array{host: string, port: int, sicherheit: string, user: string, passwort: string, from: string} */
    public static function mail(): array
    {
        if (self::mailAusOberflaeche()) {
            return [
                'host' => (string) self::get('mail.host'),
                'port' => (int) (self::get('mail.port') ?? 25),
                'sicherheit' => (string) (self::get('mail.sicherheit') ?? 'auto'),
                'user' => (string) self::get('mail.user'),
                'passwort' => self::entschluesseln((string) self::get('mail.passwort')),
                'from' => (string) self::get('mail.from'),
            ];
        }
        return [
            'host' => (string) env('MAIL_HOST', ''),
            'port' => env_int('MAIL_PORT', 25),
            'sicherheit' => strtolower((string) env('MAIL_SICHERHEIT', 'auto')),
            'user' => (string) env('MAIL_USER', ''),
            'passwort' => (string) env('MAIL_PASSWORD', ''),
            'from' => (string) env('MAIL_FROM', ''),
        ];
    }

    public static function geheimMoeglich(): bool
    {
        return trim((string) env('APP_KEY', '')) !== '';
    }

    private static function schluessel(): string
    {
        $k = trim((string) env('APP_KEY', ''));
        if ($k === '') {
            throw new \RuntimeException('APP_KEY fehlt in der .env (./deploy.sh legt ihn an).');
        }
        return sodium_crypto_generichash($k, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }

    public static function verschluesseln(string $klartext): string
    {
        if ($klartext === '') {
            return '';
        }
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox($klartext, $nonce, self::schluessel()));
    }

    /** Leer, wenn nichts gespeichert ist oder der Schlüssel nicht passt (dann Passwort neu eingeben). */
    public static function entschluesseln(string $gespeichert): string
    {
        if ($gespeichert === '' || !self::geheimMoeglich()) {
            return '';
        }
        $roh = base64_decode($gespeichert, true);
        if ($roh === false || strlen($roh) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return '';
        }
        $klar = sodium_crypto_secretbox_open(substr($roh, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($roh, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), self::schluessel());
        return $klar === false ? '' : $klar;
    }
}
