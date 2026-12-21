<div class="kopf">
    <div>
        <h1>Hilfe</h1>
        <p class="leise">So arbeiten Sie mit dem Beschwerdeportal.</p>
    </div>
    <?php if ($anleitung): ?><a class="btn" href="/hilfe/anleitung.pdf"><?= icon('datei') ?> Anleitung (PDF)</a><?php endif; ?>
</div>

<section class="karte">
    <h2>Ablauf einer Beschwerde</h2>
    <ol class="schritte">
        <li><b>Eingang:</b> Neue Beschwerden erscheinen unter „Offen“ fett und mit „neu“ markiert, bis Sie sie geöffnet haben. Die Spalte „Gelesen“ zeigt, wie viele Mitglieder sie schon gelesen haben.</li>
        <li><b>Übernehmen:</b> Damit zeigen Sie den anderen, dass Sie sich kümmern. Über den Filter „Mir zugewiesen“ finden Sie Ihre Fälle wieder.</li>
        <li><b>Kommentieren:</b> Halten Sie fest, was besprochen oder unternommen wurde. Kommentare sieht nur der Betriebsrat – die einreichende Person bekommt keine Antwort.</li>
        <li><b>Abschließen:</b> Die Beschwerde wandert zu „Abgeschlossen“. Dort lässt sie sich wieder öffnen oder endgültig löschen.<?php if ($aufbewahrung > 0): ?> Nach <?= (int) $aufbewahrung ?> Monaten wird sie automatisch gelöscht.<?php endif; ?></li>
    </ol>
</section>

<div class="raster2">
<section class="karte">
    <h2>Anonymität</h2>
    <ul class="schritte">
        <li>Das Formular speichert keine IP-Adressen, keine Uhrzeit (nur das Datum) und keine Browserdaten.</li>
        <li>Betreff, Beschwerde und Kommentare liegen nur verschlüsselt in der Datenbank. Lesen kann sie nur dieser interne Bereich.</li>
    </ul>
</section>
<section class="karte">
    <h2>Sorgfalt</h2>
    <ul class="schritte">
        <li>Nach <?= max(5, env_int('SITZUNG_MINUTEN', 30)) ?> Minuten ohne Aktivität werden Sie automatisch abgemeldet.</li>
        <li>Inhalte bitte nicht per Mail weiterleiten oder ausgedruckt liegen lassen.</li>
        <li>Am gemeinsam genutzten Rechner nach der Arbeit abmelden.</li>
    </ul>
</section>
</div>
