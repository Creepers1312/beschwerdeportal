<?php

declare(strict_types=1);

namespace App\Controller;

use App\Beschwerden;
use App\Core\Auth;
use App\Core\Db;
use App\Core\HttpException;
use App\Core\View;

final class BeschwerdeController
{
    public function index(): void
    {
        $status = ($_GET['status'] ?? '') === 'abgeschlossen' ? 'abgeschlossen' : 'offen';
        $filter = in_array($_GET['filter'] ?? '', ['ungelesen', 'meine', 'frei'], true) ? $_GET['filter'] : 'alle';
        $suche = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        $ich = (int) Auth::id();

        $alle = Beschwerden::liste($status, $ich);
        // Betreffe sind verschlüsselt gespeichert – gesucht wird deshalb erst nach dem Entschlüsseln
        if ($suche !== '') {
            $alle = array_values(array_filter($alle, fn ($b) => mb_stripos($b['betreff'], $suche) !== false
                || (ctype_digit(ltrim($suche, '#')) && (int) ltrim($suche, '#') === (int) $b['id'])));
        }
        $passt = [
            'alle' => fn ($b) => true,
            'ungelesen' => fn ($b) => !$b['gelesen'],
            'meine' => fn ($b) => (int) $b['zustaendig_id'] === $ich,
            'frei' => fn ($b) => !$b['zustaendig_id'],
        ];
        $zahlen = array_map(fn ($f) => count(array_filter($alle, $f)), $passt);

        View::render('beschwerden/index', [
            'status' => $status,
            'filter' => $filter,
            'suche' => $suche,
            'liste' => array_values(array_filter($alle, $passt[$filter])),
            'zahlen' => $zahlen,
            'anzahl' => Beschwerden::anzahl(),
        ], $status === 'offen' ? 'Offene Beschwerden' : 'Abgeschlossene Beschwerden');
    }

    public function zeigen(int $id): void
    {
        $b = Beschwerden::holen($id);
        Beschwerden::alsGelesen($id, (int) Auth::id());
        Db::log('beschwerde_geoeffnet', 'beschwerde', $id);
        header('Cache-Control: no-store');
        View::render('beschwerden/zeigen', [
            'b' => $b,
            'kommentare' => Beschwerden::kommentare($id),
            'gelesen' => Beschwerden::gelesenVon($id),
            'aufbewahrung' => env_int('AUFBEWAHRUNG_MONATE', 24),
        ], 'Beschwerde Nr. ' . $id);
    }

    public function kommentieren(int $id): void
    {
        $b = Beschwerden::holen($id);
        $text = feld('text', 20000);
        if ($text === '') {
            flash('fehler', 'Der Kommentar ist leer.');
        } elseif ($b['status'] !== 'offen') {
            flash('fehler', 'Abgeschlossene Beschwerden können nicht mehr kommentiert werden. Bitte zuerst wieder öffnen.');
        } else {
            Beschwerden::kommentieren($id, (int) Auth::id(), $text);
            Db::log('kommentar_gespeichert', 'beschwerde', $id);
            flash('ok', 'Kommentar gespeichert.');
        }
        redirect('/beschwerden/' . $id . '#kommentare');
    }

    public function uebernehmen(int $id): void
    {
        $this->offen($id);
        Db::exec('UPDATE beschwerde SET zustaendig_id = ? WHERE id = ?', [Auth::id(), $id]);
        Db::log('beschwerde_uebernommen', 'beschwerde', $id);
        flash('ok', 'Sie sind jetzt für die Beschwerde zuständig.');
        redirect('/beschwerden/' . $id);
    }

    public function abgeben(int $id): void
    {
        $this->offen($id);
        Db::exec('UPDATE beschwerde SET zustaendig_id = NULL WHERE id = ?', [$id]);
        Db::log('beschwerde_abgegeben', 'beschwerde', $id);
        flash('ok', 'Zuständigkeit aufgehoben.');
        redirect('/beschwerden/' . $id);
    }

    public function abschliessen(int $id): void
    {
        $this->offen($id);
        Db::exec("UPDATE beschwerde SET status = 'abgeschlossen', abgeschlossen_am = now() WHERE id = ?", [$id]);
        Db::log('beschwerde_abgeschlossen', 'beschwerde', $id);
        flash('ok', 'Beschwerde Nr. ' . $id . ' wurde abgeschlossen.');
        redirect('/');
    }

    public function oeffnen(int $id): void
    {
        Beschwerden::holen($id);
        Db::exec("UPDATE beschwerde SET status = 'offen', abgeschlossen_am = NULL WHERE id = ?", [$id]);
        Db::log('beschwerde_wieder_geoeffnet', 'beschwerde', $id);
        flash('ok', 'Beschwerde Nr. ' . $id . ' ist wieder offen.');
        redirect('/beschwerden/' . $id);
    }

    public function ungelesen(int $id): void
    {
        Beschwerden::alsUngelesen($id, (int) Auth::id());
        flash('ok', 'Als ungelesen markiert.');
        redirect('/');
    }

    public function loeschen(int $id): void
    {
        $b = Beschwerden::holen($id);
        if ($b['status'] !== 'abgeschlossen') {
            throw new HttpException('Nur abgeschlossene Beschwerden können gelöscht werden.', 409);
        }
        if (($_POST['bestaetigt'] ?? '') !== 'ja') {
            flash('fehler', 'Bitte das Löschen mit dem Häkchen bestätigen.');
            redirect('/beschwerden/' . $id);
        }
        Db::exec('DELETE FROM beschwerde WHERE id = ?', [$id]);
        Db::log('beschwerde_geloescht', 'beschwerde', $id);
        flash('ok', 'Beschwerde Nr. ' . $id . ' wurde endgültig gelöscht.');
        redirect('/?status=abgeschlossen');
    }

    private function offen(int $id): void
    {
        if (Beschwerden::holen($id)['status'] !== 'offen') {
            throw new HttpException('Die Beschwerde ist abgeschlossen. Bitte zuerst wieder öffnen.', 409);
        }
    }
}
