<?php

final class RoutineRules
{
    public const GOAL_LABELS = [
        'strength' => 'Fuerza',
        'hypertrophy' => 'Masa muscular',
        'endurance' => 'Resistencia',
        'weight_loss' => 'Bajar de peso',
        'mobility' => 'Movilidad',
    ];

    public const LEVEL_LABELS = [
        'beginner' => 'Principiante',
        'intermediate' => 'Intermedio',
        'advanced' => 'Avanzado',
    ];

    public const NAME_MAX_LENGTH = 60;
    public const EXERCISE_MAX_LENGTH = 60;
    public const DAYS_MIN = 1;
    public const DAYS_MAX = 7;
    public const SETS_MIN = 1;
    public const SETS_MAX = 10;
    public const REPS_MIN = 1;
    public const REPS_MAX = 100;
    public const REST_MIN = 0;
    public const REST_MAX = 600;

    private const ROUTINE_FIELDS = ['name', 'goal', 'level', 'days_per_week', 'member_id'];
    private const EXERCISE_FIELDS = ['day_number', 'exercise', 'sets', 'reps', 'rest_seconds'];

    public static function normalize(array $input): array
    {
        return self::textFields($input, self::ROUTINE_FIELDS);
    }

    public static function validate(array $routine, ?array $member, int $highestExerciseDay = 0): array
    {
        return FieldRules::onlyErrors([
            'name' => FieldRules::requiredText($routine['name'], self::NAME_MAX_LENGTH),
            'goal' => FieldRules::choice($routine['goal'], self::GOAL_LABELS),
            'level' => FieldRules::choice($routine['level'], self::LEVEL_LABELS),
            'days_per_week' => self::daysError($routine['days_per_week'], $highestExerciseDay),
            'member_id' => self::memberError($routine['member_id'], $member),
        ]);
    }

    public static function normalizeExercise(array $input): array
    {
        return self::textFields($input, self::EXERCISE_FIELDS);
    }

    public static function validateExercise(array $exercise, int $daysPerWeek): array
    {
        return FieldRules::onlyErrors([
            'day_number' => FieldRules::wholeNumber($exercise['day_number'], self::DAYS_MIN, $daysPerWeek),
            'exercise' => FieldRules::requiredText($exercise['exercise'], self::EXERCISE_MAX_LENGTH),
            'sets' => FieldRules::wholeNumber($exercise['sets'], self::SETS_MIN, self::SETS_MAX),
            'reps' => FieldRules::wholeNumber($exercise['reps'], self::REPS_MIN, self::REPS_MAX),
            'rest_seconds' => FieldRules::wholeNumber($exercise['rest_seconds'], self::REST_MIN, self::REST_MAX),
        ]);
    }

    private static function textFields(array $input, array $fields): array
    {
        $values = array_map(static fn (string $field): string => FieldRules::text($input, $field), $fields);

        return array_combine($fields, $values);
    }

    private static function daysError(string $days, int $highestExerciseDay): ?string
    {
        $error = FieldRules::wholeNumber($days, self::DAYS_MIN, self::DAYS_MAX);
        if ($error !== null || (int) $days >= $highestExerciseDay) {
            return $error;
        }

        return sprintf(
            'La rutina tiene ejercicios hasta el día %d: quítelos antes de bajar los días',
            $highestExerciseDay
        );
    }

    private static function memberError(string $memberId, ?array $member): ?string
    {
        if ($memberId === '') {
            return null;
        }
        if ($member === null) {
            return 'El miembro no existe';
        }

        return ($member['status'] ?? '') === 'active' ? null : 'Solo se asignan rutinas a miembros activos';
    }
}
