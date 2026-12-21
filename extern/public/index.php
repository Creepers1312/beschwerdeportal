<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/funktionen.php';

const BETREFF_MAX = 200;
const BESCHWERDE_MAX = 20000;
const MIN_SEKUNDEN = 3;

header('Cache-Control: no-store');
$pfad = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    switch ("$methode $pfad") {
        case 'GET /':
            formular_vorbereiten();
            seite('formular', ['betreff' => '', 'beschwerde' => '', 'fehler' => null]);

        case 'POST /':
            sitzung();
            $betreff = feld('betreff', BETREFF_MAX);
            $beschwerde = feld('beschwerde', BESCHWERDE_MAX);
            $token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';
            $formular = function (?string $fehler, int $status = 422) use ($betreff, $beschwerde): never {
                formular_vorbereiten();
                seite('formular', ['betreff' => $betreff, 'beschwerde' => $beschwerde, 'fehler' => $fehler], $status);
            };

            if (empty($_SESSION['token']) || !hash_equals($_SESSION['token'], $token)) {
                $formular('Das Formular ist abgelaufen. Ihr Text ist erhalten – bitte einfach erneut absenden. / The form has expired, please submit again.', 403);
            }
            // Falle für Programme: das Feld ist für Menschen unsichtbar
            if (($_POST['website'] ?? '') !== '' || time() - (int) ($_SESSION['start'] ?? time()) < MIN_SEKUNDEN) {
                $formular('Bitte prüfen Sie Ihre Eingaben und senden Sie das Formular erneut. / Please check your input and try again.');
            }
            if ($betreff === '' || $beschwerde === '') {
                $formular('Bitte Betreff und Beschwerde ausfüllen. / Please fill in subject and complaint.');
            }
            if (($_POST['datenschutz'] ?? '') !== 'ja') {
                $formular('Bitte bestätigen Sie die Datenschutzerklärung. / Please accept the privacy policy.');
            }
            if (!mensch_geprueft()) {
                $formular('Die Sicherheitsprüfung ist fehlgeschlagen. Ihr Text ist erhalten – bitte erneut absenden. / The security check failed, please submit again.');
            }
            if (!einreichen($betreff, $beschwerde)) {
                $formular('Im Moment gehen sehr viele Beschwerden ein. Bitte versuchen Sie es in einer Stunde erneut. / Too many submissions right now, please try again later.', 429);
            }
            sitzung_beenden();
            weiter('/danke');

        case 'GET /farbe.css':
            // Akzentfarbe – als Datei, weil die CSP keine Inline-Styles erlaubt
            header('Content-Type: text/css; charset=utf-8');
            header('Cache-Control: public, max-age=' . (isset($_GET['v']) ? 31536000 : 300));
            echo ($f = akzent()) ? ":root { --akzent: $f; }\n" : "/* Standardfarbe */\n";
            exit;

        case 'GET /logo.png':
            $daten = null;
            if (erscheinungsbild()['logo_version']) {
                $daten = db()->query('SELECT logo_lesen()')->fetchColumn();
                $daten = is_resource($daten) ? stream_get_contents($daten) : $daten;
            }
            $datei = $daten ? null : inhalt_datei('logo.png');
            if (!$daten && !$datei) {
                seite('fehler', ['meldung' => 'Seite nicht gefunden. / Page not found.'], 404);
            }
            header('Content-Type: image/png');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: public, max-age=' . (isset($_GET['v']) ? 31536000 : 300));
            $datei ? readfile($datei) : print($daten);
            exit;

        case 'GET /danke':
            seite('danke');

        case 'GET /datenschutz':
            seite('datenschutz');

        case 'GET /anonymitaet':
            seite('anonymitaet');

        default:
            seite('fehler', ['meldung' => 'Seite nicht gefunden. / Page not found.'], 404);
    }
} catch (Throwable $e) {
    // Ins Fehlerprotokoll nur die Meldung – nie Eingaben oder Anfragedaten
    error_log('Beschwerdeportal extern: ' . get_class($e) . ': ' . $e->getMessage());
    seite('fehler', ['meldung' => 'Die Beschwerde konnte gerade nicht gespeichert werden. Bitte versuchen Sie es später erneut. / Your complaint could not be saved, please try again later.'], 503);
}
