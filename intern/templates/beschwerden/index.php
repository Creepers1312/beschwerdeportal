<?php

use App\Core\Auth;

$offen = $status === 'offen';
$link = function (array $neu) use ($status, $filter, $suche): string {
    $q = array_filter(['status' => $status === 'offen' ? null : $status, 'filter' => $filter === 'alle' ? null : $filter, 'q' => $suche ?: null]);
    $q = array_filter(array_merge($q, $neu), fn ($v) => $v !== null && $v !== '');
    return '/' . ($q ? '?' . http_build_query($q) : '');
};
$filterNamen = ['alle' => 'Alle', 'ungelesen' => 'Ungelesen', 'meine' => 'Mir zugewiesen', 'frei' => 'Ohne Zuständigkeit'];
?>
<div class="kopf">
    <div>
        <h1>Beschwerden</h1>
        <p class="leise"><?= $anzahl['offen'] ?> offen<?php if ($zahlen['ungelesen'] && $offen && $suche === ''): ?> · <?= $zahlen['ungelesen'] ?> für Sie ungelesen<?php endif; ?></p>
    </div>
</div>

<nav class="tabs" aria-label="Status">
    <a href="/"<?= $offen ? ' aria-current="page"' : '' ?>>Offen<small><?= $anzahl['offen'] ?></small></a>
    <a href="/?status=abgeschlossen"<?= !$offen ? ' aria-current="page"' : '' ?>>Abgeschlossen<small><?= $anzahl['abgeschlossen'] ?></small></a>
</nav>

<div class="filter">
    <nav class="chips" aria-label="Filter">
        <?php foreach ($filterNamen as $f => $name): ?>
            <a class="chip" href="<?= e($link(['filter' => $f === 'alle' ? null : $f])) ?>"<?= $filter === $f ? ' aria-current="true"' : '' ?>><?= e($name) ?> <small><?= $zahlen[$f] ?></small></a>
        <?php endforeach; ?>
    </nav>
    <form class="suche" method="get" action="/" role="search">
        <?php if (!$offen): ?><input type="hidden" name="status" value="abgeschlossen"><?php endif; ?>
        <?php if ($filter !== 'alle'): ?><input type="hidden" name="filter" value="<?= e($filter) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($suche) ?>" placeholder="Betreff oder Nummer" aria-label="Betreff oder Nummer suchen">
        <button class="btn" title="Suchen" aria-label="Suchen"><?= icon('suche') ?></button>
    </form>
</div>

<?php if (!$liste): ?>
    <div class="leer">
        <?php if ($suche !== ''): ?>
            <h2>Nichts gefunden</h2>
            <p>Keine Beschwerde passt zu „<?= e($suche) ?>“.</p>
            <a class="btn" href="<?= e($link(['q' => null])) ?>">Suche zurücksetzen</a>
        <?php elseif ($filter !== 'alle'): ?>
            <h2>Keine Beschwerden unter „<?= e($filterNamen[$filter]) ?>“</h2>
            <a class="btn" href="<?= e($link(['filter' => null])) ?>">Alle anzeigen</a>
        <?php elseif ($offen): ?>
            <h2>Keine offenen Beschwerden</h2>
            <p>Neue Beschwerden erscheinen hier.</p>
        <?php else: ?>
            <h2>Noch keine abgeschlossenen Beschwerden</h2>
        <?php endif; ?>
    </div>
<?php else: ?>
<div class="scroll">
<table class="liste stack">
    <thead><tr>
        <th scope="col">Nr.</th><th scope="col">Betreff</th><th scope="col">Eingang</th>
        <?php if (!$offen): ?><th scope="col">Abgeschlossen</th><?php endif; ?>
        <th scope="col">Zuständig</th><th scope="col" class="rechts">Kommentare</th><th scope="col" class="rechts">Gelesen</th>
    </tr></thead>
    <tbody>
    <?php foreach ($liste as $b): $ich = (int) $b['zustaendig_id'] === Auth::id(); ?>
        <tr class="<?= $b['gelesen'] ? '' : 'ungelesen' ?>">
            <td class="nr weg"><?= (int) $b['id'] ?></td>
            <td>
                <a class="stark fall" href="/beschwerden/<?= (int) $b['id'] ?>"><?= e($b['betreff']) ?></a>
                <?php if (!$b['gelesen']): ?><span class="badge neu">neu</span><?php endif; ?>
                <?php if ($b['quelle'] === 'import'): ?><span class="badge">übernommen</span><?php endif; ?>
                <span class="mobil-info">Nr. <?= (int) $b['id'] ?> · <?= e(fmt_d($b['eingang'])) ?> · <?= $b['zustaendig'] ? ($ich ? 'Sie' : e($b['zustaendig'])) : 'niemand zuständig' ?> · <?= (int) $b['kommentare'] ?> Kommentare</span>
            </td>
            <td class="nowrap weg"><?= e(fmt_d($b['eingang'])) ?></td>
            <?php if (!$offen): ?><td class="nowrap weg"><?= e(fmt_d($b['abgeschlossen_am'])) ?></td><?php endif; ?>
            <td class="weg"><?= $b['zustaendig'] ? ($ich ? '<b>Sie</b>' : e($b['zustaendig'])) : '<span class="leise">–</span>' ?></td>
            <td class="zahl weg"><?= (int) $b['kommentare'] ?></td>
            <td class="zahl weg" title="Gelesen von: <?= e($b['gelesen_von'] ?: 'noch niemand') ?>"><?= (int) $b['gelesen_anzahl'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
