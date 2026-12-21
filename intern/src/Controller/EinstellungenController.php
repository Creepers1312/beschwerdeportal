<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Db;
use App\Core\View;
use App\Konfiguration;
use App\Logo;
use App\Mailer;

/**
 * Erscheinungsbild (Rolle „Einstellungen“) und E-Mail-Versand (nur Administratoren: über den Mailserver laufen auch
 * die Links für „Passwort vergessen“ – wer ihn umlenkt, könnte sonst fremde Konten übernehmen).
 */
final class EinstellungenController
{
    public function index(): void
    {
        $mail = Konfiguration::mail();
        View::render('einstellungen/index', [
            'mail' => $mail,
            'mailOberflaeche' => Konfiguration::mailAusOberflaeche(),
            'passwortGespeichert' => $mail['passwort'] !== '',
            'geheim' => Konfiguration::geheimMoeglich(),
            'farbe' => Konfiguration::farbe(),
            'farbeEigen' => Konfiguration::get('farbe') !== null,
            'logo' => Logo::url(),
            'logoEigen' => Logo::info() !== null,
        ], 'Einstellungen');
    }

    public function mail(): void
    {
        $host = feld('host', 200);
        $port = (int) feld('port', 5);
        $sicherheit = feld('sicherheit', 20);
        $user = feld('user', 200);
        $from = mb_strtolower(feld('from', 200));
        $fehler = match (true) {
            $host === '' || !preg_match('/^[A-Za-z0-9.\-]+$/', $host) => 'Bitte den Mailserver angeben (Name oder IP-Adresse).',
            $port < 1 || $port > 65535 => 'Bitte einen gültigen Port angeben (meist 25, 465 oder 587).',
            !isset(Konfiguration::SICHERHEIT[$sicherheit]) => 'Bitte die Verschlüsselung auswählen.',
            $from !== '' && !filter_var($from, FILTER_VALIDATE_EMAIL) => 'Bitte eine gültige Absenderadresse angeben.',
            default => null,
        };
        $passwort = (string) ($_POST['passwort'] ?? '');
        if (!$fehler && $passwort !== '' && !Konfiguration::geheimMoeglich()) {
            $fehler = 'Das Passwort kann nicht gespeichert werden: APP_KEY fehlt in der .env. Auf dem Server ./deploy.sh ausführen.';
        }
        if ($fehler) {
            flash('fehler', $fehler);
            redirect('/einstellungen');
        }
        Db::transaction(function () use ($host, $port, $sicherheit, $user, $from, $passwort): void {
            $alt = Konfiguration::mail();
            Konfiguration::setzen('mail.host', $host);
            Konfiguration::setzen('mail.port', (string) $port);
            Konfiguration::setzen('mail.sicherheit', $sicherheit);
            Konfiguration::setzen('mail.user', $user);
            Konfiguration::setzen('mail.from', $from);
            if (($_POST['passwort_loeschen'] ?? '') === '1' || $user === '') {
                Konfiguration::setzen('mail.passwort', null);
            } elseif ($passwort !== '') {
                Konfiguration::setzen('mail.passwort', Konfiguration::verschluesseln(mb_substr($passwort, 0, 500)));
            } elseif ($alt['passwort'] !== '' && [$alt['host'], $alt['port'], $alt['user'], $alt['sicherheit']] === [$host, $port, $user, $sicherheit]) {
                // Gleicher Server, gleiches Konto: gespeichertes Passwort (bzw. das aus der .env) behalten
                if (Konfiguration::get('mail.passwort') === null) {
                    Konfiguration::setzen('mail.passwort', Konfiguration::verschluesseln($alt['passwort']));
                }
            } else {
                // Anderer Server oder anderes Konto: das alte Passwort nie an einen neuen Server schicken
                Konfiguration::setzen('mail.passwort', null);
            }
        });
        Db::log('einstellungen_mail', null, null, ['host' => $host, 'port' => $port]);
        flash('ok', 'E-Mail-Einstellungen gespeichert. Mit „Testmail senden“ prüfen.');
        redirect('/einstellungen');
    }

    public function mailZuruecksetzen(): void
    {
        foreach (['host', 'port', 'sicherheit', 'user', 'passwort', 'from'] as $k) {
            Konfiguration::setzen("mail.$k", null);
        }
        Db::log('einstellungen_mail_env');
        flash('ok', 'E-Mail-Versand nutzt wieder die Werte aus der .env.');
        redirect('/einstellungen');
    }

    public function mailTest(): void
    {
        $an = (string) Auth::user()['email'];
        try {
            Mailer::senden($an, 'Testmail – ' . app_name(), 'Der Mailversand funktioniert',
                'Diese Testmail wurde unter Einstellungen › E-Mail angefordert. Benachrichtigungen über neue Beschwerden, Einladungen und „Passwort vergessen“ kommen so an.',
                'Portal öffnen', app_url('/'), 'Testmail');
            flash('ok', "Testmail an $an versendet.");
        } catch (\Throwable $e) {
            flash('fehler', 'Versand fehlgeschlagen: ' . mb_substr($e->getMessage(), 0, 200));
        }
        redirect('/einstellungen');
    }

    public function logo(): void
    {
        $fehler = Logo::speichern($_FILES['logo'] ?? []);
        if ($fehler) {
            flash('fehler', $fehler);
        } else {
            Db::log('einstellungen_logo');
            flash('ok', 'Logo gespeichert.');
        }
        redirect('/einstellungen');
    }

    public function logoLoeschen(): void
    {
        Logo::loeschen();
        Db::log('einstellungen_logo_entfernt');
        flash('ok', 'Logo entfernt.');
        redirect('/einstellungen');
    }

    public function farbe(): void
    {
        $f = trim((string) ($_POST['farbe'] ?? ''));
        if (($_POST['standard'] ?? '') === '1') {
            Konfiguration::setzen('farbe', null);
            flash('ok', 'Standardfarbe wiederhergestellt.');
        } elseif (!Konfiguration::farbeGueltig($f)) {
            flash('fehler', 'Bitte eine Farbe im Format #rrggbb angeben.');
        } else {
            Konfiguration::setzen('farbe', strtolower($f));
            flash('ok', 'Farbe gespeichert.');
        }
        Db::log('einstellungen_farbe', null, null, ['farbe' => Konfiguration::get('farbe')]);
        redirect('/einstellungen');
    }
}
