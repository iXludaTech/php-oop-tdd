<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Contracts\DatabaseConnectionInterface;
use App\Database\MySQLiConnection;
use App\Database\PDOConnection;
use App\Exception\MissingArgumentException;
use App\Helpers\Config;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\TestCase;
use PDO;
use mysqli;

class DatabaseConnectionTest extends TestCase
{
    public function testItThrowMissingArgumentExceptionWithWrongCredentialKeys(): void
    {
        self::expectException(MissingArgumentException::class);

        new PDOConnection([]);
    }

    public function testItCanConnectToDatabaseWithPdoApi(): DatabaseConnectionInterface
    {
        $credentials = $this->getCredentials('pdo');
        $pdoHandler = (new PDOConnection($credentials))->connect();

        self::assertInstanceOf(DatabaseConnectionInterface::class, $pdoHandler);

        return $pdoHandler;
    }

    #[Depends('testItCanConnectToDatabaseWithPdoApi')]
    public function testItIsAValidPdoConnection(DatabaseConnectionInterface $handler): void
    {
        self::assertInstanceOf(PDO::class, $handler->getConnection());
    }

    public function testItCanConnectToDatabaseWithMysqliApi(): DatabaseConnectionInterface
    {
        $credentials = $this->getCredentials('mysqli');
        $handler = (new MySQLiConnection($credentials))->connect();

        self::assertInstanceOf(DatabaseConnectionInterface::class, $handler);

        return $handler;
    }

    #[Depends('testItCanConnectToDatabaseWithMysqliApi')]
    public function testItIsAValidMysqliConnection(DatabaseConnectionInterface $handler): void
    {
        self::assertInstanceOf(mysqli::class, $handler->getConnection());
    }

    private function getCredentials(string $type): array
    {
        return array_merge(
            Config::get('database', $type),
            ['db_name' => 'bug_app_testing']
        );
    }
}
