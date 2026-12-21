<?php

use App\Core\Auth;

$offen = $b['status'] === 'offen';
$ichZustaendig = (int) $b['zustaendig_id'] === Auth::id();
?>
<p class="zurueck"><a href="<?= $offen ? '/' : '/?status=abgeschlossen' ?>">← Zur Übersicht</a></p>

<div class="spalten">
<article class="karte haupt">
    <div class="kopfzeile">
        <span class="status <?= e($b['status']) ?>"><?= $offen ? 'Offen' : 'Abgeschlossen' ?></span>
        <span class="leise">Nr. <?= (int) $b['id'] ?> · Eingang <?= e(fmt_d($b['eingang'])) ?><?= $b['quelle'] === 'import' ? ' · aus dem alten Portal übernommen' : '' ?></span>
    </div>
    <h1 class="betreff-gross"><?= e($b['betreff']) ?></h1>
    <div class="text"><?= e($b['inhalt']) ?></div>
</article>

<aside class="seite">
    <section class="karte">
        <h2>Bearbeitung</h2>
        <p><strong>Zuständig:</strong> <?= $b['zustaendig'] ? e($b['zustaendig']) : 'niemand' ?></p>
        <?php if ($offen): ?>
            <div class="knopfreihe">
                <?php if (!$ichZustaendig): ?>
                    <form method="post" action="/beschwerden/<?= (int) $b['id'] ?>/uebernehmen"><?= csrf_field() ?><button class="knopf">Übernehmen</button></form>
                <?php endif; ?>
                <?php if ($b['zustaendig_id']): ?>
                    <form method="post" action="/beschwerden/<?= (int) $b['id'] ?>/abgeben"><?= csrf_field() ?><button class="knopf zweit">Zuständigkeit aufheben</button></form>
                <?php endif; ?>
            </div>
            <div class="knopfreihe">
                <form method="post" action="/beschwerden/<?= (int) $b['id'] ?>/abschliessen"><?= csrf_field() ?><button class="knopf gruen">Abschließen</button></form>
                <form method="post" action="/beschwerden/<?= (int) $b['id'] ?>/ungelesen"><?= csrf_field() ?><button class="knopf zweit">Als ungelesen markieren</button></form>
            </div>
        <?php else: ?>
            <p class="leise">Abgeschlossen am <?= e(fmt_dt($b['abgeschlossen_am'])) ?>.
                <?php if ($aufbewahrung > 0): ?>Wird <?= (int) $aufbewahrung ?> Monate nach dem Abschluss automatisch gelöscht.<?php endif; ?></p>
            <div class="knopfreihe">
                <form method="post" action="/beschwerden/<?= (int) $b['id'] ?>/oeffnen"><?= csrf_field() ?><button class="knopf">Wieder öffnen</button></form>
            </div>
            <details class="gefahr">
                <summary>Endgültig löschen …</summary>
                <form method="post" action="/beschwerden/<?= (int) $b['id'] ?>/loeschen">
                    <?= csrf_field() ?>
                    <label class="haken"><input type="checkbox" name="bestaetigt" value="ja" required> Beschwerde mit allen Kommentaren unwiderruflich löschen</label>
                    <button class="knopf rot">Endgültig löschen</button>
                </form>
            </details>
        <?php endif; ?>
    </section>
    <section class="karte">
        <h2>Gelesen von</h2>
        <?php if (!$gelesen): ?><p class="leise">noch niemand</p><?php endif; ?>
        <ul class="liste-klein">
            <?php foreach ($gelesen as $g): ?><li><?= e($g['name']) ?> <span class="leise"><?= e(fmt_dt($g['zeit'])) ?></span></li><?php endforeach; ?>
        </ul>
    </section>
</aside>
</div>

<section class="karte" id="kommentare">
    <h2>Kommentare <span class="zahl grau"><?= count($kommentare) ?></span></h2>
    <p class="leise klein">Nur für Betriebsratsmitglieder sichtbar, verschlüsselt gespeichert. Die einreichende Person erhält keine Antwort.</p>
    <?php foreach ($kommentare as $k): ?>
        <div class="kommentar">
            <div class="leise klein"><strong><?= e($k['von']) ?></strong> · <?= e(fmt_dt($k['erstellt'])) ?></div>
            <div class="text"><?= e($k['text']) ?></div>
        </div>
    <?php endforeach; ?>
    <?php if ($offen): ?>
        <form method="post" action="/beschwerden/<?= (int) $b['id'] ?>/kommentar" class="kommentar-neu">
            <?= csrf_field() ?>
            <label for="text">Neuer Kommentar</label>
            <textarea id="text" name="text" rows="4" maxlength="20000" required></textarea>
            <button class="knopf">Kommentar speichern</button>
        </form>
    <?php endif; ?>
</section>
