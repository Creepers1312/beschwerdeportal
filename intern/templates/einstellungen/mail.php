<?php use App\Konfiguration; ?>
<a class="zurueck" href="/einstellungen"><?= icon('pfeil-links', 'i klein') ?> Einstellungen</a>
<div class="kopf">
    <div>
        <h1>E-Mail-Versand</h1>
        <p class="leise">Für Benachrichtigungen bei neuen Beschwerden, Einladungen und „Passwort vergessen“. Die Mails enthalten nie Inhalte von Beschwerden.</p>
    </div>
</div>

<div class="raster2">
<section class="karte" id="mail">
    <h2>Mailserver</h2>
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

<section class="karte" id="benachrichtigung">
    <h2>Benachrichtigungen</h2>
    <p class="leise">Neue Beschwerden werden gesammelt und nur zu festen Uhrzeiten gemeldet – sonst verrät die Uhrzeit einer Mail, wann jemand eine Beschwerde abgeschickt hat.</p>
    <p><b><?= strtolower(trim($zeiten)) === 'sofort' ? 'sofort (innerhalb einer Minute)' : e(str_replace(',', ', ', $zeiten)) . ' Uhr' ?></b></p>
    <p class="hinweis"><?= icon('info', 'i klein') ?> <span>Einstellbar auf dem Server in der .env (<code>BENACHRICHTIGUNG_ZEITEN</code>). Ob sie Mails bekommen, legen die Mitglieder unter „Mein Konto“ fest.</span></p>
</section>
</div>
