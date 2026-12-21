<section class="karte einstieg-karte">
    <h1><?= $link['zweck'] === 'einladung' ? 'Willkommen, ' . e($link['vorname']) . '!' : 'Neues Passwort' ?></h1>
    <p class="unterzeile">Legen Sie ein Passwort für <strong><?= e($link['email']) ?></strong> fest.</p>
    <form method="post" action="/passwort/neu" class="formular">
        <?= csrf_field() ?>
        <input type="hidden" name="t" value="<?= e($token) ?>">
        <input type="text" name="username" value="<?= e($link['email']) ?>" autocomplete="username" hidden>
        <div class="feld">
            <label for="passwort">Neues Passwort</label>
            <div class="eingabe-symbol"><?= icon('schloss') ?><input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="<?= (int) $min ?>" aria-describedby="pw-hinweis" required autofocus></div>
            <p class="feld-hinweis" id="pw-hinweis">Mindestens <?= (int) $min ?> Zeichen. Ein Satz aus mehreren Wörtern ist leicht zu merken und sicher.</p>
        </div>
        <div class="feld">
            <label for="passwort2">Passwort wiederholen</label>
            <div class="eingabe-symbol"><?= icon('schloss') ?><input id="passwort2" name="passwort2" type="password" autocomplete="new-password" minlength="<?= (int) $min ?>" required></div>
        </div>
        <button class="knopf voll gross">Passwort speichern</button>
    </form>
</section>
