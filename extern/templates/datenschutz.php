<a class="zurueck" href="/"><?= icon('pfeil-links', 'i klein') ?> Zurück zum Formular <span class="en">/ back</span></a>
<section class="karte text">
<?php if ($eigene = inhalt_datei('datenschutz.html')): ?>
    <?php readfile($eigene); /* vom Betreiber hinterlegt (./inhalte/datenschutz.html) */ ?>
<?php else: ?>
    <h1>Datenschutzerklärung</h1>
    <h2>1. Zweck</h2>
    <p>Über dieses Formular können Beschäftigte Beschwerden an den Betriebsrat richten. Die Angaben werden ausschließlich zur Bearbeitung der Beschwerde durch die Mitglieder des Betriebsrats verwendet.</p>
    <h2>2. Welche Daten gespeichert werden</h2>
    <ul>
        <li>Betreff und Text der Beschwerde – verschlüsselt. Lesen können sie nur die Mitglieder des Betriebsrats im internen Bereich.</li>
        <li>Das Datum des Eingangs (ohne Uhrzeit).</li>
    </ul>
    <p>Nicht gespeichert werden: IP-Adresse, Uhrzeit, Browser, Betriebssystem oder andere technische Merkmale. Der Server führt für dieses Formular kein Zugriffsprotokoll. Personenbezogene Daten enthält die Beschwerde nur, wenn Sie sie selbst hineinschreiben.</p>
    <h2>3. Cookies</h2>
    <p>Für die Sicherheitsprüfung gegen Spam wird ein technisch notwendiges Sitzungs-Cookie gesetzt. Die Prüfung rechnet Ihr Browser selbst; dabei werden keine Daten an Dritte übertragen. Es enthält nur eine zufällige Kennung, wird nach dem Absenden gelöscht und spätestens beim Schließen des Browsers entfernt.</p>
    <h2>4. Speicherdauer</h2>
    <p>Abgeschlossene Beschwerden werden nach Ablauf der vom Betriebsrat festgelegten Frist automatisch gelöscht.</p>
    <h2>5. Ihre Rechte</h2>
    <p>Da keine Daten gespeichert werden, die Sie identifizieren, kann eine Beschwerde in der Regel keiner Person zugeordnet werden. Bei Fragen wenden Sie sich bitte an den Betriebsrat oder die bzw. den Datenschutzbeauftragten Ihres Unternehmens.</p>
<?php endif; ?>
</section>
