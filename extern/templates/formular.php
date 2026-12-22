<form class="karte formular" method="post" action="/" autocomplete="off">
    <h1><?= e(app_name()) ?></h1>

    <p class="einleitung"><?= e(t('Über dieses Formular können Sie uns Hinweise, Anregungen und Beschwerden mitteilen – auf Wunsch anonym.',
        'You can use this form to send us information, suggestions and complaints – anonymously if you wish.')) ?></p>

    <fieldset class="info">
        <legend><?= e(t('Hinweis', 'Note')) ?></legend>
        <p><?= e(t('Sie müssen keinen Namen angeben. Wenn Sie eine Rückmeldung wünschen, nennen Sie bitte in Ihrer Nachricht, wie wir Sie erreichen können.',
            'You do not have to give your name. If you would like a reply, please tell us in your message how we can reach you.')) ?></p>
        <p><?= e(t('Bitte nennen Sie Namen anderer Personen und sensible Angaben (z. B. zur Gesundheit) nur, wenn sie für Ihr Anliegen nötig sind.',
            'Please only mention other people by name or include sensitive details (e.g. about health) if this is necessary for your concern.')) ?></p>
        <p class="klein"><a href="<?= e(url('/anonymitaet')) ?>"><?= e(t('Wie wird meine Anonymität geschützt?', 'How is my anonymity protected?')) ?></a></p>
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
        <input id="betreff" name="betreff" type="text" maxlength="<?= BETREFF_MAX ?>" value="<?= e($betreff) ?>" placeholder="<?= e(t('Worum geht es?', 'What is it about?')) ?>" required>
    </label>

    <label for="beschwerde"><?= e(t('Ihre Nachricht', 'Your message')) ?>
        <textarea id="beschwerde" name="beschwerde" rows="12" maxlength="<?= BESCHWERDE_MAX ?>" placeholder="<?= e(t('Beschreiben Sie Ihr Anliegen möglichst genau …', 'Please describe your concern as precisely as possible …')) ?>" required><?= e($beschwerde) ?></textarea>
    </label>

    <fieldset class="mensch">
        <legend><?= e(t('Sicherheitsprüfung', 'Security check')) ?></legend>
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
        <span><?= t('Ich habe die <a href="' . e(url('/datenschutz')) . '" target="_blank" rel="noopener">Datenschutzhinweise</a> gelesen.',
            'I have read the <a href="' . e(url('/datenschutz')) . '" target="_blank" rel="noopener">privacy notice</a>.') ?></span></label>

    <div class="fuss-knopf"><button type="submit" class="btn primaer"><?= e(t('Nachricht senden', 'Send message')) ?></button></div>
</form>
<script src="/assets/pruefung.js?v=3" defer></script>
