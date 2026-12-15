<?php

final class DietRules
{
    public const DAY_LABELS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    public const MEAL_LABELS = [
        'breakfast' => 'Desayuno',
        'morning_snack' => 'Media mañana',
        'lunch' => 'Almuerzo',
        'afternoon_snack' => 'Media tarde',
        'dinner' => 'Cena',
    ];

    public const TARGET_MIN = 1000;
    public const TARGET_MAX = 5000;
    public const DESCRIPTION_MAX_LENGTH = 200;
    public const CALORIES_MIN = 0;
    public const CALORIES_MAX = 3000;

    private const MONDAY = 1;
    private const DISPLAY_DATE_FORMAT = 'd/m/Y';
    private const PLAN_FIELDS = ['member_id', 'week_start', 'daily_calorie_target'];
    private const MEAL_FIELDS = ['day_number', 'meal_type', 'description', 'calories'];

    public static function normalize(array $input): array
    {
        return self::textFields($input, self::PLAN_FIELDS);
    }

    public static function validate(array $plan, ?array $member): array
    {
        return FieldRules::onlyErrors([
            'member_id' => self::memberError($plan['member_id'], $member),
            'week_start' => self::weekStartError($plan['week_start']),
            'daily_calorie_target' => FieldRules::wholeNumber(
                $plan['daily_calorie_target'],
                self::TARGET_MIN,
                self::TARGET_MAX
            ),
        ]);
    }

    public static function mondayOf(DateTimeImmutable $date): DateTimeImmutable
    {
        $daysSinceMonday = (int) $date->format('N') - self::MONDAY;

        return $date->modify(sprintf('-%d days', $daysSinceMonday));
    }

    public static function weekLabel(string $weekStart): string
    {
        $monday = FieldRules::date($weekStart);
        if ($monday === null) {
            return $weekStart;
        }

        return sprintf(
            'del %s al %s',
            $monday->format(self::DISPLAY_DATE_FORMAT),
            $monday->modify(sprintf('+%d days', count(self::DAY_LABELS) - 1))->format(self::DISPLAY_DATE_FORMAT)
        );
    }

    public static function normalizeMeal(array $input): array
    {
        return self::textFields($input, self::MEAL_FIELDS);
    }

    public static function validateMeal(array $meal): array
    {
        return FieldRules::onlyErrors([
            'day_number' => FieldRules::wholeNumber($meal['day_number'], 1, count(self::DAY_LABELS)),
            'meal_type' => FieldRules::choice($meal['meal_type'], self::MEAL_LABELS),
            'description' => FieldRules::requiredText($meal['description'], self::DESCRIPTION_MAX_LENGTH),
            'calories' => FieldRules::wholeNumber($meal['calories'], self::CALORIES_MIN, self::CALORIES_MAX),
        ]);
    }

    public static function dailyTotals(array $meals): array
    {
        $totals = array_fill_keys(array_keys(self::DAY_LABELS), 0);
        foreach ($meals as $meal) {
            $totals[(int) $meal['day_number']] += (int) $meal['calories'];
        }

        return $totals;
    }

    public static function isOverTarget(int $dailyTotal, int $target): bool
    {
        return $dailyTotal > $target;
    }

    public static function mealGrid(array $meals): array
    {
        $grid = [];
        foreach ($meals as $meal) {
            $grid[(int) $meal['day_number']][$meal['meal_type']] = $meal;
        }

        return $grid;
    }

    private static function textFields(array $input, array $fields): array
    {
        $values = array_map(static fn (string $field): string => FieldRules::text($input, $field), $fields);

        return array_combine($fields, $values);
    }

    private static function memberError(string $memberId, ?array $member): ?string
    {
        if ($memberId === '') {
            return 'Elija un miembro';
        }
        if ($member === null) {
            return 'El miembro no existe';
        }

        return ($member['status'] ?? '') === 'active' ? null : 'Solo se arman dietas para miembros activos';
    }

    private static function weekStartError(string $weekStart): ?string
    {
        $date = FieldRules::date($weekStart);
        if ($date === null) {
            return 'Elija una fecha válida';
        }

        return (int) $date->format('N') === self::MONDAY ? null : 'La semana empieza en lunes';
    }
}
