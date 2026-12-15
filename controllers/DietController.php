<?php

class DietController
{
    private const LIST_URL = '/index.php?controller=diet&action=index';
    private const SHOW_URL = '/index.php?controller=diet&action=show';
    private const UNIQUE_VIOLATION = '23505';
    private const FOREIGN_KEY_VIOLATION = '23503';
    private const DUPLICATE_WEEK_MESSAGE = 'El miembro ya tiene una dieta para esa semana';
    private const MISSING_MEMBER_MESSAGE = 'El miembro no existe';
    private const DEFAULT_CALORIE_TARGET = '2000';
    private const NEW_MEAL_DEFAULTS = ['day_number' => '1', 'meal_type' => 'breakfast'];
    private const UNPROCESSABLE_ENTITY = 422;

    private DietPlan $plans;
    private MemberDirectory $members;
    private CsrfToken $csrfToken;

    public function __construct()
    {
        $this->plans = new DietPlan();
        $this->members = new MemberDirectory();
        $this->csrfToken = CsrfToken::fromSession();
    }

    public function index(): void
    {
        $plans = $this->plans->getAllWithSummary();
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/diets/index.php';
    }

    public function create(): void
    {
        $plan = DietRules::normalize([
            'week_start' => DietRules::mondayOf(new DateTimeImmutable('today'))->format('Y-m-d'),
            'daily_calorie_target' => self::DEFAULT_CALORIE_TARGET,
        ]);
        $this->renderForm($plan, []);
    }

    public function store(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $plan = DietRules::normalize($_POST);
        $errors = $this->validate($plan);

        if ($errors === []) {
            $errors = $this->createWithWeekCheck($plan);
        }

        $this->renderForm($plan, $errors);
    }

    public function show(): void
    {
        $plan = $this->findRequestedPlan($_GET['id'] ?? null);
        $this->renderShow($plan, DietRules::normalizeMeal(self::NEW_MEAL_DEFAULTS), []);
    }

    public function saveMeal(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $plan = $this->findRequestedPlan($_POST['plan_id'] ?? null);
        $meal = DietRules::normalizeMeal($_POST);
        $errors = DietRules::validateMeal($meal);

        if ($errors === [] && $this->plans->saveMeal((int) $plan['id'], $meal)) {
            $this->redirectToShow((int) $plan['id'], 'success=meal_saved');
        }

        $this->renderShow($plan, $meal, $errors);
    }

    public function removeMeal(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $planId = (int) $this->findRequestedPlan($_POST['plan_id'] ?? null)['id'];
        $mealId = RequestGuard::positiveId($_POST['meal_id'] ?? null);

        if ($mealId === null || !$this->plans->removeMeal($planId, $mealId)) {
            $this->redirectToShow($planId, 'error=not_found');
        }

        $this->redirectToShow($planId, 'success=meal_removed');
    }

    public function delete(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $planId = (int) $this->findRequestedPlan($_POST['id'] ?? null)['id'];

        if (!$this->plans->delete($planId)) {
            $this->redirectToList('error=not_found');
        }

        $this->redirectToList('success=deleted');
    }

    private function validate(array $plan): array
    {
        $memberId = RequestGuard::positiveId($plan['member_id']);
        $member = $memberId === null ? null : $this->members->find($memberId);
        $errors = DietRules::validate($plan, $member);

        if ($errors === [] && $this->plans->planExists((int) $plan['member_id'], $plan['week_start'])) {
            $errors['week_start'] = self::DUPLICATE_WEEK_MESSAGE;
        }

        return $errors;
    }

    private function createWithWeekCheck(array $plan): array
    {
        try {
            $planId = $this->plans->create($plan);
        } catch (PDOException $exception) {
            return match ((string) $exception->getCode()) {
                self::UNIQUE_VIOLATION => ['week_start' => self::DUPLICATE_WEEK_MESSAGE],
                self::FOREIGN_KEY_VIOLATION => ['member_id' => self::MISSING_MEMBER_MESSAGE],
                default => throw $exception,
            };
        }

        $this->redirectToShow($planId, 'success=created');
    }

    private function findRequestedPlan(mixed $rawId): array
    {
        $id = RequestGuard::positiveId($rawId);
        $plan = $id === null ? null : $this->plans->find($id);
        if ($plan === null) {
            $this->redirectToList('error=not_found');
        }

        return $plan;
    }

    private function renderForm(array $plan, array $errors): void
    {
        if ($errors !== []) {
            http_response_code(self::UNPROCESSABLE_ENTITY);
        }
        $members = $this->members->active();
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/diets/create.php';
    }

    private function renderShow(array $plan, array $meal, array $errors): void
    {
        if ($errors !== []) {
            http_response_code(self::UNPROCESSABLE_ENTITY);
        }
        $meals = $this->plans->meals((int) $plan['id']);
        $mealGrid = DietRules::mealGrid($meals);
        $dailyTotals = DietRules::dailyTotals($meals);
        $target = (int) $plan['daily_calorie_target'];
        $daysOverTarget = array_keys(array_filter(
            $dailyTotals,
            static fn (int $total): bool => DietRules::isOverTarget($total, $target)
        ));
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/diets/show.php';
    }

    private function redirectToShow(int $planId, string $query): never
    {
        header('Location: ' . self::SHOW_URL . '&id=' . $planId . '&' . $query);
        exit;
    }

    private function redirectToList(string $query): never
    {
        header('Location: ' . self::LIST_URL . '&' . $query);
        exit;
    }
}
