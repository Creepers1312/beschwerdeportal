<?php

declare(strict_types=1);

use App\Controller\AuthController as A;
use App\Controller\BeschwerdeController as B;
use App\Controller\EinstellungenController as E;
use App\Controller\HilfeController as H;
use App\Controller\KontoController as K;
use App\Controller\MitgliederController as M;
use App\Controller\PasswortController as P;
use App\Controller\VerwaltungController as V;
use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Router;
use App\Core\View;

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set(env('TZ', 'Europe/Berlin'));

$https = str_starts_with((string) env('APP_URL', ''), 'https://');
session_name('bp_intern');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

header('Cache-Control: no-store');
if (str_starts_with((string) env('APP_URL', ''), 'https://')) {
    header('Strict-Transport-Security: max-age=31536000');
}

$r = new Router();
$r->get('/login', [A::class, 'form'], null);
$r->post('/login', [A::class, 'login'], null);
$r->post('/logout', [A::class, 'logout']);
$r->get('/passwort/vergessen', [P::class, 'vergessenForm'], null);
$r->post('/passwort/vergessen', [P::class, 'vergessen'], null);
$r->get('/passwort/neu', [P::class, 'neuForm'], null);
$r->post('/passwort/neu', [P::class, 'neu'], null);
$r->get('/logo.png', [H::class, 'logo'], null);
$r->get('/symbol.png', [H::class, 'symbol'], null);
$r->get('/farbe.css', [H::class, 'farbe'], null);

$r->get('/', [B::class, 'index']);
$r->get('/beschwerden/{id}', [B::class, 'zeigen']);
$r->post('/beschwerden/{id}/kommentar', [B::class, 'kommentieren']);
$r->post('/beschwerden/{id}/uebernehmen', [B::class, 'uebernehmen']);
$r->post('/beschwerden/{id}/abgeben', [B::class, 'abgeben']);
$r->post('/beschwerden/{id}/abschliessen', [B::class, 'abschliessen']);
$r->post('/beschwerden/{id}/oeffnen', [B::class, 'oeffnen']);
$r->post('/beschwerden/{id}/ungelesen', [B::class, 'ungelesen']);
$r->post('/beschwerden/{id}/loeschen', [B::class, 'loeschen']);

$r->get('/konto', [K::class, 'index']);
$r->post('/konto/passwort', [K::class, 'passwort']);
$r->post('/konto/benachrichtigung', [K::class, 'benachrichtigung']);
$r->get('/hilfe', [H::class, 'index']);
$r->get('/hilfe/anleitung.pdf', [H::class, 'anleitung']);

$r->get('/mitglieder', [M::class, 'index'], 'admin');
$r->get('/mitglieder/{id}', [M::class, 'form'], 'admin');
$r->post('/mitglieder/{id}', [M::class, 'speichern'], 'admin');
$r->post('/mitglieder/{id}/einladen', [M::class, 'einladen'], 'admin');
$r->get('/protokoll', [V::class, 'protokoll'], 'admin');

$r->get('/einstellungen', [E::class, 'index'], 'einstellungen');
$r->get('/einstellungen/mail', [E::class, 'mailSeite'], 'admin');
$r->post('/einstellungen/mail', [E::class, 'mail'], 'admin');
$r->post('/einstellungen/mail/test', [E::class, 'mailTest'], 'admin');
$r->post('/einstellungen/mail/zuruecksetzen', [E::class, 'mailZuruecksetzen'], 'admin');
$r->post('/einstellungen/logo', [E::class, 'logo'], 'einstellungen');
$r->post('/einstellungen/logo/loeschen', [E::class, 'logoLoeschen'], 'einstellungen');
$r->post('/einstellungen/farbe', [E::class, 'farbe'], 'einstellungen');
$r->post('/einstellungen/symbol', [E::class, 'symbol'], 'einstellungen');
$r->post('/einstellungen/symbol/loeschen', [E::class, 'symbolLoeschen'], 'einstellungen');
$r->get('/einstellungen/erscheinungsbild', [E::class, 'erscheinungsbild'], 'einstellungen');
$r->get('/einstellungen/datenschutz', [E::class, 'datenschutz'], 'einstellungen');
$r->get('/einstellungen/rechtliches', [E::class, 'rechtliches'], 'einstellungen');
$r->post('/einstellungen/rechtliches', [E::class, 'rechtlichesSpeichern'], 'einstellungen');
$r->get('/einstellungen/sicherungen', [E::class, 'sicherungen'], 'admin');
$r->post('/einstellungen/sicherungen', [E::class, 'sicherungenSpeichern'], 'admin');
$r->post('/einstellungen/sicherungen/jetzt', [E::class, 'sicherungJetzt'], 'admin');

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
try {
    Auth::refresh();
    $r->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
} catch (HttpException $ex) {
    http_response_code($ex->getCode() ?: 500);
    View::render('fehler', ['meldung' => $ex->getMessage(), 'code' => $ex->getCode()], 'Fehler');
} catch (\Throwable $ex) {
    error_log((string) $ex);
    http_response_code(500);
    $meldung = env('APP_ENV') === 'dev' ? $ex->getMessage() : 'Ein unerwarteter Fehler ist aufgetreten.';
    View::render('fehler', ['meldung' => $meldung, 'code' => 500], 'Fehler');
}
