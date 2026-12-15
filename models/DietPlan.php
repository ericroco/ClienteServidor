<?php

require_once __DIR__ . '/../config/database.php';

class DietPlan
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    public function getAllWithSummary(): array
    {
        $statement = $this->db->prepare(
            'SELECT p.*, m.name AS member_name, COUNT(d.id) AS meal_count
             FROM diet_plans p
             JOIN members m ON m.id = p.member_id
             LEFT JOIN diet_meals d ON d.plan_id = p.id
             GROUP BY p.id, m.name
             ORDER BY p.week_start DESC, m.name'
        );
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT p.*, m.name AS member_name
             FROM diet_plans p
             JOIN members m ON m.id = p.member_id
             WHERE p.id = :id'
        );
        $statement->execute(['id' => $id]);
        $plan = $statement->fetch(PDO::FETCH_ASSOC);

        return $plan === false ? null : $plan;
    }

    public function planExists(int $memberId, string $weekStart): bool
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM diet_plans WHERE member_id = :member_id AND week_start = :week_start'
        );
        $statement->execute(['member_id' => $memberId, 'week_start' => $weekStart]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function create(array $plan): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO diet_plans (member_id, week_start, daily_calorie_target)
             VALUES (:member_id, :week_start, :daily_calorie_target)
             RETURNING id'
        );
        $statement->execute([
            'member_id' => (int) $plan['member_id'],
            'week_start' => $plan['week_start'],
            'daily_calorie_target' => (int) $plan['daily_calorie_target'],
        ]);

        return (int) $statement->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM diet_plans WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    public function meals(int $planId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM diet_meals WHERE plan_id = :plan_id ORDER BY day_number, id'
        );
        $statement->execute(['plan_id' => $planId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveMeal(int $planId, array $meal): bool
    {
        $statement = $this->db->prepare(
            'INSERT INTO diet_meals (plan_id, day_number, meal_type, description, calories)
             VALUES (:plan_id, :day_number, :meal_type, :description, :calories)
             ON CONFLICT (plan_id, day_number, meal_type)
             DO UPDATE SET description = EXCLUDED.description, calories = EXCLUDED.calories'
        );
        $statement->execute([
            'plan_id' => $planId,
            'day_number' => (int) $meal['day_number'],
            'meal_type' => $meal['meal_type'],
            'description' => $meal['description'],
            'calories' => (int) $meal['calories'],
        ]);

        return $statement->rowCount() === 1;
    }

    public function removeMeal(int $planId, int $mealId): bool
    {
        $statement = $this->db->prepare('DELETE FROM diet_meals WHERE id = :id AND plan_id = :plan_id');
        $statement->execute(['id' => $mealId, 'plan_id' => $planId]);

        return $statement->rowCount() === 1;
    }
}
