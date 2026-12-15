<?php
/**
 * Punto de Entrada Principal - Router
 * 
 * Este archivo actúa como el SERVIDOR que recibe todas las peticiones HTTP del CLIENTE.
 * 
 * Flujo Cliente-Servidor:
 * 1. CLIENTE (navegador) → Envía petición HTTP a este archivo
 * 2. SERVIDOR (este archivo) → Interpreta la URL y delega al controlador apropiado
 * 3. CONTROLADOR → Procesa la petición, accede al MODELO
 * 4. MODELO → Consulta/actualiza la base de datos
 * 5. CONTROLADOR → Genera respuesta HTML usando la VISTA
 * 6. SERVIDOR → Envía respuesta HTML al CLIENTE
 * 7. CLIENTE → Renderiza la respuesta en el navegador
 */

// Configuración de rutas base
define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', __DIR__);

// Autocarga de clases
spl_autoload_register(function ($class) {
    $paths = [
        BASE_PATH . '/models/' . $class . '.php',
        BASE_PATH . '/controllers/' . $class . '.php',
        BASE_PATH . '/config/' . $class . '.php'
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            break;
        }
    }
});

// SERVIDOR: Mapea nombres de controladores a clases
$controllers = [
    'member' => 'MemberController',
    'class' => 'ClassController',
    'payment' => 'PaymentController',
    'locker' => 'LockerController',
    'locker_assignment' => 'LockerAssignmentController',
    'service' => 'ServiceController',
    'routine' => 'RoutineController',
    'diet' => 'DietController',
    'access' => 'AccessController',
    'product' => 'ProductController'
];

$frontController = new FrontController($controllers);

ob_start();
$status = $frontController->dispatch($_GET['controller'] ?? 'member', $_GET['action'] ?? 'index');

if ($status !== FrontController::HANDLED) {
    ob_end_clean();
    http_response_code($status);
    $rejectionMessage = FrontController::errorMessage($status);
    require BASE_PATH . '/views/errors/request_rejected.php';
}
