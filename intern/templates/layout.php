<?php

use App\Beschwerden;
use App\Core\Auth;

$u = Auth::user();
$pfad = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$aktiv = fn (string $p): string => ($p === '/' ? $pfad === '/' : str_starts_with($pfad, $p)) ? ' aria-current="page"' : '';
$neu = $u ? Beschwerden::ungelesen((int) $u['id']) : 0;
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title ? $title . ' – ' : '') ?><?= e(app_name()) ?></title>
    <link rel="stylesheet" href="/assets/app.css">
    <link rel="icon" href="/assets/icon.svg" type="image/svg+xml">
</head>
<body>
<?php if ($u): ?>
<header class="kopf">
    <a class="marke" href="/"><?php if (inhalt_datei('logo.png')): ?><img src="/logo.png" alt=""><?php endif; ?><span><?= e(app_name()) ?></span></a>
    <nav aria-label="Hauptmenü">
        <a href="/"<?= $aktiv('/') ?>>Beschwerden<?php if ($neu): ?> <span class="zahl" title="ungelesen"><?= $neu ?></span><?php endif; ?></a>
        <?php if (Auth::admin()): ?>
            <a href="/mitglieder"<?= $aktiv('/mitglieder') ?>>Mitglieder</a>
            <a href="/protokoll"<?= $aktiv('/protokoll') ?>>Protokoll</a>
        <?php endif; ?>
        <a href="/hilfe"<?= $aktiv('/hilfe') ?>>Hilfe</a>
        <a href="/konto"<?= $aktiv('/konto') ?>><?= e($u['name']) ?></a>
        <form method="post" action="/logout" class="inline"><?= csrf_field() ?><button class="link">Abmelden</button></form>
    </nav>
</header>
<?php endif; ?>
<main class="<?= $u ? 'inhalt' : 'karte-mitte' ?>">
    <?php foreach (take_flashes() as $f): ?>
        <div class="meldung <?= e($f['type']) ?>" role="<?= $f['type'] === 'fehler' ? 'alert' : 'status' ?>"><?= e($f['text']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
</body>
</html>
