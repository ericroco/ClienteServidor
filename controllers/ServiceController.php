<?php

class ServiceController
{
    private const LIST_URL = '/index.php?controller=service&action=index';
    private const UNIQUE_VIOLATION = '23505';
    private const DUPLICATE_NAME_MESSAGE = 'Ya existe un servicio con ese nombre';
    private const NEW_SERVICE_DEFAULTS = ['category' => 'training', 'price' => '10.00', 'duration_minutes' => '60'];
    private const UNPROCESSABLE_ENTITY = 422;

    private Service $services;
    private CsrfToken $csrfToken;

    public function __construct()
    {
        $this->services = new Service();
        $this->csrfToken = CsrfToken::fromSession();
    }

    public function index(): void
    {
        $services = $this->services->getAll();
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/services/index.php';
    }

    public function create(): void
    {
        $this->renderForm('create', ServiceRules::normalize(self::NEW_SERVICE_DEFAULTS), []);
    }

    public function store(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $service = ServiceRules::normalize($_POST);
        $errors = $this->validate($service, null);

        if ($errors === []) {
            $errors = $this->saveWithNameCheck(fn () => $this->services->create($service));
        }
        if ($errors === []) {
            $this->redirectToList('success=created');
        }

        $this->renderForm('create', $service, $errors);
    }

    public function edit(): void
    {
        $existing = $this->findRequestedService($_GET['id'] ?? null);
        $this->renderForm('edit', ServiceRules::normalize($existing), [], (int) $existing['id']);
    }

    public function update(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $serviceId = (int) $this->findRequestedService($_POST['id'] ?? null)['id'];
        $service = ServiceRules::normalize($_POST);
        $errors = $this->validate($service, $serviceId);

        if ($errors === []) {
            $errors = $this->saveWithNameCheck(fn () => $this->services->update($serviceId, $service));
        }
        if ($errors === []) {
            $this->redirectToList('success=updated');
        }

        $this->renderForm('edit', $service, $errors, $serviceId);
    }

    public function toggle(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $service = $this->findRequestedService($_POST['id'] ?? null);
        $activate = !$service['active'];

        if (!$this->services->setActive((int) $service['id'], $activate)) {
            $this->redirectToList('error=not_found');
        }

        $this->redirectToList('success=' . ($activate ? 'service_activated' : 'service_deactivated'));
    }

    public function delete(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $service = $this->findRequestedService($_POST['id'] ?? null);

        $blocker = ServiceRules::deletionBlocker($service);
        if ($blocker !== null || !$this->services->deleteIfInactive((int) $service['id'])) {
            $this->redirectToList('error=' . ($blocker ?? 'service_active'));
        }

        $this->redirectToList('success=deleted');
    }

    private function validate(array $service, ?int $excludeId): array
    {
        $errors = ServiceRules::validate($service);
        if (!isset($errors['name']) && $this->services->nameExists($service['name'], $excludeId)) {
            $errors['name'] = self::DUPLICATE_NAME_MESSAGE;
        }

        return $errors;
    }

    private function saveWithNameCheck(callable $save): array
    {
        try {
            $save();
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== self::UNIQUE_VIOLATION) {
                throw $exception;
            }

            return ['name' => self::DUPLICATE_NAME_MESSAGE];
        }

        return [];
    }

    private function findRequestedService(mixed $rawId): array
    {
        $id = RequestGuard::positiveId($rawId);
        $service = $id === null ? null : $this->services->find($id);
        if ($service === null) {
            $this->redirectToList('error=not_found');
        }

        return $service;
    }

    private function renderForm(string $view, array $service, array $errors, ?int $serviceId = null): void
    {
        if ($errors !== []) {
            http_response_code(self::UNPROCESSABLE_ENTITY);
        }
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/services/' . $view . '.php';
    }

    private function redirectToList(string $query): never
    {
        header('Location: ' . self::LIST_URL . '&' . $query);
        exit;
    }
}
