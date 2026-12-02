<?php

declare(strict_types=1);

namespace App\Domain\Import;

enum ImportVersionStatus: string
{
    case Candidate = 'candidate';
    case Active = 'active';
    case Superseded = 'superseded';
    case Rejected = 'rejected';

    public function isUsable(): bool
    {
        return $this === self::Active || $this === self::Superseded;
    }
}
