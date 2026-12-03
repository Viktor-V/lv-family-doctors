<?php

declare(strict_types=1);

namespace App\Infrastructure\Geocoding\Photon;

use RuntimeException;

final class RetryableGeocoderException extends RuntimeException
{
}
