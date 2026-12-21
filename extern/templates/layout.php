<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title><?= e(app_name()) ?></title>
    <link rel="stylesheet" href="/assets/extern.css">
    <link rel="icon" href="/assets/icon.svg" type="image/svg+xml">
</head>
<body>
<main>
    <header class="kopf">
        <?php if (inhalt_datei('logo.png')): ?><img class="logo" src="/assets/logo.png" alt="Logo"><?php endif; ?>
        <a class="titel" href="/"><?= e(app_name()) ?></a>
    </header>
    <?= $inhalt ?>
    <footer><a href="/datenschutz">Datenschutz / Privacy</a> · <a href="/anonymitaet">Anonymität / Anonymity</a></footer>
</main>
</body>
</html>
