<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/notificaciones/marcar_leida.php
   PARA QUÉ SIRVE: Endpoint móvil para notificaciones.
   QUÉ APRENDER AQUÍ: Exige token Bearer y sólo accede a notificaciones del usuario autenticado.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('PUT','POST');
$usuario = exigir_cliente();
$datos = cuerpo();
$id = (int)($datos['id_notificacion'] ?? 0);
if ($id <= 0) error_api('Notificación no válida.', 422);
$stmt = bd()->prepare('UPDATE notificaciones SET leido=1 WHERE id_notificacion=:id AND id_usuario=:usuario');
$stmt->execute(['id' => $id, 'usuario' => $usuario['id_usuario']]);
if ($stmt->rowCount() === 0) error_api('Notificación no encontrada.', 404);
exito([], 'Notificación marcada como leída.');
