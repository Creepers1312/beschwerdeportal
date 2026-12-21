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

    /** Logo aus ./inhalte/logo.png (ohne Anmeldung, für die Anmeldeseite). */
    public function logo(): void
    {
        $f = inhalt_datei('logo.png') ?? throw HttpException::nichtGefunden('Logo');
        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=3600');
        readfile($f);
    }

    /** Akzentfarbe aus der .env (AKZENT_FARBE) als kleines Stylesheet – Inline-Styles verbietet die CSP. */
    public function farbe(): void
    {
        header('Content-Type: text/css; charset=utf-8');
        header('Cache-Control: public, max-age=300');
        $f = akzent();
        echo $f ? ":root { --akzent: $f; }\n" : "/* Standardfarbe */\n";
    }
}
