<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use FieldRules;
use PHPUnit\Framework\TestCase;

final class FieldRulesTest extends TestCase
{
    public function testTextTrimsScalarsAndTurnsAnythingElseIntoEmpty(): void
    {
        $input = ['name' => '  Sauna ', 'list' => ['x'], 'number' => 12];

        $this->assertSame('Sauna', FieldRules::text($input, 'name'));
        $this->assertSame('', FieldRules::text($input, 'list'));
        $this->assertSame('12', FieldRules::text($input, 'number'));
        $this->assertSame('', FieldRules::text($input, 'missing'));
    }

    public function testDecimalAcceptsCommaAsDecimalSeparator(): void
    {
        $this->assertSame('4.50', FieldRules::decimal(['price' => ' 4,50 '], 'price'));
    }

    public function testRequiredTextChecksPresenceLengthAndStorableCharacters(): void
    {
        $this->assertSame(FieldRules::REQUIRED_MESSAGE, FieldRules::requiredText('', 10));
        $this->assertSame('Escriba hasta 3 caracteres', FieldRules::requiredText('abcd', 3));
        $this->assertSame(FieldRules::INVALID_TEXT_MESSAGE, FieldRules::requiredText("a\0b", 10));
        $this->assertNull(FieldRules::requiredText('ñandú', 5));
    }

    public function testOptionalTextAllowsEmptyButNotTooLong(): void
    {
        $this->assertNull(FieldRules::optionalText('', 5));
        $this->assertSame('Escriba hasta 5 caracteres', FieldRules::optionalText('123456', 5));
    }

    public function testMoneyAcceptsUpToTwoDecimalsWithinTheMaximum(): void
    {
        $this->assertNull(FieldRules::money('0', 1000));
        $this->assertNull(FieldRules::money('999.99', 1000));
        $this->assertSame(FieldRules::REQUIRED_MESSAGE, FieldRules::money('', 1000));
        $this->assertSame('No puede ser negativo', FieldRules::money('-3', 1000));
        $this->assertSame('Escriba un número con hasta dos decimales', FieldRules::money('1.234', 1000));
        $this->assertSame('Escriba un número con hasta dos decimales', FieldRules::money('abc', 1000));
        $this->assertSame('No puede superar 1000', FieldRules::money('1000.01', 1000));
    }

    public function testWholeNumberMustBeAnIntegerInsideTheRange(): void
    {
        $outOfRange = 'Escriba un número entero entre 5 y 480';

        $this->assertNull(FieldRules::wholeNumber('5', 5, 480));
        $this->assertNull(FieldRules::wholeNumber('480', 5, 480));
        $this->assertSame(FieldRules::REQUIRED_MESSAGE, FieldRules::wholeNumber('', 5, 480));
        $this->assertSame($outOfRange, FieldRules::wholeNumber('4', 5, 480));
        $this->assertSame($outOfRange, FieldRules::wholeNumber('2.5', 5, 480));
        $this->assertSame($outOfRange, FieldRules::wholeNumber('-10', 5, 480));
        $this->assertSame($outOfRange, FieldRules::wholeNumber('99999999999999999999', 5, 480));
    }

    public function testChoiceOnlyAcceptsKnownKeys(): void
    {
        $labels = ['a' => 'Uno', 'b' => 'Dos'];

        $this->assertNull(FieldRules::choice('a', $labels));
        $this->assertSame('Elija una opción de la lista', FieldRules::choice('c', $labels));
        $this->assertSame('Elija una opción de la lista', FieldRules::choice('', $labels));
    }

    public function testDateParsesOnlyRealCalendarDates(): void
    {
        $this->assertSame('2026-12-14', FieldRules::date('2026-12-14')?->format('Y-m-d'));
        $this->assertNull(FieldRules::date('2026-02-30'));
        $this->assertNull(FieldRules::date('14/12/2026'));
        $this->assertNull(FieldRules::date(''));
    }

    public function testOnlyErrorsKeepsFieldsThatFailed(): void
    {
        $this->assertSame(['b' => 'mal'], FieldRules::onlyErrors(['a' => null, 'b' => 'mal']));
    }
}
