<?php use App\Core\Auth; ?>
<a class="zurueck" href="/einstellungen"><?= icon('pfeil-links', 'i klein') ?> Einstellungen</a>
<div class="kopf">
    <div>
        <h1>Mitglieder</h1>
        <p class="leise"><?= count(array_filter($liste, fn ($m) => $m['aktiv'])) ?> aktiv · <?= count($liste) ?> insgesamt</p>
    </div>
    <a class="btn primaer" href="/mitglieder/0"><?= icon('plus') ?> Mitglied einladen</a>
</div>
<div class="scroll">
<table class="liste stack">
    <thead><tr><th scope="col">Name</th><th scope="col">Rolle</th><th scope="col">Zustand</th><th scope="col">Mail bei Eingang</th><th scope="col">Letzte Anmeldung</th></tr></thead>
    <tbody>
    <?php foreach ($liste as $m): ?>
        <tr class="<?= $m['aktiv'] ? '' : 'inaktiv' ?>">
            <td><a class="stark person-name" href="/mitglieder/<?= (int) $m['id'] ?>"><?= e($m['nachname'] . ', ' . $m['vorname']) ?></a><small><?= e($m['email']) ?></small></td>
            <td><span class="rolle rolle-<?= e($m['rolle']) ?>"><?= e(Auth::ROLLEN[$m['rolle']] ?? $m['rolle']) ?></span></td>
            <td><?= !$m['aktiv'] ? '<span class="badge">deaktiviert</span>' : ($m['eingerichtet'] ? '<span class="badge ok">aktiv</span>' : '<span class="badge warn">eingeladen</span>') ?></td>
            <td class="weg"><?= $m['benachrichtigen'] ? 'ja' : '<span class="leise">nein</span>' ?></td>
            <td class="nowrap weg"><?= $m['letzter_login'] ? e(fmt_dt($m['letzter_login'])) : '<span class="leise">noch nie</span>' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<p class="hinweis" id="rollen-info"><?= icon('info', 'i klein') ?> <span><b>Mitglied</b> bearbeitet Beschwerden · <b>Einstellungen</b> zusätzlich Erscheinungsbild, rechtliche Angaben und Datenschutz · <b>Administrator</b> zusätzlich Mitglieder, E-Mail-Versand, Sicherungen und Protokoll.</span></p>
