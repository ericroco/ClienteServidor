<?php

declare(strict_types=1);

namespace Gimnasio\Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class Adr0001ClienteDelgadoTest extends TestCase
{
    private const ASYNC_REQUESTS = ['fetch(', 'XMLHttpRequest', '.ajax(', 'axios', 'new WebSocket', 'new EventSource'];

    private const DATA_ACCESS = ['PDO', 'Database::', '->prepare(', '->query(', '->exec('];

    private const SQL_STATEMENT = '/\b(SELECT\s.+\sFROM|INSERT\s+INTO|UPDATE\s+\w+\s+SET|DELETE\s+FROM)\b/';

    public function testLasVistasYElJavaScriptDelClienteNoPidenDatosPorSuCuenta(): void
    {
        $files = array_merge(
            ProjectSources::phpFiles('views'),
            ProjectSources::filesWithExtension('public/assets/js', 'js')
        );

        $violations = [];
        foreach ($files as $file) {
            $violations = array_merge($violations, ProjectSources::textLocations($file, self::ASYNC_REQUESTS));
        }

        $this->assertSame([], $violations, 'ADR-0001: el cliente solo muestra el HTML que genera el servidor');
    }

    public function testLasVistasNoConsultanLaBaseNiCreanObjetos(): void
    {
        $violations = [];
        foreach (ProjectSources::phpFiles('views') as $view) {
            $violations = array_merge(
                $violations,
                ProjectSources::textLocations($view, self::DATA_ACCESS),
                ProjectSources::patternLocations($view, self::SQL_STATEMENT),
                ProjectSources::tokenLocations($view, [T_NEW])
            );
        }

        $this->assertSame([], $violations, 'ADR-0001: las vistas solo presentan lo que reciben del controlador');
    }

    public function testElUnicoArchivoPhpPublicoEsElPuntoDeEntrada(): void
    {
        $this->assertSame(
            ['public/index.php'],
            ProjectSources::phpFiles('public'),
            'ADR-0001 y ADR-0002: el navegador solo puede pedir public/index.php'
        );
    }
}
