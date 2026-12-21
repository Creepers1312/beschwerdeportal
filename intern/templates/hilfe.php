<h1>Hilfe</h1>
<?php if ($anleitung): ?>
    <p><a class="knopf" href="/hilfe/anleitung.pdf">Anwenderdokumentation (PDF) öffnen</a></p>
<?php endif; ?>
<div class="spalten gleich">
<section class="karte">
    <h2>Beschwerden bearbeiten</h2>
    <ul>
        <li><strong>Neue Beschwerden</strong> sind in der Übersicht fett und mit „neu“ markiert, bis Sie sie geöffnet haben. Wer eine Beschwerde schon gelesen hat, steht in der Spalte „Gelesen von“.</li>
        <li><strong>Übernehmen:</strong> Damit zeigen Sie den anderen Mitgliedern, dass Sie sich um die Beschwerde kümmern.</li>
        <li><strong>Kommentare</strong> halten fest, was besprochen oder unternommen wurde. Sie sind nur für den Betriebsrat sichtbar – die einreichende Person bekommt keine Antwort.</li>
        <li><strong>Abschließen</strong> verschiebt die Beschwerde zu „Abgeschlossen“. Dort lässt sie sich wieder öffnen oder endgültig löschen.</li>
        <?php if ($aufbewahrung > 0): ?><li>Abgeschlossene Beschwerden werden <strong><?= (int) $aufbewahrung ?> Monate</strong> nach dem Abschluss automatisch gelöscht.</li><?php endif; ?>
    </ul>
</section>
<section class="karte">
    <h2>Anonymität &amp; Sicherheit</h2>
    <ul>
        <li>Das Beschwerdeformular speichert keine IP-Adressen, keine Uhrzeit (nur das Datum) und keine Browserdaten.</li>
        <li>Betreff, Beschwerde und Kommentare liegen nur verschlüsselt in der Datenbank. Lesen kann sie nur dieser interne Bereich.</li>
        <li>Nach <?= max(5, env_int('SITZUNG_MINUTEN', 30)) ?> Minuten ohne Aktivität werden Sie automatisch abgemeldet.</li>
        <li>Bitte Inhalte von Beschwerden nicht per Mail weiterleiten oder ausdrucken und liegen lassen.</li>
    </ul>
</section>
</div>
