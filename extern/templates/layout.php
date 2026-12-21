<?php $logo = logo_url(); $farbe = akzent(); ?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <meta name="color-scheme" content="light dark">
    <title><?= e(app_name()) ?></title>
    <link rel="stylesheet" href="/assets/extern.css?v=3">
    <?php if ($farbe): ?><link rel="stylesheet" href="/farbe.css?v=<?= e(substr(md5($farbe), 0, 8)) ?>"><?php endif; ?>
    <link rel="icon" href="/assets/icon.svg" type="image/svg+xml">
</head>
<body>
<header class="kopf">
    <div class="kopf-innen">
        <a class="marke" href="/"><?php if ($logo): ?><img src="<?= e($logo) ?>" alt="" height="36"><?php endif; ?><span><?= e(app_name()) ?></span></a>
    </div>
</header>
<main class="seite">
    <?= $inhalt ?>
</main>
<footer class="fuss">
    <a href="/datenschutz">Datenschutzerklärung <span class="en">/ privacy policy</span></a>
    <a href="/anonymitaet">Was bedeutet anonym? <span class="en">/ anonymity</span></a>
</footer>
</body>
</html>
