<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Db;
use App\Core\View;

final class AuthController
{
    public function form(): void
    {
        if (Auth::user()) {
            redirect('/');
        }
        if (!Db::value('SELECT 1 FROM mitglied LIMIT 1')) {
            flash('warn', 'Es gibt noch kein Konto. Auf dem Server anlegen mit: ./deploy.sh admin');
        }
        View::render('auth/login', ['email' => ''], 'Anmeldung');
    }

    public function login(): void
    {
        $email = feld('email', 200);
        $passwort = is_string($_POST['passwort'] ?? null) ? $_POST['passwort'] : '';
        if (Auth::attempt($email, $passwort)) {
            $ziel = $_SESSION['nach_login'] ?? '/';
            unset($_SESSION['nach_login']);
            redirect(is_string($ziel) ? $ziel : '/');
        }
        if (Auth::$warten > 0) {
            flash('fehler', 'Zu viele Fehlversuche. Bitte in ' . (Auth::$warten >= 60 ? ceil(Auth::$warten / 60) . ' Minuten' : Auth::$warten . ' Sekunden') . ' erneut versuchen.');
        } else {
            flash('fehler', 'Anmeldung fehlgeschlagen: E-Mail oder Passwort ist nicht korrekt.');
        }
        http_response_code(401);
        View::render('auth/login', ['email' => $email], 'Anmeldung');
    }

    public function logout(): void
    {
        Db::log('logout', 'mitglied', Auth::id());
        Auth::logout();
        flash('ok', 'Sie wurden abgemeldet.');
        redirect('/login');
    }
}
