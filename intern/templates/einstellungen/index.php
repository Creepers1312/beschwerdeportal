<?php use App\Konfiguration; ?>
<div class="kopf">
    <div>
        <h1>Einstellungen</h1>
        <p class="leise">E-Mail-Versand und Erscheinungsbild für den internen Bereich und das Beschwerdeportal.</p>
    </div>
</div>

<div class="raster2">
<?php if (!App\Core\Auth::admin()): ?>
<section class="karte" id="mail">
    <h2>E-Mail-Versand</h2>
    <p class="leise">Den Mailserver ändern nur Administratoren: Über ihn laufen auch die Links für „Passwort vergessen“.</p>
</section>
<?php else: ?>
<section class="karte" id="mail">
    <h2>E-Mail-Versand</h2>
    <p class="leise">Für Benachrichtigungen bei neuen Beschwerden, Einladungen und „Passwort vergessen“. Die Mails enthalten nie Inhalte von Beschwerden.</p>
    <p class="hinweis"><?= icon('info', 'i klein') ?> <span><?= $mailOberflaeche
        ? 'Eingestellt hier in der Oberfläche.'
        : ($mail['host'] !== '' ? 'Zurzeit gelten die Werte aus der .env auf dem Server. Beim Speichern übernimmt die Oberfläche.' : 'Noch kein Mailserver eingestellt – es werden keine Mails versendet.') ?></span></p>
    <form method="post" action="/einstellungen/mail" class="stapel" autocomplete="off">
        <?= csrf_field() ?>
        <div class="zwei">
            <label for="host">Mailserver<input id="host" name="host" value="<?= e($mail['host']) ?>" maxlength="200" placeholder="mail.example.com" required></label>
            <label for="port">Port<input id="port" name="port" type="number" min="1" max="65535" value="<?= (int) $mail['port'] ?>" required></label>
        </div>
        <label for="sicherheit">Verschlüsselung
            <select id="sicherheit" name="sicherheit">
                <?php foreach (Konfiguration::SICHERHEIT as $k => $t): ?>
                    <option value="<?= $k ?>"<?= $mail['sicherheit'] === $k ? ' selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label for="from">Absender<input id="from" name="from" type="email" value="<?= e($mail['from']) ?>" maxlength="200" placeholder="beschwerdeportal@example.com">
            <span class="feldhinweis">Leer = beschwerdeportal@ und die Domain des internen Bereichs.</span></label>
        <div class="zwei">
            <label for="user">Benutzername<input id="user" name="user" value="<?= e($mail['user']) ?>" maxlength="200" autocomplete="off">
                <span class="feldhinweis">Leer = ohne Anmeldung (interner Mailserver).</span></label>
            <label for="smtp_passwort">Passwort<input id="smtp_passwort" name="passwort" type="password" maxlength="500" autocomplete="new-password" placeholder="<?= $passwortGespeichert ? '•••••••• (gespeichert)' : '' ?>">
                <span class="feldhinweis"><?= $passwortGespeichert ? 'Leer lassen = unverändert (bei anderem Server oder Benutzer neu eingeben).' : 'Wird verschlüsselt gespeichert.' ?></span></label>
        </div>
        <?php if ($passwortGespeichert): ?>
            <label class="check"><input type="checkbox" name="passwort_loeschen" value="1"> <span>Gespeichertes Passwort entfernen</span></label>
        <?php endif; ?>
        <?php if (!$geheim): ?>
            <div class="meldung warn"><?= icon('warnung') ?><span>APP_KEY fehlt in der .env: Ein Passwort kann erst gespeichert werden, wenn auf dem Server <code>./deploy.sh</code> gelaufen ist.</span></div>
        <?php endif; ?>
        <div class="fuss"><button class="btn primaer">Speichern</button></div>
    </form>
    <div class="aktionen abstand">
        <?php if ($mail['host'] !== ''): ?>
            <form method="post" action="/einstellungen/mail/test"><?= csrf_field() ?><button class="btn"><?= icon('senden') ?> Testmail an mich senden</button></form>
        <?php endif; ?>
        <?php if ($mailOberflaeche): ?>
            <form method="post" action="/einstellungen/mail/zuruecksetzen"><?= csrf_field() ?><button class="btn leise">Werte aus der .env verwenden</button></form>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<div class="stapel">
<section class="karte" id="logo">
    <h2>Logo</h2>
    <p class="leise">Erscheint in der Seitenleiste, bei der Anmeldung und im Kopf des Beschwerdeportals – immer auf der Akzentfarbe. Am besten eine helle oder weiße Fassung mit transparentem Hintergrund.</p>
    <div class="bild-feld">
        <div class="vorschau"><?= $logo ? '<img src="' . e($logo) . '" alt="Aktuelles Logo">' : 'kein Logo' ?></div>
        <form method="post" action="/einstellungen/logo" enctype="multipart/form-data" class="stapel">
            <?= csrf_field() ?>
            <label for="logo-datei">Neues Logo (PNG, JPG oder WebP, höchstens 2 MB)<input id="logo-datei" name="logo" type="file" accept="image/png,image/jpeg,image/webp" required></label>
            <div class="aktionen"><button class="btn primaer"><?= icon('bild') ?> Hochladen</button></div>
        </form>
    </div>
    <?php if ($logoEigen): ?>
        <form method="post" action="/einstellungen/logo/loeschen" class="abstand"><?= csrf_field() ?><button class="btn leise">Logo entfernen</button></form>
    <?php endif; ?>
</section>

<section class="karte" id="farbe">
    <h2>Akzentfarbe</h2>
    <p class="leise">Farbe der Seitenleiste, der Knöpfe und des Kopfs im Beschwerdeportal, z. B. die Hausfarbe.</p>
    <form method="post" action="/einstellungen/farbe" class="stapel">
        <?= csrf_field() ?>
        <label for="farbe-wert" class="farb-feld">
            <input id="farbe-wert" name="farbe" type="color" value="<?= e($farbe ?? '#0e7490') ?>">
            <span><?= $farbeEigen ? 'eigene Farbe ' : ($farbe ? 'aus der .env ' : 'Standardfarbe ') ?><code><?= e($farbe ?? '#0e7490') ?></code></span>
        </label>
        <div class="fuss">
            <?php if ($farbeEigen): ?><button class="btn leise" name="standard" value="1" formnovalidate>Standard</button><?php endif; ?>
            <button class="btn primaer">Speichern</button>
        </div>
    </form>
</section>
</div>
</div>
