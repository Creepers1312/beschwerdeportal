<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/funktionen.php';

const BETREFF_MAX = 200;
const BESCHWERDE_MAX = 20000;
const MIN_SEKUNDEN = 3;

header('Cache-Control: no-store');
if (str_starts_with((string) env('EXTERN_URL', ''), 'https://')) {
    header('Strict-Transport-Security: max-age=31536000');
}
$pfad = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($methode === 'HEAD') {
    $methode = 'GET';  // Apache sendet bei HEAD nur die Kopfzeilen
}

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
                formular_vorbereiten(false);
                seite('formular', ['betreff' => $betreff, 'beschwerde' => $beschwerde, 'fehler' => $fehler], $status);
            };

            if (empty($_SESSION['token']) || !hash_equals($_SESSION['token'], $token)) {
                $formular(t('Das Formular ist abgelaufen. Ihr Text ist erhalten – bitte einfach erneut absenden.', 'The form has expired. Your text has been kept – please simply submit again.'), 403);
            }
            // Falle für Programme: das Feld ist für Menschen unsichtbar
            if (($_POST['website'] ?? '') !== '' || time() - (int) ($_SESSION['start'] ?? time()) < MIN_SEKUNDEN) {
                $formular(t('Bitte prüfen Sie Ihre Eingaben und senden Sie das Formular erneut.', 'Please check your input and submit the form again.'));
            }
            if ($betreff === '' || $beschwerde === '') {
                $formular(t('Bitte füllen Sie Betreff und Nachricht aus.', 'Please fill in the subject and your message.'));
            }
            if (($_POST['datenschutz'] ?? '') !== 'ja') {
                $formular(t('Bitte bestätigen Sie, dass Sie die Datenschutzhinweise gelesen haben.', 'Please confirm that you have read the privacy notice.'));
            }
            if (!mensch_geprueft()) {
                $formular(t('Die Sicherheitsprüfung ist fehlgeschlagen. Ihr Text ist erhalten – bitte erneut absenden.', 'The security check failed. Your text has been kept – please submit again.'));
            }
            if (!einreichen($betreff, $beschwerde)) {
                $formular(t('Das Formular ist im Moment stark ausgelastet. Bitte versuchen Sie es später erneut.', 'The form is very busy at the moment. Please try again later.'), 429);
            }
            sitzung_beenden();
            weiter(url('/danke'));

        case 'GET /farbe.css':
            // Akzentfarbe – als Datei, weil die CSP keine Inline-Styles erlaubt
            header('Content-Type: text/css; charset=utf-8');
            header('Cache-Control: public, max-age=' . (isset($_GET['v']) ? 31536000 : 300));
            echo ($f = akzent()) ? ":root { --akzent: $f; }\n" : "/* Standardfarbe */\n";
            exit;

        case 'GET /logo.png':
        case 'GET /symbol.png':
            // Logo bzw. Web-Symbol: nur über die Funktionen logo_lesen()/symbol_lesen() (keine Tabellenrechte)
            $art = $pfad === '/logo.png' ? 'logo' : 'symbol';
            $daten = null;
            if (erscheinungsbild()[$art . '_version']) {
                $daten = db()->query($art === 'logo' ? 'SELECT logo_lesen()' : 'SELECT symbol_lesen()')->fetchColumn();
                $daten = is_resource($daten) ? stream_get_contents($daten) : $daten;
            }
            $datei = $daten ? null : inhalt_datei($art . '.png');
            if (!$daten && !$datei) {
                seite('fehler', ['meldung' => t('Seite nicht gefunden.', 'Page not found.')], 404);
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

        case 'GET /impressum':
            // Eigenes Impressum (inhalte/impressum.html), sonst Weiterleitung auf den eingetragenen Link
            if (inhalt_datei('impressum.html')) {
                seite('impressum');
            }
            $ziel = impressum_url();
            $ziel ? weiter($ziel) : seite('fehler', ['meldung' => t('Seite nicht gefunden.', 'Page not found.')], 404);

        default:
            seite('fehler', ['meldung' => t('Seite nicht gefunden.', 'Page not found.')], 404);
    }
} catch (Throwable $e) {
    // Ins Fehlerprotokoll nur die Meldung – nie Eingaben oder Anfragedaten
    error_log('Beschwerdeportal extern: ' . get_class($e) . ': ' . $e->getMessage());
    seite('fehler', ['meldung' => t('Ihre Nachricht konnte gerade nicht übermittelt werden. Bitte versuchen Sie es später erneut.', 'Your message could not be sent right now. Please try again later.')], 503);
}
