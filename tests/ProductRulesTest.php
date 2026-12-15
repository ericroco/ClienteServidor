<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use FieldRules;
use PHPUnit\Framework\TestCase;
use ProductRules;

final class ProductRulesTest extends TestCase
{
    private function validProduct(array $overrides = []): array
    {
        return array_merge([
            'sku' => 'SUP-WHEY-01',
            'name' => 'Proteína whey 2 lb',
            'category' => 'supplement',
            'sale_price' => '45.00',
        ], $overrides);
    }

    private function movement(array $overrides = []): array
    {
        return array_merge([
            'quantity' => '3',
            'unit_cost' => '1.20',
            'member_id' => '',
            'notes' => '',
        ], $overrides);
    }

    public function testNormalizeUppercasesTheSkuAndAcceptsADecimalComma(): void
    {
        $product = ProductRules::normalize([
            'sku' => ' sup-whey-01 ',
            'name' => ' Proteína whey 2 lb ',
            'category' => 'supplement',
            'sale_price' => '45,00',
        ]);

        $this->assertSame($this->validProduct(), $product);
    }

    public function testValidProductHasNoErrors(): void
    {
        $this->assertSame([], ProductRules::validate($this->validProduct()));
    }

    /**
     * @dataProvider invalidSkus
     */
    public function testSkuUsesThreeToTwentyLettersNumbersOrDashes(string $sku): void
    {
        $this->assertArrayHasKey('sku', ProductRules::validate($this->validProduct(['sku' => $sku])));
    }

    public function invalidSkus(): array
    {
        return [
            'vacío' => [''],
            'muy corto' => ['AB'],
            'con espacio' => ['SUP WHEY'],
            'con eñe' => ['AÑO-01'],
            'empieza con guion' => ['-SUP01'],
            'muy largo' => [str_repeat('A', ProductRules::SKU_MAX_LENGTH + 1)],
        ];
    }

    public function testEmptySkuIsRequired(): void
    {
        $this->assertSame(FieldRules::REQUIRED_MESSAGE, ProductRules::validate($this->validProduct(['sku' => '']))['sku']);
    }

    public function testNameCategoryAndPriceAreChecked(): void
    {
        $errors = ProductRules::validate($this->validProduct([
            'name' => '',
            'category' => 'weapon',
            'sale_price' => '-1',
        ]));

        $this->assertSame(['name', 'category', 'sale_price'], array_keys($errors));
        $this->assertArrayHasKey('sale_price', ProductRules::validate($this->validProduct(['sale_price' => '1000.01'])));
    }

    public function testValidEntryHasNoErrors(): void
    {
        $this->assertSame([], ProductRules::validateEntry($this->movement()));
    }

    public function testEntryQuantityCostAndNotesAreChecked(): void
    {
        $errors = ProductRules::validateEntry($this->movement([
            'quantity' => '0',
            'unit_cost' => 'gratis',
            'notes' => str_repeat('x', ProductRules::NOTES_MAX_LENGTH + 1),
        ]));

        $this->assertSame(['quantity', 'unit_cost', 'notes'], array_keys($errors));
        $this->assertArrayHasKey('quantity', ProductRules::validateEntry($this->movement(['quantity' => '1001'])));
    }

    public function testASaleCannotTakeMoreThanTheStock(): void
    {
        $this->assertSame('Solo hay 3 unidades en stock', ProductRules::validateSale($this->movement(['quantity' => '5']), 3, null)['quantity']);
        $this->assertSame('No hay stock de este producto', ProductRules::validateSale($this->movement(['quantity' => '1']), 0, null)['quantity']);
        $this->assertSame([], ProductRules::validateSale($this->movement(['quantity' => '3']), 3, null));
    }

    public function testASaleBuyerIsOptionalButMustExist(): void
    {
        $buyer = ['id' => 2, 'status' => 'active'];

        $this->assertSame([], ProductRules::validateSale($this->movement(['member_id' => '2']), 10, $buyer));
        $this->assertSame(
            'El miembro no existe',
            ProductRules::validateSale($this->movement(['member_id' => '999']), 10, null)['member_id']
        );
    }

    public function testASaleWithAnInvalidQuantityDoesNotReportTheStock(): void
    {
        $errors = ProductRules::validateSale($this->movement(['quantity' => 'muchos']), 3, null);

        $this->assertStringStartsWith('Escriba un número entero', $errors['quantity']);
    }

    public function testLowStockIsFiveOrLess(): void
    {
        $this->assertTrue(ProductRules::isLowStock(0));
        $this->assertTrue(ProductRules::isLowStock(ProductRules::LOW_STOCK_LIMIT));
        $this->assertFalse(ProductRules::isLowStock(ProductRules::LOW_STOCK_LIMIT + 1));
    }

    public function testAProductWithMovementsCannotBeDeleted(): void
    {
        $this->assertSame('product_has_movements', ProductRules::deletionBlocker(['movement_count' => 2]));
        $this->assertNull(ProductRules::deletionBlocker(['movement_count' => 0]));
    }

    public function testMovementTotalMultipliesQuantityByUnitPrice(): void
    {
        $this->assertSame('4.50', ProductRules::movementTotal(['quantity' => 3, 'unit_price' => '1.50']));
    }

    public function testEveryMovementTypeHasALabel(): void
    {
        $this->assertSame(['entry', 'sale'], array_keys(ProductRules::MOVEMENT_LABELS));
    }
}
