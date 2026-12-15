<?php

class RoutineController
{
    private const LIST_URL = '/index.php?controller=routine&action=index';
    private const SHOW_URL = '/index.php?controller=routine&action=show';
    private const NEW_ROUTINE_DEFAULTS = ['goal' => 'strength', 'level' => 'beginner', 'days_per_week' => '3'];
    private const NEW_EXERCISE_DEFAULTS = ['day_number' => '1', 'sets' => '3', 'reps' => '10', 'rest_seconds' => '60'];
    private const DAY_NO_LONGER_EXISTS_MESSAGE = 'Ese día ya no existe en la rutina';
    private const UNPROCESSABLE_ENTITY = 422;

    private Routine $routines;
    private MemberDirectory $members;
    private CsrfToken $csrfToken;

    public function __construct()
    {
        $this->routines = new Routine();
        $this->members = new MemberDirectory();
        $this->csrfToken = CsrfToken::fromSession();
    }

    public function index(): void
    {
        $routines = $this->routines->getAllWithSummary();
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/routines/index.php';
    }

    public function create(): void
    {
        $this->renderForm('create', RoutineRules::normalize(self::NEW_ROUTINE_DEFAULTS), []);
    }

    public function store(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $routine = RoutineRules::normalize($_POST);
        $errors = $this->validate($routine, 0);

        if ($errors === []) {
            $this->redirectToShow($this->routines->create($routine), 'success=created');
        }

        $this->renderForm('create', $routine, $errors);
    }

    public function show(): void
    {
        $routine = $this->findRequestedRoutine($_GET['id'] ?? null);
        $this->renderShow($routine, RoutineRules::normalizeExercise(self::NEW_EXERCISE_DEFAULTS), []);
    }

    public function edit(): void
    {
        $existing = $this->findRequestedRoutine($_GET['id'] ?? null);
        $this->renderForm('edit', RoutineRules::normalize($existing), [], (int) $existing['id']);
    }

    public function update(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $routineId = (int) $this->findRequestedRoutine($_POST['id'] ?? null)['id'];
        $routine = RoutineRules::normalize($_POST);
        $errors = $this->validate($routine, $this->routines->highestExerciseDay($routineId));

        if ($errors === [] && $this->routines->update($routineId, $routine)) {
            $this->redirectToShow($routineId, 'success=updated');
        }
        if ($errors === []) {
            $errors = $this->validate($routine, $this->routines->highestExerciseDay($routineId));
        }
        if ($errors === []) {
            $this->redirectToList('error=not_found');
        }

        $this->renderForm('edit', $routine, $errors, $routineId);
    }

    public function delete(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $routineId = (int) $this->findRequestedRoutine($_POST['id'] ?? null)['id'];

        if (!$this->routines->delete($routineId)) {
            $this->redirectToList('error=not_found');
        }

        $this->redirectToList('success=deleted');
    }

    public function addExercise(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $routine = $this->findRequestedRoutine($_POST['routine_id'] ?? null);
        $exercise = RoutineRules::normalizeExercise($_POST);
        $errors = RoutineRules::validateExercise($exercise, (int) $routine['days_per_week']);

        if ($errors === [] && $this->routines->addExercise((int) $routine['id'], $exercise)) {
            $this->redirectToShow((int) $routine['id'], 'success=exercise_added');
        }
        if ($errors === []) {
            $errors = ['day_number' => self::DAY_NO_LONGER_EXISTS_MESSAGE];
        }

        $this->renderShow($routine, $exercise, $errors);
    }

    public function removeExercise(): void
    {
        RequestGuard::requirePostWithValidToken($this->csrfToken);
        $routineId = (int) $this->findRequestedRoutine($_POST['routine_id'] ?? null)['id'];
        $exerciseId = RequestGuard::positiveId($_POST['exercise_id'] ?? null);

        if ($exerciseId === null || !$this->routines->removeExercise($routineId, $exerciseId)) {
            $this->redirectToShow($routineId, 'error=not_found');
        }

        $this->redirectToShow($routineId, 'success=exercise_removed');
    }

    private function validate(array $routine, int $highestExerciseDay): array
    {
        $memberId = RequestGuard::positiveId($routine['member_id']);
        $member = $memberId === null ? null : $this->members->find($memberId);

        return RoutineRules::validate($routine, $member, $highestExerciseDay);
    }

    private function findRequestedRoutine(mixed $rawId): array
    {
        $id = RequestGuard::positiveId($rawId);
        $routine = $id === null ? null : $this->routines->find($id);
        if ($routine === null) {
            $this->redirectToList('error=not_found');
        }

        return $routine;
    }

    private function renderForm(string $view, array $routine, array $errors, ?int $routineId = null): void
    {
        if ($errors !== []) {
            http_response_code(self::UNPROCESSABLE_ENTITY);
        }
        $members = $this->members->active();
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/routines/' . $view . '.php';
    }

    private function renderShow(array $routine, array $exercise, array $errors): void
    {
        if ($errors !== []) {
            http_response_code(self::UNPROCESSABLE_ENTITY);
        }
        $exercisesByDay = [];
        foreach ($this->routines->exercises((int) $routine['id']) as $row) {
            $exercisesByDay[$row['day_number']][] = $row;
        }
        $csrfToken = $this->csrfToken->value();
        require __DIR__ . '/../views/routines/show.php';
    }

    private function redirectToShow(int $routineId, string $query): never
    {
        header('Location: ' . self::SHOW_URL . '&id=' . $routineId . '&' . $query);
        exit;
    }

    private function redirectToList(string $query): never
    {
        header('Location: ' . self::LIST_URL . '&' . $query);
        exit;
    }
}
