<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Migrations\Version20261202000000;
use App\Migrations\Version20261203000000;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Psr\Log\NullLogger;

final class SqliteDatabase
{
    private function __construct()
    {
    }

    public static function create(): Connection
    {
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);

        $migrations = [
            new Version20261202000000($connection, new NullLogger()),
            new Version20261203000000($connection, new NullLogger()),
        ];

        foreach ($migrations as $migration) {
            $migration->up(new Schema());

            foreach ($migration->getSql() as $query) {
                /** @var array<int<0, max>|string, mixed> $parameters */
                $parameters = $query->getParameters();
                /** @var array<int<0, max>|string, \Doctrine\DBAL\ArrayParameterType|\Doctrine\DBAL\ParameterType|\Doctrine\DBAL\Types\Type|string> $types */
                $types = $query->getTypes();

                $connection->executeStatement(
                    $query->getStatement(),
                    $parameters,
                    $types,
                );
            }
        }

        return $connection;
    }
}
