<?php

declare(strict_types=1);

namespace App;

use App\Core\Auth;
use App\Core\Bytes;
use App\Core\Db;

/**
 * Logo für Kopfleiste, Anmeldung und Formular. Hochgeladene Bilder werden mit GD neu als PNG kodiert
 * (keine Metadaten, keine eingeschleusten Inhalte) und verkleinert in der Datenbank gespeichert –
 * damit sind sie in jeder Sicherung enthalten. Ohne eigenes Logo gilt inhalte/logo.png, sonst keines.
 */
final class Logo
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    private const MAX_SEITE = 4096;
    private const MAX_HOEHE = 160;
    private const MAX_BREITE = 800;

    /** @var array{breite: int, hoehe: int, version: int}|false|null */
    private static array|false|null $info = null;

    /** @return array{breite: int, hoehe: int, version: int}|null */
    public static function info(): ?array
    {
        if (self::$info === null) {
            self::$info = false;
            try {
                $z = Db::one("SELECT breite, hoehe, extract(epoch FROM geaendert)::bigint AS version FROM bild WHERE art = 'logo'");
                if ($z) {
                    self::$info = ['breite' => (int) $z['breite'], 'hoehe' => (int) $z['hoehe'], 'version' => (int) $z['version']];
                }
            } catch (\PDOException) {
            }
        }
        return self::$info ?: null;
    }

    /** Adresse des Logos oder null, wenn keines eingestellt ist. */
    public static function url(): ?string
    {
        if ($i = self::info()) {
            return '/logo.png?v=' . $i['version'];
        }
        return inhalt_datei('logo.png') ? '/logo.png' : null;
    }

    public static function daten(): ?string
    {
        $d = Db::value("SELECT daten FROM bild WHERE art = 'logo'");
        return $d === null ? null : Db::bytes($d);
    }

    /** Prüft und speichert ein hochgeladenes Bild; liefert eine Fehlermeldung oder null. */
    public static function speichern(array $datei): ?string
    {
        if (($datei['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return 'Bitte eine Bilddatei auswählen.';
        }
        if ($datei['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $datei['tmp_name'])) {
            return 'Das Hochladen hat nicht geklappt (höchstens 2 MB).';
        }
        if ((int) $datei['size'] > self::MAX_BYTES) {
            return 'Die Datei ist zu groß (höchstens 2 MB).';
        }
        $roh = (string) file_get_contents((string) $datei['tmp_name']);
        $i = @getimagesizefromstring($roh);
        if (!$i || !in_array($i[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)) {
            return 'Bitte ein Bild als PNG, JPG oder WebP hochladen.';
        }
        if ($i[0] < 1 || $i[1] < 1 || $i[0] > self::MAX_SEITE || $i[1] > self::MAX_SEITE) {
            return 'Das Bild ist zu groß (höchstens 4096 × 4096 Pixel).';
        }
        $quelle = @imagecreatefromstring($roh);
        if ($quelle === false) {
            return 'Das Bild konnte nicht gelesen werden.';
        }
        // Verkleinern (nie vergrößern), Transparenz erhalten
        $f = min(1, self::MAX_HOEHE / $i[1], self::MAX_BREITE / $i[0]);
        $b = max(1, (int) round($i[0] * $f));
        $h = max(1, (int) round($i[1] * $f));
        $ziel = imagecreatetruecolor($b, $h);
        imagealphablending($ziel, false);
        imagesavealpha($ziel, true);
        imagefill($ziel, 0, 0, imagecolorallocatealpha($ziel, 0, 0, 0, 127));
        imagecopyresampled($ziel, $quelle, 0, 0, 0, 0, $b, $h, $i[0], $i[1]);
        ob_start();
        imagepng($ziel, null, 9);
        $png = (string) ob_get_clean();
        Db::exec("INSERT INTO bild (art, daten, breite, hoehe, geaendert_von) VALUES ('logo', ?, ?, ?, ?)
                  ON CONFLICT (art) DO UPDATE SET daten = EXCLUDED.daten, breite = EXCLUDED.breite, hoehe = EXCLUDED.hoehe,
                  geaendert = now(), geaendert_von = EXCLUDED.geaendert_von",
            [new Bytes($png), $b, $h, Auth::id()]);
        self::$info = null;
        return null;
    }

    public static function loeschen(): void
    {
        Db::exec("DELETE FROM bild WHERE art = 'logo'");
        self::$info = null;
    }
}
