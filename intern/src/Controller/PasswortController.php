<?php

declare(strict_types=1);

namespace App\Controller;

use App\Anmeldeschutz;
use App\Core\Db;
use App\Core\View;
use App\Mailer;
use App\PasswortLink;

final class PasswortController
{
    public function vergessenForm(): void
    {
        View::render('auth/vergessen', ['mail' => Mailer::aktiv()], 'Passwort vergessen');
    }

    public function vergessen(): void
    {
        $email = Anmeldeschutz::kennung(feld('email', 200));
        // Immer dieselbe Antwort: verrät nicht, ob es das Konto gibt
        flash('ok', 'Falls ein Konto mit dieser E-Mail-Adresse existiert, wurde ein Link zum Zurücksetzen versendet. Er ist ' . max(10, env_int('LINK_MINUTEN', 60)) . ' Minuten gültig.');
        $m = $email === '' ? null : Db::one('SELECT id, vorname, email FROM mitglied WHERE lower(email) = ? AND aktiv AND passwort_hash IS NOT NULL', [$email]);
        // Bremse: höchstens ein Link je Konto alle 5 Minuten
        if ($m && !Db::value("SELECT 1 FROM passwort_link WHERE mitglied_id = ? AND zweck = 'reset' AND erstellt > now() - interval '5 minutes'", [$m['id']])) {
            $link = PasswortLink::erstellen((int) $m['id'], 'reset');
            try {
                Mailer::senden($m['email'], 'Passwort zurücksetzen', 'Passwort zurücksetzen',
                    "Hallo {$m['vorname']},\n\nüber den folgenden Link legen Sie ein neues Passwort fest. Der Link funktioniert nur einmal.\n\nFalls Sie das nicht angefordert haben, können Sie diese Mail ignorieren – Ihr bisheriges Passwort bleibt gültig.",
                    'Neues Passwort festlegen', $link);
                Db::log('passwort_link_gesendet', 'mitglied', (int) $m['id']);
            } catch (\Throwable $e) {
                error_log('Passwort-Link nicht versendet: ' . $e->getMessage());
            }
        }
        redirect('/login');
    }

    public function neuForm(): void
    {
        $token = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
        $link = PasswortLink::finden($token);
        if (!$link) {
            flash('fehler', 'Der Link ist ungültig, abgelaufen oder wurde schon benutzt. Bitte einen neuen anfordern.');
            redirect('/passwort/vergessen');
        }
        View::render('auth/passwort_neu', ['token' => $token, 'link' => $link, 'min' => passwort_min()], 'Passwort festlegen');
    }

    public function neu(): void
    {
        $token = is_string($_POST['t'] ?? null) ? $_POST['t'] : '';
        $link = PasswortLink::finden($token);
        if (!$link) {
            flash('fehler', 'Der Link ist ungültig, abgelaufen oder wurde schon benutzt. Bitte einen neuen anfordern.');
            redirect('/passwort/vergessen');
        }
        $p1 = is_string($_POST['passwort'] ?? null) ? $_POST['passwort'] : '';
        $p2 = is_string($_POST['passwort2'] ?? null) ? $_POST['passwort2'] : '';
        if ($fehler = passwort_fehler($p1, $p2)) {
            flash('fehler', $fehler);
            View::render('auth/passwort_neu', ['token' => $token, 'link' => $link, 'min' => passwort_min()], 'Passwort festlegen');
            return;
        }
        PasswortLink::einloesen($link, $p1);
        Db::exec('INSERT INTO protokoll (mitglied_id, aktion, objekt, objekt_id) VALUES (?, ?, ?, ?)',
            [$link['mitglied_id'], $link['zweck'] === 'einladung' ? 'einladung_angenommen' : 'passwort_zurueckgesetzt', 'mitglied', $link['mitglied_id']]);
        flash('ok', 'Das Passwort wurde gespeichert. Sie können sich jetzt anmelden.');
        redirect('/login');
    }
}
