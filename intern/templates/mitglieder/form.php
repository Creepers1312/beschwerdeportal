<?php use App\Core\Auth; $neu = (int) $m['id'] === 0; $name = trim($m['vorname'] . ' ' . $m['nachname']); ?>
<a class="zurueck" href="/mitglieder"><?= icon('pfeil-links', 'i klein') ?> Mitglieder</a>
<div class="kopf">
    <div>
        <h1><?= $neu ? 'Mitglied einladen' : e($name) ?></h1>
        <p class="leise"><?= $neu ? 'Das neue Mitglied erhält eine Einladung per Mail und legt sein Passwort selbst fest.' : e($m['email']) ?></p>
    </div>
</div>

<?php if ($link): ?>
    <div class="meldung warn">
        <?= icon('link') ?>
        <div>
            <span>Einladungslink – 7 Tage gültig, nur einmal verwendbar. Bitte vertraulich weitergeben.</span>
            <input class="link-feld" type="text" value="<?= e($link) ?>" readonly aria-label="Einladungslink">
        </div>
    </div>
<?php endif; ?>

<div class="schmal">
<form method="post" action="/mitglieder/<?= (int) $m['id'] ?>" class="karte stapel">
    <?= csrf_field() ?>
    <div class="zwei">
        <label for="vorname">Vorname<input id="vorname" name="vorname" value="<?= e($m['vorname']) ?>" maxlength="100" autocomplete="off" required></label>
        <label for="nachname">Nachname<input id="nachname" name="nachname" value="<?= e($m['nachname']) ?>" maxlength="100" autocomplete="off" required></label>
    </div>
    <label for="email">E-Mail<input id="email" name="email" type="email" value="<?= e($m['email']) ?>" maxlength="200" autocomplete="off" required></label>
    <label for="rolle">Rolle
        <select id="rolle" name="rolle">
            <?php foreach (Auth::ROLLEN as $r => $titel): ?>
                <option value="<?= $r ?>"<?= $m['rolle'] === $r ? ' selected' : '' ?>><?= e($titel) ?></option>
            <?php endforeach; ?>
        </select>
        <span class="feldhinweis">Mitglied: Beschwerden bearbeiten · Einstellungen: zusätzlich Erscheinungsbild, rechtliche Angaben und Datenschutz · Administrator: zusätzlich Mitglieder, E-Mail-Versand, Sicherungen und Protokoll</span>
    </label>
    <label class="check"><input type="checkbox" name="benachrichtigen" value="1"<?= $m['benachrichtigen'] ? ' checked' : '' ?>>
        <span><b>Mail bei neuen Beschwerden</b><small>Die Mail enthält keine Inhalte, nur einen Hinweis mit Link.</small></span></label>
    <?php if (!$neu): ?>
        <label class="check"><input type="checkbox" name="aktiv" value="1"<?= $m['aktiv'] ? ' checked' : '' ?>>
            <span><b>Konto aktiv</b><small>Deaktivierte Konten können sich nicht mehr anmelden.</small></span></label>
    <?php endif; ?>
    <div class="fuss">
        <a class="btn leise" href="/mitglieder">Abbrechen</a>
        <button class="btn primaer"><?= $neu ? 'Anlegen und einladen' : 'Speichern' ?></button>
    </div>
</form>

<?php if (!$neu && $m['aktiv']): ?>
    <section class="karte">
        <h2>Zugang</h2>
        <p class="leise"><?= $m['eingerichtet'] ? 'Passwort vergessen? Senden Sie einen Link, mit dem das Mitglied ein neues festlegt.' : 'Das Mitglied hat die Einladung noch nicht angenommen.' ?></p>
        <form method="post" action="/mitglieder/<?= (int) $m['id'] ?>/einladen">
            <?= csrf_field() ?>
            <button class="btn"><?= icon('mail') ?> <?= $m['eingerichtet'] ? 'Link zum Zurücksetzen senden' : 'Einladung erneut senden' ?></button>
        </form>
    </section>
<?php endif; ?>
</div>
