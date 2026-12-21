<section class="karte schmal">
    <h1>Passwort vergessen</h1>
    <?php if (!$mail): ?>
        <div class="meldung warn">Es ist kein Mailversand eingerichtet. Bitte wenden Sie sich an die Administration Ihres Betriebsrats.</div>
    <?php endif; ?>
    <p>Geben Sie Ihre E-Mail-Adresse ein. Sie erhalten einen Link, mit dem Sie ein neues Passwort festlegen.</p>
    <form method="post" action="/passwort/vergessen">
        <?= csrf_field() ?>
        <label for="email">E-Mail</label>
        <input id="email" name="email" type="email" autocomplete="username" required autofocus>
        <button class="knopf voll">Link anfordern</button>
    </form>
    <p class="unten"><a href="/login">Zurück zur Anmeldung</a></p>
</section>
