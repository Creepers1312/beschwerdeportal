<section class="karte schmal">
    <?php if (inhalt_datei('logo.png')): ?><img class="logo" src="/logo.png" alt="Logo"><?php endif; ?>
    <h1><?= e(app_name()) ?></h1>
    <p class="leise">Anmeldung nur für Mitglieder des Betriebsrats.</p>
    <form method="post" action="/login">
        <?= csrf_field() ?>
        <label for="email">E-Mail</label>
        <input id="email" name="email" type="email" autocomplete="username" value="<?= e($email) ?>" required autofocus>
        <label for="passwort">Passwort</label>
        <input id="passwort" name="passwort" type="password" autocomplete="current-password" required>
        <button class="knopf voll">Anmelden</button>
    </form>
    <p class="unten"><a href="/passwort/vergessen">Passwort vergessen?</a></p>
    <?php if ($extern = env('EXTERN_URL')): ?>
        <p class="unten leise">Sie möchten eine Beschwerde einreichen? <a href="<?= e($extern) ?>">Zum Beschwerdeformular</a></p>
    <?php endif; ?>
</section>
