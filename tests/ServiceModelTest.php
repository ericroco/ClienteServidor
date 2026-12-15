<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use Service;

final class ServiceModelTest extends DatabaseTestCase
{
    private Service $services;

    protected function setUp(): void
    {
        parent::setUp();
        $this->services = new Service($this->connection);
    }

    private function newService(string $name, array $overrides = []): array
    {
        return array_merge([
            'name' => $name,
            'category' => 'training',
            'description' => '',
            'price' => '9.90',
            'duration_minutes' => '30',
        ], $overrides);
    }

    public function testCreatedServiceIsActiveWithItsData(): void
    {
        $id = $this->services->create($this->newService('Prueba crear'));

        $service = $this->services->find($id);

        $this->assertSame('Prueba crear', $service['name']);
        $this->assertSame('training', $service['category']);
        $this->assertSame('9.90', $service['price']);
        $this->assertSame(30, $service['duration_minutes']);
        $this->assertNull($service['description']);
        $this->assertTrue($service['active']);
    }

    public function testListShowsActiveServicesFirst(): void
    {
        $inactive = $this->services->create($this->newService('AAA prueba inactivo'));
        $this->services->setActive($inactive, false);
        $this->services->create($this->newService('ZZZ prueba activo'));

        $names = array_column($this->services->getAll(), 'name');

        $this->assertLessThan(
            array_search('AAA prueba inactivo', $names, true),
            array_search('ZZZ prueba activo', $names, true)
        );
    }

    public function testNameExistsIgnoresCaseAndTheServiceBeingEdited(): void
    {
        $id = $this->services->create($this->newService('Prueba nombre'));

        $this->assertTrue($this->services->nameExists('PRUEBA NOMBRE'));
        $this->assertFalse($this->services->nameExists('Prueba nombre', $id));
        $this->assertFalse($this->services->nameExists('Otro nombre de prueba'));
    }

    public function testUpdateChangesTheEditableFields(): void
    {
        $id = $this->services->create($this->newService('Prueba editar'));

        $this->services->update($id, $this->newService('Prueba editada', [
            'category' => 'nutrition',
            'description' => 'Con informe',
            'price' => '20',
            'duration_minutes' => '90',
        ]));
        $service = $this->services->find($id);

        $this->assertSame('Prueba editada', $service['name']);
        $this->assertSame('nutrition', $service['category']);
        $this->assertSame('Con informe', $service['description']);
        $this->assertSame('20.00', $service['price']);
        $this->assertSame(90, $service['duration_minutes']);
    }

    public function testAnActiveServiceIsNotDeletedButAnInactiveOneIs(): void
    {
        $id = $this->services->create($this->newService('Prueba eliminar'));

        $this->assertFalse($this->services->deleteIfInactive($id));
        $this->assertNotNull($this->services->find($id));

        $this->assertTrue($this->services->setActive($id, false));
        $this->assertTrue($this->services->deleteIfInactive($id));
        $this->assertNull($this->services->find($id));
    }

    public function testSampleCatalogHasActiveAndInactiveServices(): void
    {
        $states = array_column($this->services->getAll(), 'active', 'name');

        $this->assertTrue($states['Entrenamiento personal']);
        $this->assertFalse($states['Masaje deportivo']);
    }
}
