<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Db;
use App\Core\View;
use App\Krypto;
use App\Mailer;

final class VerwaltungController
{
    public function protokoll(): void
    {
        $eintraege = Db::all("SELECT p.zeit, p.aktion, p.objekt, p.objekt_id, p.details, coalesce(m.vorname || ' ' || m.nachname, '') AS wer
                              FROM protokoll p LEFT JOIN mitglied m ON m.id = p.mitglied_id ORDER BY p.id DESC LIMIT 500");
        $dienste = Db::all('SELECT name, zeit, ok, meldung FROM dienst_status ORDER BY name');
        View::render('verwaltung/protokoll', [
            'eintraege' => $eintraege,
            'dienste' => $dienste,
            'mail' => Mailer::aktiv(),
            'schluessel' => Krypto::passtZusammen(),
            'aufbewahrung' => env_int('AUFBEWAHRUNG_MONATE', 24),
        ], 'Protokoll & Zustand');
    }
}
