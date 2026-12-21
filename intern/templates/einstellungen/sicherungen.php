<?php use App\Sicherungen; ?>
<a class="zurueck" href="/einstellungen"><?= icon('pfeil-links', 'i klein') ?> Einstellungen</a>
<div class="kopf">
    <div>
        <h1>Sicherungen</h1>
        <p class="leise">Die Datenbank wird täglich und vor jedem Update gesichert. Zurückgespielt wird nur auf dem Server.</p>
    </div>
    <form method="post" action="/einstellungen/sicherungen/jetzt"><?= csrf_field() ?>
        <button class="btn primaer"<?= $angefordert ? ' disabled' : '' ?>><?= icon('senden') ?> <?= $angefordert ? 'Sicherung läuft …' : 'Jetzt sichern' ?></button>
    </form>
</div>

<?php if (!$dienst): ?>
    <div class="meldung warn"><?= icon('warnung') ?><span>Der Sicherungsdienst ist noch nicht gelaufen. Auf dem Server <code>./deploy.sh</code> ausführen.</span></div>
<?php elseif (!$dienst['ok'] || !$dienst['laeuft']): ?>
    <div class="meldung fehler"><?= icon('x-kreis') ?><span><?= $dienst['laeuft'] ? e($dienst['meldung']) : 'Der Sicherungsdienst antwortet nicht (seit ' . e(fmt_dt($dienst['zeit'])) . '). Auf dem Server: ./deploy.sh logs sicherung' ?></span></div>
<?php endif; ?>

<div class="raster2">
<section class="karte" id="zeitplan">
    <h2>Zeitplan</h2>
    <form method="post" action="/einstellungen/sicherungen" class="stapel">
        <?= csrf_field() ?>
        <label class="check"><input type="checkbox" name="aktiv" value="1"<?= $zeit ? ' checked' : '' ?>> <span>Täglich sichern</span></label>
        <div class="zwei">
            <label for="zeit">Uhrzeit<input id="zeit" name="zeit" type="time" value="<?= e($zeit ?? '02:30') ?>"></label>
            <label for="aufheben">Tägliche Sicherungen aufheben<input id="aufheben" name="aufheben" type="number" min="<?= Sicherungen::AUFHEBEN_MIN ?>" max="<?= Sicherungen::AUFHEBEN_MAX ?>" value="<?= (int) $aufheben ?>" required>
                <span class="feldhinweis">Ältere werden gelöscht. Sicherungen vor Updates behält deploy.sh (<code>BACKUP_KEEP</code>).</span></label>
        </div>
        <div class="fuss"><button class="btn primaer">Speichern</button></div>
    </form>
</section>

<section class="karte" id="schutz">
    <h2>Verschlüsselung</h2>
    <?php if ($verschluesselt): ?>
        <p class="hinweis"><?= icon('haken-kreis', 'i klein') ?> <span>Die Sicherungen werden vollständig verschlüsselt (age). Der private Schlüssel liegt nicht auf dem Server.</span></p>
    <?php else: ?>
        <div class="meldung warn"><?= icon('warnung') ?><span>Die Sicherungen sind nicht verschlüsselt: Die Inhalte der Beschwerden sind zwar geschützt, Mitgliederdaten und Protokoll aber lesbar. Einrichten auf dem Server mit <code>./deploy.sh schluessel</code>.</span></div>
    <?php endif; ?>
    <p class="hinweis"><?= icon('info', 'i klein') ?> <span>Zurückspielen auf dem Server: <code>./deploy.sh restore backups/DATEI</code> – vorher wird der aktuelle Stand gesichert. Am besten den Sicherungsordner zusätzlich auf ein anderes System kopieren.</span></p>
</section>
</div>

<h2>Vorhandene Sicherungen</h2>
<?php if (!$liste): ?>
    <div class="leer"><p>Noch keine Sicherung vorhanden.</p></div>
<?php else: ?>
<div class="scroll">
<table class="liste stack">
    <thead><tr><th scope="col">Angelegt</th><th scope="col">Art</th><th scope="col">Größe</th><th scope="col">Datei</th></tr></thead>
    <tbody>
    <?php foreach ($liste as $s): ?>
        <tr>
            <td class="nowrap"><?= e(fmt_dt($s['erstellt'], 'd.m.Y H:i')) ?></td>
            <td><?= e(Sicherungen::art($s['datei'])) ?><?= $s['verschluesselt'] ? ' <span class="badge ok">verschlüsselt</span>' : '' ?></td>
            <td class="nowrap"><?= e(groesse($s['groesse'])) ?></td>
            <td class="klein leise"><code><?= e($s['datei']) ?></code></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
