<section class="karte">
    <h1><?= e(app_name()) ?></h1>
    <div class="meldung ok" role="status"><?= e(t('Nachricht wurde erfolgreich versendet.', 'Your message has been sent successfully.')) ?></div>
    <p><?= e(t('Ihre Beschwerde ist verschlüsselt beim Betriebsrat eingegangen. Eine Antwort ist nur möglich, wenn Sie Kontaktdaten angegeben haben.',
        'Your complaint has been delivered to the works council in encrypted form. We can only reply if you included contact details.')) ?></p>
    <p><a class="btn" href="<?= e(url('/')) ?>"><?= e(t('Weitere Beschwerde einreichen', 'Submit another complaint')) ?></a></p>
</section>
