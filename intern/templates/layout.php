<?php

use App\Beschwerden;
use App\Core\Auth;

$u = Auth::user();
$pfad = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$istAktiv = fn (string $p): bool => $p === '/' ? ($pfad === '/' || str_starts_with($pfad, '/beschwerden')) : str_starts_with($pfad, $p);
$neu = $u ? Beschwerden::ungelesen((int) $u['id']) : 0;
$logo = inhalt_datei('logo.png') !== null;
$flashIcon = ['ok' => 'haken-kreis', 'fehler' => 'x-kreis', 'warn' => 'warnung', 'info' => 'info'];

$menue = [['/', 'inbox', 'Beschwerden', $neu]];
if ($u && Auth::admin()) {
    $menue[] = ['/mitglieder', 'personen', 'Mitglieder', 0];
    $menue[] = ['/protokoll', 'aktivitaet', 'Protokoll', 0];
}
$menue[] = ['/hilfe', 'hilfe', 'Hilfe', 0];
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <title><?= e($title ? $title . ' – ' : '') ?><?= e(app_name()) ?></title>
    <link rel="stylesheet" href="/assets/app.css?v=2">
    <?php if (akzent()): ?><link rel="stylesheet" href="/farbe.css"><?php endif; ?>
    <link rel="icon" href="/assets/icon.svg" type="image/svg+xml">
</head>
<?php if ($u): ?>
<body class="app">
<a class="sprung" href="#inhalt">Zum Inhalt springen</a>
<aside class="leiste">
    <a class="marke" href="/">
        <?php if ($logo): ?><img src="/logo.png" alt=""><?php else: ?><span class="marke-zeichen"><?= icon('schild') ?></span><?php endif; ?>
        <span class="marke-name"><?= e(app_name()) ?><small>Betriebsrat</small></span>
    </a>
    <nav class="menue" aria-label="Hauptmenü">
        <?php foreach ($menue as [$href, $sym, $text, $zahl]): ?>
            <a href="<?= $href ?>"<?= $istAktiv($href) ? ' aria-current="page"' : '' ?>>
                <?= icon($sym) ?><span><?= e($text) ?></span>
                <?php if ($zahl): ?><span class="zaehler" title="<?= $zahl ?> ungelesen"><?= $zahl ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="leiste-fuss">
        <a class="ich<?= $istAktiv('/konto') ? ' aktiv' : '' ?>" href="/konto"<?= $istAktiv('/konto') ? ' aria-current="page"' : '' ?>>
            <?= avatar($u['name']) ?>
            <span class="ich-text"><strong><?= e($u['name']) ?></strong><small><?= Auth::admin() ? 'Administrator' : 'Mitglied' ?></small></span>
        </a>
        <form method="post" action="/logout" class="inline">
            <?= csrf_field() ?>
            <button class="knopf-symbol" title="Abmelden" aria-label="Abmelden"><?= icon('abmelden') ?></button>
        </form>
    </div>
</aside>
<main class="inhalt" id="inhalt">
    <?php foreach (take_flashes() as $f): ?>
        <div class="meldung <?= e($f['type']) ?>" role="<?= $f['type'] === 'fehler' ? 'alert' : 'status' ?>"><?= icon($flashIcon[$f['type']] ?? 'info') ?><span><?= e($f['text']) ?></span></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<?php else: ?>
<body class="einstieg">
<main class="einstieg-rahmen">
    <a class="marke marke-gross" href="/login">
        <?php if ($logo): ?><img src="/logo.png" alt=""><?php else: ?><span class="marke-zeichen"><?= icon('schild') ?></span><?php endif; ?>
        <span class="marke-name"><?= e(app_name()) ?><small>Interner Bereich des Betriebsrats</small></span>
    </a>
    <?php foreach (take_flashes() as $f): ?>
        <div class="meldung <?= e($f['type']) ?>" role="<?= $f['type'] === 'fehler' ? 'alert' : 'status' ?>"><?= icon($flashIcon[$f['type']] ?? 'info') ?><span><?= e($f['text']) ?></span></div>
    <?php endforeach; ?>
    <?= $content ?>
    <p class="einstieg-fuss"><?= icon('schloss', 'i klein') ?> Verschlüsselte Inhalte · Zugriff nur für Mitglieder</p>
</main>
<?php endif; ?>
</body>
</html>
