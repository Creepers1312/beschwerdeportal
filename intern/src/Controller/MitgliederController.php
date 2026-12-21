<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Db;
use App\Core\HttpException;
use App\Core\View;
use App\Mitglieder;

final class MitgliederController
{
    public function index(): void
    {
        View::render('mitglieder/index', ['liste' => Mitglieder::alle()], 'Mitglieder');
    }

    public function form(int $id): void
    {
        $m = $id === 0 ? ['id' => 0, 'vorname' => '', 'nachname' => '', 'email' => '', 'rolle' => 'mitglied', 'aktiv' => true, 'benachrichtigen' => true, 'eingerichtet' => false]
            : (Mitglieder::holen($id) ?? throw HttpException::nichtGefunden('Mitglied'));
        View::render('mitglieder/form', ['m' => $m, 'link' => $_SESSION['einladungslink'][$id] ?? null], $id ? 'Mitglied bearbeiten' : 'Mitglied anlegen');
        unset($_SESSION['einladungslink'][$id]);
    }

    public function speichern(int $id): void
    {
        $alt = $id ? (Mitglieder::holen($id) ?? throw HttpException::nichtGefunden('Mitglied')) : null;
        $d = [
            'vorname' => feld('vorname', 100),
            'nachname' => feld('nachname', 100),
            'email' => mb_strtolower(feld('email', 200)),
            'rolle' => isset(Auth::ROLLEN[$_POST['rolle'] ?? '']) ? (string) $_POST['rolle'] : 'mitglied',
            'aktiv' => $id === 0 || ($_POST['aktiv'] ?? '') === '1',
            'benachrichtigen' => ($_POST['benachrichtigen'] ?? '') === '1',
        ];
        $fehler = match (true) {
            $d['vorname'] === '' || $d['nachname'] === '' => 'Bitte Vor- und Nachname angeben.',
            !filter_var($d['email'], FILTER_VALIDATE_EMAIL) => 'Bitte eine gültige E-Mail-Adresse angeben.',
            Mitglieder::emailVergeben($d['email'], $id) => 'Diese E-Mail-Adresse wird schon von einem anderen Konto benutzt.',
            $alt && $alt['rolle'] === 'admin' && $alt['aktiv'] && ($d['rolle'] !== 'admin' || !$d['aktiv']) && Mitglieder::andereAdmins($id) === 0
                => 'Es muss mindestens ein aktiver Administrator bleiben.',
            $id === Auth::id() && !$d['aktiv'] => 'Sie können Ihr eigenes Konto nicht deaktivieren.',
            default => null,
        };
        if ($fehler) {
            flash('fehler', $fehler);
            View::render('mitglieder/form', ['m' => ['id' => $id, 'eingerichtet' => $alt['eingerichtet'] ?? false] + $d, 'link' => null], $id ? 'Mitglied bearbeiten' : 'Mitglied anlegen');
            return;
        }
        if ($id === 0) {
            $id = (int) Db::value('INSERT INTO mitglied (vorname, nachname, email, rolle, benachrichtigen) VALUES (?, ?, ?, ?, ?) RETURNING id',
                [$d['vorname'], $d['nachname'], $d['email'], $d['rolle'], $d['benachrichtigen']]);
            Db::log('mitglied_angelegt', 'mitglied', $id, ['email' => $d['email'], 'rolle' => $d['rolle']]);
            $this->einladungMelden($id, Mitglieder::einladen($id), $d['email']);
        } else {
            Db::exec('UPDATE mitglied SET vorname = ?, nachname = ?, email = ?, rolle = ?, aktiv = ?, benachrichtigen = ? WHERE id = ?',
                [$d['vorname'], $d['nachname'], $d['email'], $d['rolle'], $d['aktiv'], $d['benachrichtigen'], $id]);
            $geaendert = array_keys(array_filter($d, fn ($v, $k) => $alt[$k] != $v, ARRAY_FILTER_USE_BOTH));
            Db::log('mitglied_geaendert', 'mitglied', $id, ['felder' => $geaendert]);
            if (!$d['aktiv']) {
                // Deaktiviert: offene Links verfallen, laufende Sitzungen enden
                Db::exec('UPDATE passwort_link SET benutzt = now() WHERE mitglied_id = ? AND benutzt IS NULL', [$id]);
            }
            flash('ok', 'Gespeichert.');
        }
        redirect('/mitglieder/' . $id);
    }

    public function einladen(int $id): void
    {
        $m = Mitglieder::holen($id) ?? throw HttpException::nichtGefunden('Mitglied');
        if (!$m['aktiv']) {
            throw new HttpException('Das Konto ist deaktiviert.', 409);
        }
        Db::log('einladung_erneut', 'mitglied', $id);
        $this->einladungMelden($id, Mitglieder::einladen($id), $m['email']);
        redirect('/mitglieder/' . $id);
    }

    private function einladungMelden(int $id, ?string $link, string $email): void
    {
        if ($link === null) {
            flash('ok', "Einladung an $email versendet. Der Link ist 7 Tage gültig.");
        } else {
            $_SESSION['einladungslink'][$id] = $link;
            flash('warn', 'Die Einladung konnte nicht per Mail versendet werden. Bitte den Link unten persönlich weitergeben.');
        }
    }
}
