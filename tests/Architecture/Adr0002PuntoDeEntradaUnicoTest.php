<?php

declare(strict_types=1);

namespace Gimnasio\Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class Adr0002PuntoDeEntradaUnicoTest extends TestCase
{
    private const SUPERGLOBALS = ['$_GET', '$_POST', '$_REQUEST', '$_SESSION', '$_COOKIE', '$_SERVER', '$_FILES'];

    private const OUTPUT_TOKENS = [T_ECHO, T_PRINT, T_INLINE_HTML, T_OPEN_TAG_WITH_ECHO];

    public function testElMapaDeControladoresNoEstaVacio(): void
    {
        $this->assertGreaterThanOrEqual(5, count(ProjectSources::controllerMap()));
    }

    public function testCadaControladorDelMapaExisteYTieneEnlaceEnElMenu(): void
    {
        $menu = ProjectSources::read('views/layouts/header.php');
        $violations = [];

        foreach (ProjectSources::controllerMap() as $name => $class) {
            if (!ProjectSources::exists('controllers/' . $class . '.php') || !class_exists($class)) {
                $violations[] = sprintf('%s apunta a %s, que no existe en controllers/', $name, $class);
                continue;
            }
            if (!str_contains($menu, 'controller=' . $name . '&action=index')) {
                $violations[] = sprintf('%s no tiene enlace en views/layouts/header.php', $name);
            }
        }

        $this->assertSame([], $violations, 'ADR-0002: cada módulo entra por el mapa y aparece en el menú');
    }

    public function testCadaRutaEscritaEnVistasYControladoresExiste(): void
    {
        $map = ProjectSources::controllerMap();
        $routedControllers = array_map(static fn (string $class): string => 'controllers/' . $class . '.php', array_values($map));
        $files = array_merge(ProjectSources::phpFiles('views'), $routedControllers);
        $violations = [];

        foreach ($files as $file) {
            foreach (ProjectSources::routesIn(ProjectSources::read($file)) as $route) {
                $problem = $this->routeProblem($map, $route['controller'], $route['action']);
                if ($problem !== null) {
                    $violations[] = sprintf('%s:%d %s', $file, $route['line'], $problem);
                }
            }
        }

        $this->assertSame([], $violations, 'ADR-0002: no hay enlaces, formularios ni redirecciones rotas');
    }

    public function testLosControladoresNoImprimenNiConsultanLaBase(): void
    {
        $violations = [];
        foreach (ProjectSources::phpFiles('controllers') as $controller) {
            $violations = array_merge(
                $violations,
                ProjectSources::tokenLocations($controller, self::OUTPUT_TOKENS),
                ProjectSources::textLocations($controller, ['new PDO', 'Database::', '->prepare(', '->query(', '->exec('])
            );
        }

        $this->assertSame([], $violations, 'ADR-0002: el controlador coordina; la vista presenta y el modelo accede a datos');
    }

    public function testLosModelosNoLeenLaPeticionNiImprimen(): void
    {
        $violations = [];
        foreach (ProjectSources::phpFiles('models') as $model) {
            $violations = array_merge(
                $violations,
                ProjectSources::tokenLocations($model, self::OUTPUT_TOKENS),
                ProjectSources::textLocations($model, self::SUPERGLOBALS)
            );
        }

        $this->assertSame([], $violations, 'ADR-0002: el modelo no conoce HTTP ni HTML');
    }

    private function routeProblem(array $map, string $controller, string $action): ?string
    {
        $class = $map[$controller] ?? null;
        if ($class === null) {
            return sprintf('usa el controlador «%s», que no está en el mapa', $controller);
        }
        if (!in_array($action, ProjectSources::actionNames($class), true)) {
            return sprintf('usa la acción «%s», que %s no tiene', $action, $class);
        }

        return null;
    }
}
