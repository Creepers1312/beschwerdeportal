<section class="karte schmal">
    <h1><?= $link['zweck'] === 'einladung' ? 'Willkommen, ' . e($link['vorname']) : 'Neues Passwort' ?></h1>
    <p>Legen Sie ein Passwort für <strong><?= e($link['email']) ?></strong> fest (mindestens <?= (int) $min ?> Zeichen).</p>
    <form method="post" action="/passwort/neu">
        <?= csrf_field() ?>
        <input type="hidden" name="t" value="<?= e($token) ?>">
        <input type="text" name="username" value="<?= e($link['email']) ?>" autocomplete="username" hidden>
        <label for="passwort">Neues Passwort</label>
        <input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="<?= (int) $min ?>" required autofocus>
        <label for="passwort2">Passwort wiederholen</label>
        <input id="passwort2" name="passwort2" type="password" autocomplete="new-password" minlength="<?= (int) $min ?>" required>
        <button class="knopf voll">Passwort speichern</button>
    </form>
</section>
