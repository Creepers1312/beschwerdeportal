<?php
$texte = [
    'login' => 'Anmeldung', 'logout' => 'Abmeldung', 'login_fehlgeschlagen' => 'Anmeldung fehlgeschlagen',
    'passwort_link_gesendet' => 'Link „Passwort vergessen“ versendet', 'passwort_zurueckgesetzt' => 'Passwort über Link neu gesetzt',
    'einladung_angenommen' => 'Einladung angenommen', 'passwort_geaendert' => 'Passwort geändert',
    'beschwerde_geoeffnet' => 'Beschwerde angesehen', 'kommentar_gespeichert' => 'Kommentar gespeichert',
    'beschwerde_uebernommen' => 'Beschwerde übernommen', 'beschwerde_abgegeben' => 'Zuständigkeit aufgehoben',
    'beschwerde_abgeschlossen' => 'Beschwerde abgeschlossen', 'beschwerde_wieder_geoeffnet' => 'Beschwerde wieder geöffnet',
    'beschwerde_geloescht' => 'Beschwerde gelöscht', 'mitglied_angelegt' => 'Mitglied angelegt', 'mitglied_geaendert' => 'Mitglied geändert',
    'einladung_erneut' => 'Einladung/Link erneut gesendet', 'aufbewahrung_geloescht' => 'Nach Ablauf der Frist gelöscht',
    'admin_eingerichtet' => 'Administrator auf dem Server eingerichtet', 'import' => 'Daten aus dem alten Portal übernommen',
];
?>
<header class="seitenkopf">
    <div>
        <h1>Protokoll &amp; Zustand</h1>
        <p class="unterzeile">Wer hat wann was getan – nie mit Inhalten. Einträge werden nach <?= max(30, env_int('PROTOKOLL_TAGE', 365)) ?> Tagen gelöscht.</p>
    </div>
</header>

<div class="kacheln">
    <div class="kachel <?= $schluessel ? 'gut' : 'schlecht' ?>">
        <span class="kachel-symbol"><?= icon($schluessel ? 'schluessel' : 'x-kreis') ?></span>
        <div><strong>Verschlüsselung</strong><small><?= $schluessel ? 'Schlüssel passt' : 'Schlüssel fehlt oder passt nicht' ?></small></div>
    </div>
    <div class="kachel <?= $mail ? 'gut' : 'warn' ?>">
        <span class="kachel-symbol"><?= icon($mail ? 'mail' : 'warnung') ?></span>
        <div><strong>Mailversand</strong><small><?= $mail ? 'eingerichtet' : 'nicht eingerichtet (MAIL_HOST)' ?></small></div>
    </div>
    <div class="kachel neutral">
        <span class="kachel-symbol"><?= icon('uhr') ?></span>
        <div><strong>Löschfrist</strong><small><?= $aufbewahrung > 0 ? (int) $aufbewahrung . ' Monate nach Abschluss' : 'keine automatische Löschung' ?></small></div>
    </div>
    <?php foreach ($dienste as $d): ?>
        <div class="kachel <?= $d['ok'] ? 'gut' : 'schlecht' ?>">
            <span class="kachel-symbol"><?= icon($d['ok'] ? 'server' : 'x-kreis') ?></span>
            <div><strong><?= e($d['name']) ?></strong><small><?= e($d['meldung']) ?> · <?= e(fmt_dt($d['zeit'], 'd.m. H:i')) ?></small></div>
        </div>
    <?php endforeach; ?>
</div>

<h2 class="abschnitt-titel">Letzte Einträge <span class="leise">(höchstens 500)</span></h2>
<?php if (!$eintraege): ?>
    <div class="leer"><span class="leer-symbol"><?= icon('aktivitaet') ?></span><p>Noch keine Einträge.</p></div>
<?php else: ?>
<div class="tabelle-rahmen">
<table class="tabelle">
    <thead><tr><th scope="col">Zeit</th><th scope="col">Wer</th><th scope="col">Aktion</th><th scope="col">Bezug</th></tr></thead>
    <tbody>
    <?php foreach ($eintraege as $p): ?>
        <tr>
            <td class="nowrap leise"><?= e(fmt_dt($p['zeit'], 'd.m.Y H:i:s')) ?></td>
            <td><?= $p['wer'] ? '<div class="person">' . avatar($p['wer'], 'klein') . '<span>' . e($p['wer']) . '</span></div>' : '<span class="leise">System</span>' ?></td>
            <td><span class="aktion<?= str_contains($p['aktion'], 'fehlgeschlagen') ? ' schlecht' : '' ?>"><?= e($texte[$p['aktion']] ?? $p['aktion']) ?></span></td>
            <td class="klein"><?php if ($p['objekt'] === 'beschwerde' && $p['objekt_id']): ?><a href="/beschwerden/<?= (int) $p['objekt_id'] ?>">Beschwerde Nr. <?= (int) $p['objekt_id'] ?></a><?php elseif ($p['objekt'] === 'mitglied' && $p['objekt_id']): ?><a href="/mitglieder/<?= (int) $p['objekt_id'] ?>">Mitglied #<?= (int) $p['objekt_id'] ?></a><?php endif; ?>
                <?php if ($p['details']): ?><span class="leise"><?= e(mb_strlen($p['details']) > 160 ? mb_substr($p['details'], 0, 160) . '…' : $p['details']) ?></span><?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
