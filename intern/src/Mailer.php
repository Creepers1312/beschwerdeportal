<?php

declare(strict_types=1);

namespace App;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Mailversand über den zentralen Mailserver (SMTP). Einstellungen aus der Oberfläche, sonst aus der .env.
 * Mails enthalten nie Inhalte von Beschwerden – nur Hinweise und Links.
 */
final class Mailer
{
    public static function aktiv(): bool
    {
        return Konfiguration::mail()['host'] !== '';
    }

    /**
     * @param string $marke kurzes Kennzeichen oben in der Karte (z. B. „Neue Beschwerde“), leer = keins
     * @throws \RuntimeException wenn der Versand scheitert
     */
    public static function senden(string $an, string $betreff, string $ueberschrift, string $text, ?string $knopf = null, ?string $link = null, string $marke = ''): void
    {
        $c = Konfiguration::mail();
        if ($c['host'] === '') {
            throw new \RuntimeException('Kein Mailserver eingerichtet (Einstellungen › E-Mail oder MAIL_HOST in der .env).');
        }
        $m = new PHPMailer(true);
        $m->isSMTP();
        $m->Host = $c['host'];
        $m->Port = $c['port'] ?: 25;
        $m->Timeout = 20;
        $m->CharSet = PHPMailer::CHARSET_UTF8;
        if ($c['sicherheit'] === 'ssl' || $c['sicherheit'] === 'tls') {
            $m->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($c['sicherheit'] === 'starttls') {
            $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($c['sicherheit'] === 'keine') {
            $m->SMTPAutoTLS = false;
        }
        if ($c['user'] !== '') {
            $m->SMTPAuth = true;
            $m->Username = $c['user'];
            $m->Password = $c['passwort'];
        }
        $von = 'beschwerdeportal@' . parse_url(app_url('/'), PHP_URL_HOST);
        $m->setFrom($c['from'] !== '' ? $c['from'] : (filter_var($von, FILTER_VALIDATE_EMAIL) ? $von : 'beschwerdeportal@localhost.localdomain'), app_name());
        $m->addAddress($an);
        $m->Subject = $betreff;
        $m->isHTML(true);
        // Logo als eingebettetes Bild (cid:) – die Mail lädt nichts von außen nach
        $logo = self::logo();
        if ($logo) {
            $m->addStringEmbeddedImage($logo['daten'], 'logo', 'logo.png', PHPMailer::ENCODING_BASE64, 'image/png');
        }
        $m->Body = self::html($betreff, $ueberschrift, $text, $knopf, $link, $marke, $logo);
        $m->AltBody = ($marke !== '' ? $marke . "\n\n" : '') . $ueberschrift . "\n\n" . $text
            . ($link ? "\n\n" . ($knopf ?? 'Öffnen') . ': ' . $link : '') . "\n\n-- \n" . self::fuss();
        $m->send();
    }

    /** @return array{daten: string, breite: int, hoehe: int}|null Logo aus den Einstellungen oder inhalte/logo.png, auf 36 px Höhe */
    private static function logo(): ?array
    {
        $daten = null;
        try {
            $daten = Logo::info() ? Logo::daten() : null;
        } catch (\Throwable) {
        }
        if (!$daten && ($datei = inhalt_datei('logo.png'))) {
            $daten = (string) file_get_contents($datei);
        }
        $g = $daten ? @getimagesizefromstring($daten) : false;
        if (!$g || $g[1] < 1) {
            return null;
        }
        $h = min(36, $g[1]);
        return ['daten' => $daten, 'breite' => max(1, min(220, (int) round($g[0] * $h / $g[1]))), 'hoehe' => $h];
    }

    private static function fuss(): string
    {
        return 'Automatische Nachricht vom ' . app_name() . '. Aus Datenschutzgründen enthält sie keine Inhalte von Beschwerden.';
    }

    private static function html(string $betreff, string $ueberschrift, string $text, ?string $knopf, ?string $link, string $marke, ?array $logo): string
    {
        $farbe = Konfiguration::farbe() ?? '#0e7490';
        $schrift = "Calibri,Carlito,'Segoe UI',-apple-system,Roboto,Helvetica,Arial,sans-serif";

        $kopf = '<tr><td style="padding:0 4px 16px"><table role="presentation" cellpadding="0" cellspacing="0"><tr>'
            . ($logo ? '<td valign="middle" style="padding-right:12px"><img src="cid:logo" width="' . $logo['breite'] . '" height="' . $logo['hoehe'] . '" alt="" style="display:block;border:0;width:' . $logo['breite'] . 'px;height:' . $logo['hoehe'] . 'px"></td>' : '')
            . '<td valign="middle" style="font-size:16px;line-height:22px;font-weight:700;color:#374151' . ($logo ? ';border-left:1px solid #d1d5db;padding-left:12px' : '') . '">' . e(app_name()) . '</td>'
            . '</tr></table></td></tr>';

        // helle Fläche aus der Akzentfarbe (90 % Weiß) – als #rrggbb, das versteht auch Outlook
        $hell = vsprintf('#%02x%02x%02x', array_map(fn ($x) => (int) round(hexdec($x) * .12 + 255 * .88), str_split(substr($farbe, 1), 2)));
        $kennzeichen = $marke !== '' ? '<span style="display:inline-block;padding:4px 12px;border-radius:999px;background:' . $hell . ';color:' . $farbe
            . ';font-size:12px;font-weight:700;line-height:16px;letter-spacing:.02em">&#9679;&nbsp; ' . e($marke) . '</span>' : '';

        $absaetze = '';
        foreach (preg_split('/\n\s*\n/', str_replace("\r", '', trim($text))) ?: [] as $a) {
            $absaetze .= '<p style="margin:0 0 14px;font-size:16px;line-height:24px;color:#374151">' . nl2br(e(trim($a)), false) . '</p>';
        }

        $schalter = $link ? '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:22px 0 6px"><tr><td style="border-radius:8px;background:' . $farbe . '">'
            . '<a href="' . e($link) . '" style="display:inline-block;padding:12px 22px;font-size:15px;line-height:20px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:8px">'
            . e($knopf ?? 'Öffnen') . '&nbsp;&rarr;</a></td></tr></table>'
            . '<p style="margin:14px 0 0;font-size:12px;line-height:18px;color:#6b7280">Falls der Knopf nicht funktioniert, diese Adresse im Browser öffnen:<br>'
            . '<a href="' . e($link) . '" style="color:' . $farbe . ';word-break:break-all">' . e($link) . '</a></p>' : '';

        return '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light only">'
            . '<title>' . e($betreff) . '</title>'
            . '<style>@media (max-width:480px){.innen{padding:24px 22px!important}h1{font-size:21px!important;line-height:28px!important}}</style></head>'
            . '<body style="margin:0;padding:0;background:#f4f4f4;-webkit-text-size-adjust:100%">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4"><tr><td align="center" style="padding:32px 14px 28px">'
            . '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="width:100%;max-width:560px;font-family:' . $schrift . '">'
            . $kopf
            . '<tr><td style="background:#ffffff;border:1px solid #dddddd;border-top:4px solid ' . $farbe . ';border-radius:10px">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td class="innen" style="padding:30px 34px">'
            . $kennzeichen
            . '<h1 style="margin:' . ($kennzeichen ? '16px' : '0') . ' 0 14px;font-size:23px;line-height:30px;font-weight:700;color:#111827">' . e($ueberschrift) . '</h1>'
            . $absaetze . $schalter
            . '</td></tr></table></td></tr>'
            . '<tr><td align="center" style="padding:18px 24px 0;font-size:12px;line-height:18px;color:#9ca3af">' . e(self::fuss()) . '</td></tr>'
            . '</table></td></tr></table></body></html>';
    }
}
