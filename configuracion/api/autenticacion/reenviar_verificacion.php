<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/autenticacion/reenviar_verificacion.php
   PARA QUÉ SIRVE: Endpoint de autenticación de la app móvil.
   QUÉ APRENDER AQUÍ: Valida método, datos, contraseñas/tokens y rol Cliente.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
require_once dirname(__DIR__, 2) . '/servicios/correo.php';
exigir_metodo('POST');
$datos = cuerpo();
exigir_campos($datos, ['correo']);
$correo = mb_strtolower(trim((string)$datos['correo']));
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) error_api('Correo no válido.', 422);
require_once dirname(__DIR__, 2) . '/seguridad/limites.php';
if (!sap_limitar('reenviar_verificacion', $correo, 3, 900)) { error_api('Demasiados intentos. Intenta nuevamente más tarde.', 429); }

$stmt = bd()->prepare("SELECT id_usuario,correo_verificado FROM usuarios WHERE correo=:correo AND rol='Cliente' LIMIT 1");
$stmt->execute(['correo' => $correo]);
$usuario = $stmt->fetch();
if (!$usuario) error_api('No existe una cuenta con ese correo.', 404);
if ((int)$usuario['correo_verificado'] === 1) exito([], 'El correo ya está verificado.');

$enlaceToken = bin2hex(random_bytes(32));
bd()->prepare(
    'UPDATE usuarios SET codigo_verificacion_hash=:codigo, verificacion_expira=DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE id_usuario=:id'
)->execute(['codigo' => hash('sha256', $enlaceToken), 'id' => $usuario['id_usuario']]);
$ok = enviar_enlace_verificacion($correo, (int)$usuario['id_usuario'], $enlaceToken);
exito(['correo_enviado' => $ok], 'Se generó un nuevo enlace de verificación. Revisa tu correo.');
