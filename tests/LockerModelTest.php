<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use Locker;

final class LockerModelTest extends DatabaseTestCase
{
    private Locker $lockers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lockers = new Locker($this->connection);
    }

    private function newLockerData(string $code): array
    {
        return [
            'code' => $code,
            'location' => 'Vestidor mixto',
            'size' => 'large',
            'monthly_fee' => '4.50',
            'notes' => '',
        ];
    }

    private function codesByState(): array
    {
        $states = [];
        foreach ($this->lockers->getAllWithState() as $locker) {
            $states[$locker['code']] = $locker['state'];
        }

        return $states;
    }

    public function testListShowsEachLockerWithItsDerivedStateOrderedByCode(): void
    {
        $memberId = $this->insertMember('ocupante@pruebas.test');
        $occupiedId = $this->insertLocker('T-02');
        $this->insertActiveAssignment($occupiedId, $memberId);
        $this->insertLocker('T-03', true);
        $this->insertLocker('T-01');

        $states = $this->codesByState();
        $testCodes = array_values(array_filter(array_keys($states), static fn (string $code): bool => str_starts_with($code, 'T-')));

        $this->assertSame(['T-01', 'T-02', 'T-03'], $testCodes);
        $this->assertSame('available', $states['T-01']);
        $this->assertSame('occupied', $states['T-02']);
        $this->assertSame('maintenance', $states['T-03']);
    }

    public function testCreatedLockerIsAvailableWithItsData(): void
    {
        $id = $this->lockers->create($this->newLockerData('T-10'));

        $locker = $this->lockers->findWithState($id);

        $this->assertSame('T-10', $locker['code']);
        $this->assertSame('large', $locker['size']);
        $this->assertSame('4.50', $locker['monthly_fee']);
        $this->assertNull($locker['notes']);
        $this->assertSame('available', $locker['state']);
    }

    public function testFindReturnsNullForUnknownLocker(): void
    {
        $this->assertNull($this->lockers->findWithState(999999));
    }

    public function testCodeExistsIgnoresTheLockerBeingEdited(): void
    {
        $id = $this->lockers->create($this->newLockerData('T-11'));

        $this->assertTrue($this->lockers->codeExists('T-11'));
        $this->assertFalse($this->lockers->codeExists('T-11', $id));
        $this->assertFalse($this->lockers->codeExists('T-99'));
    }

    public function testUpdateChangesTheEditableFields(): void
    {
        $id = $this->lockers->create($this->newLockerData('T-12'));

        $this->lockers->update($id, [
            'code' => 'T-13',
            'location' => 'Piscina',
            'size' => 'small',
            'monthly_fee' => '2',
            'notes' => 'Junto a la ducha',
        ]);
        $locker = $this->lockers->findWithState($id);

        $this->assertSame('T-13', $locker['code']);
        $this->assertSame('Piscina', $locker['location']);
        $this->assertSame('small', $locker['size']);
        $this->assertSame('2.00', $locker['monthly_fee']);
        $this->assertSame('Junto a la ducha', $locker['notes']);
    }

    public function testAvailableLockerEntersAndLeavesMaintenance(): void
    {
        $id = $this->insertLocker('T-20');

        $this->assertTrue($this->lockers->startMaintenance($id));
        $this->assertSame('maintenance', $this->lockers->findWithState($id)['state']);

        $this->assertTrue($this->lockers->endMaintenance($id));
        $this->assertSame('available', $this->lockers->findWithState($id)['state']);
    }

    public function testOccupiedLockerIsNotPutInMaintenance(): void
    {
        $id = $this->insertLocker('T-21');
        $this->insertActiveAssignment($id, $this->insertMember('ocupado@pruebas.test'));

        $this->assertFalse($this->lockers->startMaintenance($id));
        $this->assertSame('occupied', $this->lockers->findWithState($id)['state']);
    }

    public function testUnusedLockerIsDeleted(): void
    {
        $id = $this->insertLocker('T-30');

        $this->assertSame(0, $this->lockers->countAssignments($id));
        $this->assertTrue($this->lockers->deleteIfUnused($id));
        $this->assertNull($this->lockers->findWithState($id));
    }

    public function testLockerWithReleasedAssignmentKeepsItsHistory(): void
    {
        $id = $this->insertLocker('T-31');
        $this->insertReleasedAssignment($id, $this->insertMember('historial@pruebas.test'));

        $this->assertSame(1, $this->lockers->countAssignments($id));
        $this->assertFalse($this->lockers->deleteIfUnused($id));
        $this->assertNotNull($this->lockers->findWithState($id));
    }
}
