<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/clientes/eliminarcliente.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de clientes.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol y mantiene tokens CSRF en operaciones sensibles.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
if (empty($_SESSION['validada']) || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
}

require_once('../../clases/clientes.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: iniciocliente.php');
    exit();
}

$token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    $_SESSION['flash_error'] = 'La solicitud no pudo validarse. Intenta nuevamente.';
    header('Location: iniciocliente.php');
    exit();
}

$id = $_POST['id'] ?? '';
if (!ctype_digit((string)$id)) {
    $_SESSION['flash_error'] = 'El cliente seleccionado no es válido.';
    header('Location: iniciocliente.php');
    exit();
}

try {
    $cliente = new clientes();
    $cliente->set('id_cli', (int)$id);
    if ($cliente->eliminar()) {
        $_SESSION['flash_success'] = 'Cliente eliminado correctamente.';
    } else {
        $_SESSION['flash_error'] = 'No fue posible eliminar el cliente.';
    }
} catch (Throwable $e) {
    error_log('Error al eliminar cliente: ' . $e->getMessage());
    $_SESSION['flash_error'] = 'No fue posible eliminar el cliente. Puede tener reportes relacionados.';
}
header('Location: iniciocliente.php');
exit();
