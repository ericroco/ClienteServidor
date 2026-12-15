<?php

final class ProductRules
{
    public const CATEGORY_LABELS = [
        'supplement' => 'Suplementos',
        'drink' => 'Bebidas',
        'snack' => 'Snacks',
        'apparel' => 'Ropa',
        'accessory' => 'Accesorios',
    ];

    public const MOVEMENT_LABELS = [
        'entry' => 'Entrada',
        'sale' => 'Venta',
    ];

    public const SKU_MAX_LENGTH = 20;
    public const NAME_MAX_LENGTH = 80;
    public const NOTES_MAX_LENGTH = 200;
    public const PRICE_MAX = 1000;
    public const QUANTITY_MIN = 1;
    public const QUANTITY_MAX = 1000;
    public const LOW_STOCK_LIMIT = 5;

    private const SKU_PATTERN = '/^[A-Z0-9][A-Z0-9-]{2,19}$/';
    private const SKU_MESSAGE = 'Use de 3 a 20 letras sin tilde, números o guiones, empezando por letra o número';
    private const MONEY_DECIMALS = 2;

    public static function normalize(array $input): array
    {
        return [
            'sku' => strtoupper(FieldRules::text($input, 'sku')),
            'name' => FieldRules::text($input, 'name'),
            'category' => FieldRules::text($input, 'category'),
            'sale_price' => FieldRules::decimal($input, 'sale_price'),
        ];
    }

    public static function validate(array $product): array
    {
        return FieldRules::onlyErrors([
            'sku' => self::skuError($product['sku']),
            'name' => FieldRules::requiredText($product['name'], self::NAME_MAX_LENGTH),
            'category' => FieldRules::choice($product['category'], self::CATEGORY_LABELS),
            'sale_price' => FieldRules::money($product['sale_price'], self::PRICE_MAX),
        ]);
    }

    public static function normalizeMovement(array $input): array
    {
        return [
            'quantity' => FieldRules::text($input, 'quantity'),
            'unit_cost' => FieldRules::decimal($input, 'unit_cost'),
            'member_id' => FieldRules::text($input, 'member_id'),
            'notes' => FieldRules::text($input, 'notes'),
        ];
    }

    public static function validateEntry(array $movement): array
    {
        return FieldRules::onlyErrors([
            'quantity' => self::quantityError($movement['quantity']),
            'unit_cost' => FieldRules::money($movement['unit_cost'], self::PRICE_MAX),
            'notes' => FieldRules::optionalText($movement['notes'], self::NOTES_MAX_LENGTH),
        ]);
    }

    public static function validateSale(array $movement, int $stock, ?array $buyer): array
    {
        $quantityError = self::quantityError($movement['quantity']);

        return FieldRules::onlyErrors([
            'quantity' => $quantityError ?? self::stockError((int) $movement['quantity'], $stock),
            'member_id' => $movement['member_id'] === '' || $buyer !== null ? null : 'El miembro no existe',
            'notes' => FieldRules::optionalText($movement['notes'], self::NOTES_MAX_LENGTH),
        ]);
    }

    public static function isLowStock(int $stock): bool
    {
        return $stock <= self::LOW_STOCK_LIMIT;
    }

    public static function deletionBlocker(array $product): ?string
    {
        return (int) ($product['movement_count'] ?? 0) > 0 ? 'product_has_movements' : null;
    }

    public static function movementTotal(array $movement): string
    {
        $total = (int) $movement['quantity'] * (float) $movement['unit_price'];

        return number_format($total, self::MONEY_DECIMALS, '.', '');
    }

    private static function skuError(string $sku): ?string
    {
        if ($sku === '') {
            return FieldRules::REQUIRED_MESSAGE;
        }

        return preg_match(self::SKU_PATTERN, $sku) === 1 ? null : self::SKU_MESSAGE;
    }

    private static function quantityError(string $quantity): ?string
    {
        return FieldRules::wholeNumber($quantity, self::QUANTITY_MIN, self::QUANTITY_MAX);
    }

    private static function stockError(int $quantity, int $stock): ?string
    {
        if ($quantity <= $stock) {
            return null;
        }

        return $stock === 0 ? 'No hay stock de este producto' : sprintf('Solo hay %d unidades en stock', $stock);
    }
}
