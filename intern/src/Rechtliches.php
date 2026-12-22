<?php

declare(strict_types=1);

namespace App;

/**
 * Rechtliche Angaben für das öffentliche Formular: bearbeitende Stelle, Betreiber (Verantwortlicher), Kontakt, Datenschutzbeauftragte(r)
 * und Link zum Impressum. Gespeichert in konfiguration (recht.*), gelesen vom Formular über die Funktion rechtliches().
 */
final class Rechtliches
{
    /** Name => [Bezeichnung, höchste Länge, mehrzeilig] */
    public const FELDER = [
        'stelle'        => ['Bearbeitende Stelle', 100, false],
        'betreiber'     => ['Betreiber (Verantwortlicher)', 200, false],
        'anschrift'     => ['Anschrift', 400, true],
        'kontakt'       => ['E-Mail für Anfragen zum Datenschutz', 200, false],
        'dsb'           => ['Datenschutzbeauftragte(r)', 400, true],
        'impressum_url' => ['Link zum Impressum', 300, false],
    ];

    /** @return array<string, string> */
    public static function alle(): array
    {
        $werte = [];
        foreach (array_keys(self::FELDER) as $name) {
            $werte[$name] = (string) Konfiguration::get('recht.' . $name);
        }
        return $werte;
    }

    /** Impressum vorhanden: Link eingetragen oder inhalte/impressum.html hinterlegt. */
    public static function impressum(): bool
    {
        return Konfiguration::get('recht.impressum_url') !== null || inhalt_datei('impressum.html') !== null;
    }

    /** Was fehlt für ein rechtlich vollständiges Formular (leer = nichts). @return list<string> */
    public static function fehlt(): array
    {
        $fehlt = [];
        if (!self::impressum()) {
            $fehlt[] = 'Impressum';
        }
        if (inhalt_datei('datenschutz.html') === null && (Konfiguration::get('recht.betreiber') === null || Konfiguration::get('recht.anschrift') === null)) {
            $fehlt[] = 'Verantwortlicher';
        }
        return $fehlt;
    }

    /** Eingabe prüfen und bereinigen. @return array{0: array<string, ?string>, 1: ?string} Werte (null = leer) und Fehlermeldung */
    public static function pruefen(array $eingabe): array
    {
        $werte = [];
        foreach (self::FELDER as $name => [$bezeichnung, $max, $mehrzeilig]) {
            $w = str_replace("\r", '', (string) ($eingabe[$name] ?? ''));
            // Steuerzeichen entfernen, bei einzeiligen Feldern auch Zeilenumbrüche
            $w = (string) preg_replace($mehrzeilig ? '/[\x00-\x09\x0B-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', '', $w);
            $w = trim((string) preg_replace("/\n{3,}/", "\n\n", $w));
            if (mb_strlen($w) > $max) {
                return [[], "„{$bezeichnung}“ ist zu lang (höchstens $max Zeichen)."];
            }
            $werte[$name] = $w === '' ? null : $w;
        }
        if ($werte['kontakt'] !== null && !filter_var($werte['kontakt'], FILTER_VALIDATE_EMAIL)) {
            return [[], 'Bitte bei „E-Mail für Anfragen zum Datenschutz“ eine gültige E-Mail-Adresse angeben.'];
        }
        if ($werte['impressum_url'] !== null && (!preg_match('#^https?://[^\s<>"]+$#i', $werte['impressum_url']) || !filter_var($werte['impressum_url'], FILTER_VALIDATE_URL))) {
            return [[], 'Bitte beim Impressum eine vollständige Adresse angeben, z. B. https://www.example.com/impressum.'];
        }
        return [$werte, null];
    }
}
