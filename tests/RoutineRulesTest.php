<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use FieldRules;
use PHPUnit\Framework\TestCase;
use RoutineRules;

final class RoutineRulesTest extends TestCase
{
    private const ACTIVE_MEMBER = ['id' => 7, 'status' => 'active'];

    private function validRoutine(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Fuerza 3 días',
            'goal' => 'strength',
            'level' => 'beginner',
            'days_per_week' => '3',
            'member_id' => '',
        ], $overrides);
    }

    private function validExercise(array $overrides = []): array
    {
        return array_merge([
            'day_number' => '2',
            'exercise' => 'Sentadilla',
            'sets' => '4',
            'reps' => '8',
            'rest_seconds' => '90',
        ], $overrides);
    }

    public function testNormalizeTrimsTheRoutineFields(): void
    {
        $routine = RoutineRules::normalize([
            'name' => ' Fuerza 3 días ',
            'goal' => 'strength ',
            'level' => ' beginner',
            'days_per_week' => ' 3 ',
            'member_id' => ['7'],
        ]);

        $this->assertSame($this->validRoutine(), $routine);
    }

    public function testGeneralRoutineWithoutMemberIsValid(): void
    {
        $this->assertSame([], RoutineRules::validate($this->validRoutine(), null));
    }

    public function testRoutineForAnActiveMemberIsValid(): void
    {
        $routine = $this->validRoutine(['member_id' => '7']);

        $this->assertSame([], RoutineRules::validate($routine, self::ACTIVE_MEMBER));
    }

    public function testMemberMustExistAndBeActive(): void
    {
        $routine = $this->validRoutine(['member_id' => '99']);
        $inactive = ['id' => 99, 'status' => 'inactive'];

        $this->assertSame('El miembro no existe', RoutineRules::validate($routine, null)['member_id']);
        $this->assertSame(
            'Solo se asignan rutinas a miembros activos',
            RoutineRules::validate($routine, $inactive)['member_id']
        );
    }

    public function testEachRoutineFieldReportsItsOwnError(): void
    {
        $errors = RoutineRules::validate([
            'name' => '',
            'goal' => 'yoga',
            'level' => 'pro',
            'days_per_week' => '8',
            'member_id' => '',
        ], null);

        $this->assertSame(FieldRules::REQUIRED_MESSAGE, $errors['name']);
        $this->assertSame(FieldRules::INVALID_CHOICE_MESSAGE, $errors['goal']);
        $this->assertSame(FieldRules::INVALID_CHOICE_MESSAGE, $errors['level']);
        $this->assertSame('Escriba un número entero entre 1 y 7', $errors['days_per_week']);
    }

    public function testDaysCannotDropBelowTheHighestExerciseDay(): void
    {
        $twoDays = $this->validRoutine(['days_per_week' => '2']);

        $this->assertSame(
            'La rutina tiene ejercicios hasta el día 3: quítelos antes de bajar los días',
            RoutineRules::validate($twoDays, null, 3)['days_per_week']
        );
        $this->assertSame([], RoutineRules::validate($twoDays, null, 2));
    }

    public function testNormalizeExerciseTrimsFields(): void
    {
        $exercise = RoutineRules::normalizeExercise([
            'day_number' => ' 2',
            'exercise' => ' Sentadilla ',
            'sets' => '4 ',
            'reps' => ' 8',
            'rest_seconds' => ' 90 ',
        ]);

        $this->assertSame($this->validExercise(), $exercise);
    }

    public function testValidExerciseHasNoErrors(): void
    {
        $this->assertSame([], RoutineRules::validateExercise($this->validExercise(), 3));
    }

    public function testExerciseDayMustBeOneOfTheRoutineDays(): void
    {
        $errors = RoutineRules::validateExercise($this->validExercise(['day_number' => '4']), 3);

        $this->assertSame('Escriba un número entero entre 1 y 3', $errors['day_number']);
    }

    public function testExerciseRangesAreChecked(): void
    {
        $errors = RoutineRules::validateExercise([
            'day_number' => '1',
            'exercise' => '',
            'sets' => '0',
            'reps' => '101',
            'rest_seconds' => '601',
        ], 3);

        $this->assertSame(FieldRules::REQUIRED_MESSAGE, $errors['exercise']);
        $this->assertSame('Escriba un número entero entre 1 y 10', $errors['sets']);
        $this->assertSame('Escriba un número entero entre 1 y 100', $errors['reps']);
        $this->assertSame('Escriba un número entero entre 0 y 600', $errors['rest_seconds']);
    }
}
