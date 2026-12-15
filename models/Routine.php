<?php

require_once __DIR__ . '/../config/database.php';

class Routine
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    public function getAllWithSummary(): array
    {
        $statement = $this->db->prepare(
            'SELECT r.*, m.name AS member_name, COUNT(e.id) AS exercise_count
             FROM routines r
             LEFT JOIN members m ON m.id = r.member_id
             LEFT JOIN routine_exercises e ON e.routine_id = r.id
             GROUP BY r.id, m.name
             ORDER BY r.name'
        );
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT r.*, m.name AS member_name
             FROM routines r
             LEFT JOIN members m ON m.id = r.member_id
             WHERE r.id = :id'
        );
        $statement->execute(['id' => $id]);
        $routine = $statement->fetch(PDO::FETCH_ASSOC);

        return $routine === false ? null : $routine;
    }

    public function create(array $routine): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO routines (name, goal, level, days_per_week, member_id)
             VALUES (:name, :goal, :level, :days_per_week, :member_id)
             RETURNING id'
        );
        $statement->execute($this->storedFields($routine));

        return (int) $statement->fetchColumn();
    }

    public function update(int $id, array $routine): bool
    {
        $statement = $this->db->prepare(
            'UPDATE routines
             SET name = :name, goal = :goal, level = :level,
                 days_per_week = :days_per_week, member_id = :member_id
             WHERE id = :id
               AND NOT EXISTS (
                   SELECT 1 FROM routine_exercises
                   WHERE routine_id = :routine_id AND day_number > :new_days
               )'
        );
        $fields = $this->storedFields($routine);
        $statement->execute(['id' => $id, 'routine_id' => $id, 'new_days' => $fields['days_per_week']] + $fields);

        return $statement->rowCount() === 1;
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM routines WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    public function exercises(int $routineId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM routine_exercises WHERE routine_id = :routine_id ORDER BY day_number, id'
        );
        $statement->execute(['routine_id' => $routineId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function highestExerciseDay(int $routineId): int
    {
        $statement = $this->db->prepare(
            'SELECT COALESCE(MAX(day_number), 0) FROM routine_exercises WHERE routine_id = :routine_id'
        );
        $statement->execute(['routine_id' => $routineId]);

        return (int) $statement->fetchColumn();
    }

    public function addExercise(int $routineId, array $exercise): bool
    {
        $statement = $this->db->prepare(
            'INSERT INTO routine_exercises (routine_id, day_number, exercise, sets, reps, rest_seconds)
             SELECT r.id, CAST(:day_number AS INTEGER), CAST(:exercise AS VARCHAR),
                    CAST(:sets AS INTEGER), CAST(:reps AS INTEGER), CAST(:rest_seconds AS INTEGER)
             FROM routines r
             WHERE r.id = :routine_id AND r.days_per_week >= CAST(:day_limit AS INTEGER)'
        );
        $statement->execute([
            'routine_id' => $routineId,
            'day_number' => (int) $exercise['day_number'],
            'day_limit' => (int) $exercise['day_number'],
            'exercise' => $exercise['exercise'],
            'sets' => (int) $exercise['sets'],
            'reps' => (int) $exercise['reps'],
            'rest_seconds' => (int) $exercise['rest_seconds'],
        ]);

        return $statement->rowCount() === 1;
    }

    public function removeExercise(int $routineId, int $exerciseId): bool
    {
        $statement = $this->db->prepare(
            'DELETE FROM routine_exercises WHERE id = :id AND routine_id = :routine_id'
        );
        $statement->execute(['id' => $exerciseId, 'routine_id' => $routineId]);

        return $statement->rowCount() === 1;
    }

    private function storedFields(array $routine): array
    {
        return [
            'name' => $routine['name'],
            'goal' => $routine['goal'],
            'level' => $routine['level'],
            'days_per_week' => (int) $routine['days_per_week'],
            'member_id' => $routine['member_id'] === '' ? null : (int) $routine['member_id'],
        ];
    }
}
