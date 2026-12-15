<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use Routine;

final class RoutineModelTest extends DatabaseTestCase
{
    private Routine $routines;

    protected function setUp(): void
    {
        parent::setUp();
        $this->routines = new Routine($this->connection);
    }

    private function newRoutine(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Prueba rutina',
            'goal' => 'strength',
            'level' => 'beginner',
            'days_per_week' => '3',
            'member_id' => '',
        ], $overrides);
    }

    private function exerciseOnDay(int $day, string $name = 'Sentadilla'): array
    {
        return [
            'day_number' => (string) $day,
            'exercise' => $name,
            'sets' => '4',
            'reps' => '8',
            'rest_seconds' => '90',
        ];
    }

    public function testCreatedRoutineHasItsDataAndNoMember(): void
    {
        $id = $this->routines->create($this->newRoutine());

        $routine = $this->routines->find($id);

        $this->assertSame('Prueba rutina', $routine['name']);
        $this->assertSame('strength', $routine['goal']);
        $this->assertSame(3, $routine['days_per_week']);
        $this->assertNull($routine['member_id']);
        $this->assertNull($routine['member_name']);
    }

    public function testRoutineCanBelongToAMember(): void
    {
        $memberId = $this->insertMember('rutina@prueba.test');

        $id = $this->routines->create($this->newRoutine(['member_id' => (string) $memberId]));

        $this->assertSame('Miembro de prueba', $this->routines->find($id)['member_name']);
    }

    public function testExerciseIsAddedOnlyOnADayTheRoutineHas(): void
    {
        $id = $this->routines->create($this->newRoutine());

        $this->assertTrue($this->routines->addExercise($id, $this->exerciseOnDay(3)));
        $this->assertFalse($this->routines->addExercise($id, $this->exerciseOnDay(4)));
        $this->assertCount(1, $this->routines->exercises($id));
    }

    public function testExercisesAreListedByDay(): void
    {
        $id = $this->routines->create($this->newRoutine());
        $this->routines->addExercise($id, $this->exerciseOnDay(2, 'Peso muerto'));
        $this->routines->addExercise($id, $this->exerciseOnDay(1, 'Sentadilla'));

        $exercises = $this->routines->exercises($id);

        $this->assertSame(['Sentadilla', 'Peso muerto'], array_column($exercises, 'exercise'));
        $this->assertSame(2, $this->routines->highestExerciseDay($id));
    }

    public function testHighestExerciseDayIsZeroWithoutExercises(): void
    {
        $id = $this->routines->create($this->newRoutine());

        $this->assertSame(0, $this->routines->highestExerciseDay($id));
    }

    public function testDaysCannotBeReducedBelowAnExistingExercise(): void
    {
        $id = $this->routines->create($this->newRoutine());
        $this->routines->addExercise($id, $this->exerciseOnDay(3));

        $this->assertFalse($this->routines->update($id, $this->newRoutine(['days_per_week' => '2'])));
        $this->assertSame(3, $this->routines->find($id)['days_per_week']);

        $this->assertTrue($this->routines->update($id, $this->newRoutine(['name' => 'Prueba editada'])));
        $this->assertSame('Prueba editada', $this->routines->find($id)['name']);
    }

    public function testRemoveExerciseOnlyRemovesFromItsRoutine(): void
    {
        $id = $this->routines->create($this->newRoutine());
        $otherId = $this->routines->create($this->newRoutine(['name' => 'Otra rutina de prueba']));
        $this->routines->addExercise($id, $this->exerciseOnDay(1));
        $exerciseId = (int) $this->routines->exercises($id)[0]['id'];

        $this->assertFalse($this->routines->removeExercise($otherId, $exerciseId));
        $this->assertTrue($this->routines->removeExercise($id, $exerciseId));
        $this->assertSame([], $this->routines->exercises($id));
    }

    public function testDeletingARoutineRemovesItsExercises(): void
    {
        $id = $this->routines->create($this->newRoutine());
        $this->routines->addExercise($id, $this->exerciseOnDay(1));

        $this->assertTrue($this->routines->delete($id));
        $this->assertNull($this->routines->find($id));
        $this->assertSame([], $this->routines->exercises($id));
    }

    public function testListShowsExerciseCountAndMemberName(): void
    {
        $memberId = $this->insertMember('lista.rutina@prueba.test');
        $id = $this->routines->create($this->newRoutine(['member_id' => (string) $memberId]));
        $this->routines->addExercise($id, $this->exerciseOnDay(1));
        $this->routines->addExercise($id, $this->exerciseOnDay(2));

        $rows = array_column($this->routines->getAllWithSummary(), null, 'id');

        $this->assertSame(2, $rows[$id]['exercise_count']);
        $this->assertSame('Miembro de prueba', $rows[$id]['member_name']);
    }

    public function testDeletingTheMemberKeepsTheRoutineAsGeneral(): void
    {
        $memberId = $this->insertMember('borrado.rutina@prueba.test');
        $id = $this->routines->create($this->newRoutine(['member_id' => (string) $memberId]));

        $this->connection->prepare('DELETE FROM members WHERE id = :id')->execute(['id' => $memberId]);

        $this->assertNull($this->routines->find($id)['member_id']);
    }
}
