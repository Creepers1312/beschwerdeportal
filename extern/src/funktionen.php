<?php

declare(strict_types=1);

/*
 * Externer Teil des Beschwerdeportals: nur das Formular zum Einreichen.
 * Bewusst klein gehalten – hier gibt es keine Anmeldung, keinen privaten Schlüssel und keine Lesezugriffe
 * auf die Datenbank. Die Datenbankrolle darf ausschließlich beschwerde_einreichen() aufrufen.
 * Es werden keine IP-Adressen, Uhrzeiten oder Browserdaten gespeichert oder protokolliert.
 */

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function env(string $key, ?string $default = null): ?string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

function app_name(): string
{
    return (string) env('APP_NAME', 'Beschwerdeportal');
}

/*
 * Sprache: Deutsch oder Englisch. Ohne Auswahl entscheidet die Spracheinstellung des Browsers
 * (Kopfzeile Accept-Language, wird nicht gespeichert). Eine Auswahl reist als ?sprache=… in den Links mit –
 * bewusst ohne zusätzliches Cookie.
 */
const SPRACHEN = ['de' => 'Deutsch', 'en' => 'English'];

/** Sprache des Browsers (de, wenn nichts passt). */
function browser_sprache(): string
{
    foreach (explode(',', (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')) as $teil) {
        $code = strtolower(substr(trim($teil), 0, 2));
        if (isset(SPRACHEN[$code])) {
            return $code;
        }
    }
    return 'de';
}

function sprache(): string
{
    static $s = null;
    if ($s === null) {
        $wahl = $_POST['sprache'] ?? $_GET['sprache'] ?? '';
        $s = is_string($wahl) && isset(SPRACHEN[$wahl]) ? $wahl : browser_sprache();
    }
    return $s;
}

/** Text in der aktuellen Sprache. */
function t(string $de, string $en): string
{
    return sprache() === 'en' ? $en : $de;
}

/** Interner Link, der die gewählte Sprache behält (nur wenn sie von der des Browsers abweicht). */
function url(string $pfad, ?string $sprache = null): string
{
    $sprache ??= sprache();
    return $sprache === browser_sprache() && !isset($_GET['sprache']) && !isset($_POST['sprache'])
        ? $pfad
        : $pfad . '?sprache=' . $sprache;
}

function inhalt_datei(string $name): ?string
{
    $pfad = '/var/www/inhalte/' . basename($name);
    return is_file($pfad) && is_readable($pfad) ? $pfad : null;
}

function seite(string $template, array $daten = [], int $status = 200): never
{
    http_response_code($status);
    header('Vary: Accept-Language');
    header('Content-Language: ' . sprache());
    extract($daten, EXTR_SKIP);
    ob_start();
    require dirname(__DIR__) . '/templates/' . $template . '.php';
    $inhalt = (string) ob_get_clean();
    require dirname(__DIR__) . '/templates/layout.php';
    exit;
}

function weiter(string $pfad): never
{
    header('Location: ' . $pfad, true, 303);
    exit;
}

/** Text aus einem Formularfeld: Zeilenumbrüche vereinheitlicht, Steuerzeichen entfernt, Länge begrenzt. */
function feld(string $name, int $max): string
{
    $v = $_POST[$name] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = preg_replace('/[^\P{C}\n\t]/u', '', str_replace("\r\n", "\n", $v)) ?? '';
    return mb_substr(trim($v), 0, $max);
}

/** Sitzung nur für die Sicherheitsprüfung und das Formular-Token. */
function sitzung(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('bp_extern');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => str_starts_with((string) env('EXTERN_URL', ''), 'https://'),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function sitzung_beenden(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    setcookie('bp_extern', '', ['expires' => 1, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict']);
}

/*
 * Schutz gegen Spam – ohne Bilderrätsel und ohne Dienste von Dritten:
 *  1. Rechenaufgabe im Browser (Proof of Work): Der Browser sucht im Hintergrund eine Zahl, deren SHA-256 mit
 *     POW_BITS Null-Bits beginnt. Für Menschen unsichtbar (meist unter einer Sekunde), für Massen-Einsendungen teuer.
 *     Die Aufgabe gilt nur für diese Sitzung und nur einmal.
 *  2. Ohne JavaScript stattdessen eine kurze Rechenfrage in Worten.
 *  3. Dazu Fallenfeld, Mindestzeit und das Stundenlimit in der Datenbank (beschwerde_einreichen).
 */
const POW_BITS = 20;

/** Neues Formular: Token, Aufgabe für den Browser, Rechenfrage und Startzeit in der Sitzung. */
function formular_vorbereiten(bool $neu = true): void
{
    sitzung();
    $_SESSION['token'] = bin2hex(random_bytes(32));
    $_SESSION['pow'] = bin2hex(random_bytes(16));
    $a = random_int(2, 9);
    $b = random_int(1, 9);
    $_SESSION['frage'] = [$a, $b];
    // Mindestzeit ab dem Öffnen des Formulars (nach einer Fehlermeldung läuft sie weiter)
    $_SESSION['start'] = $neu ? time() : ($_SESSION['start'] ?? time());
}

/** Text der Rechenfrage (für Browser ohne JavaScript). */
function rechenfrage(): string
{
    $de = ['null', 'eins', 'zwei', 'drei', 'vier', 'fünf', 'sechs', 'sieben', 'acht', 'neun'];
    $en = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine'];
    [$a, $b] = $_SESSION['frage'] ?? [0, 0];
    return t("Wie viel ist {$de[$a]} plus {$de[$b]}?", "What is {$en[$a]} plus {$en[$b]}?");
}

/** Hat der Browser die Aufgabe gelöst oder wurde die Rechenfrage richtig beantwortet? Beides nur einmal verwendbar. */
function mensch_geprueft(): bool
{
    $salz = (string) ($_SESSION['pow'] ?? '');
    $frage = $_SESSION['frage'] ?? null;
    unset($_SESSION['pow'], $_SESSION['frage']);

    $nonce = $_POST['pow'] ?? '';
    if ($salz !== '' && is_string($nonce) && preg_match('/^\d{1,12}$/', $nonce) && pow_gueltig($salz, $nonce)) {
        return true;
    }
    $antwort = trim((string) (is_string($_POST['antwort'] ?? null) ? $_POST['antwort'] : ''));
    return is_array($frage) && $antwort !== '' && ctype_digit($antwort) && (int) $antwort === $frage[0] + $frage[1];
}

function pow_gueltig(string $salz, string $nonce): bool
{
    $h = hash('sha256', $salz . $nonce, true);
    $voll = intdiv(POW_BITS, 8);
    for ($i = 0; $i < $voll; $i++) {
        if ($h[$i] !== "\0") {
            return false;
        }
    }
    $rest = POW_BITS % 8;
    return $rest === 0 || (ord($h[$voll]) >> (8 - $rest)) === 0;
}

function oeffentlicher_schluessel(): string
{
    $k = base64_decode((string) env('INHALT_OEFFENTLICH', ''), true);
    if ($k === false || strlen($k) !== SODIUM_CRYPTO_BOX_PUBLICKEYBYTES) {
        throw new RuntimeException('INHALT_OEFFENTLICH fehlt oder ist ungültig.');
    }
    return $k;
}

/** Verschlüsselt einreichen. true = gespeichert, false = Stundenlimit erreicht. */
function db(): PDO
{
    static $pdo = null;
    return $pdo ??= new PDO(
        sprintf('pgsql:host=%s;port=%s;dbname=%s', env('DB_HOST', 'db'), env('DB_PORT', '5432'), env('DB_NAME', 'beschwerdeportal')),
        env('DB_USER'),
        env('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
}

function einreichen(string $betreff, string $beschwerde): bool
{
    $k = oeffentlicher_schluessel();
    $st = db()->prepare('SELECT beschwerde_einreichen(?, ?)');
    $st->bindValue(1, sodium_crypto_box_seal($betreff, $k), PDO::PARAM_LOB);
    $st->bindValue(2, sodium_crypto_box_seal($beschwerde, $k), PDO::PARAM_LOB);
    $st->execute();
    return (bool) $st->fetchColumn();
}

/* Gestaltung: Inline-SVG-Symbole (keine externen Ressourcen, CSP-konform), Formen nach Lucide (ISC-Lizenz). */
const ICONS = [
    'schild' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
    'schloss' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    'auge-zu' => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24M10.73 5.08A10.4 10.4 0 0 1 12 5c7 0 10 7 10 7a13.2 13.2 0 0 1-1.67 2.68M6.61 6.61A13.5 13.5 0 0 0 2 12s3 7 10 7a9.7 9.7 0 0 0 5.39-1.61M2 2l20 20"/>',
    'haken' => '<path d="M20 6 9 17l-5-5"/>',
    'x-kreis' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/>',
    'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
    'senden' => '<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
    'neu' => '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
    'pfeil-links' => '<path d="m12 19-7-7 7-7M19 12H5"/>',
    'kontakt' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'warnung' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.46 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3z"/><path d="M12 9v4M12 17h.01"/>',
    'stift' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
];

function icon(string $name, string $klasse = 'i'): string
{
    return '<svg class="' . e($klasse) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . (ICONS[$name] ?? '') . '</svg>';
}

/**
 * Akzentfarbe und Logo aus den Einstellungen des internen Bereichs. Die Rolle extern liest dafür keine
 * Tabelle, sondern ruft nur die Funktion erscheinungsbild() auf. Ohne Datenbank: Werte aus der .env.
 *
 * @return array{farbe: ?string, logo_version: ?int, symbol_version: ?int}
 */
function erscheinungsbild(): array
{
    static $e = null;
    if ($e === null) {
        $e = ['farbe' => null, 'logo_version' => null, 'symbol_version' => null];
        try {
            $z = db()->query('SELECT farbe, logo_version, symbol_version FROM erscheinungsbild()')->fetch(PDO::FETCH_ASSOC) ?: [];
            $e = [
                'farbe' => $z['farbe'] ?? null,
                'logo_version' => isset($z['logo_version']) ? (int) $z['logo_version'] : null,
                'symbol_version' => isset($z['symbol_version']) ? (int) $z['symbol_version'] : null,
            ];
        } catch (Throwable $ex) {
            error_log('Beschwerdeportal extern: Erscheinungsbild nicht lesbar: ' . $ex->getMessage());
        }
    }
    return $e;
}

/**
 * Rechtliche Angaben aus den Einstellungen (Betreiber, Anschrift, Kontakt, Datenschutzbeauftragte(r), Impressum,
 * bearbeitende Stelle) – über die Funktion rechtliches(), ohne Tabellenrechte.
 *
 * @return array<string, string>
 */
function rechtliches(): array
{
    static $r = null;
    if ($r === null) {
        $r = [];
        try {
            foreach (db()->query('SELECT name, wert FROM rechtliches()')->fetchAll(PDO::FETCH_ASSOC) as $z) {
                $r[substr((string) $z['name'], 6)] = (string) $z['wert'];
            }
        } catch (Throwable $ex) {
            error_log('Beschwerdeportal extern: Rechtliche Angaben nicht lesbar: ' . $ex->getMessage());
        }
    }
    return $r;
}

/** Link zum Impressum: eigene Seite (inhalte/impressum.html), sonst der eingetragene Link, sonst null. */
function impressum_url(): ?string
{
    if (inhalt_datei('impressum.html')) {
        return url('/impressum');
    }
    $u = rechtliches()['impressum_url'] ?? '';
    return preg_match('#^https?://[^\s<>"]+$#i', $u) ? $u : null;
}

/** Text mit Zeilenumbrüchen sicher ausgeben. */
function mehrzeilig(string $text): string
{
    return nl2br(e($text), false);
}

/** Löschfrist für abgeschlossene Vorgänge in Monaten (0 = keine automatische Löschung). */
function aufbewahrung(): int
{
    return max(0, (int) env('AUFBEWAHRUNG_MONATE', '24'));
}

/** Akzentfarbe (#rrggbb) oder null (Standard im CSS). */
function akzent(): ?string
{
    foreach ([erscheinungsbild()['farbe'], env('AKZENT_FARBE')] as $f) {
        $f = trim((string) $f);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $f)) {
            return strtolower($f);
        }
    }
    return null;
}

/** Adresse des Logos oder null. */
function logo_url(): ?string
{
    $v = erscheinungsbild()['logo_version'];
    return $v ? '/logo.png?v=' . $v : (inhalt_datei('logo.png') ? '/logo.png' : null);
}

/** Web-Symbol für den Browser-Tab: aus den Einstellungen, sonst inhalte/symbol.png, sonst das mitgelieferte. */
function symbol_url(): string
{
    $v = erscheinungsbild()['symbol_version'];
    return $v ? '/symbol.png?v=' . $v : (inhalt_datei('symbol.png') ? '/symbol.png' : '/assets/icon.svg');
}
