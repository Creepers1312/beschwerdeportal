<a class="zurueck" href="/einstellungen"><?= icon('pfeil-links', 'i klein') ?> Einstellungen</a>
<div class="kopf">
    <div>
        <h1>Rechtliche Angaben</h1>
        <p class="leise">Impressum und Angaben für die Datenschutzhinweise des öffentlichen Formulars.</p>
    </div>
</div>

<?php if ($fehlt): ?>
    <p class="meldung warn"><?= icon('warnung', 'i klein') ?> <span>Es fehlt noch: <?= e(implode(', ', $fehlt)) ?>. Ein öffentlich erreichbares Formular braucht ein Impressum und Datenschutzhinweise mit dem Verantwortlichen – sonst drohen Abmahnungen.</span></p>
<?php endif; ?>

<div class="raster2">
<section class="karte" id="rechtliches">
    <h2>Angaben</h2>
    <form method="post" action="/einstellungen/rechtliches" class="stapel" autocomplete="off">
        <?= csrf_field() ?>
        <label for="stelle">Bearbeitende Stelle
            <input id="stelle" name="stelle" value="<?= e($werte['stelle']) ?>" maxlength="100" placeholder="z. B. Betriebsrat">
            <span class="feldhinweis">Wer die Nachrichten liest. Erscheint nur in den Datenschutzhinweisen als Empfänger. Leer = „die mit der Bearbeitung betrauten Personen“.</span></label>
        <label for="betreiber">Betreiber (Verantwortlicher)
            <input id="betreiber" name="betreiber" value="<?= e($werte['betreiber']) ?>" maxlength="200" placeholder="Muster GmbH">
            <span class="feldhinweis">Wer im Sinne der DSGVO für das Formular verantwortlich ist – meist das Unternehmen.</span></label>
        <label for="anschrift">Anschrift
            <textarea id="anschrift" name="anschrift" rows="3" maxlength="400" placeholder="Musterstraße 1&#10;12345 Musterstadt"><?= e($werte['anschrift']) ?></textarea></label>
        <label for="kontakt">E-Mail für Anfragen zum Datenschutz
            <input id="kontakt" name="kontakt" type="email" value="<?= e($werte['kontakt']) ?>" maxlength="200" placeholder="datenschutz@example.com"></label>
        <label for="dsb">Datenschutzbeauftragte(r)
            <textarea id="dsb" name="dsb" rows="3" maxlength="400" placeholder="Name oder Stelle, Anschrift, E-Mail"><?= e($werte['dsb']) ?></textarea>
            <span class="feldhinweis">Falls vorhanden (Pflicht ab 20 Personen, die regelmäßig mit personenbezogenen Daten arbeiten).</span></label>
        <label for="impressum_url">Link zum Impressum
            <input id="impressum_url" name="impressum_url" type="url" value="<?= e($werte['impressum_url']) ?>" maxlength="300" placeholder="https://www.example.com/impressum">
            <span class="feldhinweis">In der Regel das Impressum der Firmen-Website. Erscheint unten auf jeder Seite des Formulars.</span></label>
        <div class="aktionen"><button class="btn primaer">Speichern</button></div>
    </form>
</section>

<section class="karte">
    <h2>So erscheint es im Formular</h2>
    <ul class="punkte">
        <li><b>Impressum:</b> <?= $eigenesImpressum ? 'eigener Text aus <code>inhalte/impressum.html</code>' : ($werte['impressum_url'] !== '' ? 'Link unten auf jeder Seite' : 'fehlt noch') ?>.</li>
        <li><b>Datenschutzhinweise:</b> <?= $eigeneDatenschutz ? 'eigener Text aus <code>inhalte/datenschutz.html</code> – die Angaben hier werden dort nicht verwendet' : 'mitgelieferte Vorlage mit diesen Angaben, der Löschfrist und den Rechten nach der DSGVO' ?>.</li>
    </ul>
    <?php if ($formular !== ''): ?>
        <p><a class="btn" href="<?= e($formular) ?>/datenschutz" target="_blank" rel="noopener"><?= icon('link') ?> Datenschutzhinweise ansehen</a></p>
    <?php endif; ?>
    <p class="hinweis"><?= icon('warnung', 'i klein') ?> <span>Die Datenschutzhinweise sagen zu, dass keine IP-Adressen gespeichert werden. Ein vorgeschalteter Reverse Proxy (z. B. Nginx Proxy Manager) darf für die Adresse des Formulars daher kein Zugriffsprotokoll führen.</span></p>
    <p class="hinweis"><?= icon('info', 'i klein') ?> <span>Die mitgelieferten Datenschutzhinweise sind eine Vorlage und keine Rechtsberatung. Bitte von der oder dem Datenschutzbeauftragten prüfen lassen. Eigene Fassungen legt die IT als <code>inhalte/datenschutz.html</code> (Englisch: <code>datenschutz.en.html</code>) bzw. <code>inhalte/impressum.html</code> ab.</span></p>
</section>
</div>
