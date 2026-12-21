<form class="karte formular" method="post" action="/" autocomplete="off">
    <h1><?= e(app_name()) ?></h1>

    <fieldset class="info">
        <legend>Info</legend>
        <p><?= e(t('Sie sind hier anonymisiert. Wenn Sie wollen, dass wir Kontakt mit Ihnen aufnehmen, können Sie gerne Ihre Kontaktdaten mit angeben.',
            'You are anonymous here. If you want us to contact you, you are welcome to provide your contact details.')) ?></p>
        <p class="klein"><a href="<?= e(url('/anonymitaet')) ?>"><?= e(t('Was bedeutet anonym?', 'What does anonymous mean?')) ?></a></p>
    </fieldset>

    <?php if ($fehler): ?>
        <div class="meldung fehler" role="alert"><?= e($fehler) ?></div>
    <?php endif; ?>

    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
    <?php if (isset($_GET['sprache']) || isset($_POST['sprache'])): ?>
        <input type="hidden" name="sprache" value="<?= e(sprache()) ?>">
    <?php endif; ?>
    <div class="falle" aria-hidden="true">
        <label for="website"><?= e(t('Bitte leer lassen', 'Please leave empty')) ?></label>
        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
    </div>

    <label for="betreff"><?= e(t('Betreff', 'Subject')) ?>
        <span class="feldhinweis"><?= e(t('Max. ' . BETREFF_MAX . ' Zeichen', 'Max. ' . BETREFF_MAX . ' characters')) ?></span>
        <input id="betreff" name="betreff" type="text" maxlength="<?= BETREFF_MAX ?>" value="<?= e($betreff) ?>" placeholder="<?= e(t('Ihr Betreff …', 'Your subject …')) ?>" required>
    </label>

    <label for="beschwerde"><?= e(t('Beschwerde', 'Complaint')) ?>
        <textarea id="beschwerde" name="beschwerde" rows="12" maxlength="<?= BESCHWERDE_MAX ?>" placeholder="<?= e(t('Ihre Beschwerde …', 'Your complaint …')) ?>" required><?= e($beschwerde) ?></textarea>
    </label>

    <fieldset class="mensch">
        <legend><?= e(t('Sind Sie ein Mensch?', 'Are you human?')) ?></legend>
        <div class="pruefung" id="pruefung" data-salz="<?= e($_SESSION['pow']) ?>" data-bits="<?= POW_BITS ?>"
             data-text-laeuft="<?= e(t('Wird automatisch geprüft …', 'Checking automatically …')) ?>"
             data-text-ok="<?= e(t('Bestätigt – Sie können absenden.', 'Confirmed – you can submit.')) ?>"
             data-text-warten="<?= e(t('Einen Moment, die Prüfung läuft noch …', 'One moment, the check is still running …')) ?>" hidden>
            <span class="pruefung-symbol" aria-hidden="true"><span class="kreisel"></span><?= icon('haken') ?></span>
            <span class="pruefung-text" aria-live="polite"><?= e(t('Wird vorbereitet …', 'Preparing …')) ?></span>
        </div>
        <input type="hidden" name="pow" value="">
        <noscript>
            <label for="antwort" class="frage"><?= e(rechenfrage()) ?>
                <input id="antwort" name="antwort" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="3" placeholder="<?= e(t('Zahl', 'Number')) ?>" autocomplete="off" required>
            </label>
        </noscript>
    </fieldset>

    <label class="check"><input type="checkbox" name="datenschutz" value="ja" required>
        <span><?= t('Hiermit erkläre ich mich mit der <a href="' . e(url('/datenschutz')) . '" target="_blank" rel="noopener">Datenschutzerklärung</a> einverstanden.',
            'I agree to the <a href="' . e(url('/datenschutz')) . '" target="_blank" rel="noopener">privacy policy</a>.') ?></span></label>

    <div class="fuss-knopf"><button type="submit" class="btn primaer"><?= e(t('Absenden', 'Submit')) ?></button></div>
</form>
<script src="/assets/pruefung.js?v=3" defer></script>
