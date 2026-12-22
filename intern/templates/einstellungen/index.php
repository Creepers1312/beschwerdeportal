<div class="kopf">
    <div>
        <h1>Einstellungen</h1>
        <p class="leise"><?= App\Core\Auth::admin() ? 'Mitglieder, Zugriff, E-Mail-Versand, Sicherungen, Erscheinungsbild und rechtliche Angaben.' : 'Erscheinungsbild, rechtliche Angaben und Datenschutz.' ?></p>
    </div>
</div>

<?php foreach ($gruppen as $titel => $kacheln): ?>
<section class="gruppe" aria-labelledby="g-<?= e(md5($titel)) ?>">
    <h2 class="gruppe-titel" id="g-<?= e(md5($titel)) ?>"><?= e($titel) ?></h2>
    <div class="kacheln">
        <?php foreach ($kacheln as [$href, $name, $text, $warn]): ?>
            <a class="kachel<?= $warn ? ' warn' : '' ?>" href="<?= e($href) ?>">
                <b><?= e($name) ?></b>
                <span><?= e($text) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endforeach; ?>
