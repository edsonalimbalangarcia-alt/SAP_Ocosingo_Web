<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/comentarios/eliminarcomentario.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de comentarios.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol y controla las acciones sobre mensajes.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
if (empty($_SESSION['validada']) || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
}
require_once('../../clases/comentarios.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: iniciocomentario.php');
    exit();
}
$token = (string)($_POST['csrf_token'] ?? '');
$id = $_POST['id'] ?? '';
if (empty($_SESSION['csrf_comentarios']) || !hash_equals($_SESSION['csrf_comentarios'], $token) || !ctype_digit((string)$id)) {
    header('Location: iniciocomentario.php');
    exit();
}
$comentario = new comentarios();
$comentario->set('id_comentario', (int)$id);
$comentario->eliminar();
header('Location: iniciocomentario.php');
exit();
