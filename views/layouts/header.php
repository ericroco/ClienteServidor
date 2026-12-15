<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Gimnasio</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <!-- CLIENTE: Esta es la interfaz que el usuario ve en su navegador -->
    <header class="header">
        <div class="container">
            <h1 class="logo">🏋️ Gimnasio MVC</h1>
            <nav class="nav">
                <a href="/index.php?controller=member&action=index" class="nav-link">Miembros</a>
                <a href="/index.php?controller=class&action=index" class="nav-link">Clases</a>
                <a href="/index.php?controller=payment&action=index" class="nav-link">Pagos</a>
                <a href="/index.php?controller=locker&action=index" class="nav-link">Casilleros</a>
                <a href="/index.php?controller=locker_assignment&action=index" class="nav-link">Asignaciones</a>
                <a href="/index.php?controller=service&action=index" class="nav-link">Servicios</a>
                <a href="/index.php?controller=routine&action=index" class="nav-link">Rutinas</a>
                <a href="/index.php?controller=diet&action=index" class="nav-link">Dieta</a>
                <a href="/index.php?controller=access&action=index" class="nav-link">Accesos</a>
                <a href="/index.php?controller=product&action=index" class="nav-link">Productos</a>
            </nav>
        </div>
    </header>
    
    <main class="main container">
        <!-- Mensajes de éxito/error del SERVIDOR al CLIENTE -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <?php
                $messages = [
                    'created' => 'Registro creado exitosamente',
                    'updated' => 'Registro actualizado exitosamente',
                    'deleted' => 'Registro eliminado exitosamente',
                    'maintenance_on' => 'Casillero puesto en mantenimiento',
                    'maintenance_off' => 'Casillero disponible de nuevo',
                    'assigned' => 'Casillero asignado',
                    'released' => 'Casillero liberado',
                    'service_activated' => 'Servicio activado',
                    'service_deactivated' => 'Servicio desactivado: ya no se ofrece',
                    'exercise_added' => 'Ejercicio agregado a la rutina',
                    'exercise_removed' => 'Ejercicio quitado de la rutina',
                    'meal_saved' => 'Comida guardada en la dieta',
                    'meal_removed' => 'Comida quitada de la dieta',
                    'checked_in' => 'Entrada registrada',
                    'checked_out' => 'Salida registrada',
                    'stock_added' => 'Entrada de stock registrada',
                    'sold' => 'Venta registrada'
                ];
                echo htmlspecialchars($messages[is_string($_GET['success']) ? $_GET['success'] : ''] ?? 'Operación exitosa');
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error">
                <?php
                $messages = [
                    'not_found' => 'Registro no encontrado',
                    'delete_failed' => 'Error al eliminar el registro',
                    'locker_occupied' => 'El casillero está ocupado: libérelo antes de ponerlo en mantenimiento',
                    'locker_has_history' => 'El casillero tiene asignaciones registradas y no se puede eliminar. Póngalo en mantenimiento si ya no se usa.',
                    'assignment_already_released' => 'La asignación ya estaba liberada',
                    'service_active' => 'Solo se puede eliminar un servicio inactivo: desactívelo primero',
                    'not_inside' => 'El miembro ya había salido',
                    'product_has_movements' => 'El producto tiene movimientos de stock y no se puede eliminar'
                ];
                echo htmlspecialchars($messages[is_string($_GET['error']) ? $_GET['error'] : ''] ?? 'Ha ocurrido un error');
                ?>
            </div>
        <?php endif; ?>




