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
    'einstellungen_mail' => 'E-Mail-Einstellungen geändert', 'einstellungen_mail_env' => 'E-Mail-Versand auf .env zurückgesetzt',
    'einstellungen_logo' => 'Logo geändert', 'einstellungen_logo_entfernt' => 'Logo entfernt', 'einstellungen_farbe' => 'Farbe geändert',
    'einstellungen_symbol' => 'Web-Symbol geändert', 'einstellungen_symbol_entfernt' => 'Web-Symbol entfernt',
    'einstellungen_sicherung' => 'Zeitplan der Sicherungen geändert', 'sicherung_angefordert' => 'Sicherung angefordert',
    'sicherung_angelegt' => 'Sicherung angelegt',
];
?>
<a class="zurueck" href="/einstellungen"><?= icon('pfeil-links', 'i klein') ?> Einstellungen</a>
<div class="kopf">
    <div>
        <h1>Protokoll &amp; Zustand</h1>
        <p class="leise">Wer hat wann was getan – nie mit Inhalten. Einträge werden nach <?= max(30, env_int('PROTOKOLL_TAGE', 365)) ?> Tagen gelöscht.</p>
    </div>
</div>

<div class="kz-reihe">
    <div class="kz <?= $schluessel ? 'ok' : 'warn' ?>"><span>Verschlüsselung</span><b><?= $schluessel ? 'in Ordnung' : 'Fehler' ?></b><small><?= $schluessel ? 'Schlüssel passt' : 'Schlüssel fehlt oder passt nicht' ?></small></div>
    <div class="kz <?= $mail ? 'ok' : 'warn' ?>"><span>Mailversand</span><b><?= $mail ? 'eingerichtet' : 'fehlt' ?></b><small><?= $mail ? 'Benachrichtigungen werden versendet' : 'unter Einstellungen › E-Mail einrichten' ?></small></div>
    <div class="kz"><span>Löschfrist</span><b><?= $aufbewahrung > 0 ? (int) $aufbewahrung . ' Monate' : 'keine' ?></b><small>nach dem Abschluss</small></div>
    <?php foreach ($dienste as $d): ?>
        <div class="kz <?= $d['ok'] ? 'ok' : 'warn' ?>"><span><?= e($d['name']) ?></span><b><?= $d['ok'] ? 'läuft' : 'Fehler' ?></b><small><?= e($d['meldung']) ?> · <?= e(fmt_dt($d['zeit'], 'd.m. H:i')) ?></small></div>
    <?php endforeach; ?>
</div>

<h2>Letzte Einträge <span class="leise klein">(höchstens 500)</span></h2>
<?php if (!$eintraege): ?>
    <div class="leer"><p>Noch keine Einträge.</p></div>
<?php else: ?>
<div class="scroll">
<table class="liste stack">
    <thead><tr><th scope="col">Zeit</th><th scope="col">Wer</th><th scope="col">Aktion</th><th scope="col">Bezug</th></tr></thead>
    <tbody>
    <?php foreach ($eintraege as $p): ?>
        <tr>
            <td class="nowrap leise"><?= e(fmt_dt($p['zeit'], 'd.m.Y H:i:s')) ?></td>
            <td><?= $p['wer'] ? e($p['wer']) : '<span class="leise">System</span>' ?></td>
            <td><?= str_contains($p['aktion'], 'fehlgeschlagen') ? '<span class="badge warn">' . e($texte[$p['aktion']] ?? $p['aktion']) . '</span>' : e($texte[$p['aktion']] ?? $p['aktion']) ?></td>
            <td class="klein"><?php if ($p['objekt'] === 'beschwerde' && $p['objekt_id']): ?><a href="/beschwerden/<?= (int) $p['objekt_id'] ?>">Beschwerde Nr. <?= (int) $p['objekt_id'] ?></a><?php elseif ($p['objekt'] === 'mitglied' && $p['objekt_id']): ?><a href="/mitglieder/<?= (int) $p['objekt_id'] ?>">Mitglied #<?= (int) $p['objekt_id'] ?></a><?php endif; ?>
                <?php if ($p['details']): ?><span class="leise"><?= e(mb_strlen($p['details']) > 160 ? mb_substr($p['details'], 0, 160) . '…' : $p['details']) ?></span><?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
