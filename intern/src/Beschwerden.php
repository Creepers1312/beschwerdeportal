<?php

declare(strict_types=1);

namespace App;

use App\Core\Bytes;
use App\Core\Db;
use App\Core\HttpException;

final class Beschwerden
{
    /** Liste für das Dashboard, Betreff entschlüsselt. */
    public static function liste(string $status, int $ich): array
    {
        $zeilen = Db::all("
            SELECT b.id, b.eingang, b.betreff, b.status, b.abgeschlossen_am, b.quelle,
                   b.zustaendig_id, z.vorname || ' ' || z.nachname AS zustaendig,
                   EXISTS (SELECT 1 FROM beschwerde_gelesen g WHERE g.beschwerde_id = b.id AND g.mitglied_id = :ich) AS gelesen,
                   (SELECT string_agg(m.vorname || ' ' || m.nachname, ', ' ORDER BY g.zeit)
                      FROM beschwerde_gelesen g JOIN mitglied m ON m.id = g.mitglied_id WHERE g.beschwerde_id = b.id) AS gelesen_von,
                   (SELECT count(*) FROM beschwerde_gelesen g WHERE g.beschwerde_id = b.id) AS gelesen_anzahl,
                   (SELECT count(*) FROM kommentar k WHERE k.beschwerde_id = b.id) AS kommentare
            FROM beschwerde b
            LEFT JOIN mitglied z ON z.id = b.zustaendig_id
            WHERE b.status = :status
            ORDER BY " . ($status === 'offen' ? 'b.eingang, b.id' : 'b.abgeschlossen_am DESC, b.id DESC'), ['ich' => $ich, 'status' => $status]);
        foreach ($zeilen as &$z) {
            $z['betreff'] = Krypto::entschluesseln(Db::bytes($z['betreff']));
        }
        return $zeilen;
    }

    public static function anzahl(): array
    {
        $r = Db::one("SELECT count(*) FILTER (WHERE status = 'offen') AS offen, count(*) FILTER (WHERE status = 'abgeschlossen') AS abgeschlossen FROM beschwerde");
        return ['offen' => (int) $r['offen'], 'abgeschlossen' => (int) $r['abgeschlossen']];
    }

    public static function ungelesen(int $ich): int
    {
        return (int) Db::value("SELECT count(*) FROM beschwerde b WHERE b.status = 'offen'
                                AND NOT EXISTS (SELECT 1 FROM beschwerde_gelesen g WHERE g.beschwerde_id = b.id AND g.mitglied_id = ?)", [$ich]);
    }

    public static function holen(int $id): array
    {
        $b = Db::one("SELECT b.*, z.vorname || ' ' || z.nachname AS zustaendig FROM beschwerde b LEFT JOIN mitglied z ON z.id = b.zustaendig_id WHERE b.id = ?", [$id]);
        if (!$b) {
            throw HttpException::nichtGefunden('Beschwerde');
        }
        $b['betreff'] = Krypto::entschluesseln(Db::bytes($b['betreff']));
        $b['inhalt'] = Krypto::entschluesseln(Db::bytes($b['inhalt']));
        return $b;
    }

    public static function kommentare(int $id): array
    {
        $k = Db::all("SELECT k.id, k.text, k.erstellt, k.mitglied_id, coalesce(m.vorname || ' ' || m.nachname, 'gelöschtes Konto') AS von
                      FROM kommentar k LEFT JOIN mitglied m ON m.id = k.mitglied_id WHERE k.beschwerde_id = ? ORDER BY k.id", [$id]);
        foreach ($k as &$z) {
            $z['text'] = Krypto::entschluesseln(Db::bytes($z['text']));
        }
        return $k;
    }

    public static function gelesenVon(int $id): array
    {
        return Db::all("SELECT m.vorname || ' ' || m.nachname AS name, g.zeit FROM beschwerde_gelesen g JOIN mitglied m ON m.id = g.mitglied_id
                        WHERE g.beschwerde_id = ? ORDER BY g.zeit", [$id]);
    }

    public static function alsGelesen(int $id, int $ich): void
    {
        Db::exec('INSERT INTO beschwerde_gelesen (beschwerde_id, mitglied_id) VALUES (?, ?) ON CONFLICT DO NOTHING', [$id, $ich]);
    }

    public static function alsUngelesen(int $id, int $ich): void
    {
        Db::exec('DELETE FROM beschwerde_gelesen WHERE beschwerde_id = ? AND mitglied_id = ?', [$id, $ich]);
    }

    public static function kommentieren(int $id, int $ich, string $text): void
    {
        Db::exec('INSERT INTO kommentar (beschwerde_id, mitglied_id, text) VALUES (?, ?, ?)', [$id, $ich, new Bytes(Krypto::verschluesseln($text))]);
    }

    /** Für Tests und den Import: Beschwerde direkt anlegen (der externe Teil nutzt beschwerde_einreichen()). */
    public static function anlegen(string $betreff, string $inhalt, ?string $eingang = null, string $quelle = 'portal'): int
    {
        return (int) Db::value('INSERT INTO beschwerde (betreff, inhalt, eingang, quelle, benachrichtigt) VALUES (?, ?, coalesce(CAST(? AS date), current_date), ?, ?) RETURNING id',
            [new Bytes(Krypto::verschluesseln($betreff)), new Bytes(Krypto::verschluesseln($inhalt)), $eingang, $quelle, $quelle === 'import']);
    }
}
