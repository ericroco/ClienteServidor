<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use FieldRules;
use PHPUnit\Framework\TestCase;
use ServiceRules;

final class ServiceRulesTest extends TestCase
{
    private function validService(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Yoga terapéutico',
            'category' => 'wellness',
            'description' => '',
            'price' => '12.50',
            'duration_minutes' => '45',
        ], $overrides);
    }

    public function testNormalizeTrimsTextAndAcceptsDecimalComma(): void
    {
        $service = ServiceRules::normalize([
            'name' => '  Yoga terapéutico ',
            'category' => ' wellness ',
            'description' => ' Para espalda ',
            'price' => ' 12,50 ',
            'duration_minutes' => ' 45 ',
        ]);

        $this->assertSame($this->validService(['description' => 'Para espalda']), $service);
    }

    public function testValidServiceHasNoErrors(): void
    {
        $this->assertSame([], ServiceRules::validate($this->validService()));
    }

    public function testEachFieldReportsItsOwnError(): void
    {
        $errors = ServiceRules::validate([
            'name' => '',
            'category' => 'spa',
            'description' => str_repeat('a', ServiceRules::DESCRIPTION_MAX_LENGTH + 1),
            'price' => '-1',
            'duration_minutes' => '1',
        ]);

        $this->assertSame(FieldRules::REQUIRED_MESSAGE, $errors['name']);
        $this->assertSame('Elija una opción de la lista', $errors['category']);
        $this->assertSame('Escriba hasta 500 caracteres', $errors['description']);
        $this->assertSame('No puede ser negativo', $errors['price']);
        $this->assertSame('Escriba un número entero entre 5 y 480', $errors['duration_minutes']);
    }

    public function testPriceAndNameHaveUpperLimits(): void
    {
        $errors = ServiceRules::validate($this->validService([
            'name' => str_repeat('n', ServiceRules::NAME_MAX_LENGTH + 1),
            'price' => '1000.01',
        ]));

        $this->assertSame('Escriba hasta 60 caracteres', $errors['name']);
        $this->assertSame('No puede superar 1000', $errors['price']);
    }

    public function testOnlyAnInactiveServiceCanBeDeleted(): void
    {
        $this->assertSame('service_active', ServiceRules::deletionBlocker(['active' => true]));
        $this->assertNull(ServiceRules::deletionBlocker(['active' => false]));
    }
}
