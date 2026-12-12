<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use LockerRules;
use PHPUnit\Framework\TestCase;

final class LockerRulesTest extends TestCase
{
    private function validLocker(array $overrides = []): array
    {
        return array_merge([
            'code' => 'C-01',
            'location' => 'Vestidor mixto',
            'size' => 'medium',
            'monthly_fee' => '4.50',
            'notes' => '',
        ], $overrides);
    }

    public function testNormalizeTrimsTextUppercasesCodeAndAcceptsDecimalComma(): void
    {
        $locker = LockerRules::normalize([
            'code' => '  c-01 ',
            'location' => '  Vestidor mixto ',
            'size' => ' medium ',
            'monthly_fee' => ' 4,50 ',
            'notes' => '  cerca de la puerta ',
        ]);

        $this->assertSame('C-01', $locker['code']);
        $this->assertSame('Vestidor mixto', $locker['location']);
        $this->assertSame('medium', $locker['size']);
        $this->assertSame('4.50', $locker['monthly_fee']);
        $this->assertSame('cerca de la puerta', $locker['notes']);
    }

    public function testNormalizeTreatsMissingAndNonTextValuesAsEmpty(): void
    {
        $locker = LockerRules::normalize(['code' => ['A-01'], 'location' => null]);

        $this->assertSame('', $locker['code']);
        $this->assertSame('', $locker['location']);
        $this->assertSame('', $locker['size']);
        $this->assertSame('', $locker['monthly_fee']);
        $this->assertSame('', $locker['notes']);
    }

    public function testValidLockerHasNoErrors(): void
    {
        $this->assertSame([], LockerRules::validate($this->validLocker()));
    }

    public function testZeroFeeAndLongestAllowedValuesAreValid(): void
    {
        $locker = $this->validLocker([
            'code' => 'ABCD-12345',
            'location' => str_repeat('a', LockerRules::LOCATION_MAX_LENGTH),
            'monthly_fee' => '0',
            'notes' => str_repeat('ñ', LockerRules::NOTES_MAX_LENGTH),
        ]);

        $this->assertSame([], LockerRules::validate($locker));
    }

    public function testMaximumFeeIsValid(): void
    {
        $this->assertSame([], LockerRules::validate($this->validLocker(['monthly_fee' => '1000.00'])));
    }

    public function testCodeIsRequired(): void
    {
        $errors = LockerRules::validate($this->validLocker(['code' => '']));

        $this->assertSame('El código es obligatorio', $errors['code']);
    }

    public function testCodeLongerThanTenCharactersIsRejected(): void
    {
        $errors = LockerRules::validate($this->validLocker(['code' => 'ABCDE-12345']));

        $this->assertSame('El código admite hasta 10 caracteres', $errors['code']);
    }

    /**
     * @dataProvider invalidCodes
     */
    public function testCodeWithInvalidFormatIsRejected(string $code): void
    {
        $errors = LockerRules::validate($this->validLocker(['code' => $code]));

        $this->assertSame('Use letras y números separados por guiones, por ejemplo A-01', $errors['code']);
    }

    public function invalidCodes(): array
    {
        return [
            'con espacio' => ['A 01'],
            'con guion bajo' => ['A_01'],
            'guion al inicio' => ['-A01'],
            'guion al final' => ['A01-'],
            'guiones seguidos' => ['A--01'],
            'letra con tilde' => ['Ñ-01'],
            'etiqueta html' => ['<b>'],
        ];
    }

    public function testLocationIsRequired(): void
    {
        $errors = LockerRules::validate($this->validLocker(['location' => '']));

        $this->assertSame('La ubicación es obligatoria', $errors['location']);
    }

    public function testLocationLongerThanLimitIsRejected(): void
    {
        $location = str_repeat('a', LockerRules::LOCATION_MAX_LENGTH + 1);
        $errors = LockerRules::validate($this->validLocker(['location' => $location]));

        $this->assertSame('La ubicación admite hasta 50 caracteres', $errors['location']);
    }

    public function testUnknownSizeIsRejected(): void
    {
        $errors = LockerRules::validate($this->validLocker(['size' => 'huge']));

        $this->assertSame('Elija un tamaño de la lista', $errors['size']);
    }

    public function testFeeIsRequired(): void
    {
        $errors = LockerRules::validate($this->validLocker(['monthly_fee' => '']));

        $this->assertSame('La cuota mensual es obligatoria', $errors['monthly_fee']);
    }

    public function testNegativeFeeIsRejected(): void
    {
        $errors = LockerRules::validate($this->validLocker(['monthly_fee' => '-3']));

        $this->assertSame('La cuota no puede ser negativa', $errors['monthly_fee']);
    }

    /**
     * @dataProvider malformedFees
     */
    public function testMalformedFeeIsRejected(string $fee): void
    {
        $errors = LockerRules::validate($this->validLocker(['monthly_fee' => $fee]));

        $this->assertSame('Escriba un número con hasta dos decimales', $errors['monthly_fee']);
    }

    public function malformedFees(): array
    {
        return [
            'texto' => ['cinco'],
            'tres decimales' => ['4.555'],
            'notación científica' => ['1e3'],
            'dos puntos' => ['4.5.0'],
        ];
    }

    public function testFeeAboveMaximumIsRejected(): void
    {
        $errors = LockerRules::validate($this->validLocker(['monthly_fee' => '1000.01']));

        $this->assertSame('La cuota no puede superar 1000', $errors['monthly_fee']);
    }

    public function testNotesLongerThanLimitAreRejected(): void
    {
        $notes = str_repeat('a', LockerRules::NOTES_MAX_LENGTH + 1);
        $errors = LockerRules::validate($this->validLocker(['notes' => $notes]));

        $this->assertSame('Las notas admiten hasta 500 caracteres', $errors['notes']);
    }

    public function testOccupiedLockerCannotStartMaintenance(): void
    {
        $this->assertSame('locker_occupied', LockerRules::maintenanceBlocker(['state' => 'occupied'], true));
    }

    public function testAvailableLockerCanStartMaintenance(): void
    {
        $this->assertNull(LockerRules::maintenanceBlocker(['state' => 'available'], true));
    }

    public function testLockerInMaintenanceCanLeaveMaintenance(): void
    {
        $this->assertNull(LockerRules::maintenanceBlocker(['state' => 'maintenance'], false));
    }

    public function testLockerWithAssignmentsCannotBeDeleted(): void
    {
        $this->assertSame('locker_has_history', LockerRules::deletionBlocker(1));
    }

    public function testLockerWithoutAssignmentsCanBeDeleted(): void
    {
        $this->assertNull(LockerRules::deletionBlocker(0));
    }

    public function testEveryStateAndSizeHasASpanishLabel(): void
    {
        $this->assertSame(['available', 'occupied', 'maintenance'], array_keys(LockerRules::STATE_LABELS));
        $this->assertSame(['small', 'medium', 'large'], array_keys(LockerRules::SIZE_LABELS));
    }

    /**
     * @dataProvider textsTheDatabaseCannotStore
     */
    public function testLocationAndNotesMustBeStorableText(string $text): void
    {
        $errors = LockerRules::validate($this->validLocker(['location' => $text, 'notes' => $text]));

        $this->assertSame('Escriba el texto sin caracteres inválidos', $errors['location'] ?? null);
        $this->assertSame('Escriba el texto sin caracteres inválidos', $errors['notes'] ?? null);
    }

    public function textsTheDatabaseCannotStore(): array
    {
        return [
            'UTF-8 inválido' => ["Pasillo \xff"],
            'byte nulo' => ["Pasillo\0 norte"],
        ];
    }

    public function testAccentsAndSymbolsAreStorableText(): void
    {
        $errors = LockerRules::validate($this->validLocker(['location' => 'Vestidor ñandú #2', 'notes' => 'Llave en recepción']));

        $this->assertSame([], $errors);
    }
}
