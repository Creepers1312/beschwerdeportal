<div class="leer fehlerseite">
    <span class="leer-symbol"><?= icon((int) $code === 403 ? 'schloss' : ((int) $code === 404 ? 'suche' : 'warnung')) ?></span>
    <p class="fehlercode">Fehler <?= (int) $code ?></p>
    <h1><?= match ((int) $code) { 403 => 'Kein Zugriff', 404 => 'Nicht gefunden', default => 'Etwas ist schiefgelaufen' } ?></h1>
    <p><?= e($meldung) ?></p>
    <a class="knopf" href="/"><?= icon('pfeil-links') ?> Zur Übersicht</a>
</div>
