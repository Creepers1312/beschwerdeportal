<?php

declare(strict_types=1);

namespace App\Core;

/** Binärwert für eine bytea-Spalte (wird als LOB gebunden, nicht als Text). */
final class Bytes
{
    public function __construct(public readonly string $daten)
    {
    }

    public function __toString(): string
    {
        return $this->daten;
    }
}
