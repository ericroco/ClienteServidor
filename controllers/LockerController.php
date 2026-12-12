<?php

class LockerController
{
    private const LIST_URL = '/index.php?controller=locker&action=index';
    private const UNIQUE_VIOLATION = '23505';
    private const DUPLICATE_CODE_MESSAGE = 'Ya existe un casillero con ese código';
    private const NEW_LOCKER_DEFAULTS = ['size' => 'medium', 'monthly_fee' => '5.00'];
    private const UNPROCESSABLE_ENTITY = 422;

    private Locker $lockers;
    private CsrfToken $csrfToken;

    public function __construct()
    {
        $this->lockers = new Locker();
        $this->csrfToken = CsrfToken::fromSession();
    }

    public function index(): void
    {
        $lockers = $this->lockers->getAllWithState();
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/lockers/index.php';
    }

    public function create(): void
    {
        $this->renderForm('create', LockerRules::normalize(self::NEW_LOCKER_DEFAULTS), []);
    }

    public function store(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $locker = LockerRules::normalize($_POST);
        $errors = $this->validate($locker, null);

        if ($errors === []) {
            $errors = $this->saveWithCodeCheck(fn () => $this->lockers->create($locker));
        }
        if ($errors === []) {
            $this->redirectToList('success=created');
        }

        $this->renderForm('create', $locker, $errors);
    }

    public function edit(): void
    {
        $existing = $this->findRequestedLocker($_GET['id'] ?? null);
        $this->renderForm('edit', LockerRules::normalize($existing), [], (int) $existing['id']);
    }

    public function update(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $lockerId = (int) $this->findRequestedLocker($_POST['id'] ?? null)['id'];
        $locker = LockerRules::normalize($_POST);
        $errors = $this->validate($locker, $lockerId);

        if ($errors === []) {
            $errors = $this->saveWithCodeCheck(fn () => $this->lockers->update($lockerId, $locker));
        }
        if ($errors === []) {
            $this->redirectToList('success=updated');
        }

        $this->renderForm('edit', $locker, $errors, $lockerId);
    }

    public function maintenance(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $locker = $this->findRequestedLocker($_POST['id'] ?? null);
        $lockerId = (int) $locker['id'];
        $wantsMaintenance = ($_POST['under_maintenance'] ?? '') === '1';

        $blocker = LockerRules::maintenanceBlocker($locker, $wantsMaintenance);
        if ($blocker !== null) {
            $this->redirectToList('error=' . $blocker);
        }

        $changed = $wantsMaintenance
            ? $this->lockers->startMaintenance($lockerId)
            : $this->lockers->endMaintenance($lockerId);
        if (!$changed) {
            $this->redirectToList('error=locker_occupied');
        }

        $this->redirectToList('success=' . ($wantsMaintenance ? 'maintenance_on' : 'maintenance_off'));
    }

    public function delete(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $lockerId = (int) $this->findRequestedLocker($_POST['id'] ?? null)['id'];

        $blocker = LockerRules::deletionBlocker($this->lockers->countAssignments($lockerId));
        if ($blocker !== null || !$this->lockers->deleteIfUnused($lockerId)) {
            $this->redirectToList('error=' . ($blocker ?? 'locker_has_history'));
        }

        $this->redirectToList('success=deleted');
    }

    private function validate(array $locker, ?int $excludeId): array
    {
        $errors = LockerRules::validate($locker);
        if (!isset($errors['code']) && $this->lockers->codeExists($locker['code'], $excludeId)) {
            $errors['code'] = self::DUPLICATE_CODE_MESSAGE;
        }

        return $errors;
    }

    private function saveWithCodeCheck(callable $save): array
    {
        try {
            $save();
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== self::UNIQUE_VIOLATION) {
                throw $exception;
            }

            return ['code' => self::DUPLICATE_CODE_MESSAGE];
        }

        return [];
    }

    private function findRequestedLocker(mixed $rawId): array
    {
        $id = RequestGuard::positiveId($rawId);
        $locker = $id === null ? null : $this->lockers->findWithState($id);
        if ($locker === null) {
            $this->redirectToList('error=not_found');
        }

        return $locker;
    }

    private function renderForm(string $view, array $locker, array $errors, ?int $lockerId = null): void
    {
        if ($errors !== []) {
            http_response_code(self::UNPROCESSABLE_ENTITY);
        }
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/lockers/' . $view . '.php';
    }

    private function redirectToList(string $query): never
    {
        header('Location: ' . self::LIST_URL . '&' . $query);
        exit;
    }
}
