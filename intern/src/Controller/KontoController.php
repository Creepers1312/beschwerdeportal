<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Db;
use App\Core\View;

final class KontoController
{
    public function index(): void
    {
        $m = Db::one('SELECT vorname, nachname, email, benachrichtigen, admin FROM mitglied WHERE id = ?', [Auth::id()]);
        View::render('konto/index', ['m' => $m, 'min' => passwort_min()], 'Mein Konto');
    }

    public function passwort(): void
    {
        $alt = is_string($_POST['alt'] ?? null) ? $_POST['alt'] : '';
        $p1 = is_string($_POST['passwort'] ?? null) ? $_POST['passwort'] : '';
        $p2 = is_string($_POST['passwort2'] ?? null) ? $_POST['passwort2'] : '';
        $hash = (string) Db::value('SELECT passwort_hash FROM mitglied WHERE id = ?', [Auth::id()]);
        if (!password_verify($alt, $hash)) {
            flash('fehler', 'Das bisherige Passwort ist nicht korrekt.');
        } elseif ($fehler = passwort_fehler($p1, $p2)) {
            flash('fehler', $fehler);
        } else {
            // abmelden_vor beendet Sitzungen auf anderen Geräten; diese Sitzung bleibt gültig
            Db::exec('UPDATE mitglied SET passwort_hash = ?, abmelden_vor = now() WHERE id = ?', [password_hash($p1, PASSWORD_DEFAULT), Auth::id()]);
            $_SESSION['angemeldet_um'] = microtime(true) + 1;
            Db::log('passwort_geaendert', 'mitglied', Auth::id());
            flash('ok', 'Passwort geändert. Andere Geräte werden abgemeldet.');
        }
        redirect('/konto');
    }

    public function benachrichtigung(): void
    {
        $an = ($_POST['benachrichtigen'] ?? '') === '1';
        Db::exec('UPDATE mitglied SET benachrichtigen = ? WHERE id = ?', [$an, Auth::id()]);
        flash('ok', $an ? 'Sie erhalten eine Mail, wenn neue Beschwerden eingehen.' : 'Keine Mails mehr bei neuen Beschwerden.');
        redirect('/konto');
    }
}
