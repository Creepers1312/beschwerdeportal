<?php

use App\Beschwerden;
use App\Core\Auth;
use App\Logo;

$u = Auth::user();
$pfad = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$istAktiv = fn (string $p): bool => match ($p) {
    '/' => $pfad === '/' || str_starts_with($pfad, '/beschwerden'),
    // Mitglieder und Protokoll sind Kacheln der Einstellungen
    '/einstellungen' => str_starts_with($pfad, '/einstellungen') || str_starts_with($pfad, '/mitglieder') || str_starts_with($pfad, '/protokoll'),
    default => str_starts_with($pfad, $p),
};
$neu = $u ? Beschwerden::ungelesen((int) $u['id']) : 0;
$logo = Logo::url();
$farbe = akzent();

// Navigation je Rolle: [Pfad, Symbol, Titel, Zähler]
$menue = [['/', 'inbox', 'Beschwerden', $neu]];
if ($u && Auth::darf('einstellungen')) {
    $menue[] = ['/einstellungen', 'einstellungen', 'Einstellungen', 0];
}
$menue[] = ['/hilfe', 'hilfe', 'Hilfe', 0];
$marke = fn (int $h) => ($logo ? '<img src="' . e($logo) . '" alt="" height="' . $h . '">' : '') . '<span>' . e(app_name()) . '</span>';
$meldungen = function (): void {
    foreach (take_flashes() as $f) {
        echo '<div class="meldung ' . e($f['type']) . '" role="' . ($f['type'] === 'fehler' ? 'alert' : 'status') . '">'
            . icon(['ok' => 'haken-kreis', 'fehler' => 'x-kreis', 'warn' => 'warnung'][$f['type']] ?? 'info') . '<span>' . e($f['text']) . '</span></div>';
    }
};
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title><?= e($title ? $title . ' · ' : '') ?><?= e(app_name()) ?></title>
    <link rel="stylesheet" href="/assets/app.css?v=<?= (int) @filemtime(dirname(__DIR__) . '/public/assets/app.css') ?>">
    <?php if ($farbe): ?><link rel="stylesheet" href="/farbe.css?v=<?= e(substr(md5($farbe), 0, 8)) ?>"><?php endif; ?>
    <?php $symbol = Logo::symbolUrl(); ?><link rel="icon" href="<?= e($symbol) ?>" type="<?= str_ends_with(strtok($symbol, '?'), '.svg') ? 'image/svg+xml' : 'image/png' ?>">
    <?php if (!str_ends_with(strtok($symbol, '?'), '.svg')): ?><link rel="apple-touch-icon" href="<?= e($symbol) ?>"><?php endif; ?>
</head>
<?php if ($u): ?>
<body class="mit-nav">
<a class="sprung" href="#inhalt">Zum Inhalt springen</a>
<aside class="seite" aria-label="Hauptnavigation">
    <a class="marke" href="/"><?= $marke(40) ?></a>
    <nav>
        <?php foreach ($menue as [$href, $sym, $text, $zahl]): ?>
            <a href="<?= $href ?>"<?= $istAktiv($href) ? ' aria-current="page"' : '' ?>><?= icon($sym) ?><span><?= e($text) ?></span><?php if ($zahl): ?><span class="n" title="<?= $zahl ?> ungelesen"><?= $zahl ?></span><?php endif; ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="ich">
        <a href="/konto" title="Mein Konto"><b><?= e($u['name']) ?></b><span><?= e(Auth::ROLLEN[Auth::rolle()] ?? '') ?></span></a>
        <form method="post" action="/logout"><?= csrf_field() ?><button class="abmelden" title="Abmelden" aria-label="Abmelden"><?= icon('abmelden') ?></button></form>
    </div>
</aside>
<header class="oben">
    <a class="marke" href="/"><?= $marke(28) ?></a>
    <a class="konto" href="/konto" aria-label="Mein Konto" title="Mein Konto"><?= e(initialen($u['name'])) ?></a>
    <form method="post" action="/logout"><?= csrf_field() ?><button class="abmelden" title="Abmelden" aria-label="Abmelden"><?= icon('abmelden') ?></button></form>
</header>
<main class="inhalt" id="inhalt">
    <?php $meldungen(); ?>
    <?= $content ?>
</main>
<nav class="tabbar" aria-label="Navigation">
    <?php foreach ($menue as [$href, $sym, $text, $zahl]): ?>
        <a href="<?= $href ?>"<?= $istAktiv($href) ? ' aria-current="page"' : '' ?>><?= icon($sym) ?><span><?= e($text) ?></span><?php if ($zahl): ?><span class="n"><?= $zahl ?></span><?php endif; ?></a>
    <?php endforeach; ?>
</nav>
<?php else: ?>
<body class="ohne-nav">
<main class="login" id="inhalt">
    <section class="karte login-karte">
        <div class="login-logo"><?= $logo ? '<img src="' . e($logo) . '" alt="' . e(app_name()) . '" height="44">' : e(app_name()) ?></div>
        <?php $meldungen(); ?>
        <?= $content ?>
    </section>
    <p class="login-fuss">Interner Bereich des Betriebsrats · Inhalte verschlüsselt gespeichert</p>
</main>
<?php endif; ?>
</body>
</html>
