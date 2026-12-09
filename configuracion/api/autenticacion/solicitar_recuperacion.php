<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/autenticacion/solicitar_recuperacion.php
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
if (!sap_limitar('solicitar_recuperacion', $correo, 3, 900)) { error_api('Demasiados intentos. Intenta nuevamente más tarde.', 429); }

$stmt = bd()->prepare("SELECT id_usuario FROM usuarios WHERE correo=:correo AND rol='Cliente' LIMIT 1");
$stmt->execute(['correo' => $correo]);
$usuario = $stmt->fetch();
// Respuesta neutra para no revelar si el correo existe.
if ($usuario) {
    $codigo = (string)random_int(100000, 999999);
    bd()->prepare(
        'UPDATE usuarios SET token_recuperacion_hash=:codigo, recuperacion_expira=DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id_usuario=:id'
    )->execute(['codigo' => hash('sha256', $codigo), 'id' => $usuario['id_usuario']]);
    enviar_codigo_recuperacion($correo, $codigo);
}
exito([], 'Si el correo está registrado, recibirás un código de recuperación.');
