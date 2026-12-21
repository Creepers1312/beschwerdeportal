<?php

declare(strict_types=1);

namespace App;

/**
 * Verschlüsselung der vertraulichen Texte mit libsodium (crypto_box_seal, X25519 + XSalsa20-Poly1305).
 * Öffentlicher Schlüssel: verschlüsseln (externer Teil, Import). Privater Schlüssel: nur der interne Teil.
 */
final class Krypto
{
    public static function oeffentlich(): string
    {
        $k = base64_decode((string) env('INHALT_OEFFENTLICH', ''), true);
        if ($k === false || strlen($k) !== SODIUM_CRYPTO_BOX_PUBLICKEYBYTES) {
            throw new \RuntimeException('INHALT_OEFFENTLICH fehlt oder ist ungültig (./deploy.sh legt ihn an).');
        }
        return $k;
    }

    private static function paar(): string
    {
        static $paar = null;
        if ($paar === null) {
            $geheim = base64_decode((string) env('INHALT_SCHLUESSEL', ''), true);
            if ($geheim === false || strlen($geheim) !== SODIUM_CRYPTO_BOX_SECRETKEYBYTES) {
                throw new \RuntimeException('INHALT_SCHLUESSEL fehlt oder ist ungültig – ohne ihn lassen sich die Beschwerden nicht lesen.');
            }
            $paar = sodium_crypto_box_keypair_from_secretkey_and_publickey($geheim, sodium_crypto_box_publickey_from_secretkey($geheim));
            sodium_memzero($geheim);
        }
        return $paar;
    }

    public static function verschluesseln(string $text): string
    {
        return sodium_crypto_box_seal($text, self::oeffentlich());
    }

    public static function entschluesseln(string $daten): string
    {
        $t = sodium_crypto_box_seal_open($daten, self::paar());
        if ($t === false) {
            throw new \RuntimeException('Text lässt sich nicht entschlüsseln (falscher INHALT_SCHLUESSEL?).');
        }
        return $t;
    }

    /** Passt der private Schlüssel zum öffentlichen? (Start-/Statusprüfung) */
    public static function passtZusammen(): bool
    {
        try {
            return sodium_crypto_box_publickey(self::paar()) === self::oeffentlich();
        } catch (\Throwable) {
            return false;
        }
    }
}
