<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <meta name="color-scheme" content="light dark">
    <title><?= e(app_name()) ?></title>
    <link rel="stylesheet" href="/assets/extern.css?v=2">
    <?php if (akzent()): ?><link rel="stylesheet" href="/farbe.css"><?php endif; ?>
    <link rel="icon" href="/assets/icon.svg" type="image/svg+xml">
</head>
<body>
<header class="kopf">
    <div class="kopf-innen">
        <a class="marke" href="/">
            <?php if (inhalt_datei('logo.png')): ?><img src="/assets/logo.png" alt=""><?php else: ?><span class="marke-zeichen"><?= icon('schild') ?></span><?php endif; ?>
            <span><?= e(app_name()) ?></span>
        </a>
        <span class="kopf-hinweis"><?= icon('schloss', 'i klein') ?> Anonym &amp; verschlüsselt</span>
    </div>
</header>
<main class="seite">
    <?= $inhalt ?>
</main>
<footer class="fuss">
    <nav><a href="/datenschutz">Datenschutz <span class="en">/ Privacy</span></a><a href="/anonymitaet">Anonymität <span class="en">/ Anonymity</span></a></nav>
    <p>Keine Cookies außer für die Sicherheitsprüfung · keine Protokolle · keine Inhalte von Drittanbietern</p>
</footer>
</body>
</html>
