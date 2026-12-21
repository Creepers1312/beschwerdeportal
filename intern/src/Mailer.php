<?php

declare(strict_types=1);

namespace App;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Mailversand über den zentralen Mailserver (SMTP, Einstellungen in der .env).
 * Mails enthalten nie Inhalte von Beschwerden – nur Hinweise und Links.
 */
final class Mailer
{
    public static function aktiv(): bool
    {
        return env('MAIL_HOST') !== null;
    }

    /** @throws \RuntimeException wenn der Versand scheitert */
    public static function senden(string $an, string $betreff, string $ueberschrift, string $text, ?string $knopf = null, ?string $link = null): void
    {
        if (!self::aktiv()) {
            throw new \RuntimeException('Kein Mailserver eingerichtet (MAIL_HOST in der .env).');
        }
        $m = new PHPMailer(true);
        $m->isSMTP();
        $m->Host = (string) env('MAIL_HOST');
        $m->Port = env_int('MAIL_PORT', 25);
        $m->Timeout = 20;
        $m->CharSet = PHPMailer::CHARSET_UTF8;
        $sicherheit = strtolower((string) env('MAIL_SICHERHEIT', 'auto'));
        if ($sicherheit === 'ssl' || $sicherheit === 'tls') {
            $m->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($sicherheit === 'starttls') {
            $m->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($sicherheit === 'keine') {
            $m->SMTPAutoTLS = false;
        }
        if (env('MAIL_USER') !== null) {
            $m->SMTPAuth = true;
            $m->Username = (string) env('MAIL_USER');
            $m->Password = (string) env('MAIL_PASSWORD', '');
        }
        $von = 'beschwerdeportal@' . parse_url(app_url('/'), PHP_URL_HOST);
        $m->setFrom((string) env('MAIL_FROM', filter_var($von, FILTER_VALIDATE_EMAIL) ? $von : 'beschwerdeportal@localhost.localdomain'), app_name());
        $m->addAddress($an);
        $m->Subject = $betreff;
        $m->isHTML(true);
        $m->Body = self::html($ueberschrift, $text, $knopf, $link);
        $m->AltBody = $ueberschrift . "\n\n" . $text . ($link ? "\n\n" . $link : '');
        $m->send();
    }

    private static function html(string $ueberschrift, string $text, ?string $knopf, ?string $link): string
    {
        $absatz = nl2br(e($text));
        $button = $link ? '<p style="margin:28px 0"><a href="' . e($link) . '" style="background:#1f5fa8;color:#fff;padding:12px 22px;border-radius:6px;text-decoration:none;display:inline-block">' . e($knopf ?? 'Öffnen') . '</a></p>'
            . '<p style="font-size:12px;color:#667">Falls der Knopf nicht funktioniert: ' . e($link) . '</p>' : '';
        return '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"></head>'
            . '<body style="margin:0;background:#f2f4f7;font-family:Arial,Helvetica,sans-serif;color:#1d2433">'
            . '<div style="max-width:560px;margin:24px auto;background:#fff;border-radius:8px;padding:28px">'
            . '<p style="font-size:13px;color:#667;margin:0 0 8px">' . e(app_name()) . '</p>'
            . '<h2 style="margin:0 0 16px;font-size:20px">' . e($ueberschrift) . '</h2>'
            . '<p style="line-height:1.5">' . $absatz . '</p>' . $button
            . '</div></body></html>';
    }
}
