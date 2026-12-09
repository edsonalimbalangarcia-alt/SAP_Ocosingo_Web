<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/autenticacion/cambiar_contrasena.php
   PARA QUÉ SIRVE: Endpoint de autenticación de la app móvil.
   QUÉ APRENDER AQUÍ: Valida método, datos, contraseñas/tokens y rol Cliente.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('PUT');
$usuario = exigir_cliente();
$datos = cuerpo();
exigir_campos($datos, ['password_actual', 'password_nueva']);

$nueva = (string)$datos['password_nueva'];
if (strlen($nueva) < 8) error_api('La nueva contraseña debe tener al menos 8 caracteres.', 422);

$stmt = bd()->prepare('SELECT password_hash FROM usuarios WHERE id_usuario = :id LIMIT 1');
$stmt->execute(['id' => $usuario['id_usuario']]);
$hashActual = $stmt->fetchColumn();
if (!$hashActual || !password_verify((string)$datos['password_actual'], (string)$hashActual)) {
    error_api('La contraseña actual no es correcta.', 403);
}

$stmt = bd()->prepare('UPDATE usuarios SET password_hash = :hash WHERE id_usuario = :id');
$stmt->execute(['hash' => password_hash($nueva, PASSWORD_DEFAULT), 'id' => $usuario['id_usuario']]);
exito([], 'Contraseña actualizada correctamente.');
