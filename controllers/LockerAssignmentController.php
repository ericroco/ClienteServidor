<?php

class LockerAssignmentController
{
    private const LIST_URL = '/index.php?controller=locker_assignment&action=index';
    private const LOCKERS_URL = '/index.php?controller=locker&action=index';
    private const CONCURRENT_CHANGE_MESSAGE = 'El casillero o el miembro acaban de cambiar. Revise e intente de nuevo.';
    private const UNPROCESSABLE_ENTITY = 422;

    private LockerAssignment $assignments;
    private Locker $lockers;
    private Member $members;
    private CsrfToken $csrfToken;
    private DateTimeImmutable $today;

    public function __construct()
    {
        $this->assignments = new LockerAssignment();
        $this->lockers = new Locker();
        $this->members = new Member();
        $this->csrfToken = CsrfToken::fromSession();
        $this->today = new DateTimeImmutable('today');
    }

    public function index(): void
    {
        $assignments = array_map(
            fn (array $assignment): array => $assignment + [
                'is_expired' => LockerAssignmentRules::isExpired($assignment, $this->today),
            ],
            $this->assignments->getActive()
        );
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/locker_assignments/index.php';
    }

    public function create(): void
    {
        $preselectedLockerId = RequestGuard::positiveId($_GET['locker_id'] ?? null);
        $assignment = LockerAssignmentRules::normalize([
            'locker_id' => $preselectedLockerId === null ? '' : (string) $preselectedLockerId,
            'assigned_on' => $this->todayAsText(),
        ]);
        $this->renderForm($assignment, []);
    }

    public function store(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $assignment = LockerAssignmentRules::normalize($_POST);
        $lockerId = RequestGuard::positiveId($assignment['locker_id']);
        $memberId = RequestGuard::positiveId($assignment['member_id']);

        $errors = LockerAssignmentRules::validate(
            $assignment,
            $lockerId === null ? null : $this->lockers->findWithState($lockerId),
            $memberId === null ? null : $this->findMember($memberId),
            $memberId !== null && $this->assignments->memberHasActiveLocker($memberId),
            $this->today
        );

        if ($errors === [] && $this->assignments->create($assignment) === null) {
            $errors = ['locker_id' => self::CONCURRENT_CHANGE_MESSAGE];
        }
        if ($errors === []) {
            $this->redirect(self::LIST_URL, 'success=assigned');
        }

        $this->renderForm($assignment, $errors);
    }

    public function release(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $assignmentId = RequestGuard::positiveId($_POST['id'] ?? null);
        $assignment = $assignmentId === null ? null : $this->assignments->find($assignmentId);

        $blocker = LockerAssignmentRules::releaseBlocker($assignment);
        if ($blocker !== null) {
            $this->redirect(self::LIST_URL, 'error=' . $blocker);
        }
        if (!$this->assignments->release((int) $assignmentId, $this->todayAsText())) {
            $this->redirect(self::LIST_URL, 'error=assignment_already_released');
        }

        $this->redirect(self::LIST_URL, 'success=released');
    }

    public function history(): void
    {
        $lockerId = RequestGuard::positiveId($_GET['locker_id'] ?? null);
        $locker = $lockerId === null ? null : $this->lockers->findWithState($lockerId);
        if ($locker === null) {
            $this->redirect(self::LOCKERS_URL, 'error=not_found');
        }

        $history = $this->assignments->getHistoryForLocker((int) $lockerId);
        require __DIR__ . '/../views/locker_assignments/history.php';
    }

    private function findMember(int $memberId): ?array
    {
        $member = $this->members->getById($memberId);

        return is_array($member) ? $member : null;
    }

    private function todayAsText(): string
    {
        return $this->today->format(LockerAssignmentRules::DATE_FORMAT);
    }

    private function renderForm(array $assignment, array $errors): void
    {
        if ($errors !== []) {
            http_response_code(self::UNPROCESSABLE_ENTITY);
        }
        $availableLockers = $this->assignments->getAvailableLockers();
        $eligibleMembers = $this->assignments->getEligibleMembers();
        $today = $this->todayAsText();
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/locker_assignments/create.php';
    }

    private function redirect(string $url, string $query): never
    {
        header('Location: ' . $url . '&' . $query);
        exit;
    }
}
