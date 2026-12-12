<?php

final class FrontController
{
    public const HANDLED = 200;
    public const NOT_FOUND = 404;
    public const SERVER_ERROR = 500;

    private const ACTION_PATTERN = '/^[a-z][A-Za-z]*$/';

    private const ERROR_MESSAGES = [
        self::NOT_FOUND => 'La página que busca no existe.',
        self::SERVER_ERROR => 'Ocurrió un error en el servidor. Intente de nuevo más tarde.',
    ];

    private array $controllers;

    private Closure $logError;

    public function __construct(array $controllers, ?callable $logError = null)
    {
        $this->controllers = $controllers;
        $this->logError = Closure::fromCallable($logError ?? 'error_log');
    }

    public static function errorMessage(int $status): string
    {
        return self::ERROR_MESSAGES[$status] ?? self::ERROR_MESSAGES[self::SERVER_ERROR];
    }

    public function dispatch(mixed $controllerName, mixed $action): int
    {
        $controllerClass = $this->resolveAction($controllerName, $action);
        if ($controllerClass === null) {
            return self::NOT_FOUND;
        }

        try {
            $controller = new $controllerClass();
            $controller->$action();
        } catch (Throwable $error) {
            ($this->logError)($this->describeError($controllerClass . '::' . $action, $error));
            return self::SERVER_ERROR;
        }

        return self::HANDLED;
    }

    private function resolveAction(mixed $controllerName, mixed $action): ?string
    {
        if (!is_string($controllerName) || !is_string($action)) {
            return null;
        }
        $controllerClass = $this->controllers[$controllerName] ?? null;
        if ($controllerClass === null || preg_match(self::ACTION_PATTERN, $action) !== 1) {
            return null;
        }
        if (!class_exists($controllerClass) || !method_exists($controllerClass, $action)) {
            return null;
        }
        $method = new ReflectionMethod($controllerClass, $action);
        if (!$method->isPublic() || $method->isStatic()) {
            return null;
        }

        return $controllerClass;
    }

    private function describeError(string $route, Throwable $error): string
    {
        $causes = [];
        for ($current = $error; $current !== null; $current = $current->getPrevious()) {
            $causes[] = sprintf(
                '%s: %s (%s:%d)',
                get_class($current),
                $current->getMessage(),
                $current->getFile(),
                $current->getLine()
            );
        }

        return str_replace(["\r", "\n"], ' ', 'Error en ' . $route . ' | ' . implode(' | causado por ', $causes));
    }
}
