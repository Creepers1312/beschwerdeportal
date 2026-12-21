<?php

use App\Core\Auth;

$offen = $b['status'] === 'offen';
$ichZustaendig = (int) $b['zustaendig_id'] === Auth::id();
$id = (int) $b['id'];
?>
<a class="zurueck" href="<?= $offen ? '/' : '/?status=abgeschlossen' ?>"><?= icon('pfeil-links', 'i klein') ?> Zur Übersicht</a>
<div class="kopf">
    <div>
        <p class="leise">Beschwerde Nr. <?= $id ?> · <?= $offen ? 'offen' : 'abgeschlossen' ?><?php if ($b['quelle'] === 'import'): ?> · aus dem alten Portal übernommen<?php endif; ?></p>
        <h1><?= e($b['betreff']) ?></h1>
    </div>
</div>

<div class="zweispaltig">
    <div class="haupt-spalte">
        <article class="karte fall-text">
            <h2>Beschwerde</h2>
            <div class="text"><?= e($b['inhalt']) ?></div>
        </article>

        <section class="karte" id="kommentare" aria-labelledby="kommentare-titel">
            <h2 id="kommentare-titel">Kommentare (<?= count($kommentare) ?>)</h2>
            <p class="hinweis"><?= icon('schloss', 'i klein') ?> Nur für den Betriebsrat sichtbar und verschlüsselt gespeichert. Die einreichende Person erhält keine Antwort.</p>
            <?php if ($kommentare): ?>
                <ol class="verlauf">
                    <?php foreach ($kommentare as $k): ?>
                        <li class="eintrag">
                            <div class="wer"><b><?= e($k['von']) ?></b><time datetime="<?= e(fmt_dt($k['erstellt'], 'c')) ?>"><?= e(fmt_dt($k['erstellt'])) ?></time></div>
                            <div class="text"><?= e($k['text']) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
            <?php if ($offen): ?>
                <form method="post" action="/beschwerden/<?= $id ?>/kommentar" class="stapel">
                    <?= csrf_field() ?>
                    <label for="text">Neuer Kommentar
                        <textarea id="text" name="text" rows="4" maxlength="20000" placeholder="Was wurde besprochen oder unternommen?" required></textarea>
                    </label>
                    <div class="fuss"><button class="btn primaer">Kommentar speichern</button></div>
                </form>
            <?php else: ?>
                <p class="hinweis"><?= icon('info', 'i klein') ?> Zum Kommentieren die Beschwerde wieder öffnen.</p>
            <?php endif; ?>
        </section>
    </div>

    <aside class="neben-spalte">
        <section class="karte">
            <h2>Bearbeitung</h2>
            <dl class="info">
                <dt>Eingang</dt><dd><?= e(fmt_d($b['eingang'])) ?></dd>
                <dt>Status</dt><dd><?= $offen ? 'offen' : 'abgeschlossen am ' . e(fmt_dt($b['abgeschlossen_am'])) ?></dd>
                <dt>Zuständig</dt><dd class="zustaendig-gross"><?= $b['zustaendig'] ? e($b['zustaendig']) . ($ichZustaendig ? ' (Sie)' : '') : '<span class="leise">noch niemand</span>' ?></dd>
            </dl>
            <?php if ($offen): ?>
                <div class="aktionen">
                    <?php if (!$ichZustaendig): ?>
                        <form method="post" action="/beschwerden/<?= $id ?>/uebernehmen"><?= csrf_field() ?><button class="btn primaer voll">Übernehmen</button></form>
                    <?php endif; ?>
                    <form method="post" action="/beschwerden/<?= $id ?>/abschliessen"><?= csrf_field() ?><button class="btn voll">Abschließen</button></form>
                    <?php if ($b['zustaendig_id']): ?>
                        <form method="post" action="/beschwerden/<?= $id ?>/abgeben"><?= csrf_field() ?><button class="btn voll">Zuständigkeit aufheben</button></form>
                    <?php endif; ?>
                    <form method="post" action="/beschwerden/<?= $id ?>/ungelesen"><?= csrf_field() ?><button class="btn leise voll">Als ungelesen markieren</button></form>
                </div>
            <?php else: ?>
                <?php if ($aufbewahrung > 0): ?><p class="hinweis">Wird <?= (int) $aufbewahrung ?> Monate nach dem Abschluss automatisch gelöscht.</p><?php endif; ?>
                <div class="aktionen">
                    <form method="post" action="/beschwerden/<?= $id ?>/oeffnen"><?= csrf_field() ?><button class="btn voll">Wieder öffnen</button></form>
                </div>
                <details class="gefahr">
                    <summary>Endgültig löschen …</summary>
                    <form method="post" action="/beschwerden/<?= $id ?>/loeschen">
                        <?= csrf_field() ?>
                        <label class="check"><input type="checkbox" name="bestaetigt" value="ja" required> <span>Beschwerde mit allen Kommentaren unwiderruflich löschen</span></label>
                        <button class="btn gefahr voll">Endgültig löschen</button>
                    </form>
                </details>
            <?php endif; ?>
        </section>

        <section class="karte">
            <h2>Gelesen von (<?= count($gelesen) ?>)</h2>
            <?php if (!$gelesen): ?>
                <p class="leise">noch niemand</p>
            <?php else: ?>
                <ul class="personen">
                    <?php foreach ($gelesen as $g): ?>
                        <li><span><?= e($g['name']) ?></span><time datetime="<?= e(fmt_dt($g['zeit'], 'c')) ?>"><?= e(fmt_dt($g['zeit'], 'd.m. H:i')) ?></time></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </aside>
</div>
