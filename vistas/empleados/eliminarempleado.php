<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/empleados/eliminarempleado.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de empleados.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol y valida las operaciones de escritura.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
if (empty($_SESSION['validada']) || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
}

require_once('../../clases/empleados.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: inicioempleado.php');
    exit();
}

$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    $_SESSION['flash_error'] = 'La solicitud no pudo validarse. Intenta nuevamente.';
    header('Location: inicioempleado.php');
    exit();
}

$id = $_POST['id'] ?? '';
if (!ctype_digit((string)$id)) {
    $_SESSION['flash_error'] = 'El empleado seleccionado no es válido.';
    header('Location: inicioempleado.php');
    exit();
}

try {
    $empleado = new empleados();
    $empleado->set('id_emp', (int)$id);
    if ($empleado->eliminar()) {
        $_SESSION['flash_success'] = 'Empleado eliminado correctamente.';
    } else {
        $_SESSION['flash_error'] = 'No fue posible eliminar el empleado.';
    }
} catch (Throwable $e) {
    error_log('Error al eliminar empleado: ' . $e->getMessage());
    $_SESSION['flash_error'] = 'No fue posible eliminar el empleado.';
}
header('Location: inicioempleado.php');
exit();
