<section class="karte">
    <h1>Beschwerde einreichen <span class="en">Submit a complaint</span></h1>
    <div class="info">
        <p><strong>Sie bleiben anonym.</strong> Es werden keine IP-Adressen, keine Uhrzeit und keine Browserdaten gespeichert.
            Wenn Sie möchten, dass der Betriebsrat Kontakt mit Ihnen aufnimmt, schreiben Sie Ihre Kontaktdaten in die Beschwerde – sonst kann Ihnen niemand antworten.
            <a href="/anonymitaet">Mehr zur Anonymität</a></p>
        <p class="en"><strong>You remain anonymous.</strong> No IP addresses, times or browser data are stored.
            If you would like the works council to contact you, please include your contact details in the complaint – otherwise nobody can reply.</p>
    </div>

    <?php if ($fehler): ?><div class="meldung fehler" role="alert"><?= e($fehler) ?></div><?php endif; ?>

    <form method="post" action="/" autocomplete="off">
        <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
        <div class="falle" aria-hidden="true">
            <label for="website">Bitte leer lassen</label>
            <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
        </div>

        <label for="betreff">Betreff <span class="en">/ subject</span></label>
        <input id="betreff" name="betreff" type="text" maxlength="<?= BETREFF_MAX ?>" value="<?= e($betreff) ?>" required>
        <p class="hinweis">höchstens <?= BETREFF_MAX ?> Zeichen / max. <?= BETREFF_MAX ?> characters</p>

        <label for="beschwerde">Beschwerde <span class="en">/ complaint</span></label>
        <textarea id="beschwerde" name="beschwerde" rows="14" maxlength="<?= BESCHWERDE_MAX ?>" required><?= e($beschwerde) ?></textarea>

        <fieldset class="captcha">
            <legend>Sind Sie ein Mensch? <span class="en">/ Are you human?</span></legend>
            <img src="/captcha.png?<?= e(substr($_SESSION['token'], 0, 8)) ?>" alt="Sicherheitsbild mit 6 Zeichen" width="220" height="70">
            <button type="submit" name="neues_bild" value="1" class="link" formnovalidate>Anderes Bild / new image</button>
            <label for="captcha">Zeichen aus dem Bild <span class="en">/ characters from the image</span></label>
            <input id="captcha" name="captcha" type="text" inputmode="text" autocapitalize="characters" spellcheck="false" maxlength="10" required>
        </fieldset>

        <label class="haken"><input type="checkbox" name="datenschutz" value="ja" required>
            <span>Ich habe die <a href="/datenschutz" target="_blank" rel="noopener">Datenschutzerklärung</a> gelesen und bin einverstanden.
            <span class="en">I have read and accept the privacy policy.</span></span></label>

        <button type="submit" class="knopf">Beschwerde absenden <span class="en">/ submit</span></button>
    </form>
</section>
