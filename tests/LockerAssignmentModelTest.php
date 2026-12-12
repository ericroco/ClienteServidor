<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use LockerAssignment;

final class LockerAssignmentModelTest extends DatabaseTestCase
{
    private const TODAY = '2026-12-12';

    private LockerAssignment $assignments;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assignments = new LockerAssignment($this->connection);
    }

    private function newAssignment(int $lockerId, int $memberId, string $expiresOn = ''): array
    {
        return [
            'locker_id' => (string) $lockerId,
            'member_id' => (string) $memberId,
            'assigned_on' => '2026-12-01',
            'expires_on' => $expiresOn,
            'notes' => '',
        ];
    }

    private function lockerState(int $lockerId): string
    {
        $statement = $this->connection->prepare('SELECT state FROM locker_overview WHERE id = :id');
        $statement->execute(['id' => $lockerId]);

        return (string) $statement->fetchColumn();
    }

    private function codesOf(array $rows, string $field): array
    {
        return array_column($rows, $field);
    }

    public function testFormOffersOnlyAvailableLockers(): void
    {
        $available = $this->insertLocker('T-40');
        $occupied = $this->insertLocker('T-41');
        $this->insertActiveAssignment($occupied, $this->insertMember('t41@pruebas.test'));
        $this->insertLocker('T-42', true);

        $codes = $this->codesOf($this->assignments->getAvailableLockers(), 'code');

        $this->assertContains('T-40', $codes);
        $this->assertNotContains('T-41', $codes);
        $this->assertNotContains('T-42', $codes);
        $this->assertGreaterThan(0, $available);
    }

    public function testFormOffersOnlyActiveMembersWithoutLocker(): void
    {
        $this->insertMember('libre@pruebas.test');
        $this->insertMember('inactivo@pruebas.test', 'inactive');
        $withLocker = $this->insertMember('ocupado@pruebas.test');
        $this->insertActiveAssignment($this->insertLocker('T-43'), $withLocker);

        $emails = $this->codesOf($this->assignments->getEligibleMembers(), 'email');

        $this->assertContains('libre@pruebas.test', $emails);
        $this->assertNotContains('inactivo@pruebas.test', $emails);
        $this->assertNotContains('ocupado@pruebas.test', $emails);
    }

    public function testCreatingAnAssignmentOccupiesTheLocker(): void
    {
        $lockerId = $this->insertLocker('T-44');
        $memberId = $this->insertMember('nuevo@pruebas.test');

        $assignmentId = $this->assignments->create($this->newAssignment($lockerId, $memberId, '2027-01-01'));

        $this->assertNotNull($assignmentId);
        $this->assertSame('occupied', $this->lockerState($lockerId));
        $this->assertTrue($this->assignments->memberHasActiveLocker($memberId));
        $active = $this->assignments->find($assignmentId);
        $this->assertSame('2027-01-01', $active['expires_on']);
        $this->assertNull($active['released_on']);
    }

    public function testDatabaseRefusesSecondActiveAssignmentForTheSameLocker(): void
    {
        $lockerId = $this->insertLocker('T-45');
        $this->insertActiveAssignment($lockerId, $this->insertMember('primero@pruebas.test'));

        $second = $this->assignments->create($this->newAssignment($lockerId, $this->insertMember('segundo@pruebas.test')));

        $this->assertNull($second);
    }

    public function testDatabaseRefusesSecondActiveLockerForTheSameMember(): void
    {
        $memberId = $this->insertMember('doble@pruebas.test');
        $this->insertActiveAssignment($this->insertLocker('T-46'), $memberId);

        $second = $this->assignments->create($this->newAssignment($this->insertLocker('T-47'), $memberId));

        $this->assertNull($second);
    }

    public function testLockerInMaintenanceIsNotAssigned(): void
    {
        $lockerId = $this->insertLocker('T-48', true);

        $created = $this->assignments->create($this->newAssignment($lockerId, $this->insertMember('mant@pruebas.test')));

        $this->assertNull($created);
        $this->assertSame('maintenance', $this->lockerState($lockerId));
    }

    public function testReleasingClosesTheAssignmentAndFreesTheLocker(): void
    {
        $lockerId = $this->insertLocker('T-49');
        $assignmentId = $this->insertActiveAssignment($lockerId, $this->insertMember('libera@pruebas.test'));

        $this->assertTrue($this->assignments->release($assignmentId, self::TODAY));

        $this->assertSame(self::TODAY, $this->assignments->find($assignmentId)['released_on']);
        $this->assertSame('available', $this->lockerState($lockerId));
        $this->assertFalse($this->assignments->release($assignmentId, self::TODAY));
    }

    public function testActiveListShowsLockerAndMemberData(): void
    {
        $lockerId = $this->insertLocker('T-50');
        $this->insertActiveAssignment($lockerId, $this->insertMember('lista@pruebas.test'));

        $rows = array_values(array_filter(
            $this->assignments->getActive(),
            static fn (array $row): bool => $row['locker_code'] === 'T-50'
        ));

        $this->assertCount(1, $rows);
        $this->assertSame('Sala de pruebas', $rows[0]['locker_location']);
        $this->assertSame('Miembro de prueba', $rows[0]['member_name']);
        $this->assertSame('lista@pruebas.test', $rows[0]['member_email']);
    }

    public function testHistoryListsEveryAssignmentNewestFirst(): void
    {
        $lockerId = $this->insertLocker('T-51');
        $older = $this->insertReleasedAssignment($lockerId, $this->insertMember('antiguo@pruebas.test'));
        $this->connection->prepare('UPDATE locker_assignments SET assigned_on = assigned_on - 30, released_on = released_on - 30 WHERE id = :id')
            ->execute(['id' => $older]);
        $newer = $this->insertActiveAssignment($lockerId, $this->insertMember('reciente@pruebas.test'));

        $history = $this->assignments->getHistoryForLocker($lockerId);

        $this->assertSame([$newer, $older], array_map('intval', array_column($history, 'id')));
        $this->assertSame('antiguo@pruebas.test', $history[1]['member_email']);
    }

    public function testFindReturnsNullForUnknownAssignment(): void
    {
        $this->assertNull($this->assignments->find(999999));
    }

    public function testCreateReturnsNullWhenTheMemberNoLongerExists(): void
    {
        $lockerId = $this->insertLocker('T-FK');

        $this->assertNull($this->assignments->create($this->newAssignment($lockerId, 2000000000)));
    }
}
