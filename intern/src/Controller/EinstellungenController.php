<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Db;
use App\Core\View;
use App\Konfiguration;
use App\Logo;
use App\Mailer;
use App\Rechtliches;
use App\Sicherungen;

/**
 * Einstellungen: Übersicht mit Kacheln und je eine Seite für E-Mail-Versand, Sicherungen, Erscheinungsbild und
 * Datenschutz, Rechtliche Angaben. Erscheinungsbild und Rechtliche Angaben ab Rolle „Einstellungen“; Mailserver und Sicherungen nur Administratoren (über den
 * Mailserver laufen die Links für „Passwort vergessen“ – wer ihn umlenkt, könnte sonst fremde Konten übernehmen).
 */
final class EinstellungenController
{
    public function index(): void
    {
        $admin = Auth::admin();
        $gruppen = [];
        if ($admin) {
            $m = Db::one('SELECT count(*) FILTER (WHERE aktiv AND passwort_hash IS NOT NULL) AS aktiv,
                                 count(*) FILTER (WHERE aktiv AND passwort_hash IS NULL) AS eingeladen FROM mitglied');
            $fehl = (int) Db::value("SELECT count(*) FROM anmeldeversuch WHERE NOT erfolg AND zeit > now() - interval '24 hours'");
            $gestoert = Db::all('SELECT name FROM dienst_status WHERE NOT ok ORDER BY name');
            $gruppen['Konten und Zugriff'] = [
                ['/mitglieder', 'Mitglieder & Rollen', (int) $m['aktiv'] . ' aktiv' . ($m['eingeladen'] ? ' · ' . (int) $m['eingeladen'] . ' eingeladen' : ''), false],
                ['/protokoll', 'Anmeldeschutz', match ($fehl) { 0 => 'Keine Fehlversuche in 24 Std.', 1 => '1 Fehlversuch in 24 Std.', default => "$fehl Fehlversuche in 24 Std." }, $fehl >= 30],
                ['/protokoll', 'Protokoll & Zustand', $gestoert ? 'Fehler: ' . implode(', ', array_column($gestoert, 'name')) : 'Wer hat wann was getan · alle Dienste in Ordnung', (bool) $gestoert],
            ];
        }
        $system = [];
        if ($admin) {
            $mail = Konfiguration::mail();
            $system[] = ['/einstellungen/mail', 'E-Mail-Versand', Mailer::aktiv() ? 'Aktiv · ' . $mail['host'] : 'Aus – es werden keine Mails versendet', !Mailer::aktiv()];
            $liste = Sicherungen::liste();
            $dienst = Sicherungen::dienst();
            $system[] = ['/einstellungen/sicherungen', 'Sicherungen',
                ($liste ? 'Letzte: ' . fmt_dt($liste[0]['erstellt']) . ' · ' . count($liste) . ' vorhanden' : 'Noch keine Sicherung')
                . ($dienst && !$dienst['ok'] ? ' · Fehler' : ''),
                !$liste || ($dienst && !$dienst['ok'])];
        }
        $teile = [Logo::info() ? 'Eigenes Logo' : 'Kein Logo', Konfiguration::farbe() ? 'Hausfarbe' : 'Standardfarbe'];
        if (Logo::info('symbol')) {
            $teile[] = 'Web-Symbol';
        }
        $system[] = ['/einstellungen/erscheinungsbild', 'Erscheinungsbild', implode(' · ', $teile), false];
        $fehlt = Rechtliches::fehlt();
        $system[] = ['/einstellungen/rechtliches', 'Rechtliche Angaben', $fehlt ? 'Fehlt: ' . implode(', ', $fehlt) : 'Impressum und Verantwortlicher eingetragen', (bool) $fehlt];
        $monate = env_int('AUFBEWAHRUNG_MONATE', 24);
        $system[] = ['/einstellungen/datenschutz', 'Datenschutz', $monate > 0 ? "Abgeschlossene Beschwerden werden nach $monate Monaten gelöscht" : 'Keine automatische Löschfrist', $monate <= 0];
        $gruppen['System'] = $system;
        View::render('einstellungen/index', ['gruppen' => $gruppen], 'Einstellungen');
    }

    public function mailSeite(): void
    {
        $mail = Konfiguration::mail();
        View::render('einstellungen/mail', [
            'mail' => $mail,
            'mailOberflaeche' => Konfiguration::mailAusOberflaeche(),
            'passwortGespeichert' => $mail['passwort'] !== '',
            'geheim' => Konfiguration::geheimMoeglich(),
            'zeiten' => (string) env('BENACHRICHTIGUNG_ZEITEN', '08:00,12:00,16:00'),
        ], 'E-Mail-Versand');
    }

    public function erscheinungsbild(): void
    {
        View::render('einstellungen/erscheinungsbild', [
            'farbe' => Konfiguration::farbe(),
            'farbeEigen' => Konfiguration::get('farbe') !== null,
            'logo' => Logo::url(),
            'logoEigen' => Logo::info() !== null,
            'symbol' => Logo::symbolUrl(),
            'symbolEigen' => Logo::info('symbol') !== null,
        ], 'Erscheinungsbild');
    }

    public function datenschutz(): void
    {
        View::render('einstellungen/datenschutz', [
            'aufbewahrung' => env_int('AUFBEWAHRUNG_MONATE', 24),
            'protokoll' => max(30, env_int('PROTOKOLL_TAGE', 365)),
            'zeiten' => (string) env('BENACHRICHTIGUNG_ZEITEN', '08:00,12:00,16:00'),
            'sitzung' => env_int('SITZUNG_MINUTEN', 30),
            'sicherungVerschluesselt' => Sicherungen::verschluesselt(),
        ], 'Datenschutz');
    }

    // ------------------------------------------------------------ Rechtliche Angaben

    public function rechtliches(): void
    {
        View::render('einstellungen/rechtliches', [
            'werte' => Rechtliches::alle(),
            'fehlt' => Rechtliches::fehlt(),
            'eigenesImpressum' => inhalt_datei('impressum.html') !== null,
            'eigeneDatenschutz' => inhalt_datei('datenschutz.html') !== null,
            'formular' => rtrim((string) env('EXTERN_URL', ''), '/'),
        ], 'Rechtliche Angaben');
    }

    public function rechtlichesSpeichern(): void
    {
        [$werte, $fehler] = Rechtliches::pruefen($_POST);
        if ($fehler !== null) {
            flash('fehler', $fehler);
        } else {
            Db::transaction(function () use ($werte): void {
                foreach ($werte as $name => $wert) {
                    Konfiguration::setzen('recht.' . $name, $wert);
                }
            });
            Db::log('einstellungen_rechtliches', null, null, ['felder' => array_keys(array_filter($werte, fn ($w) => $w !== null))]);
            flash('ok', 'Rechtliche Angaben gespeichert. Sie gelten sofort im Formular.');
        }
        redirect('/einstellungen/rechtliches');
    }

    // ------------------------------------------------------------ Sicherungen

    public function sicherungen(): void
    {
        View::render('einstellungen/sicherungen', [
            'liste' => Sicherungen::liste(),
            'dienst' => Sicherungen::dienst(),
            'zeit' => Sicherungen::zeit(),
            'aufheben' => Sicherungen::aufheben(),
            'verschluesselt' => Sicherungen::verschluesselt(),
            'angefordert' => Sicherungen::angefordert(),
        ], 'Sicherungen');
    }

    public function sicherungenSpeichern(): void
    {
        $aktiv = ($_POST['aktiv'] ?? '') === '1';
        $zeit = trim((string) ($_POST['zeit'] ?? ''));
        $aufheben = (int) ($_POST['aufheben'] ?? 0);
        if ($aktiv && !Sicherungen::zeitGueltig($zeit)) {
            flash('fehler', 'Bitte eine Uhrzeit im Format HH:MM angeben.');
        } elseif ($aufheben < Sicherungen::AUFHEBEN_MIN || $aufheben > Sicherungen::AUFHEBEN_MAX) {
            flash('fehler', sprintf('Bitte zwischen %d und %d Sicherungen aufheben.', Sicherungen::AUFHEBEN_MIN, Sicherungen::AUFHEBEN_MAX));
        } else {
            Konfiguration::setzen('sicherung.zeit', $aktiv ? $zeit : 'aus');
            Konfiguration::setzen('sicherung.aufheben', (string) $aufheben);
            Db::log('einstellungen_sicherung', null, null, ['zeit' => $aktiv ? $zeit : 'aus', 'aufheben' => $aufheben]);
            flash('ok', 'Zeitplan gespeichert.');
        }
        redirect('/einstellungen/sicherungen');
    }

    public function sicherungJetzt(): void
    {
        Sicherungen::anfordern();
        Db::log('sicherung_angefordert');
        flash('ok', 'Sicherung angefordert – sie erscheint in weniger als einer Minute in der Liste.');
        redirect('/einstellungen/sicherungen');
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
            redirect('/einstellungen/mail');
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
        redirect('/einstellungen/mail');
    }

    public function mailZuruecksetzen(): void
    {
        foreach (['host', 'port', 'sicherheit', 'user', 'passwort', 'from'] as $k) {
            Konfiguration::setzen("mail.$k", null);
        }
        Db::log('einstellungen_mail_env');
        flash('ok', 'E-Mail-Versand nutzt wieder die Werte aus der .env.');
        redirect('/einstellungen/mail');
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
        redirect('/einstellungen/mail');
    }

    public function logo(): void
    {
        $this->bildSpeichern('logo', 'Logo');
    }

    public function logoLoeschen(): void
    {
        $this->bildLoeschen('logo', 'Logo');
    }

    public function symbol(): void
    {
        $this->bildSpeichern('symbol', 'Web-Symbol');
    }

    public function symbolLoeschen(): void
    {
        $this->bildLoeschen('symbol', 'Web-Symbol');
    }

    private function bildSpeichern(string $art, string $name): void
    {
        $fehler = Logo::speichern($_FILES[$art] ?? [], $art);
        if ($fehler) {
            flash('fehler', $fehler);
        } else {
            Db::log('einstellungen_' . $art);
            flash('ok', "$name gespeichert.");
        }
        redirect('/einstellungen/erscheinungsbild');
    }

    private function bildLoeschen(string $art, string $name): void
    {
        Logo::loeschen($art);
        Db::log('einstellungen_' . $art . '_entfernt');
        flash('ok', "$name entfernt.");
        redirect('/einstellungen/erscheinungsbild');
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
        redirect('/einstellungen/erscheinungsbild');
    }
}
