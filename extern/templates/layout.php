<?php $logo = logo_url(); $farbe = akzent(); $hier = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'; ?>
<!DOCTYPE html>
<html lang="<?= e(sprache()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <meta name="color-scheme" content="light dark">
    <title><?= e(app_name()) ?></title>
    <link rel="stylesheet" href="/assets/extern.css?v=<?= (int) @filemtime(dirname(__DIR__) . '/public/assets/extern.css') ?>">
    <?php if ($farbe): ?><link rel="stylesheet" href="/farbe.css?v=<?= e(substr(md5($farbe), 0, 8)) ?>"><?php endif; ?>
    <?php $symbol = symbol_url(); ?><link rel="icon" href="<?= e($symbol) ?>" type="<?= str_ends_with(strtok($symbol, '?'), '.svg') ? 'image/svg+xml' : 'image/png' ?>">
    <?php if (!str_ends_with(strtok($symbol, '?'), '.svg')): ?><link rel="apple-touch-icon" href="<?= e($symbol) ?>"><?php endif; ?>
</head>
<body>
<header class="kopf">
    <div class="kopf-innen">
        <a class="marke" href="<?= e(url('/')) ?>"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" height="36"><?php endif; ?><span><?= e(app_name()) ?></span></a>
        <nav class="sprachen" aria-label="<?= e(t('Sprache', 'Language')) ?>">
            <?php foreach (SPRACHEN as $code => $name): ?>
                <a href="<?= e(url($hier, $code)) ?>" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"<?= $code === sprache() ? ' aria-current="true"' : '' ?>><?= e($name) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
<main class="seite">
    <?= $inhalt ?>
</main>
<footer class="fuss">
    <?php if ($impressum = impressum_url()): ?>
        <a href="<?= e($impressum) ?>"<?= str_starts_with($impressum, 'http') ? ' rel="noopener noreferrer" target="_blank"' : '' ?>><?= e(t('Impressum', 'Legal notice')) ?></a>
    <?php endif; ?>
    <a href="<?= e(url('/datenschutz')) ?>"><?= e(t('Datenschutz', 'Privacy')) ?></a>
    <a href="<?= e(url('/anonymitaet')) ?>"><?= e(t('Anonymität', 'Anonymity')) ?></a>
</footer>
</body>
</html>
