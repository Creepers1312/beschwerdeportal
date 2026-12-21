<h1>Mein Konto</h1>
<div class="spalten gleich">
<section class="karte">
    <h2>Angaben</h2>
    <p><?= e($m['vorname'] . ' ' . $m['nachname']) ?><br><?= e($m['email']) ?><br><span class="leise"><?= $m['admin'] ? 'Administrator' : 'Mitglied' ?></span></p>
    <p class="leise klein">Name und E-Mail ändert die Administration.</p>
    <form method="post" action="/konto/benachrichtigung">
        <?= csrf_field() ?>
        <label class="haken"><input type="checkbox" name="benachrichtigen" value="1"<?= $m['benachrichtigen'] ? ' checked' : '' ?>> Mail bei neuen Beschwerden</label>
        <button class="knopf zweit">Speichern</button>
    </form>
</section>
<section class="karte">
    <h2>Passwort ändern</h2>
    <form method="post" action="/konto/passwort">
        <?= csrf_field() ?>
        <input type="text" name="username" value="<?= e($m['email']) ?>" autocomplete="username" hidden>
        <label for="alt">Bisheriges Passwort</label>
        <input id="alt" name="alt" type="password" autocomplete="current-password" required>
        <label for="passwort">Neues Passwort (mindestens <?= (int) $min ?> Zeichen)</label>
        <input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="<?= (int) $min ?>" required>
        <label for="passwort2">Neues Passwort wiederholen</label>
        <input id="passwort2" name="passwort2" type="password" autocomplete="new-password" minlength="<?= (int) $min ?>" required>
        <button class="knopf">Passwort ändern</button>
    </form>
</section>
</div>
