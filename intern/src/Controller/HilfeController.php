<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;

/**
 * Hilfe: die Anleitung aus docs/anleitung (im Image unter /var/www/hilfe).
 *
 * Die Seite gibt es nur nach der Anmeldung, mit Name, Logo, Web-Symbol und Akzentfarbe des Portals und den
 * eingestellten Fristen. Bilder, Videos und CSS liefert Apache direkt unter /hilfe-dateien/ aus (Videos mit
 * Range-Anfragen zum Spulen); sie enthalten nur erfundene Beispieldaten.
 */
final class HilfeController
{
    public const DATEIEN = '/hilfe-dateien/';

    public static function verzeichnis(): string
    {
        return (string) (getenv('HILFE_DIR') ?: '/var/www/hilfe');
    }

    public function index(): void
    {
        $datei = self::verzeichnis() . '/index.html';
        if (!is_file($datei)) {
            throw HttpException::nichtGefunden('Anleitung');
        }
        $html = (string) file_get_contents($datei);
        $v = substr(md5((string) filemtime($datei)), 0, 8);
        $d = self::DATEIEN;
        $name = e(app_name());
        $logo = \App\Logo::url();
        $farbe = akzent();
        $zeiten = array_values(array_filter(array_map('trim', explode(',', (string) env('BENACHRICHTIGUNG_ZEITEN', '08:00,12:00,16:00')))));
        $zeitenText = count($zeiten) > 1
            ? implode(', ', array_slice($zeiten, 0, -1)) . ' und ' . end($zeiten) . ' Uhr'
            : ($zeiten[0] ?? '') . ' Uhr';
        $aufbewahrung = env_int('AUFBEWAHRUNG_MONATE', 24);

        $zurueck = '<a class="zurueck" href="/">← Zurück zu ' . $name . '</a>';
        if (inhalt_datei('anleitung.pdf') !== null) {
            $zurueck .= "\n" . '<a class="zurueck" href="/hilfe/anleitung.pdf">Eigene Anleitung (PDF) öffnen</a>';
        }
        $html = strtr($html, [
            '<link rel="icon" href="medien/symbol.svg">' => '<link rel="icon" href="' . e(\App\Logo::symbolUrl()) . '">',
            '<p class="marke-name">Beschwerdeportal</p>' => $logo
                ? '<img class="logo" src="' . e($logo) . '" alt="' . $name . '">'
                : '<p class="marke-name">' . $name . '</p>',
            '<link rel="stylesheet" href="anleitung.css">' =>
                ($farbe ? '<link rel="stylesheet" href="/farbe.css?v=' . e(substr(md5($farbe), 0, 8)) . '">' . "\n" : '')
                . '<link rel="stylesheet" href="' . $d . 'anleitung.css?v=' . $v . '">',
            "<body>\n" => "<body>\n" . $zurueck . "\n",
            '<span class="wert-sitzung">30</span>' => (string) max(5, env_int('SITZUNG_MINUTEN', 30)),
            '<span class="wert-link">60</span>' => (string) max(10, env_int('LINK_MINUTEN', 60)),
            '<span class="wert-zeiten">08:00, 12:00 und 16:00 Uhr</span>' => e($zeitenText),
        ]);
        // Ohne automatische Löschung den Satz dazu weglassen
        $html = $aufbewahrung > 0
            ? str_replace('<span class="wert-aufbewahrung">24</span>', (string) $aufbewahrung, $html)
            : (string) preg_replace('#<div class="hinweis"><b>Automatisch gelöscht</b>.*?</div>\n?#s', '', $html);
        $html = (string) preg_replace('#<title>[^<]*</title>#', '<title>Hilfe · ' . $name . '</title>', $html, 1);
        $html = (string) preg_replace('#\b(src|poster|href)="medien/#', '$1="' . $d . 'medien/', $html);

        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: private, no-cache');
        echo $html;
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
