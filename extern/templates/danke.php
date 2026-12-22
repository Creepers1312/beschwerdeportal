<section class="karte">
    <h1><?= e(t('Vielen Dank', 'Thank you')) ?></h1>
    <div class="meldung ok" role="status"><?= e(t('Ihre Nachricht wurde erfolgreich übermittelt.', 'Your message has been sent successfully.')) ?></div>
    <p><?= e(t('Sie wird vertraulich behandelt. Eine Rückmeldung ist nur möglich, wenn Sie in Ihrer Nachricht eine Kontaktmöglichkeit angegeben haben.',
        'It will be treated confidentially. We can only reply if you included a way to contact you in your message.')) ?></p>
    <p><a class="btn" href="<?= e(url('/')) ?>"><?= e(t('Weitere Nachricht senden', 'Send another message')) ?></a></p>
</section>
