<?php

declare(strict_types=1);

/** HTML-Ausgabe immer escapen. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function env(string $key, ?string $default = null): ?string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

function env_int(string $key, int $default): int
{
    $v = env($key);
    return $v !== null && preg_match('/^-?\d+$/', $v) ? (int) $v : $default;
}

function url(string $path = '/', array $query = []): string
{
    $query = array_filter($query, fn ($v) => $v !== null && $v !== '');
    return $path . ($query ? '?' . http_build_query($query) : '');
}

/** Absolute Adresse des internen Bereichs (für Mails). */
function app_url(string $path = '/'): string
{
    return rtrim((string) env('APP_URL', 'http://localhost:8080'), '/') . $path;
}

function redirect(string $path): never
{
    // Nur relative Pfade innerhalb der Anwendung (kein offener Redirect)
    if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
        $path = '/';
    }
    header('Location: ' . $path, true, 303);
    exit;
}

function flash(string $type, string $text): void
{
    $_SESSION['flash'][] = ['type' => $type, 'text' => $text];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_pruefen(): void
{
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
        throw new \App\Core\HttpException('Das Formular ist abgelaufen. Bitte die Seite neu laden und erneut versuchen.', 403);
    }
}

/** Text aus einem Formularfeld: getrimmt, Steuerzeichen entfernt, Länge begrenzt. */
function feld(string $name, int $max = 200): string
{
    $v = $_POST[$name] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = preg_replace('/[^\P{C}\n\t]/u', '', str_replace("\r\n", "\n", $v)) ?? '';
    return mb_substr(trim($v), 0, $max);
}

function fmt_dt(?string $ts, string $format = 'd.m.Y H:i'): string
{
    return $ts ? (new DateTimeImmutable($ts))->setTimezone(new DateTimeZone(date_default_timezone_get()))->format($format) : '';
}

/** Dateigröße lesbar, z. B. „1,4 MB“. */
function groesse(int $bytes): string
{
    foreach (['GB' => 1 << 30, 'MB' => 1 << 20, 'kB' => 1 << 10] as $einheit => $f) {
        if ($bytes >= $f) {
            return number_format($bytes / $f, 1, ',', '.') . ' ' . $einheit;
        }
    }
    return $bytes . ' Byte';
}

function fmt_d(?string $d): string
{
    return $d ? (new DateTimeImmutable($d))->format('d.m.Y') : '';
}

function app_name(): string
{
    return (string) env('APP_NAME', 'Beschwerdeportal');
}

/** Optionale Inhalte aus ./inhalte (Logo, Anleitung) – schreibgeschützt eingebunden. */
function inhalt_datei(string $name): ?string
{
    $pfad = '/var/www/inhalte/' . basename($name);
    return is_file($pfad) && is_readable($pfad) ? $pfad : null;
}

function passwort_min(): int
{
    return max(8, env_int('PASSWORT_MIN', 10));
}

/** Prüft ein neues Passwort; liefert eine Fehlermeldung oder null. */
function passwort_fehler(string $p1, string $p2): ?string
{
    if ($p1 !== $p2) {
        return 'Die beiden Passwörter stimmen nicht überein.';
    }
    if (mb_strlen($p1) < passwort_min()) {
        return 'Das Passwort muss mindestens ' . passwort_min() . ' Zeichen lang sein.';
    }
    if (strlen($p1) > 1024) {
        return 'Das Passwort ist zu lang.';
    }
    return null;
}

/*
 * Gestaltung: Symbole, Avatare, Datumsangaben, Akzentfarbe.
 * Symbole als Inline-SVG (keine externen Ressourcen, CSP-konform), Formen nach Lucide (ISC-Lizenz).
 */
const ICONS = [
    'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
    'archiv' => '<rect x="2" y="3" width="20" height="5" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8M10 12h4"/>',
    'personen' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'person' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'person-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
    'person-check' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/>',
    'person-minus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 11h-6"/>',
    'aktivitaet' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
    'hilfe' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3M12 17h.01"/>',
    'abmelden' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    'schild' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
    'schloss' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    'haken' => '<path d="M20 6 9 17l-5-5"/>',
    'haken-kreis' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
    'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
    'x-kreis' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/>',
    'warnung' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.46 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3z"/><path d="M12 9v4M12 17h.01"/>',
    'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
    'kommentar' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'kalender' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'auge' => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
    'auge-zu' => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24M10.73 5.08A10.4 10.4 0 0 1 12 5c7 0 10 7 10 7a13.2 13.2 0 0 1-1.67 2.68M6.61 6.61A13.5 13.5 0 0 0 2 12s3 7 10 7a9.7 9.7 0 0 0 5.39-1.61M2 2l20 20"/>',
    'pfeil-links' => '<path d="m12 19-7-7 7-7M19 12H5"/>',
    'weiter' => '<path d="m9 18 6-6-6-6"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'suche' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    'zurueckholen' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
    'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
    'glocke' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    'muell' => '<path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M10 11v6M14 11v6"/>',
    'senden' => '<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
    'datei' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
    'schluessel' => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>',
    'server' => '<rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><path d="M6 6h.01M6 18h.01"/>',
    'uhr' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    'stift' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
    'einstellungen' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1"/>',
    'bild' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/>',
    'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
];

/** Inline-SVG-Symbol, dekorativ (aria-hidden). */
function icon(string $name, string $klasse = 'i'): string
{
    return '<svg class="' . e($klasse) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . (ICONS[$name] ?? '') . '</svg>';
}

function initialen(string $name): string
{
    $teile = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    $erst = mb_substr($teile[0], 0, 1);
    $letzt = count($teile) > 1 ? mb_substr(end($teile), 0, 1) : '';
    return mb_strtoupper($erst . $letzt);
}

/** Runder Avatar mit Initialen; die Farbe ergibt sich fest aus dem Namen (8 Töne, nur Klassen – kein Inline-Style). */
function avatar(string $name, string $groesse = ''): string
{
    $ton = crc32(mb_strtolower(trim($name))) % 8;
    return '<span class="avatar t' . $ton . ($groesse ? ' ' . e($groesse) : '') . '" title="' . e($name) . '" aria-hidden="true">' . e(initialen($name)) . '</span>';
}

/** „heute“, „gestern“, „vor 3 Tagen“ – ab 7 Tagen das Datum. */
function fmt_relativ(?string $d): string
{
    if (!$d) {
        return '';
    }
    $tz = new DateTimeZone(date_default_timezone_get());
    $tag = (new DateTimeImmutable($d))->setTimezone($tz)->setTime(0, 0);
    $heute = new DateTimeImmutable('today', $tz);
    $diff = (int) $tag->diff($heute)->format('%r%a');
    return match (true) {
        $diff === 0 => 'heute',
        $diff === 1 => 'gestern',
        $diff > 1 && $diff < 7 => "vor $diff Tagen",
        default => $tag->format('d.m.Y'),
    };
}

/** Akzentfarbe aus AKZENT_FARBE (#rrggbb) oder null. */
function akzent(): ?string
{
    return \App\Konfiguration::farbe();
}
