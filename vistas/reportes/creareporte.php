<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/reportes/creareporte.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de reportes.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol; el administrador da seguimiento sin crear reportes nuevos.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
if (empty($_SESSION['validada']) || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
}
// Los reportes se crean únicamente desde la aplicación móvil del cliente.
header('Location: inicioreporte.php');
exit();
