<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use Database;
use Locker;
use LockerAssignment;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

final class LockerConcurrencyTest extends TestCase
{
    private const CONNECT_TIMEOUT_SECONDS = 2;
    private const LOCK_WAIT_LIMIT = '500ms';
    private const LOCK_NOT_AVAILABLE = '55P03';

    private PDO $holder;

    private PDO $contender;

    private int $lockerId;

    private int $memberId;

    protected function setUp(): void
    {
        $this->holder = $this->connect();
        $this->contender = $this->connect();
        $this->contender
            ->prepare("SELECT set_config('lock_timeout', :limit, false)")
            ->execute(['limit' => self::LOCK_WAIT_LIMIT]);

        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $locker = $this->holder->prepare(
            "INSERT INTO lockers (code, location, size, monthly_fee)
             VALUES (:code, 'Sala de concurrencia', 'small', 1)
             RETURNING id"
        );
        $locker->execute(['code' => 'CC-' . $suffix]);
        $this->lockerId = (int) $locker->fetchColumn();

        $member = $this->holder->prepare(
            "INSERT INTO members (name, email, registration_date, status)
             VALUES ('Miembro de concurrencia', :email, CURRENT_DATE, 'active')
             RETURNING id"
        );
        $member->execute(['email' => 'concurrencia-' . strtolower($suffix) . '@prueba.test']);
        $this->memberId = (int) $member->fetchColumn();
    }

    protected function tearDown(): void
    {
        if (!isset($this->holder)) {
            return;
        }
        if ($this->holder->inTransaction()) {
            $this->holder->rollBack();
        }
        if (isset($this->lockerId)) {
            $this->holder->prepare('DELETE FROM locker_assignments WHERE locker_id = :id')->execute(['id' => $this->lockerId]);
            $this->holder->prepare('DELETE FROM lockers WHERE id = :id')->execute(['id' => $this->lockerId]);
        }
        if (isset($this->memberId)) {
            $this->holder->prepare('DELETE FROM members WHERE id = :id')->execute(['id' => $this->memberId]);
        }
    }

    public function testMaintenanceWaitsForAnAssignmentInProgress(): void
    {
        $this->holder->beginTransaction();
        (new LockerAssignment($this->holder))->create($this->assignment());

        $this->assertWaitsForTheLocker(fn () => (new Locker($this->contender))->startMaintenance($this->lockerId));
    }

    public function testAssignmentWaitsForMaintenanceInProgress(): void
    {
        $this->holder->beginTransaction();
        (new Locker($this->holder))->startMaintenance($this->lockerId);

        $this->assertWaitsForTheLocker(fn () => (new LockerAssignment($this->contender))->create($this->assignment()));
    }

    private function assertWaitsForTheLocker(callable $operation): void
    {
        try {
            $operation();
            $this->fail('La operación no esperó a la otra que tiene el casillero');
        } catch (PDOException $exception) {
            $this->assertSame(self::LOCK_NOT_AVAILABLE, (string) $exception->getCode());
            $this->assertFalse($this->contender->inTransaction());
        }
    }

    private function assignment(): array
    {
        return [
            'locker_id' => (string) $this->lockerId,
            'member_id' => (string) $this->memberId,
            'assigned_on' => '2026-12-01',
            'expires_on' => '',
            'notes' => '',
        ];
    }

    private function connect(): PDO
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
            return new PDO($dsn, $settings['user'], $settings['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            $this->markTestSkipped('Sin base de datos para las pruebas de concurrencia.');
        }
    }
}
