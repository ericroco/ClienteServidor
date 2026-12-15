<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use DietPlan;
use PDOException;

final class DietPlanModelTest extends DatabaseTestCase
{
    private const WEEK = '2030-01-07';

    private DietPlan $plans;

    protected function setUp(): void
    {
        parent::setUp();
        $this->plans = new DietPlan($this->connection);
    }

    private function newPlanFor(int $memberId, string $weekStart = self::WEEK): int
    {
        return $this->plans->create([
            'member_id' => (string) $memberId,
            'week_start' => $weekStart,
            'daily_calorie_target' => '2000',
        ]);
    }

    private function meal(int $day, string $type, int $calories, string $description = 'Comida de prueba'): array
    {
        return [
            'day_number' => (string) $day,
            'meal_type' => $type,
            'description' => $description,
            'calories' => (string) $calories,
        ];
    }

    public function testCreatedPlanHasItsMemberAndWeek(): void
    {
        $memberId = $this->insertMember('plan.dieta@prueba.test');

        $plan = $this->plans->find($this->newPlanFor($memberId));

        $this->assertSame('Miembro de prueba', $plan['member_name']);
        $this->assertSame(self::WEEK, $plan['week_start']);
        $this->assertSame(2000, $plan['daily_calorie_target']);
    }

    public function testPlanExistsForTheSameMemberAndWeek(): void
    {
        $memberId = $this->insertMember('existe.dieta@prueba.test');
        $this->newPlanFor($memberId);

        $this->assertTrue($this->plans->planExists($memberId, self::WEEK));
        $this->assertFalse($this->plans->planExists($memberId, '2030-01-14'));
    }

    public function testTheDatabaseRejectsASecondPlanForTheSameWeek(): void
    {
        $memberId = $this->insertMember('repetida.dieta@prueba.test');
        $this->newPlanFor($memberId);

        $this->expectException(PDOException::class);
        $this->newPlanFor($memberId);
    }

    public function testTheDatabaseRejectsAWeekThatDoesNotStartOnMonday(): void
    {
        $memberId = $this->insertMember('martes.dieta@prueba.test');

        $this->expectException(PDOException::class);
        $this->newPlanFor($memberId, '2030-01-08');
    }

    public function testSavingTheSameDayAndMealReplacesIt(): void
    {
        $planId = $this->newPlanFor($this->insertMember('reemplazo.dieta@prueba.test'));

        $this->assertTrue($this->plans->saveMeal($planId, $this->meal(1, 'lunch', 600, 'Arroz con pollo')));
        $this->assertTrue($this->plans->saveMeal($planId, $this->meal(1, 'lunch', 650, 'Lentejas')));
        $meals = $this->plans->meals($planId);

        $this->assertCount(1, $meals);
        $this->assertSame('Lentejas', $meals[0]['description']);
        $this->assertSame(650, $meals[0]['calories']);
    }

    public function testRemoveMealOnlyRemovesFromItsPlan(): void
    {
        $planId = $this->newPlanFor($this->insertMember('quitar.dieta@prueba.test'));
        $otherPlanId = $this->newPlanFor($this->insertMember('otro.dieta@prueba.test'));
        $this->plans->saveMeal($planId, $this->meal(2, 'dinner', 500));
        $mealId = (int) $this->plans->meals($planId)[0]['id'];

        $this->assertFalse($this->plans->removeMeal($otherPlanId, $mealId));
        $this->assertTrue($this->plans->removeMeal($planId, $mealId));
        $this->assertSame([], $this->plans->meals($planId));
    }

    public function testListCountsTheMealsOfEachPlan(): void
    {
        $planId = $this->newPlanFor($this->insertMember('lista.dieta@prueba.test'));
        $this->plans->saveMeal($planId, $this->meal(1, 'breakfast', 400));
        $this->plans->saveMeal($planId, $this->meal(1, 'dinner', 500));

        $rows = array_column($this->plans->getAllWithSummary(), null, 'id');

        $this->assertSame(2, $rows[$planId]['meal_count']);
    }

    public function testDeletingAPlanRemovesItsMeals(): void
    {
        $planId = $this->newPlanFor($this->insertMember('borrar.dieta@prueba.test'));
        $this->plans->saveMeal($planId, $this->meal(1, 'breakfast', 400));

        $this->assertTrue($this->plans->delete($planId));
        $this->assertNull($this->plans->find($planId));
        $this->assertSame([], $this->plans->meals($planId));
    }
}
