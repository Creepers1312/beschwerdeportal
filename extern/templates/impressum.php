<section class="karte text">
    <?php readfile((string) inhalt_datei('impressum.html')); /* vom Betreiber hinterlegt (./inhalte/impressum.html) */ ?>
    <p><a class="btn" href="<?= e(url('/')) ?>"><?= e(t('Zurück zum Formular', 'Back to the form')) ?></a></p>
</section>
