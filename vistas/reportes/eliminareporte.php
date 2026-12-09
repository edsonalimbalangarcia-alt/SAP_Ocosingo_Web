<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/reportes/eliminareporte.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de reportes.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol; el administrador da seguimiento sin crear reportes nuevos.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
if (empty($_SESSION['validada']) || $_SESSION['validada'] != 1 || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
}

require_once('../../modulos/controlador.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: inicioreporte.php');
    exit();
}

$token = (string)($_POST['csrf_token'] ?? '');
$id = $_POST['id'] ?? '';
if (empty($_SESSION['csrf_reportes']) || !hash_equals($_SESSION['csrf_reportes'], $token) || !ctype_digit((string)$id)) {
    header('Location: inicioreporte.php?estado=error');
    exit();
}

$controlador = new controladorreporte();
$ok = $controlador->eliminar((int)$id);
header('Location: inicioreporte.php?eliminado=' . ($ok ? 'ok' : 'error'));
exit();
