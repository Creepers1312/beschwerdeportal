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
        throw new \App\Core\HttpException('Das Formular ist abgelaufen. Bitte die Seite neu laden und erneut versuchen.', 419);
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
