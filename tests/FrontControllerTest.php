<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use FrontController;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class FrontControllerTestDouble
{
    public static int $indexCalls = 0;

    public function index(): void
    {
        self::$indexCalls++;
    }

    public function fail(): void
    {
        throw new RuntimeException("SQLSTATE[08006] connection to server at \"10.0.0.5\" failed\n/var/www/html/config/database.php");
    }

    public static function staticAction(): void
    {
    }

    private function hiddenAction(): void
    {
    }
}

final class FrontControllerTest extends TestCase
{
    private array $loggedErrors = [];

    private FrontController $frontController;

    protected function setUp(): void
    {
        FrontControllerTestDouble::$indexCalls = 0;
        $this->loggedErrors = [];
        $this->frontController = new FrontController(
            [
                'doble' => FrontControllerTestDouble::class,
                'inexistente' => 'ClaseDeControladorQueNoExiste',
            ],
            function (string $message): void {
                $this->loggedErrors[] = $message;
            }
        );
    }

    public function testRunsTheRequestedPublicAction(): void
    {
        $status = $this->frontController->dispatch('doble', 'index');

        $this->assertSame(FrontController::HANDLED, $status);
        $this->assertSame(1, FrontControllerTestDouble::$indexCalls);
    }

    public function testUnknownControllerIsNotFound(): void
    {
        $this->assertSame(FrontController::NOT_FOUND, $this->frontController->dispatch('desconocido', 'index'));
    }

    public function testControllerWhoseClassDoesNotExistIsNotFound(): void
    {
        $this->assertSame(FrontController::NOT_FOUND, $this->frontController->dispatch('inexistente', 'index'));
    }

    public function testUnknownActionIsNotFound(): void
    {
        $this->assertSame(FrontController::NOT_FOUND, $this->frontController->dispatch('doble', 'missing'));
        $this->assertSame(0, FrontControllerTestDouble::$indexCalls);
    }

    /**
     * @dataProvider forbiddenActions
     */
    public function testOnlyPublicInstanceActionsWithPlainNamesCanBeCalled(string $action): void
    {
        $this->assertSame(FrontController::NOT_FOUND, $this->frontController->dispatch('doble', $action));
    }

    public function forbiddenActions(): array
    {
        return [
            'script en la acción' => ['<script>alert(1)</script>'],
            'constructor' => ['__construct'],
            'método estático' => ['staticAction'],
            'método privado' => ['hiddenAction'],
            'nombre con guion bajo' => ['index_'],
            'mayúscula inicial' => ['Index'],
            'vacía' => [''],
        ];
    }

    /**
     * @dataProvider nonStringParameters
     */
    public function testParametersThatAreNotTextAreNotFound(mixed $controllerName, mixed $action): void
    {
        $this->assertSame(FrontController::NOT_FOUND, $this->frontController->dispatch($controllerName, $action));
    }

    public function nonStringParameters(): array
    {
        return [
            'controlador como arreglo' => [['doble'], 'index'],
            'acción como arreglo' => ['doble', ['index']],
            'controlador nulo' => [null, 'index'],
        ];
    }

    public function testNotFoundMessageNeverEchoesTheRequest(): void
    {
        $this->frontController->dispatch('doble', '<script>alert(1)</script>');

        $message = FrontController::errorMessage(FrontController::NOT_FOUND);

        $this->assertSame('La página que busca no existe.', $message);
        $this->assertStringNotContainsString('<script>', $message);
    }

    public function testInternalErrorReturnsGenericMessageAndLogsDetailsOnOneLine(): void
    {
        $status = $this->frontController->dispatch('doble', 'fail');

        $this->assertSame(FrontController::SERVER_ERROR, $status);
        $this->assertSame(
            'Ocurrió un error en el servidor. Intente de nuevo más tarde.',
            FrontController::errorMessage(FrontController::SERVER_ERROR)
        );
        $this->assertCount(1, $this->loggedErrors);
        $this->assertStringContainsString('SQLSTATE[08006]', $this->loggedErrors[0]);
        $this->assertStringContainsString(FrontControllerTestDouble::class . '::fail', $this->loggedErrors[0]);
        $this->assertStringNotContainsString("\n", $this->loggedErrors[0]);
    }

    public function testSuccessfulActionLogsNothing(): void
    {
        $this->frontController->dispatch('doble', 'index');

        $this->assertSame([], $this->loggedErrors);
    }
}
