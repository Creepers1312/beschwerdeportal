<section class="karte einstieg-karte">
    <h1>Passwort vergessen</h1>
    <p class="unterzeile">Sie erhalten einen Link, mit dem Sie ein neues Passwort festlegen.</p>
    <?php if (!$mail): ?>
        <div class="meldung warn"><?= icon('warnung') ?><span>Es ist kein Mailversand eingerichtet. Bitte wenden Sie sich an die Administration Ihres Betriebsrats.</span></div>
    <?php endif; ?>
    <form method="post" action="/passwort/vergessen" class="formular">
        <?= csrf_field() ?>
        <div class="feld">
            <label for="email">E-Mail</label>
            <div class="eingabe-symbol"><?= icon('mail') ?><input id="email" name="email" type="email" autocomplete="username" placeholder="Ihre E-Mail-Adresse" required autofocus></div>
        </div>
        <button class="knopf voll gross"><?= icon('senden') ?> Link anfordern</button>
    </form>
    <p class="einstieg-hinweis"><a href="/login"><?= icon('pfeil-links', 'i klein') ?> Zurück zur Anmeldung</a></p>
</section>
