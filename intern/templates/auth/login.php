<section class="karte einstieg-karte">
    <h1>Anmelden</h1>
    <p class="unterzeile">Nur für Mitglieder des Betriebsrats.</p>
    <form method="post" action="/login" class="formular">
        <?= csrf_field() ?>
        <div class="feld">
            <label for="email">E-Mail</label>
            <div class="eingabe-symbol"><?= icon('mail') ?><input id="email" name="email" type="email" autocomplete="username" value="<?= e($email) ?>" placeholder="Ihre E-Mail-Adresse" required autofocus></div>
        </div>
        <div class="feld">
            <div class="label-zeile"><label for="passwort">Passwort</label><a href="/passwort/vergessen">Vergessen?</a></div>
            <div class="eingabe-symbol"><?= icon('schloss') ?><input id="passwort" name="passwort" type="password" autocomplete="current-password" required></div>
        </div>
        <button class="knopf voll gross">Anmelden</button>
    </form>
    <?php if ($extern = env('EXTERN_URL')): ?>
        <p class="einstieg-hinweis">Sie möchten eine Beschwerde einreichen? <a href="<?= e($extern) ?>">Zum Beschwerdeformular</a></p>
    <?php endif; ?>
</section>
