<section class="karte text">
<?php if (sprache() === 'en'): ?>
    <h1>What is anonymity on the internet?</h1>
    <p>It means that the logs – the recording of activity on a website – are not kept on the server.</p>
    <p>Such logs record which IP address, which web browser, which page and at what time someone visited the website.</p>
    <p><b>This complaint portal keeps no such log.</b> In addition:</p>
    <ul>
        <li>Only the date of receipt is stored, not the time.</li>
        <li>Subject and complaint are stored encrypted and can only be read by the works council.</li>
        <li>No content is loaded from other providers (no fonts, statistics or advertising).</li>
    </ul>
    <p>Please bear in mind: what you write in the complaint yourself (names, department, shifts) may allow conclusions about you.</p>
<?php else: ?>
    <h1>Was ist Anonymität im Internet?</h1>
    <p>Damit ist gemeint, dass die Logs, also das Aufzeichnen der Aktivität auf der jeweiligen Webseite, serverseitig nicht dokumentiert werden.</p>
    <p>In diesen „Logs“ wird dokumentiert, welche IP-Adresse, welcher Internetbrowser, auf welcher Webseite sowie um welche Uhrzeit jemand die Webseite besucht hat.</p>
    <p><b>Dieses Beschwerdeportal führt kein solches Protokoll.</b> Zusätzlich gilt:</p>
    <ul>
        <li>Gespeichert wird nur das Datum des Eingangs, keine Uhrzeit.</li>
        <li>Betreff und Beschwerde werden verschlüsselt gespeichert und können nur vom Betriebsrat gelesen werden.</li>
        <li>Es werden keine Inhalte von anderen Anbietern geladen (keine Schriften, Statistiken oder Werbung).</li>
    </ul>
    <p>Bitte bedenken Sie: Was Sie selbst in die Beschwerde schreiben (Namen, Abteilung, Schichten), kann Rückschlüsse auf Sie erlauben.</p>
<?php endif; ?>
    <p><a class="btn" href="<?= e(url('/')) ?>"><?= e(t('Zurück', 'Back')) ?></a></p>
</section>
