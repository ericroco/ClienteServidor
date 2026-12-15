<?php

require_once __DIR__ . '/../config/database.php';

class Product
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    public function getAllWithStock(): array
    {
        $statement = $this->db->prepare('SELECT * FROM product_stock ORDER BY name, id');
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM product_stock WHERE id = :id');
        $statement->execute(['id' => $id]);
        $product = $statement->fetch(PDO::FETCH_ASSOC);

        return $product === false ? null : $product;
    }

    public function skuExists(string $sku, ?int $excludeId = null): bool
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM products WHERE UPPER(sku) = UPPER(:sku) AND id <> :exclude_id'
        );
        $statement->execute(['sku' => $sku, 'exclude_id' => $excludeId ?? 0]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function create(array $product): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO products (sku, name, category, sale_price)
             VALUES (:sku, :name, :category, :sale_price)
             RETURNING id'
        );
        $statement->execute($this->catalogFields($product));

        return (int) $statement->fetchColumn();
    }

    public function update(int $id, array $product): bool
    {
        $statement = $this->db->prepare(
            'UPDATE products
             SET sku = :sku, name = :name, category = :category, sale_price = :sale_price
             WHERE id = :id'
        );
        $statement->execute(['id' => $id] + $this->catalogFields($product));

        return $statement->rowCount() === 1;
    }

    public function deleteIfUnused(int $id): bool
    {
        $statement = $this->db->prepare(
            'DELETE FROM products
             WHERE id = :id
               AND NOT EXISTS (SELECT 1 FROM stock_movements WHERE product_id = :product_id)'
        );
        $statement->execute(['id' => $id, 'product_id' => $id]);

        return $statement->rowCount() === 1;
    }

    public function movements(int $productId): array
    {
        $statement = $this->db->prepare(
            'SELECT mv.id, mv.movement_type, mv.quantity, mv.unit_price, mv.moved_on, mv.notes,
                    m.name AS member_name
             FROM stock_movements mv
             LEFT JOIN members m ON m.id = mv.member_id
             WHERE mv.product_id = :product_id
             ORDER BY mv.moved_on DESC, mv.id DESC'
        );
        $statement->execute(['product_id' => $productId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function registerEntry(int $productId, array $movement, string $movedOn): int
    {
        $statement = $this->db->prepare(
            "INSERT INTO stock_movements (product_id, movement_type, quantity, unit_price, moved_on, notes)
             VALUES (:product_id, 'entry', :quantity, :unit_price, :moved_on, :notes)
             RETURNING id"
        );
        $statement->execute([
            'product_id' => $productId,
            'quantity' => (int) $movement['quantity'],
            'unit_price' => $movement['unit_cost'],
            'moved_on' => $movedOn,
            'notes' => $movement['notes'] === '' ? null : $movement['notes'],
        ]);

        return (int) $statement->fetchColumn();
    }

    public function registerSale(int $productId, array $movement, string $movedOn): ?int
    {
        return $this->withLockedProduct(
            $productId,
            fn (): ?int => $this->insertSaleWhenStockAllows($productId, $movement, $movedOn)
        );
    }

    private function insertSaleWhenStockAllows(int $productId, array $movement, string $movedOn): ?int
    {
        $statement = $this->db->prepare(
            "INSERT INTO stock_movements (product_id, movement_type, quantity, unit_price, member_id, moved_on, notes)
             SELECT s.id, 'sale', CAST(:quantity AS INTEGER), s.sale_price, CAST(:member_id AS INTEGER),
                    CAST(:moved_on AS DATE), CAST(:notes AS VARCHAR)
             FROM product_stock s
             WHERE s.id = :product_id AND s.stock >= CAST(:required_quantity AS INTEGER)
             RETURNING id"
        );
        $statement->execute([
            'product_id' => $productId,
            'quantity' => (int) $movement['quantity'],
            'required_quantity' => (int) $movement['quantity'],
            'member_id' => $movement['member_id'] === '' ? null : (int) $movement['member_id'],
            'moved_on' => $movedOn,
            'notes' => $movement['notes'] === '' ? null : $movement['notes'],
        ]);
        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    private function withLockedProduct(int $productId, callable $operation): mixed
    {
        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $lock = $this->db->prepare('SELECT id FROM products WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $productId]);
            $result = $operation();
        } catch (Throwable $error) {
            if ($ownsTransaction) {
                $this->db->rollBack();
            }
            throw $error;
        }

        if ($ownsTransaction) {
            $this->db->commit();
        }

        return $result;
    }

    private function catalogFields(array $product): array
    {
        return [
            'sku' => $product['sku'],
            'name' => $product['name'],
            'category' => $product['category'],
            'sale_price' => $product['sale_price'],
        ];
    }
}
