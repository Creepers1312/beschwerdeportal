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
        <legend><span class="schritt-nr">2</span> Sicherheitsprüfung <span class="en">/ security check</span></legend>
        <div class="captcha">
            <div class="captcha-bild">
                <img src="/captcha.png?<?= e(substr($_SESSION['token'], 0, 8)) ?>" alt="Sicherheitsbild mit 6 Zeichen" width="220" height="70">
                <button type="submit" name="neues_bild" value="1" class="link-knopf" formnovalidate><?= icon('neu', 'i klein') ?> Anderes Bild <span class="en">/ new image</span></button>
            </div>
            <div class="feld">
                <label for="captcha">Zeichen aus dem Bild <span class="en">/ characters</span></label>
                <input id="captcha" name="captcha" type="text" inputmode="text" autocapitalize="characters" spellcheck="false" maxlength="10" placeholder="ABC123" required>
                <p class="feld-hinweis">Groß- und Kleinschreibung egal / not case-sensitive</p>
            </div>
        </div>
    </fieldset>

    <fieldset class="schritt">
        <legend><span class="schritt-nr">3</span> Absenden <span class="en">/ submit</span></legend>
        <label class="zustimmung"><input type="checkbox" name="datenschutz" value="ja" required>
            <span>Ich habe die <a href="/datenschutz" target="_blank" rel="noopener">Datenschutzerklärung</a> gelesen und bin einverstanden.
            <span class="en">I have read and accept the privacy policy.</span></span></label>
        <button type="submit" class="knopf gross"><?= icon('senden') ?> Beschwerde absenden <span class="en">/ submit</span></button>
    </fieldset>
</form>
