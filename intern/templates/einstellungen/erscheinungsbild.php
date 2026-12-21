<a class="zurueck" href="/einstellungen"><?= icon('pfeil-links', 'i klein') ?> Einstellungen</a>
<div class="kopf">
    <div>
        <h1>Erscheinungsbild</h1>
        <p class="leise">Logo, Web-Symbol und Akzentfarbe für den internen Bereich und das Beschwerdeportal.</p>
    </div>
</div>

<div class="raster2">
<section class="karte" id="logo">
    <h2>Logo</h2>
    <p class="leise">Erscheint in der Seitenleiste, bei der Anmeldung und im Kopf des Beschwerdeportals – immer auf der Akzentfarbe. Am besten eine helle oder weiße Fassung mit transparentem Hintergrund.</p>
    <div class="bild-feld">
        <div class="vorschau"><?= $logo ? '<img src="' . e($logo) . '" alt="Aktuelles Logo">' : 'kein Logo' ?></div>
        <form method="post" action="/einstellungen/logo" enctype="multipart/form-data" class="stapel">
            <?= csrf_field() ?>
            <label for="logo-datei">Neues Logo (PNG, JPG oder WebP, höchstens 2 MB)<input id="logo-datei" name="logo" type="file" accept="image/png,image/jpeg,image/webp" required></label>
            <div class="aktionen"><button class="btn primaer"><?= icon('bild') ?> Hochladen</button></div>
        </form>
    </div>
    <?php if ($logoEigen): ?>
        <form method="post" action="/einstellungen/logo/loeschen" class="abstand"><?= csrf_field() ?><button class="btn leise">Logo entfernen</button></form>
    <?php endif; ?>
</section>

<section class="karte" id="symbol">
    <h2>Web-Symbol</h2>
    <p class="leise">Das kleine Bild im Browser-Tab und bei Lesezeichen – für den internen Bereich und das Beschwerdeportal. Am besten ein quadratisches Bild, z. B. das Firmenzeichen ohne Schrift.</p>
    <div class="bild-feld">
        <div class="vorschau symbol"><img src="<?= e($symbol) ?>" alt="Aktuelles Web-Symbol"></div>
        <form method="post" action="/einstellungen/symbol" enctype="multipart/form-data" class="stapel">
            <?= csrf_field() ?>
            <label for="symbol-datei">Neues Web-Symbol (PNG, JPG oder WebP, höchstens 2 MB)<input id="symbol-datei" name="symbol" type="file" accept="image/png,image/jpeg,image/webp" required></label>
            <div class="aktionen"><button class="btn primaer"><?= icon('bild') ?> Hochladen</button></div>
        </form>
    </div>
    <?php if ($symbolEigen): ?>
        <form method="post" action="/einstellungen/symbol/loeschen" class="abstand"><?= csrf_field() ?><button class="btn leise">Web-Symbol entfernen</button></form>
    <?php endif; ?>
</section>

<section class="karte" id="farbe">
    <h2>Akzentfarbe</h2>
    <p class="leise">Farbe der Seitenleiste, der Knöpfe und des Kopfs im Beschwerdeportal, z. B. die Hausfarbe.</p>
    <form method="post" action="/einstellungen/farbe" class="stapel">
        <?= csrf_field() ?>
        <label for="farbe-wert" class="farb-feld">
            <input id="farbe-wert" name="farbe" type="color" value="<?= e($farbe ?? '#0e7490') ?>">
            <span><?= $farbeEigen ? 'eigene Farbe ' : ($farbe ? 'aus der .env ' : 'Standardfarbe ') ?><code><?= e($farbe ?? '#0e7490') ?></code></span>
        </label>
        <div class="fuss">
            <?php if ($farbeEigen): ?><button class="btn leise" name="standard" value="1" formnovalidate>Standard</button><?php endif; ?>
            <button class="btn primaer">Speichern</button>
        </div>
    </form>
</section>
</div>
