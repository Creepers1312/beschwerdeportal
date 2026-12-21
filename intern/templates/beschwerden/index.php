<div class="titelzeile">
    <h1><?= $status === 'offen' ? 'Offene Beschwerden' : 'Abgeschlossene Beschwerden' ?></h1>
    <div class="reiter" role="tablist">
        <a href="/" role="tab"<?= $status === 'offen' ? ' aria-selected="true"' : '' ?>>Offen <span class="zahl grau"><?= $anzahl['offen'] ?></span></a>
        <a href="/?status=abgeschlossen" role="tab"<?= $status === 'abgeschlossen' ? ' aria-selected="true"' : '' ?>>Abgeschlossen <span class="zahl grau"><?= $anzahl['abgeschlossen'] ?></span></a>
    </div>
</div>

<?php if (!$liste): ?>
    <div class="leer"><?= $status === 'offen' ? 'Keine offenen Beschwerden.' : 'Keine abgeschlossenen Beschwerden.' ?></div>
<?php else: ?>
<div class="tabelle-rahmen">
<table class="tabelle">
    <thead>
    <tr>
        <th scope="col">Nr.</th>
        <th scope="col">Eingang</th>
        <th scope="col">Betreff</th>
        <th scope="col">Zuständig</th>
        <th scope="col">Gelesen von</th>
        <th scope="col" class="rechts">Kommentare</th>
        <?php if ($status === 'abgeschlossen'): ?><th scope="col">Abgeschlossen</th><?php endif; ?>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($liste as $b): ?>
        <tr class="<?= $b['gelesen'] ? '' : 'ungelesen' ?>">
            <td><?= (int) $b['id'] ?></td>
            <td><?= e(fmt_d($b['eingang'])) ?></td>
            <td class="betreff">
                <a href="/beschwerden/<?= (int) $b['id'] ?>"><?= e($b['betreff']) ?></a>
                <?php if (!$b['gelesen']): ?><span class="marke-neu">neu</span><?php endif; ?>
            </td>
            <td><?= $b['zustaendig'] ? e($b['zustaendig']) : '<span class="leise">–</span>' ?></td>
            <td class="klein"><?= $b['gelesen_von'] ? e($b['gelesen_von']) : '<span class="leise">noch niemand</span>' ?></td>
            <td class="rechts"><?= (int) $b['kommentare'] ?: '' ?></td>
            <?php if ($status === 'abgeschlossen'): ?><td><?= e(fmt_d($b['abgeschlossen_am'])) ?></td><?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
