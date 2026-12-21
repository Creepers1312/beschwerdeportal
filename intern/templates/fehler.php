<div class="leer">
    <p>Fehler <?= (int) $code ?></p>
    <h2><?= match ((int) $code) { 403 => 'Kein Zugriff', 404 => 'Nicht gefunden', default => 'Etwas ist schiefgelaufen' } ?></h2>
    <p><?= e($meldung) ?></p>
    <a class="btn" href="/">Zur Übersicht</a>
</div>
