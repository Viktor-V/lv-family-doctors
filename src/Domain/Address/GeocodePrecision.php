<?php

declare(strict_types=1);

namespace App\Domain\Address;

enum GeocodePrecision: string
{
    case House = 'house';
    case Street = 'street';
    case Locality = 'locality';
}
