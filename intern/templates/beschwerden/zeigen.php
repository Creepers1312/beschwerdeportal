<?php

use App\Core\Auth;

$offen = $b['status'] === 'offen';
$ichZustaendig = (int) $b['zustaendig_id'] === Auth::id();
$id = (int) $b['id'];
?>
<a class="zurueck" href="<?= $offen ? '/' : '/?status=abgeschlossen' ?>"><?= icon('pfeil-links', 'i klein') ?> Zur Übersicht</a>

<header class="fallkopf">
    <div class="fallkopf-meta">
        <span class="status <?= e($b['status']) ?>"><?= icon($offen ? 'uhr' : 'haken', 'i klein') ?><?= $offen ? 'Offen' : 'Abgeschlossen' ?></span>
        <span>Nr. <?= $id ?></span>
        <span title="<?= e(fmt_d($b['eingang'])) ?>"><?= icon('kalender', 'i klein') ?> Eingang <?= e(fmt_relativ($b['eingang'])) ?></span>
        <?php if ($b['quelle'] === 'import'): ?><span class="etikett">aus dem alten Portal übernommen</span><?php endif; ?>
    </div>
    <h1><?= e($b['betreff']) ?></h1>
</header>

<div class="fallraster">
        <article class="karte fall-text">
            <h2 class="karte-titel"><?= icon('datei') ?> Beschwerde</h2>
            <div class="text"><?= e($b['inhalt']) ?></div>
        </article>

        <section class="karte fall-kommentare" id="kommentare" aria-labelledby="kommentare-titel">
            <h2 class="karte-titel" id="kommentare-titel"><?= icon('kommentar') ?> Kommentare <span class="zahl"><?= count($kommentare) ?></span></h2>
            <p class="hinweis"><?= icon('schloss', 'i klein') ?> Nur für den Betriebsrat sichtbar und verschlüsselt gespeichert. Die einreichende Person erhält keine Antwort.</p>
            <?php if ($kommentare): ?>
                <ol class="verlauf">
                    <?php foreach ($kommentare as $k): ?>
                        <li class="eintrag<?= (int) $k['mitglied_id'] === Auth::id() ? ' eigen' : '' ?>">
                            <?= avatar($k['von']) ?>
                            <div class="blase">
                                <div class="blase-kopf"><strong><?= e($k['von']) ?></strong><time datetime="<?= e(fmt_dt($k['erstellt'], 'c')) ?>"><?= e(fmt_dt($k['erstellt'])) ?></time></div>
                                <div class="text"><?= e($k['text']) ?></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php elseif (!$offen): ?>
                <p class="leise">Keine Kommentare.</p>
            <?php endif; ?>
            <?php if ($offen): ?>
                <form method="post" action="/beschwerden/<?= $id ?>/kommentar" class="verfassen">
                    <?= csrf_field() ?>
                    <?= avatar(Auth::user()['name']) ?>
                    <div class="verfassen-feld">
                        <label for="text" class="sr">Neuer Kommentar</label>
                        <textarea id="text" name="text" rows="3" maxlength="20000" placeholder="Was wurde besprochen oder unternommen?" required></textarea>
                        <div class="verfassen-leiste"><button class="knopf"><?= icon('senden') ?> Kommentar speichern</button></div>
                    </div>
                </form>
            <?php else: ?>
                <p class="hinweis"><?= icon('info', 'i klein') ?> Zum Kommentieren die Beschwerde wieder öffnen.</p>
            <?php endif; ?>
        </section>

    <aside class="fallseite">
        <section class="karte">
            <h2 class="karte-titel"><?= icon('person-check') ?> Bearbeitung</h2>
            <div class="zustaendig-gross">
                <?php if ($b['zustaendig']): ?>
                    <?= avatar($b['zustaendig']) ?>
                    <div><small>Zuständig</small><strong><?= e($b['zustaendig']) ?><?= $ichZustaendig ? ' (Sie)' : '' ?></strong></div>
                <?php else: ?>
                    <span class="avatar leer"><?= icon('person', 'i klein') ?></span>
                    <div><small>Zuständig</small><strong class="leise">noch niemand</strong></div>
                <?php endif; ?>
            </div>
            <?php if ($offen): ?>
                <div class="aktionen">
                    <?php if (!$ichZustaendig): ?>
                        <form method="post" action="/beschwerden/<?= $id ?>/uebernehmen"><?= csrf_field() ?><button class="knopf voll"><?= icon('person-check') ?> Übernehmen</button></form>
                    <?php endif; ?>
                    <form method="post" action="/beschwerden/<?= $id ?>/abschliessen"><?= csrf_field() ?><button class="knopf voll erfolg"><?= icon('haken-kreis') ?> Abschließen</button></form>
                    <?php if ($b['zustaendig_id']): ?>
                        <form method="post" action="/beschwerden/<?= $id ?>/abgeben"><?= csrf_field() ?><button class="knopf voll zweit"><?= icon('person-minus') ?> Zuständigkeit aufheben</button></form>
                    <?php endif; ?>
                    <form method="post" action="/beschwerden/<?= $id ?>/ungelesen"><?= csrf_field() ?><button class="knopf voll dezent"><?= icon('auge-zu') ?> Als ungelesen markieren</button></form>
                </div>
            <?php else: ?>
                <p class="hinweis"><?= icon('haken-kreis', 'i klein') ?> Abgeschlossen am <?= e(fmt_dt($b['abgeschlossen_am'])) ?>.
                    <?php if ($aufbewahrung > 0): ?>Wird <?= (int) $aufbewahrung ?> Monate danach automatisch gelöscht.<?php endif; ?></p>
                <div class="aktionen">
                    <form method="post" action="/beschwerden/<?= $id ?>/oeffnen"><?= csrf_field() ?><button class="knopf voll"><?= icon('zurueckholen') ?> Wieder öffnen</button></form>
                </div>
                <details class="gefahr">
                    <summary><?= icon('muell', 'i klein') ?> Endgültig löschen …</summary>
                    <form method="post" action="/beschwerden/<?= $id ?>/loeschen">
                        <?= csrf_field() ?>
                        <label class="haken"><input type="checkbox" name="bestaetigt" value="ja" required> <span>Beschwerde mit allen Kommentaren unwiderruflich löschen</span></label>
                        <button class="knopf voll gefahr-knopf"><?= icon('muell') ?> Endgültig löschen</button>
                    </form>
                </details>
            <?php endif; ?>
        </section>

        <section class="karte">
            <h2 class="karte-titel"><?= icon('auge') ?> Gelesen von <span class="zahl"><?= count($gelesen) ?></span></h2>
            <?php if (!$gelesen): ?>
                <p class="leise">noch niemand</p>
            <?php else: ?>
                <ul class="personenliste">
                    <?php foreach ($gelesen as $g): ?>
                        <li><?= avatar($g['name'], 'klein') ?><span><?= e($g['name']) ?></span><time class="leise" datetime="<?= e(fmt_dt($g['zeit'], 'c')) ?>"><?= e(fmt_dt($g['zeit'], 'd.m. H:i')) ?></time></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </aside>
</div>
