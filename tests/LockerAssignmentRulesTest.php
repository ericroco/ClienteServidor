<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use DateTimeImmutable;
use LockerAssignmentRules;
use PHPUnit\Framework\TestCase;

final class LockerAssignmentRulesTest extends TestCase
{
    private const TODAY = '2026-12-12';

    private function today(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::TODAY);
    }

    private function assignment(array $overrides = []): array
    {
        return array_merge([
            'locker_id' => '1',
            'member_id' => '2',
            'assigned_on' => self::TODAY,
            'expires_on' => '',
            'notes' => '',
        ], $overrides);
    }

    private function locker(string $state = 'available'): array
    {
        return ['id' => 1, 'code' => 'A-01', 'state' => $state];
    }

    private function member(string $status = 'active'): array
    {
        return ['id' => 2, 'name' => 'María García', 'status' => $status];
    }

    private function errorsFor(
        array $assignment,
        ?array $locker = null,
        ?array $member = null,
        bool $memberHasActiveLocker = false
    ): array {
        return LockerAssignmentRules::validate(
            $assignment,
            $locker ?? $this->locker(),
            $member ?? $this->member(),
            $memberHasActiveLocker,
            $this->today()
        );
    }

    public function testNormalizeTrimsValuesAndIgnoresNonTextInput(): void
    {
        $assignment = LockerAssignmentRules::normalize([
            'locker_id' => ' 3 ',
            'member_id' => ['2'],
            'assigned_on' => ' 2026-12-01 ',
            'notes' => '  llave extra ',
        ]);

        $this->assertSame('3', $assignment['locker_id']);
        $this->assertSame('', $assignment['member_id']);
        $this->assertSame('2026-12-01', $assignment['assigned_on']);
        $this->assertSame('', $assignment['expires_on']);
        $this->assertSame('llave extra', $assignment['notes']);
    }

    public function testValidAssignmentHasNoErrors(): void
    {
        $this->assertSame([], $this->errorsFor($this->assignment(['expires_on' => '2027-03-01'])));
    }

    public function testPastAssignmentDateAndSameDayExpiryAreValid(): void
    {
        $assignment = $this->assignment(['assigned_on' => '2026-11-01', 'expires_on' => '2026-11-01']);

        $this->assertSame([], $this->errorsFor($assignment));
    }

    public function testLockerIsRequired(): void
    {
        $errors = LockerAssignmentRules::validate(
            $this->assignment(['locker_id' => '']),
            null,
            $this->member(),
            false,
            $this->today()
        );

        $this->assertSame('Elija un casillero', $errors['locker_id']);
    }

    public function testUnknownLockerIsRejected(): void
    {
        $errors = LockerAssignmentRules::validate(
            $this->assignment(['locker_id' => '999']),
            null,
            $this->member(),
            false,
            $this->today()
        );

        $this->assertSame('El casillero no existe', $errors['locker_id']);
    }

    public function testOccupiedLockerIsRejected(): void
    {
        $errors = $this->errorsFor($this->assignment(), $this->locker('occupied'));

        $this->assertSame('El casillero A-01 ya está ocupado', $errors['locker_id']);
    }

    public function testLockerInMaintenanceIsRejected(): void
    {
        $errors = $this->errorsFor($this->assignment(), $this->locker('maintenance'));

        $this->assertSame('El casillero A-01 está en mantenimiento', $errors['locker_id']);
    }

    public function testMemberIsRequired(): void
    {
        $errors = LockerAssignmentRules::validate(
            $this->assignment(['member_id' => '']),
            $this->locker(),
            null,
            false,
            $this->today()
        );

        $this->assertSame('Elija un miembro', $errors['member_id']);
    }

    public function testUnknownMemberIsRejected(): void
    {
        $errors = LockerAssignmentRules::validate(
            $this->assignment(['member_id' => '999']),
            $this->locker(),
            null,
            false,
            $this->today()
        );

        $this->assertSame('El miembro no existe', $errors['member_id']);
    }

    /**
     * @dataProvider inactiveStatuses
     */
    public function testMemberThatIsNotActiveIsRejected(string $status): void
    {
        $errors = $this->errorsFor($this->assignment(), null, $this->member($status));

        $this->assertSame('Solo se asignan casilleros a miembros activos', $errors['member_id']);
    }

    public function inactiveStatuses(): array
    {
        return [
            'inactivo' => ['inactive'],
            'suspendido' => ['suspended'],
        ];
    }

    public function testMemberWithActiveLockerIsRejected(): void
    {
        $errors = $this->errorsFor($this->assignment(), null, null, true);

        $this->assertSame('Este miembro ya tiene un casillero asignado', $errors['member_id']);
    }

    public function testAssignmentDateIsRequired(): void
    {
        $errors = $this->errorsFor($this->assignment(['assigned_on' => '']));

        $this->assertSame('La fecha de asignación es obligatoria', $errors['assigned_on']);
    }

    /**
     * @dataProvider invalidDates
     */
    public function testInvalidDatesAreRejected(string $date): void
    {
        $errors = $this->errorsFor($this->assignment(['assigned_on' => $date, 'expires_on' => $date]));

        $this->assertSame('Escriba una fecha válida', $errors['assigned_on']);
        $this->assertSame('Escriba una fecha válida', $errors['expires_on']);
    }

    public function invalidDates(): array
    {
        return [
            'día que no existe' => ['2026-02-30'],
            'formato local' => ['12/12/2026'],
            'texto' => ['mañana'],
            'con hora' => ['2026-12-12 10:00'],
            'año cero' => ['0000-01-01'],
        ];
    }

    public function testFutureAssignmentDateIsRejected(): void
    {
        $errors = $this->errorsFor($this->assignment(['assigned_on' => '2026-12-13']));

        $this->assertSame('La fecha de asignación no puede ser futura', $errors['assigned_on']);
    }

    public function testExpiryBeforeAssignmentIsRejected(): void
    {
        $errors = $this->errorsFor($this->assignment(['assigned_on' => '2026-12-10', 'expires_on' => '2026-12-09']));

        $this->assertSame('El vencimiento no puede ser anterior a la asignación', $errors['expires_on']);
    }

    public function testNotesLongerThanLimitAreRejected(): void
    {
        $notes = str_repeat('a', LockerAssignmentRules::NOTES_MAX_LENGTH + 1);
        $errors = $this->errorsFor($this->assignment(['notes' => $notes]));

        $this->assertSame('Las notas admiten hasta 500 caracteres', $errors['notes']);
    }

    public function testMissingAssignmentCannotBeReleased(): void
    {
        $this->assertSame('not_found', LockerAssignmentRules::releaseBlocker(null));
    }

    public function testReleasedAssignmentCannotBeReleasedAgain(): void
    {
        $this->assertSame(
            'assignment_already_released',
            LockerAssignmentRules::releaseBlocker(['released_on' => '2026-12-10'])
        );
    }

    public function testActiveAssignmentCanBeReleased(): void
    {
        $this->assertNull(LockerAssignmentRules::releaseBlocker(['released_on' => null]));
    }

    public function testAssignmentIsExpiredOnlyAfterItsExpiryDate(): void
    {
        $today = $this->today();

        $this->assertTrue(LockerAssignmentRules::isExpired(['expires_on' => '2026-12-11'], $today));
        $this->assertFalse(LockerAssignmentRules::isExpired(['expires_on' => '2026-12-12'], $today));
        $this->assertFalse(LockerAssignmentRules::isExpired(['expires_on' => null], $today));
    }

    public function testNotesMustBeStorableText(): void
    {
        $errors = $this->errorsFor($this->assignment(['notes' => "Llave \xff"]));

        $this->assertSame('Escriba el texto sin caracteres inválidos', $errors['notes'] ?? null);
    }
}
