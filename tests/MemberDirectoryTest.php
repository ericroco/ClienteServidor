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

    public function testFindReturnsTheStatusOrNull(): void
    {
        $inactiveId = $this->insertMember('estado.directorio@prueba.test', 'suspended');
        $directory = new MemberDirectory($this->connection);

        $this->assertSame('suspended', $directory->find($inactiveId)['status']);
        $this->assertNull($directory->find(999999));
    }
}
