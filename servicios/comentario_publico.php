<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: servicios/comentario_publico.php
   PARA QUÉ SIRVE: Recibe comentarios enviados desde la página pública.
   QUÉ APRENDER AQUÍ: Validación, longitud máxima y consulta preparada.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.html#comentarios');
    exit();
}

require_once __DIR__ . '/../clases/comentarios.php';

$nombre = trim((string)($_POST['nombreUsuario'] ?? ''));
$asunto = trim((string)($_POST['asuntoComentario'] ?? 'Sugerencia'));
$mensaje = trim((string)($_POST['mensajeComentario'] ?? ''));
$asuntos = ['Sugerencia','Duda','Atención al cliente','Problema con la app','Otro'];
if (!in_array($asunto, $asuntos, true)) $asunto = 'Otro';

$comentario = new comentarios();
$comentario->set('nombre_usuario', $nombre);
$comentario->set('asunto', $asunto);
$comentario->set('mensaje', $mensaje);
$ok = $comentario->crear();

header('Location: ../index.html?comentario=' . ($ok ? 'ok' : 'error') . '#comentarios');
exit();
