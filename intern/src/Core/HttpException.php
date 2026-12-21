<?php

declare(strict_types=1);

namespace App\Core;

final class HttpException extends \RuntimeException
{
    public static function keinZugriff(): self
    {
        return new self('Für diese Seite fehlt die Berechtigung.', 403);
    }

    public static function nichtGefunden(string $was = 'Eintrag'): self
    {
        return new self($was . ' nicht gefunden.', 404);
    }
}
