<?php

class AccessController
{
    private const LIST_URL = '/index.php?controller=access&action=index';
    private const UNIQUE_VIOLATION = '23505';
    private const FOREIGN_KEY_VIOLATION = '23503';
    private const MISSING_MEMBER_MESSAGE = 'El miembro no existe';
    private const HISTORY_LIMIT = 100;
    private const UNPROCESSABLE_ENTITY = 422;

    private AccessLog $accessLog;
    private MemberDirectory $members;
    private CsrfToken $csrfToken;
    private DateTimeImmutable $now;

    public function __construct()
    {
        $this->accessLog = new AccessLog();
        $this->members = new MemberDirectory();
        $this->csrfToken = CsrfToken::fromSession();
        $this->now = new DateTimeImmutable('now');
    }

    public function index(): void
    {
        $this->renderIndex(AccessRules::normalize([]), []);
    }

    public function store(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $entry = AccessRules::normalize($_POST);
        $memberId = RequestGuard::positiveId($entry['member_id']);
        $member = $memberId === null ? null : $this->members->find($memberId);
        $errors = AccessRules::validate($entry, $member);

        if ($errors === []) {
            $errors = $this->admitOrRecordRejection($member);
        }
        if ($errors === []) {
            $this->redirectToList('success=checked_in');
        }

        $this->renderIndex($entry, $errors);
    }

    public function checkOut(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $visitId = RequestGuard::positiveId($_POST['id'] ?? null);

        if ($visitId === null || !$this->accessLog->checkOut($visitId, AccessRules::timestamp($this->now))) {
            $this->redirectToList('error=not_inside');
        }

        $this->redirectToList('success=checked_out');
    }

    public function history(): void
    {
        $visits = $this->accessLog->recentVisits(self::HISTORY_LIMIT);
        $rejections = $this->accessLog->recentRejections(self::HISTORY_LIMIT);
        $historyLimit = self::HISTORY_LIMIT;
        $now = $this->now;
        require __DIR__ . '/../views/accesses/history.php';
    }

    private function admitOrRecordRejection(array $member): array
    {
        $memberId = (int) $member['id'];

        try {
            $reason = $this->rejectionReasonFor($member) ?? $this->checkInOrReason($memberId);
            if ($reason === null) {
                return [];
            }
            $this->accessLog->recordRejection($memberId, $reason, AccessRules::timestamp($this->now));
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== self::FOREIGN_KEY_VIOLATION) {
                throw $exception;
            }

            return ['member_id' => self::MISSING_MEMBER_MESSAGE];
        }

        return ['member_id' => AccessRules::rejectionMessage($reason, $member['name'])];
    }

    private function rejectionReasonFor(array $member): ?string
    {
        $memberId = (int) $member['id'];

        return AccessRules::rejectionReason(
            $member,
            $this->accessLog->membershipValidUntil($memberId, $this->now->format(AccessRules::DATE_FORMAT)),
            $this->accessLog->isInside($memberId),
            $this->now
        );
    }

    private function checkInOrReason(int $memberId): ?string
    {
        try {
            $this->accessLog->checkIn($memberId, AccessRules::timestamp($this->now));
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== self::UNIQUE_VIOLATION) {
                throw $exception;
            }

            return AccessRules::ALREADY_INSIDE;
        }

        return null;
    }

    private function renderIndex(array $entry, array $errors): void
    {
        if ($errors !== []) {
            http_response_code(self::UNPROCESSABLE_ENTITY);
        }
        $inside = $this->accessLog->inside();
        $members = $this->members->all();
        $now = $this->now;
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/accesses/index.php';
    }

    private function redirectToList(string $query): never
    {
        header('Location: ' . self::LIST_URL . '&' . $query);
        exit;
    }
}
