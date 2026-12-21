<?php $name = $m['vorname'] . ' ' . $m['nachname']; ?>
<header class="seitenkopf">
    <div class="person gross">
        <?= avatar($name, 'gross') ?>
        <div>
            <h1><?= e($name) ?></h1>
            <p class="unterzeile"><?= e($m['email']) ?> · <?= $m['admin'] ? 'Administrator' : 'Mitglied' ?></p>
        </div>
    </div>
</header>
<div class="raster-zwei">
<section class="karte">
    <h2 class="karte-titel"><?= icon('glocke') ?> Benachrichtigung</h2>
    <form method="post" action="/konto/benachrichtigung" class="formular">
        <?= csrf_field() ?>
        <label class="schalter-zeile">
            <span><strong>Mail bei neuen Beschwerden</strong><small>Ohne Inhalte – nur ein Hinweis mit Link zum Portal.</small></span>
            <input type="checkbox" class="schalter" name="benachrichtigen" value="1"<?= $m['benachrichtigen'] ? ' checked' : '' ?>>
        </label>
        <div class="formular-fuss"><button class="knopf zweit"><?= icon('haken') ?> Speichern</button></div>
    </form>
    <p class="hinweis"><?= icon('info', 'i klein') ?> Name und E-Mail-Adresse ändert die Administration.</p>
</section>
<section class="karte">
    <h2 class="karte-titel"><?= icon('schluessel') ?> Passwort ändern</h2>
    <form method="post" action="/konto/passwort" class="formular">
        <?= csrf_field() ?>
        <input type="text" name="username" value="<?= e($m['email']) ?>" autocomplete="username" hidden>
        <div class="feld"><label for="alt">Bisheriges Passwort</label><input id="alt" name="alt" type="password" autocomplete="current-password" required></div>
        <div class="feld">
            <label for="passwort">Neues Passwort</label>
            <input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="<?= (int) $min ?>" aria-describedby="pw-hinweis" required>
            <p class="feld-hinweis" id="pw-hinweis">Mindestens <?= (int) $min ?> Zeichen.</p>
        </div>
        <div class="feld"><label for="passwort2">Neues Passwort wiederholen</label><input id="passwort2" name="passwort2" type="password" autocomplete="new-password" minlength="<?= (int) $min ?>" required></div>
        <div class="formular-fuss"><button class="knopf">Passwort ändern</button></div>
    </form>
</section>
</div>
