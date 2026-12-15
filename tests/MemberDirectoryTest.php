<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use MemberDirectory;

final class MemberDirectoryTest extends DatabaseTestCase
{
    public function testActiveListsOnlyActiveMembers(): void
    {
        $activeId = $this->insertMember('activo.directorio@prueba.test');
        $inactiveId = $this->insertMember('inactivo.directorio@prueba.test', 'inactive');

        $ids = array_column((new MemberDirectory($this->connection))->active(), 'id');

        $this->assertContains($activeId, $ids);
        $this->assertNotContains($inactiveId, $ids);
    }

    public function testAllListsEveryMemberWithItsStatus(): void
    {
        $activeId = $this->insertMember('todos.activo@prueba.test');
        $suspendedId = $this->insertMember('todos.suspendido@prueba.test', 'suspended');

        $members = array_column((new MemberDirectory($this->connection))->all(), null, 'id');

        $this->assertSame('active', $members[$activeId]['status']);
        $this->assertSame('suspended', $members[$suspendedId]['status']);
    }

    public function testFindReturnsTheStatusOrNull(): void
    {
        $inactiveId = $this->insertMember('estado.directorio@prueba.test', 'suspended');
        $directory = new MemberDirectory($this->connection);

        $this->assertSame('suspended', $directory->find($inactiveId)['status']);
        $this->assertNull($directory->find(999999));
    }
}
