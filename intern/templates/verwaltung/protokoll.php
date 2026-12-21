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
<h1>Protokoll &amp; Zustand</h1>
<div class="spalten gleich">
<section class="karte">
    <h2>Zustand</h2>
    <ul class="liste-klein">
        <li><?= $schluessel ? '✓ Schlüssel für die Inhalte passt' : '✗ Schlüssel für die Inhalte fehlt oder passt nicht' ?></li>
        <li><?= $mail ? '✓ Mailversand eingerichtet' : '! Kein Mailversand eingerichtet (MAIL_HOST in der .env)' ?></li>
        <li>Abgeschlossene Beschwerden werden <?= $aufbewahrung > 0 ? 'nach ' . (int) $aufbewahrung . ' Monaten automatisch gelöscht' : 'nicht automatisch gelöscht' ?>.</li>
        <?php foreach ($dienste as $d): ?>
            <li><?= $d['ok'] ? '✓' : '✗' ?> <?= e($d['name']) ?>: <?= e($d['meldung']) ?> <span class="leise">(<?= e(fmt_dt($d['zeit'])) ?>)</span></li>
        <?php endforeach; ?>
    </ul>
</section>
<section class="karte">
    <h2>Hinweis</h2>
    <p class="klein">Das Protokoll zeigt, wer wann was getan hat – nie Inhalte von Beschwerden oder Kommentaren. Einträge werden nach <?= max(30, env_int('PROTOKOLL_TAGE', 365)) ?> Tagen gelöscht. Es werden die letzten 500 Einträge angezeigt.</p>
</section>
</div>
<div class="tabelle-rahmen">
<table class="tabelle">
    <thead><tr><th scope="col">Zeit</th><th scope="col">Wer</th><th scope="col">Aktion</th><th scope="col">Bezug</th></tr></thead>
    <tbody>
    <?php foreach ($eintraege as $p): ?>
        <tr>
            <td class="nowrap"><?= e(fmt_dt($p['zeit'], 'd.m.Y H:i:s')) ?></td>
            <td><?= e($p['wer']) ?: '<span class="leise">–</span>' ?></td>
            <td><?= e($texte[$p['aktion']] ?? $p['aktion']) ?></td>
            <td class="klein"><?= $p['objekt'] === 'beschwerde' ? 'Beschwerde Nr. ' . (int) $p['objekt_id'] : ($p['objekt'] === 'mitglied' && $p['objekt_id'] ? 'Mitglied #' . (int) $p['objekt_id'] : '') ?>
                <?php if ($p['details']): ?><span class="leise"><?= e(strlen($p['details']) > 160 ? substr($p['details'], 0, 160) . '…' : $p['details']) ?></span><?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
