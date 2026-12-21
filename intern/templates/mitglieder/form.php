<?php $neu = (int) $m['id'] === 0; $name = trim($m['vorname'] . ' ' . $m['nachname']); ?>
<a class="zurueck" href="/mitglieder"><?= icon('pfeil-links', 'i klein') ?> Mitglieder</a>
<header class="seitenkopf">
    <div class="person gross">
        <?php if (!$neu): ?><?= avatar($name, 'gross') ?><?php else: ?><span class="avatar gross leer"><?= icon('person-plus') ?></span><?php endif; ?>
        <div>
            <h1><?= $neu ? 'Mitglied einladen' : e($name) ?></h1>
            <p class="unterzeile"><?= $neu ? 'Das neue Mitglied erhält eine Einladung per Mail und legt sein Passwort selbst fest.' : e($m['email']) ?></p>
        </div>
    </div>
</header>

<?php if ($link): ?>
    <div class="meldung warn">
        <?= icon('link') ?>
        <div class="voll">
            <strong>Einladungslink</strong> – 7 Tage gültig, nur einmal verwendbar. Bitte vertraulich weitergeben.
            <input class="link-feld" type="text" value="<?= e($link) ?>" readonly aria-label="Einladungslink">
        </div>
    </div>
<?php endif; ?>

<div class="schmal-raster">
<form method="post" action="/mitglieder/<?= (int) $m['id'] ?>" class="karte formular">
    <?= csrf_field() ?>
    <h2 class="karte-titel"><?= icon('person') ?> Angaben</h2>
    <div class="zwei">
        <div class="feld"><label for="vorname">Vorname</label><input id="vorname" name="vorname" value="<?= e($m['vorname']) ?>" maxlength="100" autocomplete="off" required></div>
        <div class="feld"><label for="nachname">Nachname</label><input id="nachname" name="nachname" value="<?= e($m['nachname']) ?>" maxlength="100" autocomplete="off" required></div>
    </div>
    <div class="feld"><label for="email">E-Mail</label><input id="email" name="email" type="email" value="<?= e($m['email']) ?>" maxlength="200" autocomplete="off" required></div>

    <h2 class="karte-titel abschnitt"><?= icon('schild') ?> Rechte &amp; Einstellungen</h2>
    <label class="schalter-zeile">
        <span><strong>Administrator</strong><small>Verwaltet Mitglieder und sieht das Protokoll.</small></span>
        <input type="checkbox" class="schalter" name="admin" value="1"<?= $m['admin'] ? ' checked' : '' ?>>
    </label>
    <label class="schalter-zeile">
        <span><strong>Mail bei neuen Beschwerden</strong><small>Die Mail enthält keine Inhalte, nur einen Hinweis.</small></span>
        <input type="checkbox" class="schalter" name="benachrichtigen" value="1"<?= $m['benachrichtigen'] ? ' checked' : '' ?>>
    </label>
    <?php if (!$neu): ?>
        <label class="schalter-zeile">
            <span><strong>Konto aktiv</strong><small>Deaktivierte Konten können sich nicht mehr anmelden.</small></span>
            <input type="checkbox" class="schalter" name="aktiv" value="1"<?= $m['aktiv'] ? ' checked' : '' ?>>
        </label>
    <?php endif; ?>
    <div class="formular-fuss">
        <a class="knopf dezent" href="/mitglieder">Abbrechen</a>
        <button class="knopf"><?= $neu ? icon('senden') . ' Anlegen und einladen' : icon('haken') . ' Speichern' ?></button>
    </div>
</form>

<?php if (!$neu && $m['aktiv']): ?>
    <section class="karte">
        <h2 class="karte-titel"><?= icon('schluessel') ?> Zugang</h2>
        <p class="hinweis"><?= $m['eingerichtet'] ? 'Das Mitglied hat sein Passwort vergessen? Senden Sie einen Link, mit dem es ein neues festlegt.' : 'Das Mitglied hat die Einladung noch nicht angenommen.' ?></p>
        <form method="post" action="/mitglieder/<?= (int) $m['id'] ?>/einladen">
            <?= csrf_field() ?>
            <button class="knopf voll zweit"><?= icon('mail') ?> <?= $m['eingerichtet'] ? 'Link zum Zurücksetzen des Passworts senden' : 'Einladung erneut senden' ?></button>
        </form>
    </section>
<?php endif; ?>
</div>
