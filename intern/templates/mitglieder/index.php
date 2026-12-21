<div class="titelzeile">
    <h1>Mitglieder</h1>
    <a class="knopf" href="/mitglieder/0">Mitglied anlegen</a>
</div>
<div class="tabelle-rahmen">
<table class="tabelle">
    <thead><tr><th scope="col">Name</th><th scope="col">E-Mail</th><th scope="col">Rolle</th><th scope="col">Zustand</th><th scope="col">Mail bei Eingang</th><th scope="col">Letzte Anmeldung</th></tr></thead>
    <tbody>
    <?php foreach ($liste as $m): ?>
        <tr class="<?= $m['aktiv'] ? '' : 'inaktiv' ?>">
            <td><a href="/mitglieder/<?= (int) $m['id'] ?>"><?= e($m['nachname'] . ', ' . $m['vorname']) ?></a></td>
            <td><?= e($m['email']) ?></td>
            <td><?= $m['admin'] ? 'Administrator' : 'Mitglied' ?></td>
            <td><?= !$m['aktiv'] ? 'deaktiviert' : ($m['eingerichtet'] ? 'aktiv' : '<span class="leise">eingeladen</span>') ?></td>
            <td><?= $m['benachrichtigen'] ? 'ja' : 'nein' ?></td>
            <td><?= e(fmt_dt($m['letzter_login'])) ?: '<span class="leise">–</span>' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
