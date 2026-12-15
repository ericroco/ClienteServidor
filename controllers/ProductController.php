<?php

class ProductController
{
    private const LIST_URL = '/index.php?controller=product&action=index';
    private const SHOW_URL = '/index.php?controller=product&action=show';
    private const UNIQUE_VIOLATION = '23505';
    private const FOREIGN_KEY_VIOLATION = '23503';
    private const DUPLICATE_SKU_MESSAGE = 'Ya existe un producto con ese SKU';
    private const STOCK_CHANGED_MESSAGE = 'El stock acaba de cambiar: revise las unidades disponibles';
    private const MISSING_BUYER_MESSAGE = 'El miembro no existe';
    private const NEW_PRODUCT_DEFAULTS = ['category' => 'supplement', 'sale_price' => '1.00'];
    private const NEW_MOVEMENT_DEFAULTS = ['quantity' => '1'];
    private const UNPROCESSABLE_ENTITY = 422;

    private Product $products;
    private MemberDirectory $members;
    private CsrfToken $csrfToken;
    private DateTimeImmutable $today;

    public function __construct()
    {
        $this->products = new Product();
        $this->members = new MemberDirectory();
        $this->csrfToken = CsrfToken::fromSession();
        $this->today = new DateTimeImmutable('today');
    }

    public function index(): void
    {
        $products = $this->products->getAllWithStock();
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/products/index.php';
    }

    public function create(): void
    {
        $this->renderForm('create', ProductRules::normalize(self::NEW_PRODUCT_DEFAULTS), []);
    }

    public function store(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $product = ProductRules::normalize($_POST);
        $errors = $this->validate($product, null);

        if ($errors === []) {
            $errors = $this->saveWithSkuCheck(fn () => $this->products->create($product));
        }
        if ($errors === []) {
            $this->redirectToList('success=created');
        }

        $this->renderForm('create', $product, $errors);
    }

    public function edit(): void
    {
        $existing = $this->findRequestedProduct($_GET['id'] ?? null);
        $this->renderForm('edit', ProductRules::normalize($existing), [], (int) $existing['id']);
    }

    public function update(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $productId = (int) $this->findRequestedProduct($_POST['id'] ?? null)['id'];
        $product = ProductRules::normalize($_POST);
        $errors = $this->validate($product, $productId);

        if ($errors === []) {
            $errors = $this->saveWithSkuCheck(fn () => $this->products->update($productId, $product));
        }
        if ($errors === []) {
            $this->redirectToList('success=updated');
        }

        $this->renderForm('edit', $product, $errors, $productId);
    }

    public function delete(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $product = $this->findRequestedProduct($_POST['id'] ?? null);

        $blocker = ProductRules::deletionBlocker($product);
        if ($blocker !== null || !$this->deleteWithMovementCheck((int) $product['id'])) {
            $this->redirectToList('error=product_has_movements');
        }

        $this->redirectToList('success=deleted');
    }

    public function show(): void
    {
        $product = $this->findRequestedProduct($_GET['id'] ?? null);
        $defaults = ProductRules::normalizeMovement(self::NEW_MOVEMENT_DEFAULTS);
        $this->renderShow($product, ['entry' => $defaults, 'sale' => $defaults], []);
    }

    public function addStock(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $product = $this->findRequestedProduct($_POST['product_id'] ?? null);
        $entry = ProductRules::normalizeMovement($_POST);
        $errors = ProductRules::validateEntry($entry);

        if ($errors === []) {
            $this->registerEntry((int) $product['id'], $entry);
            $this->redirectToShow((int) $product['id'], 'success=stock_added');
        }

        $defaults = ProductRules::normalizeMovement(self::NEW_MOVEMENT_DEFAULTS);
        $this->renderShow($product, ['entry' => $entry, 'sale' => $defaults], ['entry' => $errors]);
    }

    public function sell(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $product = $this->findRequestedProduct($_POST['product_id'] ?? null);
        $sale = ProductRules::normalizeMovement($_POST);
        $buyerId = RequestGuard::positiveId($sale['member_id']);
        $buyer = $buyerId === null ? null : $this->members->find($buyerId);
        $errors = ProductRules::validateSale($sale, (int) $product['stock'], $buyer);

        if ($errors === []) {
            $errors = $this->registerSale((int) $product['id'], $sale);
        }
        if ($errors === []) {
            $this->redirectToShow((int) $product['id'], 'success=sold');
        }

        $defaults = ProductRules::normalizeMovement(self::NEW_MOVEMENT_DEFAULTS);
        $current = $this->products->find((int) $product['id']) ?? $product;
        $this->renderShow($current, ['entry' => $defaults, 'sale' => $sale], ['sale' => $errors]);
    }

    private function validate(array $product, ?int $excludeId): array
    {
        $errors = ProductRules::validate($product);
        if (!isset($errors['sku']) && $this->products->skuExists($product['sku'], $excludeId)) {
            $errors['sku'] = self::DUPLICATE_SKU_MESSAGE;
        }

        return $errors;
    }

    private function saveWithSkuCheck(callable $save): array
    {
        try {
            $saved = $save();
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== self::UNIQUE_VIOLATION) {
                throw $exception;
            }

            return ['sku' => self::DUPLICATE_SKU_MESSAGE];
        }
        if ($saved === false) {
            $this->redirectToList('error=not_found');
        }

        return [];
    }

    private function deleteWithMovementCheck(int $productId): bool
    {
        try {
            return $this->products->deleteIfUnused($productId);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== self::FOREIGN_KEY_VIOLATION) {
                throw $exception;
            }

            return false;
        }
    }

    private function registerEntry(int $productId, array $entry): void
    {
        try {
            $this->products->registerEntry($productId, $entry, $this->todayAsText());
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== self::FOREIGN_KEY_VIOLATION) {
                throw $exception;
            }

            $this->redirectToList('error=not_found');
        }
    }

    private function registerSale(int $productId, array $sale): array
    {
        try {
            $saleId = $this->products->registerSale($productId, $sale, $this->todayAsText());
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== self::FOREIGN_KEY_VIOLATION) {
                throw $exception;
            }

            return ['member_id' => self::MISSING_BUYER_MESSAGE];
        }

        return $saleId === null ? ['quantity' => self::STOCK_CHANGED_MESSAGE] : [];
    }

    private function findRequestedProduct(mixed $rawId): array
    {
        $id = RequestGuard::positiveId($rawId);
        $product = $id === null ? null : $this->products->find($id);
        if ($product === null) {
            $this->redirectToList('error=not_found');
        }

        return $product;
    }

    private function todayAsText(): string
    {
        return $this->today->format('Y-m-d');
    }

    private function renderForm(string $view, array $product, array $errors, ?int $productId = null): void
    {
        if ($errors !== []) {
            http_response_code(self::UNPROCESSABLE_ENTITY);
        }
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/products/' . $view . '.php';
    }

    private function renderShow(array $product, array $forms, array $formErrors): void
    {
        $entryErrors = $formErrors['entry'] ?? [];
        $saleErrors = $formErrors['sale'] ?? [];
        if ($entryErrors !== [] || $saleErrors !== []) {
            http_response_code(self::UNPROCESSABLE_ENTITY);
        }
        $entry = $forms['entry'];
        $sale = $forms['sale'];
        $movements = $this->products->movements((int) $product['id']);
        $buyers = $this->members->active();
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/products/show.php';
    }

    private function redirectToShow(int $productId, string $query): never
    {
        header('Location: ' . self::SHOW_URL . '&id=' . $productId . '&' . $query);
        exit;
    }

    private function redirectToList(string $query): never
    {
        header('Location: ' . self::LIST_URL . '&' . $query);
        exit;
    }
}
