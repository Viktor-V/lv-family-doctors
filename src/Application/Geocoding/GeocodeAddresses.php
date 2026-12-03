<?php

declare(strict_types=1);

namespace App\Application\Geocoding;

use App\Application\TransactionManager;
use App\Domain\Address\Address;
use App\Domain\Address\AddressRepository;
use App\Domain\Address\GeocodePrecision;
use App\Domain\Address\GeocodeStatus;
use DateTimeImmutable;

final readonly class GeocodeAddresses
{
    public function __construct(
        private AddressRepository $addresses,
        private AddressGeocoder $primary,
        private AddressGeocoder $fallback,
        private TransactionManager $transactions,
    ) {
    }

    public function geocode(
        bool $force = false,
        ?int $limit = null,
        bool $dryRun = false,
        bool $refresh = false,
    ): GeocodeReport {
        $addresses = $this->pendingAddresses($force, $limit);

        if ($addresses === []) {
            return new GeocodeReport(0, [], [], $dryRun);
        }

        $this->primary->prepare($addresses, $refresh);
        $this->fallback->prepare($addresses);

        [$statusCounts, $failed] = $this->transactions->transactional(
            fn (): array => $this->process($addresses, $dryRun),
        );

        return new GeocodeReport(\count($addresses), $statusCounts, $failed, $dryRun);
    }

    /**
     * @return list<Address>
     */
    private function pendingAddresses(bool $force, ?int $limit): array
    {
        $addresses = $this->addresses->findAll();
        $pending = [];

        foreach ($addresses as $address) {
            if ($force || !$address->isMappable()) {
                $pending[] = $address;
            }
        }

        if ($limit !== null) {
            $pending = \array_slice($pending, 0, max(0, $limit));
        }

        return $pending;
    }

    /**
     * @param list<Address> $addresses
     *
     * @return array{0: array<string, int>, 1: list<Address>}
     */
    private function process(array $addresses, bool $dryRun): array
    {
        $now = new DateTimeImmutable();
        $statusCounts = [];
        $failed = [];

        foreach ($addresses as $address) {
            $result = $this->resolve($address);

            if ($result instanceof GeocodeResult) {
                $status = $this->status($result->precision);
                $updated = $address->withGeocode(
                    $result->lat,
                    $result->lon,
                    $status,
                    $result->precision,
                    $result->provider,
                    $now,
                );
            } else {
                $status = GeocodeStatus::Failed;
                $updated = $address->withGeocode(null, null, $status, null, null, $now);
                $failed[] = $address;
            }

            $statusCounts[$status->value] = ($statusCounts[$status->value] ?? 0) + 1;

            if (!$dryRun) {
                $this->addresses->save($updated);
            }
        }

        return [$statusCounts, $failed];
    }

    private function resolve(Address $address): ?GeocodeResult
    {
        $primary = $this->primary->geocode($address);

        if ($primary instanceof GeocodeResult && $primary->precision !== GeocodePrecision::Locality) {
            return $primary;
        }

        $fallback = $this->fallback->geocode($address);

        if ($fallback instanceof GeocodeResult && $fallback->precision !== GeocodePrecision::Locality) {
            return $fallback;
        }

        return $primary ?? $fallback;
    }

    private function status(GeocodePrecision $precision): GeocodeStatus
    {
        return match ($precision) {
            GeocodePrecision::House => GeocodeStatus::Exact,
            GeocodePrecision::Street => GeocodeStatus::Street,
            GeocodePrecision::Locality => GeocodeStatus::Locality,
        };
    }
}
