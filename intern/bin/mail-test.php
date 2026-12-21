<?php

declare(strict_types=1);

/** Testmail über den eingestellten Mailserver (./deploy.sh mail-test adresse@example.com). */

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Mailer;

$an = (string) ($argv[1] ?? '');
if (!filter_var($an, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Aufruf: mail-test.php adresse@example.com\n");
    exit(1);
}
try {
    $c = App\Konfiguration::mail();
    Mailer::senden($an, 'Testmail – ' . app_name(), 'Der Mailversand funktioniert',
        "Diese Testmail wurde auf dem Server mit ./deploy.sh mail-test angefordert.\n\nMailserver: " . $c['host'] . ':' . $c['port'], 'Portal öffnen', app_url('/'), 'Testmail');
    echo "Testmail an $an versendet.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Versand fehlgeschlagen: ' . $e->getMessage() . "\n");
    exit(1);
}
