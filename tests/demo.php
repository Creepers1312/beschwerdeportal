<?php

declare(strict_types=1);

/**
 * Erfundene Beispieldaten für die Anleitung (tests/anleitung.js) – NUR für eine Testinstanz:
 * löscht alle Beschwerden, alle Mitglieder, das Protokoll und die Anmeldeversuche und legt Beispielmitglieder an.
 * Danach gibt es nur noch die Beispielkonten (für Tests ggf. wieder ein Konto mit bin/create-admin.php anlegen).
 *
 *   docker compose exec -T -e ANLEITUNG_DEMO=1 intern php < tests/demo.php
 *
 * Alle Namen und Inhalte sind frei erfunden. Passwort der Beispielmitglieder: siehe PASSWORT.
 */

if (getenv('ANLEITUNG_DEMO') !== '1') {
    fwrite(STDERR, "Nur für Testinstanzen: mit -e ANLEITUNG_DEMO=1 aufrufen (löscht alle Beschwerden).\n");
    exit(2);
}

require '/var/www/intern/vendor/autoload.php';

use App\Beschwerden;
use App\Core\Db;

const PASSWORT = 'Anleitung-2026';

Db::transaction(function (): void {
    Db::exec('DELETE FROM beschwerde');
    Db::exec('DELETE FROM protokoll');
    Db::exec('DELETE FROM anmeldeversuch');
    Db::exec('DELETE FROM passwort_link');
    Db::exec("DELETE FROM konfiguration WHERE name LIKE 'mail.%' OR name IN ('farbe', 'sicherung.anfrage')");
    Db::exec('DELETE FROM bild');
    Db::exec("DELETE FROM konfiguration WHERE name LIKE 'recht.%'");
    foreach (['stelle' => 'Betriebsrat', 'betreiber' => 'Muster GmbH', 'anschrift' => "Musterstraße 1\n12345 Musterstadt",
              'kontakt' => 'datenschutz@example.com', 'impressum_url' => 'https://www.example.com/impressum'] as $name => $wert) {
        Db::exec('INSERT INTO konfiguration (name, wert) VALUES (?, ?)', ['recht.' . $name, $wert]);
    }

    $mitglieder = [
        // E-Mail => [Vorname, Nachname, Rolle, Passwort gesetzt]
        'anna.becker@example.com' => ['Anna', 'Becker', 'admin', true],
        'markus.wolf@example.com' => ['Markus', 'Wolf', 'einstellungen', true],
        'sabine.keller@example.com' => ['Sabine', 'Keller', 'mitglied', true],
        'yusuf.demir@example.com' => ['Yusuf', 'Demir', 'mitglied', true],
        'lena.hoffmann@example.com' => ['Lena', 'Hoffmann', 'mitglied', false],
    ];
    Db::exec('DELETE FROM mitglied WHERE lower(email) <> ALL(CAST(? AS text[]))', ['{' . implode(',', array_keys($mitglieder)) . '}']);
    $hash = password_hash(PASSWORT, PASSWORD_DEFAULT);
    $id = [];
    foreach ($mitglieder as $email => [$vor, $nach, $rolle, $aktiv]) {
        $id[$vor] = (int) Db::value(
            "INSERT INTO mitglied (vorname, nachname, email, passwort_hash, rolle, aktiv, letzter_login)
             VALUES (?, ?, ?, ?, ?, true, CASE WHEN ? THEN now() - interval '1 day' END)
             ON CONFLICT (lower(email)) DO UPDATE SET vorname = EXCLUDED.vorname, nachname = EXCLUDED.nachname,
                 passwort_hash = EXCLUDED.passwort_hash, rolle = EXCLUDED.rolle, aktiv = true, abmelden_vor = NULL
             RETURNING id",
            [$vor, $nach, $email, $aktiv ? $hash : null, $rolle, $aktiv]
        );
    }

    // [Betreff, Text, vor Tagen, zuständig, gelesen von, Kommentare [von, Text, vor Stunden], abgeschlossen vor Tagen]
    $faelle = [
        ['Schichtplan wird zu kurzfristig geändert',
            "In unserer Abteilung wird der Schichtplan regelmäßig erst am Freitag für die nächste Woche geändert. Wer Kinder hat oder pflegt, kann so kaum planen.\n\nEs wäre gut, wenn der Plan mindestens zwei Wochen vorher feststeht.",
            12, 'Anna', ['Anna', 'Markus', 'Sabine', 'Yusuf'],
            [['Anna', 'Thema in der Sitzung am Dienstag besprochen. Ich spreche mit der Abteilungsleitung über eine feste Vorlaufzeit.', 200],
             ['Markus', 'In der Betriebsvereinbarung Arbeitszeit steht eine Frist von 14 Tagen. Ich habe die Stelle markiert.', 150]], null],
        ['Pausenraum ist für die Spätschicht zu klein',
            "Seit dem Umbau sitzen in der Spätschicht oft 15 Leute in einem Raum für 8. Viele essen deshalb im Stehen oder draußen.",
            9, 'Markus', ['Markus', 'Anna'],
            [['Markus', 'Vor Ort angesehen: Es fehlen Stühle und ein zweiter Tisch. Anfrage an die Haustechnik gestellt.', 90]], null],
        ['Lüftung in Halle 3 fällt immer wieder aus',
            "Die Lüftung in Halle 3 fällt seit Wochen mehrmals am Tag aus. Bei den aktuellen Temperaturen ist das kaum auszuhalten, mehrere Kollegen hatten schon Kopfschmerzen.",
            2, null, ['Sabine'], [], null],
        ['Ton im Teammeeting',
            "In den Montagsrunden werden einzelne Kolleginnen vor allen anderen bloßgestellt, wenn Zahlen nicht stimmen. Viele trauen sich nicht mehr, etwas zu sagen.\n\nIch möchte anonym bleiben.",
            1, null, [], [], null],
        ['Überstunden werden nicht vollständig erfasst',
            "Seit der Umstellung auf das neue Zeiterfassungssystem fehlen bei mir regelmäßig Minuten am Ende der Schicht.",
            0, null, [], [], null],
        ['Parkplätze nach dem Umbau',
            "Durch die Baustelle fallen die Hälfte der Parkplätze weg. Die Frühschicht findet ab 5:45 Uhr kaum noch einen Platz.",
            40, 'Anna', ['Anna', 'Markus', 'Sabine'],
            [['Anna', 'Mit der Werksleitung vereinbart: Der Ausweichparkplatz am Tor 2 ist bis Ende der Bauarbeiten freigegeben.', 700]], 20],
        ['Kein vegetarisches Essen am Freitag',
            "Freitags gibt es in der Kantine nur Fisch und Fleisch. Ein vegetarisches Gericht wäre schön.",
            55, 'Sabine', ['Sabine', 'Anna'],
            [['Sabine', 'Mit dem Kantinenbetreiber gesprochen – ab nächsten Monat gibt es auch freitags ein vegetarisches Gericht.', 1000]], 35],
    ];
    foreach ($faelle as [$betreff, $text, $tage, $zust, $gelesen, $kommentare, $zu]) {
        $b = Beschwerden::anlegen($betreff, $text, date('Y-m-d', strtotime("-$tage days")));
        Db::exec('UPDATE beschwerde SET benachrichtigt = true, zustaendig_id = ?, status = ?, abgeschlossen_am = ? WHERE id = ?', [
            $zust ? $id[$zust] : null, $zu === null ? 'offen' : 'abgeschlossen',
            $zu === null ? null : date('c', strtotime("-$zu days")), $b,
        ]);
        foreach ($gelesen as $i => $wer) {
            Db::exec("INSERT INTO beschwerde_gelesen (beschwerde_id, mitglied_id, zeit) VALUES (?, ?, now() - make_interval(hours => ?))",
                [$b, $id[$wer], max(1, $tage * 24 - 3 - $i * 2)]);
        }
        foreach ($kommentare as [$wer, $k, $stunden]) {
            Beschwerden::kommentieren($b, $id[$wer], $k);
            Db::exec('UPDATE kommentar SET erstellt = now() - make_interval(hours => ?) WHERE id = (SELECT max(id) FROM kommentar)', [$stunden]);
        }
    }
    // Ein paar Einträge im Protokoll (Uhrzeiten wie im Alltag)
    foreach ([['login', 'Anna', 26], ['beschwerde_uebernommen', 'Markus', 90], ['kommentar_gespeichert', 'Markus', 89],
              ['mitglied_angelegt', 'Anna', 30], ['einstellungen_sicherung', 'Anna', 28], ['login', 'Sabine', 5]] as [$aktion, $wer, $stunden]) {
        Db::exec("INSERT INTO protokoll (zeit, mitglied_id, aktion) VALUES (now() - make_interval(hours => ?), ?, ?)", [$stunden, $id[$wer], $aktion]);
    }
});
echo "Beispieldaten angelegt (Passwort " . PASSWORT . ").\n";
