<section class="karte text">
<?php if ($eigene = (sprache() === 'en' ? inhalt_datei('datenschutz.en.html') : null) ?? inhalt_datei('datenschutz.html')): ?>
    <?php readfile($eigene); /* vom Betreiber hinterlegt (./inhalte/datenschutz.html bzw. datenschutz.en.html) */ ?>
<?php elseif (sprache() === 'en'): ?>
    <h1>Privacy policy</h1>
    <h2>1. Purpose</h2>
    <p>Employees can use this form to send complaints to the works council. The information is used exclusively by the members of the works council to deal with the complaint.</p>
    <h2>2. What is stored</h2>
    <ul>
        <li>Subject and text of the complaint – encrypted. Only the members of the works council can read them in the internal area.</li>
        <li>The date of receipt (without the time).</li>
    </ul>
    <p>Not stored: IP address, time, browser, operating system or other technical characteristics. The server keeps no access log for this form. The complaint only contains personal data if you write it in yourself.</p>
    <h2>3. Cookies</h2>
    <p>A technically necessary session cookie is set for the security check against spam. Your browser performs the check itself; no data is passed to third parties. The cookie only contains a random identifier, is deleted after submitting and removed at the latest when the browser is closed.</p>
    <h2>4. Storage period</h2>
    <p>Closed complaints are deleted automatically after the period set by the works council.</p>
    <h2>5. Your rights</h2>
    <p>As no data identifying you is stored, a complaint usually cannot be linked to a person. If you have questions, please contact the works council or your company's data protection officer.</p>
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
    <p><a class="btn" href="<?= e(url('/')) ?>"><?= e(t('Zurück', 'Back')) ?></a></p>
</section>
