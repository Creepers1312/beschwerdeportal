<header class="seitenkopf">
    <div>
        <h1>Hilfe</h1>
        <p class="unterzeile">So arbeiten Sie mit dem Beschwerdeportal.</p>
    </div>
    <?php if ($anleitung): ?><a class="knopf zweit" href="/hilfe/anleitung.pdf"><?= icon('datei') ?> Anleitung (PDF)</a><?php endif; ?>
</header>

<section class="karte">
    <h2 class="karte-titel"><?= icon('inbox') ?> Ablauf einer Beschwerde</h2>
    <ol class="schritte">
        <li><strong>Eingang</strong><span>Neue Beschwerden erscheinen unter „Offen“ mit einem blauen Punkt und fett, bis Sie sie geöffnet haben. Das Auge zeigt, wie viele Mitglieder sie schon gelesen haben.</span></li>
        <li><strong>Übernehmen</strong><span>Damit zeigen Sie den anderen, dass Sie sich kümmern. Über den Filter „Mir zugewiesen“ finden Sie Ihre Fälle schnell wieder.</span></li>
        <li><strong>Kommentieren</strong><span>Halten Sie fest, was besprochen oder unternommen wurde. Kommentare sieht nur der Betriebsrat – die einreichende Person bekommt keine Antwort.</span></li>
        <li><strong>Abschließen</strong><span>Die Beschwerde wandert zu „Abgeschlossen“. Dort lässt sie sich wieder öffnen oder endgültig löschen.<?php if ($aufbewahrung > 0): ?> Nach <?= (int) $aufbewahrung ?> Monaten wird sie automatisch gelöscht.<?php endif; ?></span></li>
    </ol>
</section>

<div class="raster-zwei">
<section class="karte">
    <h2 class="karte-titel"><?= icon('schild') ?> Anonymität</h2>
    <ul class="punkte">
        <li>Das Formular speichert keine IP-Adressen, keine Uhrzeit (nur das Datum) und keine Browserdaten.</li>
        <li>Betreff, Beschwerde und Kommentare liegen nur verschlüsselt in der Datenbank. Lesen kann sie nur dieser interne Bereich.</li>
    </ul>
</section>
<section class="karte">
    <h2 class="karte-titel"><?= icon('schloss') ?> Sorgfalt</h2>
    <ul class="punkte">
        <li>Nach <?= max(5, env_int('SITZUNG_MINUTEN', 30)) ?> Minuten ohne Aktivität werden Sie automatisch abgemeldet.</li>
        <li>Inhalte bitte nicht per Mail weiterleiten oder ausgedruckt liegen lassen.</li>
        <li>Am gemeinsam genutzten Rechner nach der Arbeit abmelden (Symbol unten links).</li>
    </ul>
</section>
</div>
