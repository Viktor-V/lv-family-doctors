<?php

declare(strict_types=1);

namespace App\Domain\Address;

enum GeocodeStatus: string
{
    case Pending = 'pending';
    case Exact = 'exact';
    case Street = 'street';
    case Locality = 'locality';
    case Failed = 'failed';

    public function isMappable(): bool
    {
        return \in_array($this, [self::Exact, self::Street, self::Locality], true);
    }
}
