<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use PDOException;
use Product;

final class ProductModelTest extends DatabaseTestCase
{
    private const TODAY = '2030-01-10';

    private Product $products;

    protected function setUp(): void
    {
        parent::setUp();
        $this->products = new Product($this->connection);
    }

    private function newProduct(string $sku, string $salePrice = '2.50'): int
    {
        return $this->products->create([
            'sku' => $sku,
            'name' => 'Producto de prueba',
            'category' => 'snack',
            'sale_price' => $salePrice,
        ]);
    }

    private function movement(int $quantity, string $memberId = ''): array
    {
        return [
            'quantity' => (string) $quantity,
            'unit_cost' => '1.00',
            'member_id' => $memberId,
            'notes' => '',
        ];
    }

    private function stockOf(int $productId): int
    {
        return (int) $this->products->find($productId)['stock'];
    }

    public function testANewProductStartsWithoutStockOrMovements(): void
    {
        $product = $this->products->find($this->newProduct('TST-NUEVO'));

        $this->assertSame('TST-NUEVO', $product['sku']);
        $this->assertSame(0, (int) $product['stock']);
        $this->assertSame(0, (int) $product['movement_count']);
    }

    public function testSkuExistsIgnoresCaseAndTheProductBeingEdited(): void
    {
        $productId = $this->newProduct('TST-UNICO');

        $this->assertTrue($this->products->skuExists('tst-unico'));
        $this->assertFalse($this->products->skuExists('TST-UNICO', $productId));
        $this->assertFalse($this->products->skuExists('TST-OTRO'));
    }

    public function testTheDatabaseRejectsARepeatedSkuInAnyCase(): void
    {
        $this->newProduct('TST-REPE');

        $this->expectException(PDOException::class);
        $this->newProduct('tst-repe');
    }

    public function testEntriesRaiseAndSalesLowerTheStock(): void
    {
        $productId = $this->newProduct('TST-STOCK');

        $this->products->registerEntry($productId, $this->movement(10), self::TODAY);
        $this->assertNotNull($this->products->registerSale($productId, $this->movement(4), self::TODAY));

        $this->assertSame(6, $this->stockOf($productId));
    }

    public function testASaleUsesTheProductPriceAndKeepsTheBuyer(): void
    {
        $memberId = $this->insertMember('comprador.producto@prueba.test');
        $productId = $this->newProduct('TST-PRECIO', '3.75');
        $this->products->registerEntry($productId, $this->movement(5), self::TODAY);

        $saleId = $this->products->registerSale($productId, $this->movement(2, (string) $memberId), self::TODAY);

        $sale = array_column($this->products->movements($productId), null, 'id')[$saleId];
        $this->assertSame('sale', $sale['movement_type']);
        $this->assertSame('3.75', $sale['unit_price']);
        $this->assertSame('Miembro de prueba', $sale['member_name']);
    }

    public function testASaleLargerThanTheStockIsNotSaved(): void
    {
        $productId = $this->newProduct('TST-NEGATIVO');
        $this->products->registerEntry($productId, $this->movement(3), self::TODAY);

        $this->assertNull($this->products->registerSale($productId, $this->movement(4), self::TODAY));
        $this->assertSame(3, $this->stockOf($productId));
    }

    public function testMovementsComeNewestFirst(): void
    {
        $productId = $this->newProduct('TST-ORDEN');
        $entryId = $this->products->registerEntry($productId, $this->movement(5), '2030-01-01');
        $saleId = $this->products->registerSale($productId, $this->movement(1), '2030-01-02');

        $this->assertSame([$saleId, $entryId], array_column($this->products->movements($productId), 'id'));
    }

    public function testAProductWithoutMovementsCanBeDeleted(): void
    {
        $productId = $this->newProduct('TST-BORRAR');

        $this->assertTrue($this->products->deleteIfUnused($productId));
        $this->assertNull($this->products->find($productId));
    }

    public function testAProductWithMovementsIsKept(): void
    {
        $productId = $this->newProduct('TST-GUARDAR');
        $this->products->registerEntry($productId, $this->movement(1), self::TODAY);

        $this->assertFalse($this->products->deleteIfUnused($productId));
        $this->assertNotNull($this->products->find($productId));
    }

    public function testTheDatabaseRejectsDeletingAProductWithMovements(): void
    {
        $productId = $this->newProduct('TST-RESTRICT');
        $this->products->registerEntry($productId, $this->movement(1), self::TODAY);

        $this->expectException(PDOException::class);
        $this->connection->prepare('DELETE FROM products WHERE id = :id')->execute(['id' => $productId]);
    }

    public function testUpdateChangesTheCatalogFields(): void
    {
        $productId = $this->newProduct('TST-EDITAR');

        $changes = [
            'sku' => 'TST-EDITADO',
            'name' => 'Nombre nuevo',
            'category' => 'drink',
            'sale_price' => '9.90',
        ];

        $this->assertTrue($this->products->update($productId, $changes));
        $this->assertFalse($this->products->update(999999, $changes));

        $product = $this->products->find($productId);
        $this->assertSame('TST-EDITADO', $product['sku']);
        $this->assertSame('drink', $product['category']);
        $this->assertSame('9.90', $product['sale_price']);
    }

    public function testTheCatalogListsTheProductWithItsStock(): void
    {
        $productId = $this->newProduct('TST-CATALOGO');
        $this->products->registerEntry($productId, $this->movement(7), self::TODAY);

        $catalog = array_column($this->products->getAllWithStock(), null, 'id');

        $this->assertSame(7, (int) $catalog[$productId]['stock']);
    }
}
