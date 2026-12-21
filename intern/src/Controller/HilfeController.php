<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\View;

final class HilfeController
{
    public function index(): void
    {
        View::render('hilfe', ['anleitung' => inhalt_datei('anleitung.pdf') !== null, 'aufbewahrung' => env_int('AUFBEWAHRUNG_MONATE', 24)], 'Hilfe');
    }

    /** Eigene Anwenderdokumentation (./inhalte/anleitung.pdf), nur für angemeldete Mitglieder. */
    public function anleitung(): void
    {
        $f = inhalt_datei('anleitung.pdf') ?? throw HttpException::nichtGefunden('Anleitung');
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="Anleitung.pdf"');
        header('Content-Length: ' . filesize($f));
        readfile($f);
    }

    /** Logo (Einstellungen › Erscheinungsbild oder ./inhalte/logo.png), ohne Anmeldung für die Anmeldeseite. */
    public function logo(): void
    {
        self::bild('logo');
    }

    /** Web-Symbol für den Browser-Tab (Einstellungen › Erscheinungsbild oder ./inhalte/symbol.png). */
    public function symbol(): void
    {
        self::bild('symbol');
    }

    private static function bild(string $art): void
    {
        $daten = \App\Logo::daten($art);
        $datei = $daten === null ? (inhalt_datei($art . '.png') ?? throw HttpException::nichtGefunden('Bild')) : null;
        header('Content-Type: image/png');
        header('X-Content-Type-Options: nosniff');
        // Mit Versionsnummer in der Adresse lange zwischenspeichern, sonst kurz
        header('Cache-Control: public, max-age=' . (isset($_GET['v']) ? 31536000 : 300));
        $datei ? readfile($datei) : print($daten);
    }

    /** Akzentfarbe (Einstellungen oder AKZENT_FARBE) als kleines Stylesheet – Inline-Styles verbietet die CSP. */
    public function farbe(): void
    {
        header('Content-Type: text/css; charset=utf-8');
        header('Cache-Control: public, max-age=300');
        $f = akzent();
        echo $f ? ":root { --akzent: $f; }\n" : "/* Standardfarbe */\n";
    }
}
