<a class="zurueck" href="/einstellungen"><?= icon('pfeil-links', 'i klein') ?> Einstellungen</a>
<div class="kopf">
    <div>
        <h1>Datenschutz</h1>
        <p class="leise">Wie lange Daten aufgehoben werden und wie das Portal die Anonymität schützt.</p>
    </div>
</div>

<div class="raster2">
<section class="karte">
    <h2>Fristen</h2>
    <dl class="werte">
        <dt>Abgeschlossene Beschwerden</dt><dd><?= $aufbewahrung > 0 ? 'werden ' . (int) $aufbewahrung . ' Monate nach dem Abschluss gelöscht' : 'werden nicht automatisch gelöscht' ?></dd>
        <dt>Protokoll</dt><dd>Einträge werden nach <?= (int) $protokoll ?> Tagen gelöscht</dd>
        <dt>Anmeldeversuche</dt><dd>werden nach 30 Tagen gelöscht</dd>
        <dt>Sitzung</dt><dd>endet nach <?= (int) $sitzung ?> Minuten ohne Aktivität</dd>
    </dl>
    <p class="hinweis"><?= icon('info', 'i klein') ?> <span>Einstellbar auf dem Server in der .env (<code>AUFBEWAHRUNG_MONATE</code>, <code>PROTOKOLL_TAGE</code>, <code>SITZUNG_MINUTEN</code>).</span></p>
</section>

<section class="karte">
    <h2>Schutz der Anonymität</h2>
    <ul class="punkte">
        <li>Betreff, Text und Kommentare sind verschlüsselt gespeichert – lesbar nur im internen Bereich.</li>
        <li>Das Formular speichert keine IP-Adressen, kein Zugriffsprotokoll und kein Cookie über das Absenden hinaus.</li>
        <li>Beim Eingang wird nur das Datum gespeichert, keine Uhrzeit.</li>
        <li>Benachrichtigungen kommen gesammelt (<?= strtolower(trim($zeiten)) === 'sofort' ? 'sofort' : e(str_replace(',', ', ', $zeiten)) . ' Uhr' ?>) und enthalten keine Inhalte.</li>
        <li>Sicherungen: <?= $sicherungVerschluesselt ? 'vollständig verschlüsselt' : 'Inhalte verschlüsselt, der Rest nicht – ./deploy.sh schluessel' ?>.</li>
    </ul>
</section>
</div>
