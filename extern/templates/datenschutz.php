<?php
/*
 * Datenschutzhinweise nach Art. 13 DSGVO. Vorlage mit den Angaben aus Einstellungen › Rechtliche Angaben;
 * eine eigene Fassung legt der Betreiber als ./inhalte/datenschutz.html (Englisch: datenschutz.en.html) ab.
 */
$r = rechtliches();
$betreiber = trim($r['betreiber'] ?? '');
$anschrift = trim($r['anschrift'] ?? '');
$kontakt = trim($r['kontakt'] ?? '');
$dsb = trim($r['dsb'] ?? '');
$stelle = trim($r['stelle'] ?? '');
$monate = aufbewahrung();
$impressum = impressum_url();
$extern = $impressum !== null && str_starts_with($impressum, 'http') ? ' rel="noopener noreferrer" target="_blank"' : '';
$eigene = (sprache() === 'en' ? inhalt_datei('datenschutz.en.html') : null) ?? inhalt_datei('datenschutz.html');
?>
<section class="karte text">
<?php if ($eigene): ?>
    <?php readfile($eigene); ?>
<?php elseif (sprache() === 'en'): ?>
    <h1>Privacy notice</h1>
    <p>This notice explains how personal data is processed when you use this form (Art. 13 GDPR).</p>

    <h2>1. Controller</h2>
    <?php if ($betreiber !== '' || $anschrift !== ''): ?>
        <address><?= $betreiber !== '' ? '<b>' . e($betreiber) . '</b><br>' : '' ?><?= mehrzeilig($anschrift) ?></address>
    <?php elseif ($impressum): ?>
        <p>The controller is the operator of this form. Contact details can be found in the <a href="<?= e($impressum) ?>"<?= $extern ?>>legal notice</a>.</p>
    <?php else: ?>
        <p>The controller is the operator of this form.</p>
    <?php endif; ?>
    <?php if ($kontakt !== ''): ?><p>Data protection enquiries: <a href="mailto:<?= e($kontakt) ?>"><?= e($kontakt) ?></a></p><?php endif; ?>

    <?php if ($dsb !== ''): ?>
        <h2>2. Data protection officer</h2>
        <address><?= mehrzeilig($dsb) ?></address>
    <?php endif; ?>

    <h2><?= $dsb !== '' ? 3 : 2 ?>. Purpose and legal basis</h2>
    <p>We process your message in order to receive, investigate and respond to information, suggestions and complaints. The legal basis is Art. 6(1)(f) GDPR; our legitimate interest lies in dealing with such concerns properly. Where we are legally obliged to deal with a complaint, the legal basis is Art. 6(1)(c) GDPR.</p>
    <p>Using the form is voluntary. There is no automated decision-making.</p>

    <h2><?= $dsb !== '' ? 4 : 3 ?>. Data processed</h2>
    <ul>
        <li>The subject and text of your message, including any information you provide in it (e.g. contact details). The content is stored in encrypted form.</li>
        <li>The date of receipt (without the time).</li>
    </ul>
    <p>We do not store IP addresses, access logs or other technical characteristics of your device. Your IP address is only used for the duration of the connection in order to deliver the page.</p>

    <h2><?= $dsb !== '' ? 5 : 4 ?>. Recipients</h2>
    <p>Only <?= $stelle !== '' ? e($stelle) : 'the persons responsible for handling your concern' ?> can read the content of your message. It is not passed on to third parties unless we are legally obliged to do so. Data is not transferred to countries outside the EU/EEA.</p>

    <h2><?= $dsb !== '' ? 6 : 5 ?>. Storage period</h2>
    <p><?= $monate > 0
        ? 'Your message is stored while your concern is being dealt with and is deleted automatically ' . $monate . ' months after it has been closed.'
        : 'Your message is stored while your concern is being dealt with and is then deleted as soon as it is no longer needed.' ?></p>

    <h2><?= $dsb !== '' ? 7 : 6 ?>. Cookies</h2>
    <p>For the security check against automated spam, a technically necessary session cookie is set (Section 25(2) No. 2 TDDDG; no consent required). It only contains a random identifier and is deleted after sending, or at the latest when you close your browser. The check is carried out by your browser; no data is sent to other providers.</p>

    <h2><?= $dsb !== '' ? 8 : 7 ?>. Your rights</h2>
    <p>You have the right of access (Art. 15 GDPR), rectification (Art. 16), erasure (Art. 17), restriction of processing (Art. 18) and to object to processing (Art. 21 GDPR). You also have the right to lodge a complaint with a data protection supervisory authority (Art. 77 GDPR).</p>
    <p>Please note: as we do not store any data that identifies you, we can usually only assign a message to you if you provide information that clearly identifies it (Art. 11 GDPR).</p>
<?php else: ?>
    <h1>Datenschutzhinweise</h1>
    <p>Hier informieren wir Sie darüber, wie bei der Nutzung dieses Formulars personenbezogene Daten verarbeitet werden (Art. 13 DSGVO).</p>

    <h2>1. Verantwortlicher</h2>
    <?php if ($betreiber !== '' || $anschrift !== ''): ?>
        <address><?= $betreiber !== '' ? '<b>' . e($betreiber) . '</b><br>' : '' ?><?= mehrzeilig($anschrift) ?></address>
    <?php elseif ($impressum): ?>
        <p>Verantwortlich ist der Betreiber dieses Formulars. Die Kontaktdaten finden Sie im <a href="<?= e($impressum) ?>"<?= $extern ?>>Impressum</a>.</p>
    <?php else: ?>
        <p>Verantwortlich ist der Betreiber dieses Formulars.</p>
    <?php endif; ?>
    <?php if ($kontakt !== ''): ?><p>Anfragen zum Datenschutz: <a href="mailto:<?= e($kontakt) ?>"><?= e($kontakt) ?></a></p><?php endif; ?>

    <?php if ($dsb !== ''): ?>
        <h2>2. Datenschutzbeauftragte(r)</h2>
        <address><?= mehrzeilig($dsb) ?></address>
    <?php endif; ?>

    <h2><?= $dsb !== '' ? 3 : 2 ?>. Zweck und Rechtsgrundlage</h2>
    <p>Wir verarbeiten Ihre Nachricht, um Hinweise, Anregungen und Beschwerden entgegenzunehmen, aufzuklären und zu beantworten. Rechtsgrundlage ist Art. 6 Abs. 1 lit. f DSGVO; unser berechtigtes Interesse liegt in der ordnungsgemäßen Bearbeitung solcher Anliegen. Soweit wir gesetzlich verpflichtet sind, uns mit einer Beschwerde zu befassen, ist Rechtsgrundlage Art. 6 Abs. 1 lit. c DSGVO.</p>
    <p>Die Nutzung des Formulars ist freiwillig. Eine automatisierte Entscheidungsfindung findet nicht statt.</p>

    <h2><?= $dsb !== '' ? 4 : 3 ?>. Verarbeitete Daten</h2>
    <ul>
        <li>Betreff und Text Ihrer Nachricht einschließlich der Angaben, die Sie darin selbst machen (z. B. Kontaktdaten). Der Inhalt wird verschlüsselt gespeichert.</li>
        <li>Das Datum des Eingangs (ohne Uhrzeit).</li>
    </ul>
    <p>Wir speichern keine IP-Adressen, keine Zugriffsprotokolle und keine sonstigen technischen Merkmale Ihres Geräts. Ihre IP-Adresse wird nur für die Dauer der Verbindung verwendet, um die Seite auszuliefern.</p>

    <h2><?= $dsb !== '' ? 5 : 4 ?>. Empfänger</h2>
    <p>Den Inhalt Ihrer Nachricht können ausschließlich <?= $stelle !== '' ? 'die zuständigen Personen (' . e($stelle) . ')' : 'die mit der Bearbeitung betrauten Personen' ?> lesen. Eine Weitergabe an Dritte erfolgt nicht, es sei denn, wir sind gesetzlich dazu verpflichtet. Eine Übermittlung in Länder außerhalb der EU bzw. des EWR findet nicht statt.</p>

    <h2><?= $dsb !== '' ? 6 : 5 ?>. Speicherdauer</h2>
    <p><?= $monate > 0
        ? 'Ihre Nachricht wird gespeichert, solange Ihr Anliegen bearbeitet wird, und ' . $monate . ' Monate nach dem Abschluss automatisch gelöscht.'
        : 'Ihre Nachricht wird gespeichert, solange Ihr Anliegen bearbeitet wird, und anschließend gelöscht, sobald sie nicht mehr benötigt wird.' ?></p>

    <h2><?= $dsb !== '' ? 7 : 6 ?>. Cookies</h2>
    <p>Für die Sicherheitsprüfung gegen automatisierten Spam wird ein technisch notwendiges Sitzungs-Cookie gesetzt (§ 25 Abs. 2 Nr. 2 TDDDG; eine Einwilligung ist nicht erforderlich). Es enthält nur eine zufällige Kennung und wird nach dem Absenden, spätestens beim Schließen des Browsers gelöscht. Die Prüfung führt Ihr Browser selbst durch; dabei werden keine Daten an andere Anbieter übertragen.</p>

    <h2><?= $dsb !== '' ? 8 : 7 ?>. Ihre Rechte</h2>
    <p>Sie haben das Recht auf Auskunft (Art. 15 DSGVO), Berichtigung (Art. 16), Löschung (Art. 17), Einschränkung der Verarbeitung (Art. 18) und Widerspruch gegen die Verarbeitung (Art. 21 DSGVO). Außerdem können Sie sich bei einer Datenschutz-Aufsichtsbehörde beschweren (Art. 77 DSGVO).</p>
    <p>Bitte beachten Sie: Da wir keine Daten speichern, die Sie identifizieren, können wir eine Nachricht in der Regel nur zuordnen, wenn Sie Angaben machen, die sie eindeutig erkennbar machen (Art. 11 DSGVO).</p>
<?php endif; ?>
    <p><a class="btn" href="<?= e(url('/')) ?>"><?= e(t('Zurück zum Formular', 'Back to the form')) ?></a></p>
</section>
