<section class="karte text">
<?php if (sprache() === 'en'): ?>
    <h1>Anonymity</h1>
    <p>You can use this form without giving your name. We cannot tell who sent a message unless you tell us yourself.</p>
    <h2>How we protect your anonymity</h2>
    <ul>
        <li>No IP addresses and no access logs are stored.</li>
        <li>Only the date of receipt is recorded, not the time.</li>
        <li>Your message is stored in encrypted form.</li>
        <li>No analytics, advertising or content from other providers is used.</li>
    </ul>
    <h2>What you can do yourself</h2>
    <ul>
        <li>Details in your text – such as names, places, times or circumstances only you know – may allow conclusions about you. Choose your wording accordingly if you want to remain anonymous.</li>
        <li>If you would like a reply, you can include a contact option in your message, for example an e-mail address created just for this purpose.</li>
    </ul>
<?php else: ?>
    <h1>Anonymität</h1>
    <p>Sie können dieses Formular nutzen, ohne Ihren Namen anzugeben. Wir können nicht erkennen, wer eine Nachricht gesendet hat – es sei denn, Sie teilen es uns selbst mit.</p>
    <h2>So schützen wir Ihre Anonymität</h2>
    <ul>
        <li>Es werden keine IP-Adressen und keine Zugriffsprotokolle gespeichert.</li>
        <li>Vom Eingang wird nur das Datum festgehalten, keine Uhrzeit.</li>
        <li>Ihre Nachricht wird verschlüsselt gespeichert.</li>
        <li>Es werden keine Analyse- oder Werbedienste und keine Inhalte anderer Anbieter eingebunden.</li>
    </ul>
    <h2>Was Sie selbst beachten können</h2>
    <ul>
        <li>Angaben im Text – etwa Namen, Orte, Zeitpunkte oder Umstände, die nur Sie kennen – können Rückschlüsse auf Sie zulassen. Formulieren Sie entsprechend, wenn Sie anonym bleiben möchten.</li>
        <li>Wenn Sie eine Rückmeldung wünschen, können Sie in Ihrer Nachricht eine Kontaktmöglichkeit angeben, zum Beispiel eine eigens dafür angelegte E-Mail-Adresse.</li>
    </ul>
<?php endif; ?>
    <p><a class="btn" href="<?= e(url('/')) ?>"><?= e(t('Zurück zum Formular', 'Back to the form')) ?></a></p>
</section>
