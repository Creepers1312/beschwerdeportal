<?php

declare(strict_types=1);

/** Neues Schlüsselpaar für die Inhalte erzeugen (./deploy.sh bei der Erstinstallation). */
$paar = sodium_crypto_box_keypair();
echo 'INHALT_SCHLUESSEL=' . base64_encode(sodium_crypto_box_secretkey($paar)) . "\n";
echo 'INHALT_OEFFENTLICH=' . base64_encode(sodium_crypto_box_publickey($paar)) . "\n";
