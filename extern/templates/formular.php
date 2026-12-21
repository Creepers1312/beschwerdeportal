<form class="karte formular" method="post" action="/" autocomplete="off">
    <h1><?= e(app_name()) ?></h1>

    <fieldset class="info">
        <legend>Info</legend>
        <p>Sie sind hier anonymisiert. Wenn Sie wollen, dass wir Kontakt mit Ihnen aufnehmen, können Sie gerne Ihre Kontaktdaten mit angeben.</p>
        <p class="en">You are anonymous here. If you want us to contact you, you are welcome to provide your contact details.</p>
        <p class="klein"><a href="/anonymitaet">Was bedeutet anonym? <span class="en">/ What does anonymous mean?</span></a></p>
    </fieldset>

    <?php if ($fehler): ?>
        <div class="meldung fehler" role="alert"><?= e($fehler) ?></div>
    <?php endif; ?>

    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
    <div class="falle" aria-hidden="true">
        <label for="website">Bitte leer lassen</label>
        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
    </div>

    <label for="betreff">Betreff / subject
        <span class="feldhinweis">Max. <?= BETREFF_MAX ?> Zeichen / characters</span>
        <input id="betreff" name="betreff" type="text" maxlength="<?= BETREFF_MAX ?>" value="<?= e($betreff) ?>" placeholder="Ihr Betreff …" required>
    </label>

    <label for="beschwerde">Beschwerde / complaint
        <textarea id="beschwerde" name="beschwerde" rows="12" maxlength="<?= BESCHWERDE_MAX ?>" placeholder="Ihre Beschwerde …" required><?= e($beschwerde) ?></textarea>
    </label>

    <fieldset class="mensch">
        <legend>Sind Sie ein Mensch? / Are you human?</legend>
        <div class="pruefung" id="pruefung" data-salz="<?= e($_SESSION['pow']) ?>" data-bits="<?= POW_BITS ?>" hidden>
            <span class="pruefung-symbol" aria-hidden="true"><span class="kreisel"></span><?= icon('haken') ?></span>
            <span class="pruefung-text" aria-live="polite">Wird vorbereitet …</span>
        </div>
        <input type="hidden" name="pow" value="">
        <noscript>
            <?php [$de, $en] = rechenfrage(); ?>
            <label for="antwort" class="frage"><?= e($de) ?> <span class="en">/ <?= e($en) ?></span>
                <input id="antwort" name="antwort" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="3" placeholder="Zahl / number" autocomplete="off" required>
            </label>
        </noscript>
    </fieldset>

    <label class="check"><input type="checkbox" name="datenschutz" value="ja" required>
        <span>Hiermit erkläre ich mich mit der <a href="/datenschutz" target="_blank" rel="noopener">Datenschutzerklärung</a> einverstanden.
        <span class="en">I agree to the privacy policy.</span></span></label>

    <div class="fuss-knopf"><button type="submit" class="btn primaer">Absenden / Submit</button></div>
</form>
<script src="/assets/pruefung.js?v=2" defer></script>
