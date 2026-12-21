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

function inhalt_datei(string $name): ?string
{
    $pfad = '/var/www/inhalte/' . basename($name);
    return is_file($pfad) && is_readable($pfad) ? $pfad : null;
}

function seite(string $template, array $daten = [], int $status = 200): never
{
    http_response_code($status);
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

/** Sitzung nur für das Captcha und das Formular-Token. */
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

/** Neues Formular: Token, Captcha-Text und Startzeit in der Sitzung. */
function formular_vorbereiten(): void
{
    sitzung();
    $_SESSION['token'] = bin2hex(random_bytes(32));
    $_SESSION['captcha'] = captcha_text();
    $_SESSION['start'] ??= time();
}

function captcha_text(): string
{
    $zeichen = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';  // ohne 0/O, 1/I
    $t = '';
    for ($i = 0; $i < 6; $i++) {
        $t .= $zeichen[random_int(0, strlen($zeichen) - 1)];
    }
    return $t;
}

function captcha_bild(string $text): void
{
    $b = 220;
    $h = 70;
    $img = imagecreatetruecolor($b, $h);
    imagefill($img, 0, 0, imagecolorallocate($img, 246, 247, 250));
    for ($i = 0; $i < 6; $i++) {
        $farbe = imagecolorallocate($img, random_int(120, 200), random_int(120, 200), random_int(120, 200));
        imagesetthickness($img, random_int(1, 2));
        imageline($img, random_int(0, $b), random_int(0, $h), random_int(0, $b), random_int(0, $h), $farbe);
    }
    for ($i = 0; $i < 400; $i++) {
        imagesetpixel($img, random_int(0, $b - 1), random_int(0, $h - 1), imagecolorallocate($img, random_int(100, 220), random_int(100, 220), random_int(100, 220)));
    }
    $schrift = null;
    foreach (['/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSansMono-Bold.ttf'] as $f) {
        if (is_file($f)) {
            $schrift = $f;
            break;
        }
    }
    $x = 14;
    foreach (str_split($text) as $z) {
        $farbe = imagecolorallocate($img, random_int(10, 80), random_int(30, 90), random_int(90, 160));
        if ($schrift) {
            imagettftext($img, random_int(24, 30), random_int(-25, 25), $x, random_int(44, 56), $farbe, $schrift, $z);
        } else {
            imagestring($img, 5, $x + 4, random_int(20, 40), $z, $farbe);
        }
        $x += random_int(30, 34);
    }
    header('Content-Type: image/png');
    header('Cache-Control: no-store');
    imagepng($img);
    imagedestroy($img);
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
function einreichen(string $betreff, string $beschwerde): bool
{
    $k = oeffentlicher_schluessel();
    $pdo = new PDO(
        sprintf('pgsql:host=%s;port=%s;dbname=%s', env('DB_HOST', 'db'), env('DB_PORT', '5432'), env('DB_NAME', 'beschwerdeportal')),
        env('DB_USER'),
        env('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $st = $pdo->prepare('SELECT beschwerde_einreichen(?, ?)');
    $st->bindValue(1, sodium_crypto_box_seal($betreff, $k), PDO::PARAM_LOB);
    $st->bindValue(2, sodium_crypto_box_seal($beschwerde, $k), PDO::PARAM_LOB);
    $st->execute();
    return (bool) $st->fetchColumn();
}
