<?php use App\Core\Auth; $name = $m['vorname'] . ' ' . $m['nachname']; ?>
<div class="kopf">
    <div>
        <h1>Mein Konto</h1>
        <p class="leise"><?= e($name) ?> · <?= e($m['email']) ?> · <?= e(Auth::ROLLEN[$m['rolle']] ?? '') ?></p>
    </div>
</div>
<div class="raster2">
<section class="karte">
    <h2>Benachrichtigung</h2>
    <form method="post" action="/konto/benachrichtigung" class="stapel">
        <?= csrf_field() ?>
        <label class="check"><input type="checkbox" name="benachrichtigen" value="1"<?= $m['benachrichtigen'] ? ' checked' : '' ?>>
            <span><b>Mail bei neuen Beschwerden</b><small>Ohne Inhalte – nur ein Hinweis mit Link zum Portal.</small></span></label>
        <div class="fuss"><button class="btn">Speichern</button></div>
    </form>
    <p class="hinweis"><?= icon('info', 'i klein') ?> Name und E-Mail-Adresse ändert die Administration.</p>
</section>
<section class="karte">
    <h2>Passwort ändern</h2>
    <form method="post" action="/konto/passwort" class="stapel">
        <?= csrf_field() ?>
        <input type="text" name="username" value="<?= e($m['email']) ?>" autocomplete="username" hidden>
        <label for="alt">Bisheriges Passwort<input id="alt" name="alt" type="password" autocomplete="current-password" required></label>
        <label for="passwort">Neues Passwort<input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="<?= (int) $min ?>" required>
            <span class="feldhinweis">Mindestens <?= (int) $min ?> Zeichen.</span></label>
        <label for="passwort2">Neues Passwort wiederholen<input id="passwort2" name="passwort2" type="password" autocomplete="new-password" minlength="<?= (int) $min ?>" required></label>
        <div class="fuss"><button class="btn primaer">Passwort ändern</button></div>
    </form>
</section>
</div>
