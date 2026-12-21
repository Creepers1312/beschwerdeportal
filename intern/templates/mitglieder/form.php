<?php $neu = (int) $m['id'] === 0; ?>
<p class="zurueck"><a href="/mitglieder">← Mitglieder</a></p>
<section class="karte mittel">
    <h1><?= $neu ? 'Mitglied anlegen' : e($m['vorname'] . ' ' . $m['nachname']) ?></h1>
    <?php if ($link): ?>
        <div class="meldung warn">
            Einladungslink (7 Tage gültig, nur einmal verwendbar) – bitte vertraulich weitergeben:<br>
            <input class="link-feld" type="text" value="<?= e($link) ?>" readonly aria-label="Einladungslink">
        </div>
    <?php endif; ?>
    <form method="post" action="/mitglieder/<?= (int) $m['id'] ?>">
        <?= csrf_field() ?>
        <div class="zwei">
            <div><label for="vorname">Vorname</label><input id="vorname" name="vorname" value="<?= e($m['vorname']) ?>" maxlength="100" required></div>
            <div><label for="nachname">Nachname</label><input id="nachname" name="nachname" value="<?= e($m['nachname']) ?>" maxlength="100" required></div>
        </div>
        <label for="email">E-Mail</label>
        <input id="email" name="email" type="email" value="<?= e($m['email']) ?>" maxlength="200" required>
        <label class="haken"><input type="checkbox" name="admin" value="1"<?= $m['admin'] ? ' checked' : '' ?>> Administrator (verwaltet Mitglieder, sieht das Protokoll)</label>
        <label class="haken"><input type="checkbox" name="benachrichtigen" value="1"<?= $m['benachrichtigen'] ? ' checked' : '' ?>> Mail bei neuen Beschwerden</label>
        <?php if (!$neu): ?>
            <label class="haken"><input type="checkbox" name="aktiv" value="1"<?= $m['aktiv'] ? ' checked' : '' ?>> Konto aktiv (deaktivierte Konten können sich nicht anmelden)</label>
        <?php else: ?>
            <p class="leise klein">Das neue Mitglied erhält eine Einladung per Mail und legt sein Passwort selbst fest.</p>
        <?php endif; ?>
        <button class="knopf"><?= $neu ? 'Anlegen und einladen' : 'Speichern' ?></button>
    </form>
    <?php if (!$neu && $m['aktiv']): ?>
        <form method="post" action="/mitglieder/<?= (int) $m['id'] ?>/einladen" class="abstand">
            <?= csrf_field() ?>
            <button class="knopf zweit"><?= $m['eingerichtet'] ? 'Link zum Zurücksetzen des Passworts senden' : 'Einladung erneut senden' ?></button>
        </form>
    <?php endif; ?>
</section>
