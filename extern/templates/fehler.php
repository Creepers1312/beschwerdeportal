<section class="karte">
    <h1><?= e(app_name()) ?></h1>
    <div class="meldung fehler" role="alert"><?= e($meldung) ?></div>
    <p><a class="btn" href="<?= e(url('/')) ?>"><?= e(t('Zum Formular', 'Back to the form')) ?></a></p>
</section>
