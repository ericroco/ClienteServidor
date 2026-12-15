<?php

declare(strict_types=1);

use Gimnasio\Tests\Architecture\ProjectSources;

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../tests/Architecture/ProjectSources.php';

spl_autoload_register(static function (string $class): void {
    foreach (['models', 'controllers'] as $directory) {
        $path = __DIR__ . '/../' . $directory . '/' . $class . '.php';
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

foreach (ProjectSources::controllerMap() as $controller => $class) {
    foreach (ProjectSources::actionNames($class) as $action) {
        $method = ProjectSources::isReadAction($action) ? 'GET' : 'POST';
        printf("%s %s %s\n", $method, $controller, $action);
    }
}
