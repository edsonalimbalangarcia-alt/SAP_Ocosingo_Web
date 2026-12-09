<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/reportes/editareporte.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de reportes.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol; el administrador da seguimiento sin crear reportes nuevos.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
if (empty($_SESSION['validada']) || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
}
$id = isset($_GET['id_rep']) ? (int)$_GET['id_rep'] : 0;
// En la web administrativa los datos del reporte son de solo lectura.
header('Location: ' . ($id > 0 ? 'seguimientoreporte.php?id_rep=' . $id : 'inicioreporte.php'));
exit();
