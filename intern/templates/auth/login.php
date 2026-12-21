<h1>Anmelden</h1>
<p class="leise">Bitte melden Sie sich an. Nur für Mitglieder des Betriebsrats.</p>
<form method="post" action="/login" class="stapel">
    <?= csrf_field() ?>
    <label for="email">E-Mail<input id="email" name="email" type="email" autocomplete="username" value="<?= e($email) ?>" placeholder="Ihre E-Mail-Adresse" required autofocus></label>
    <label for="passwort"><span class="label-zeile">Passwort <a href="/passwort/vergessen">Passwort vergessen?</a></span>
        <input id="passwort" name="passwort" type="password" autocomplete="current-password" required></label>
    <button class="btn primaer">Anmelden</button>
</form>
<?php if ($extern = env('EXTERN_URL')): ?>
    <p class="leise klein abstand">Beschwerde einreichen? <a href="<?= e($extern) ?>">Zum Beschwerdeportal</a></p>
<?php endif; ?>
