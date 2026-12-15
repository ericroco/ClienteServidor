<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';

spl_autoload_register(static function (string $class): void {
    foreach (['models', 'controllers'] as $directory) {
        $path = __DIR__ . '/../' . $directory . '/' . $class . '.php';
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

require_once __DIR__ . '/DatabaseTestCase.php';
require_once __DIR__ . '/Architecture/ProjectSources.php';
