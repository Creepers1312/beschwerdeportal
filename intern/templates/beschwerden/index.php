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
<header class="seitenkopf">
    <div>
        <h1>Beschwerden</h1>
        <p class="unterzeile">
            <?= $anzahl['offen'] ?> offen
            <?php if ($zahlen['ungelesen'] && $offen && $suche === ''): ?> · <strong><?= $zahlen['ungelesen'] ?> für Sie ungelesen</strong><?php endif; ?>
        </p>
    </div>
    <nav class="umschalter" aria-label="Status">
        <a href="/"<?= $offen ? ' aria-current="page"' : '' ?>><?= icon('inbox') ?> Offen <span class="zahl"><?= $anzahl['offen'] ?></span></a>
        <a href="/?status=abgeschlossen"<?= !$offen ? ' aria-current="page"' : '' ?>><?= icon('archiv') ?> Abgeschlossen <span class="zahl"><?= $anzahl['abgeschlossen'] ?></span></a>
    </nav>
</header>

<div class="werkzeuge">
    <nav class="filter" aria-label="Filter">
        <?php foreach ($filterNamen as $f => $name): ?>
            <a href="<?= e($link(['filter' => $f === 'alle' ? null : $f])) ?>"<?= $filter === $f ? ' aria-current="true"' : '' ?>><?= e($name) ?> <span class="zahl"><?= $zahlen[$f] ?></span></a>
        <?php endforeach; ?>
    </nav>
    <form class="suche" method="get" action="/" role="search">
        <?php if (!$offen): ?><input type="hidden" name="status" value="abgeschlossen"><?php endif; ?>
        <?php if ($filter !== 'alle'): ?><input type="hidden" name="filter" value="<?= e($filter) ?>"><?php endif; ?>
        <?= icon('suche') ?>
        <input type="search" name="q" value="<?= e($suche) ?>" placeholder="Betreff oder Nr. suchen" aria-label="Betreff oder Nummer suchen">
        <?php if ($suche !== ''): ?><a class="suche-weg" href="<?= e($link(['q' => null])) ?>" title="Suche zurücksetzen" aria-label="Suche zurücksetzen"><?= icon('x') ?></a><?php endif; ?>
    </form>
</div>

<?php if (!$liste): ?>
    <div class="leer">
        <span class="leer-symbol"><?= icon($suche !== '' ? 'suche' : ($offen ? 'haken-kreis' : 'archiv')) ?></span>
        <?php if ($suche !== ''): ?>
            <h2>Nichts gefunden</h2>
            <p>Keine Beschwerde passt zu „<?= e($suche) ?>“.</p>
            <a class="knopf zweit" href="<?= e($link(['q' => null])) ?>">Suche zurücksetzen</a>
        <?php elseif ($filter !== 'alle'): ?>
            <h2>Keine Treffer für „<?= e($filterNamen[$filter]) ?>“</h2>
            <a class="knopf zweit" href="<?= e($link(['filter' => null])) ?>">Alle anzeigen</a>
        <?php elseif ($offen): ?>
            <h2>Alles erledigt</h2>
            <p>Zurzeit gibt es keine offenen Beschwerden.</p>
        <?php else: ?>
            <h2>Noch nichts abgeschlossen</h2>
            <p>Abgeschlossene Beschwerden erscheinen hier.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
<ul class="faelle">
    <?php foreach ($liste as $b): ?>
        <li>
            <a class="fall<?= $b['gelesen'] ? '' : ' ungelesen' ?>" href="/beschwerden/<?= (int) $b['id'] ?>">
                <span class="fall-punkt" <?= $b['gelesen'] ? 'aria-hidden="true"' : 'title="ungelesen"' ?>></span>
                <span class="fall-haupt">
                    <span class="fall-meta">
                        <span class="nr">Nr. <?= (int) $b['id'] ?></span>
                        <span title="Eingang am <?= e(fmt_d($b['eingang'])) ?>"><?= icon('kalender', 'i klein') ?> <?= e(fmt_relativ($b['eingang'])) ?></span>
                        <?php if (!$offen): ?><span title="Abgeschlossen"><?= icon('haken', 'i klein') ?> <?= e(fmt_d($b['abgeschlossen_am'])) ?></span><?php endif; ?>
                        <?php if ($b['quelle'] === 'import'): ?><span class="etikett">übernommen</span><?php endif; ?>
                    </span>
                    <span class="fall-titel"><?php if (!$b['gelesen']): ?><span class="sr">Ungelesen: </span><?php endif; ?><?= e($b['betreff']) ?></span>
                </span>
                <span class="fall-info">
                    <span class="kennzahl<?= $b['kommentare'] ? '' : ' null' ?>" title="<?= (int) $b['kommentare'] ?> Kommentare"><?= icon('kommentar', 'i klein') ?> <?= (int) $b['kommentare'] ?></span>
                    <span class="kennzahl<?= $b['gelesen_anzahl'] ? '' : ' null' ?>" title="Gelesen von: <?= e($b['gelesen_von'] ?: 'noch niemand') ?>"><?= icon('auge', 'i klein') ?> <?= (int) $b['gelesen_anzahl'] ?></span>
                    <?php if ($b['zustaendig']): ?>
                        <span class="zustaendig<?= (int) $b['zustaendig_id'] === Auth::id() ? ' ich' : '' ?>"><?= avatar($b['zustaendig'], 'klein') ?><span><?= (int) $b['zustaendig_id'] === Auth::id() ? 'Sie' : e($b['zustaendig']) ?></span></span>
                    <?php else: ?>
                        <span class="zustaendig frei"><?= icon('person', 'i klein') ?><span>niemand</span></span>
                    <?php endif; ?>
                </span>
                <?= icon('weiter', 'i fall-pfeil') ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
