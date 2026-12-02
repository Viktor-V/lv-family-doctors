<?php

declare(strict_types=1);

namespace App\Domain;

enum Region: string
{
    case Riga = 'riga';
    case Kurzeme = 'kurzeme';
    case Zemgale = 'zemgale';
    case Vidzeme = 'vidzeme';
    case Latgale = 'latgale';

    public function labelKey(): string
    {
        return 'region.'.$this->value;
    }
}
