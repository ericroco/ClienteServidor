<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use DateTimeImmutable;
use DietRules;
use FieldRules;
use PHPUnit\Framework\TestCase;

final class DietRulesTest extends TestCase
{
    private const ACTIVE_MEMBER = ['id' => 3, 'status' => 'active'];

    private function validPlan(array $overrides = []): array
    {
        return array_merge([
            'member_id' => '3',
            'week_start' => '2026-12-14',
            'daily_calorie_target' => '2200',
        ], $overrides);
    }

    private function validMeal(array $overrides = []): array
    {
        return array_merge([
            'day_number' => '1',
            'meal_type' => 'breakfast',
            'description' => 'Avena con plátano',
            'calories' => '450',
        ], $overrides);
    }

    public function testNormalizeTrimsThePlanFields(): void
    {
        $plan = DietRules::normalize([
            'member_id' => ' 3 ',
            'week_start' => '2026-12-14 ',
            'daily_calorie_target' => ' 2200',
        ]);

        $this->assertSame($this->validPlan(), $plan);
    }

    public function testValidPlanHasNoErrors(): void
    {
        $this->assertSame([], DietRules::validate($this->validPlan(), self::ACTIVE_MEMBER));
    }

    public function testPlanNeedsAnExistingActiveMember(): void
    {
        $inactive = ['id' => 3, 'status' => 'suspended'];

        $this->assertSame('Elija un miembro', DietRules::validate($this->validPlan(['member_id' => '']), null)['member_id']);
        $this->assertSame('El miembro no existe', DietRules::validate($this->validPlan(), null)['member_id']);
        $this->assertSame(
            'Solo se arman dietas para miembros activos',
            DietRules::validate($this->validPlan(), $inactive)['member_id']
        );
    }

    public function testWeekMustStartOnAValidMonday(): void
    {
        $tuesday = $this->validPlan(['week_start' => '2026-12-15']);
        $notADate = $this->validPlan(['week_start' => '2026-02-30']);

        $this->assertSame('La semana empieza en lunes', DietRules::validate($tuesday, self::ACTIVE_MEMBER)['week_start']);
        $this->assertSame('Elija una fecha válida', DietRules::validate($notADate, self::ACTIVE_MEMBER)['week_start']);
    }

    public function testCalorieTargetMustBeInsideTheRange(): void
    {
        $errors = DietRules::validate($this->validPlan(['daily_calorie_target' => '900']), self::ACTIVE_MEMBER);

        $this->assertSame('Escriba un número entero entre 1000 y 5000', $errors['daily_calorie_target']);
    }

    public function testMondayOfAnyDateIsItsWeekStart(): void
    {
        $this->assertSame('2026-12-14', DietRules::mondayOf(new DateTimeImmutable('2026-12-20'))->format('Y-m-d'));
        $this->assertSame('2026-12-14', DietRules::mondayOf(new DateTimeImmutable('2026-12-14'))->format('Y-m-d'));
    }

    public function testWeekLabelShowsMondayToSunday(): void
    {
        $this->assertSame('del 14/12/2026 al 20/12/2026', DietRules::weekLabel('2026-12-14'));
        $this->assertSame('2026-99-99', DietRules::weekLabel('2026-99-99'));
    }

    public function testNormalizeMealTrimsFields(): void
    {
        $meal = DietRules::normalizeMeal([
            'day_number' => ' 1',
            'meal_type' => 'breakfast ',
            'description' => ' Avena con plátano ',
            'calories' => '450 ',
        ]);

        $this->assertSame($this->validMeal(), $meal);
    }

    public function testValidMealHasNoErrors(): void
    {
        $this->assertSame([], DietRules::validateMeal($this->validMeal()));
    }

    public function testEachMealFieldReportsItsOwnError(): void
    {
        $errors = DietRules::validateMeal([
            'day_number' => '8',
            'meal_type' => 'brunch',
            'description' => str_repeat('a', DietRules::DESCRIPTION_MAX_LENGTH + 1),
            'calories' => '3001',
        ]);

        $this->assertSame('Escriba un número entero entre 1 y 7', $errors['day_number']);
        $this->assertSame(FieldRules::INVALID_CHOICE_MESSAGE, $errors['meal_type']);
        $this->assertSame('Escriba hasta 200 caracteres', $errors['description']);
        $this->assertSame('Escriba un número entero entre 0 y 3000', $errors['calories']);
    }

    public function testDailyTotalsCoverTheSevenDays(): void
    {
        $meals = [
            ['day_number' => 1, 'calories' => 450],
            ['day_number' => 1, 'calories' => 700],
            ['day_number' => 3, 'calories' => 300],
        ];

        $this->assertSame([1 => 1150, 2 => 0, 3 => 300, 4 => 0, 5 => 0, 6 => 0, 7 => 0], DietRules::dailyTotals($meals));
    }

    public function testADayIsOverTargetOnlyAboveIt(): void
    {
        $this->assertTrue(DietRules::isOverTarget(2201, 2200));
        $this->assertFalse(DietRules::isOverTarget(2200, 2200));
    }

    public function testMealsAreIndexedByDayAndType(): void
    {
        $meal = ['day_number' => 2, 'meal_type' => 'lunch', 'calories' => 700];

        $this->assertSame([2 => ['lunch' => $meal]], DietRules::mealGrid([$meal]));
    }
}
