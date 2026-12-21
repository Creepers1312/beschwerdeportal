<section class="einleitung">
    <h1>Beschwerde einreichen</h1>
    <p class="en-titel">Submit a complaint</p>
    <p class="lead">Ihr Anliegen geht direkt und verschlüsselt an den Betriebsrat. Sie müssen sich nicht anmelden und keinen Namen angeben.</p>
    <ul class="vorteile">
        <li><span class="vorteil-symbol"><?= icon('auge-zu') ?></span><span><strong>Anonym</strong>Keine IP-Adresse, keine Uhrzeit, keine Browserdaten</span></li>
        <li><span class="vorteil-symbol"><?= icon('schloss') ?></span><span><strong>Verschlüsselt</strong>Nur der Betriebsrat kann den Text lesen</span></li>
        <li><span class="vorteil-symbol"><?= icon('schild') ?></span><span><strong>Ohne Spuren</strong>Kein Zugriffsprotokoll, keine Dritten</span></li>
    </ul>
</section>

<form class="karte formular" method="post" action="/" autocomplete="off">
    <?php if ($fehler): ?>
        <div class="meldung fehler" role="alert"><?= icon('x-kreis') ?><span><?= e($fehler) ?></span></div>
    <?php endif; ?>

    <input type="hidden" name="token" value="<?= e($_SESSION['token']) ?>">
    <div class="falle" aria-hidden="true">
        <label for="website">Bitte leer lassen</label>
        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
    </div>

    <fieldset class="schritt">
        <legend><span class="schritt-nr">1</span> Ihr Anliegen <span class="en">/ your concern</span></legend>
        <div class="feld">
            <label for="betreff">Betreff <span class="en">/ subject</span></label>
            <input id="betreff" name="betreff" type="text" maxlength="<?= BETREFF_MAX ?>" value="<?= e($betreff) ?>" placeholder="Worum geht es in einem Satz?" aria-describedby="betreff-hinweis" required>
            <p class="feld-hinweis" id="betreff-hinweis">höchstens <?= BETREFF_MAX ?> Zeichen / max. <?= BETREFF_MAX ?> characters</p>
        </div>
        <div class="feld">
            <label for="beschwerde">Beschwerde <span class="en">/ complaint</span></label>
            <textarea id="beschwerde" name="beschwerde" rows="9" maxlength="<?= BESCHWERDE_MAX ?>" placeholder="Beschreiben Sie, was passiert ist – wann, wo und was Sie sich wünschen." aria-describedby="kontakt-hinweis" required><?= e($beschwerde) ?></textarea>
        </div>
        <div class="tipp" id="kontakt-hinweis">
            <?= icon('kontakt') ?>
            <div>
                <strong>Möchten Sie eine Antwort?</strong> Dann schreiben Sie Ihre Kontaktdaten in den Text – sonst kann Ihnen niemand antworten.
                Bedenken Sie auch: Namen, Abteilung oder Schichten im Text können Rückschlüsse auf Sie erlauben. <a href="/anonymitaet">Mehr zur Anonymität</a>
                <span class="en">Want a reply? Include your contact details – otherwise nobody can answer you.</span>
            </div>
        </div>
    </fieldset>

    <fieldset class="schritt">
        <legend><span class="schritt-nr">2</span> Absenden <span class="en">/ submit</span></legend>

        <div class="pruefung" id="pruefung" data-salz="<?= e($_SESSION['pow']) ?>" data-bits="<?= POW_BITS ?>" hidden>
            <span class="pruefung-symbol" aria-hidden="true"><span class="kreisel"></span><?= icon('haken') ?></span>
            <div>
                <strong>Automatische Sicherheitsprüfung <span class="en">/ security check</span></strong>
                <small class="pruefung-text" aria-live="polite">Wird vorbereitet …</small>
            </div>
            <?= icon('schild', 'i pruefung-schild') ?>
        </div>
        <input type="hidden" name="pow" value="">
        <noscript>
            <?php [$de, $en] = rechenfrage(); ?>
            <div class="feld frage">
                <label for="antwort">Sicherheitsfrage: <?= e($de) ?> <span class="en">/ <?= e($en) ?></span></label>
                <input id="antwort" name="antwort" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="3" placeholder="Zahl / number" autocomplete="off" required>
                <p class="feld-hinweis">Bitte als Zahl eingeben – ohne JavaScript ist das unser Schutz vor Spam. / Please enter a number.</p>
            </div>
        </noscript>

        <label class="zustimmung"><input type="checkbox" name="datenschutz" value="ja" required>
            <span>Ich habe die <a href="/datenschutz" target="_blank" rel="noopener">Datenschutzerklärung</a> gelesen und bin einverstanden.
            <span class="en">I have read and accept the privacy policy.</span></span></label>
        <button type="submit" class="knopf gross"><?= icon('senden') ?> Beschwerde absenden <span class="en">/ submit</span></button>
    </fieldset>
</form>
<script src="/assets/pruefung.js?v=1" defer></script>
