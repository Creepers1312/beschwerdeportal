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

        case 'GET /captcha.png':
            sitzung();
            if (empty($_SESSION['captcha'])) {
                http_response_code(404);
                exit;
            }
            captcha_bild($_SESSION['captcha']);
            exit;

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
                $formular('Das Formular ist abgelaufen. Ihr Text ist erhalten – bitte das neue Bild abtippen und erneut absenden. / The form has expired, please try again.', 403);
            }
            if (isset($_POST['neues_bild'])) {
                $formular(null, 200);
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
            $eingabe = strtoupper(preg_replace('/\s+/', '', (string) ($_POST['captcha'] ?? '')) ?? '');
            if (empty($_SESSION['captcha']) || !hash_equals((string) $_SESSION['captcha'], $eingabe)) {
                $formular('Die Zeichen aus dem Bild stimmen nicht. Bitte das neue Bild abtippen. / The characters do not match, please try the new image.');
            }
            if (!einreichen($betreff, $beschwerde)) {
                $formular('Im Moment gehen sehr viele Beschwerden ein. Bitte versuchen Sie es in einer Stunde erneut. / Too many submissions right now, please try again later.', 429);
            }
            sitzung_beenden();
            weiter('/danke');

        case 'GET /farbe.css':
            // Akzentfarbe aus der .env – als Datei, weil die CSP keine Inline-Styles erlaubt
            header('Content-Type: text/css; charset=utf-8');
            header('Cache-Control: public, max-age=300');
            echo ($f = akzent()) ? ":root { --akzent: $f; }\n" : "/* Standardfarbe */\n";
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
