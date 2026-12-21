<h1>Passwort vergessen</h1>
<p class="leise">Sie erhalten einen Link, mit dem Sie ein neues Passwort festlegen.</p>
<?php if (!$mail): ?>
    <div class="meldung warn"><?= icon('warnung') ?><span>Es ist kein Mailversand eingerichtet. Bitte wenden Sie sich an die Administration.</span></div>
<?php endif; ?>
<form method="post" action="/passwort/vergessen" class="stapel">
    <?= csrf_field() ?>
    <label for="email">E-Mail<input id="email" name="email" type="email" autocomplete="username" placeholder="Ihre E-Mail-Adresse" required autofocus></label>
    <button class="btn primaer">Link anfordern</button>
</form>
<p class="klein abstand"><a href="/login">Zurück zur Anmeldung</a></p>
