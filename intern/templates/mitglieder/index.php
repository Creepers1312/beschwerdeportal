<header class="seitenkopf">
    <div>
        <h1>Mitglieder</h1>
        <p class="unterzeile"><?= count(array_filter($liste, fn ($m) => $m['aktiv'])) ?> aktiv · <?= count($liste) ?> insgesamt</p>
    </div>
    <a class="knopf" href="/mitglieder/0"><?= icon('person-plus') ?> Mitglied einladen</a>
</header>
<div class="tabelle-rahmen">
<table class="tabelle">
    <thead><tr><th scope="col">Name</th><th scope="col">Rolle</th><th scope="col">Zustand</th><th scope="col" class="breit">Mail bei Eingang</th><th scope="col" class="breit">Letzte Anmeldung</th><th scope="col"><span class="sr">Bearbeiten</span></th></tr></thead>
    <tbody>
    <?php foreach ($liste as $m): $name = $m['vorname'] . ' ' . $m['nachname']; ?>
        <tr class="<?= $m['aktiv'] ? '' : 'inaktiv' ?>">
            <td>
                <div class="person">
                    <?= avatar($name) ?>
                    <div><a class="person-name" href="/mitglieder/<?= (int) $m['id'] ?>"><?= e($m['nachname'] . ', ' . $m['vorname']) ?></a><small><?= e($m['email']) ?></small></div>
                </div>
            </td>
            <td><?= $m['admin'] ? '<span class="etikett akzent">Administrator</span>' : '<span class="etikett">Mitglied</span>' ?></td>
            <td><?= !$m['aktiv'] ? '<span class="pille grau">Deaktiviert</span>' : ($m['eingerichtet'] ? '<span class="pille gruen">Aktiv</span>' : '<span class="pille gelb">Eingeladen</span>') ?></td>
            <td class="breit"><?= $m['benachrichtigen'] ? icon('glocke', 'i klein akzent-text') . ' <span class="sr">ja</span>' : '<span class="leise">–</span>' ?></td>
            <td class="nowrap breit"><?= $m['letzter_login'] ? e(fmt_dt($m['letzter_login'])) : '<span class="leise">noch nie</span>' ?></td>
            <td class="rechts"><a class="knopf-symbol" href="/mitglieder/<?= (int) $m['id'] ?>" title="Bearbeiten" aria-label="<?= e($name) ?> bearbeiten"><?= icon('stift') ?></a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
