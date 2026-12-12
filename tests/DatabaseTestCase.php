<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use Database;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

abstract class DatabaseTestCase extends TestCase
{
    private const CONNECT_TIMEOUT_SECONDS = 2;

    protected PDO $connection;

    protected function setUp(): void
    {
        $settings = Database::connectionSettings();
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;connect_timeout=%d',
            $settings['host'],
            $settings['port'],
            $settings['name'],
            self::CONNECT_TIMEOUT_SECONDS
        );

        try {
            $this->connection = new PDO($dsn, $settings['user'], $settings['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            $this->markTestSkipped('Sin base de datos para las pruebas de integración.');
        }

        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->inTransaction()) {
            $this->connection->rollBack();
        }
    }

    protected function insertLocker(string $code, bool $underMaintenance = false): int
    {
        $statement = $this->connection->prepare(
            "INSERT INTO lockers (code, location, size, monthly_fee, under_maintenance)
             VALUES (:code, 'Sala de pruebas', 'medium', 5, :under_maintenance)
             RETURNING id"
        );
        $statement->execute([
            'code' => $code,
            'under_maintenance' => $underMaintenance ? 'true' : 'false',
        ]);

        return (int) $statement->fetchColumn();
    }

    protected function insertMember(string $email, string $status = 'active'): int
    {
        $statement = $this->connection->prepare(
            "INSERT INTO members (name, email, registration_date, status)
             VALUES ('Miembro de prueba', :email, CURRENT_DATE, :status)
             RETURNING id"
        );
        $statement->execute(['email' => $email, 'status' => $status]);

        return (int) $statement->fetchColumn();
    }

    protected function insertActiveAssignment(int $lockerId, int $memberId): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO locker_assignments (locker_id, member_id, assigned_on)
             VALUES (:locker_id, :member_id, CURRENT_DATE - 10)
             RETURNING id'
        );
        $statement->execute(['locker_id' => $lockerId, 'member_id' => $memberId]);

        return (int) $statement->fetchColumn();
    }

    protected function insertReleasedAssignment(int $lockerId, int $memberId): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO locker_assignments (locker_id, member_id, assigned_on, released_on)
             VALUES (:locker_id, :member_id, CURRENT_DATE - 10, CURRENT_DATE - 1)
             RETURNING id'
        );
        $statement->execute(['locker_id' => $lockerId, 'member_id' => $memberId]);

        return (int) $statement->fetchColumn();
    }
}
