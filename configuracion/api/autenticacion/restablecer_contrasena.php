<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/autenticacion/restablecer_contrasena.php
   PARA QUÉ SIRVE: Endpoint de autenticación de la app móvil.
   QUÉ APRENDER AQUÍ: Valida método, datos, contraseñas/tokens y rol Cliente.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('POST');
$datos = cuerpo();
exigir_campos($datos, ['correo', 'codigo', 'password_nueva']);
$correo = mb_strtolower(trim((string)$datos['correo']));
$codigo = preg_replace('/\D+/', '', (string)$datos['codigo']);
$nueva = (string)$datos['password_nueva'];
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($codigo) !== 6) error_api('Correo o código no válido.', 422);
if (strlen($nueva) < 8) error_api('La nueva contraseña debe tener al menos 8 caracteres.', 422);
require_once dirname(__DIR__, 2) . '/seguridad/limites.php';
if (!sap_limitar('restablecer_contrasena', $correo, 5, 900)) { error_api('Demasiados intentos. Intenta nuevamente más tarde.', 429); }

$stmt = bd()->prepare(
    "SELECT id_usuario,token_recuperacion_hash,recuperacion_expira
     FROM usuarios WHERE correo=:correo AND rol='Cliente' LIMIT 1"
);
$stmt->execute(['correo' => $correo]);
$usuario = $stmt->fetch();
if (!$usuario || empty($usuario['token_recuperacion_hash']) || empty($usuario['recuperacion_expira'])) {
    error_api('El código no es válido o ya fue utilizado.', 422);
}
if (strtotime((string)$usuario['recuperacion_expira']) < time()) error_api('El código de recuperación venció.', 410);
if (!hash_equals((string)$usuario['token_recuperacion_hash'], hash('sha256', $codigo))) error_api('El código es incorrecto.', 422);

$pdo = bd();
$pdo->beginTransaction();
try {
    $pdo->prepare(
        'UPDATE usuarios SET password_hash=:hash,token_recuperacion_hash=NULL,recuperacion_expira=NULL WHERE id_usuario=:id'
    )->execute(['hash' => password_hash($nueva, PASSWORD_DEFAULT), 'id' => $usuario['id_usuario']]);
    $pdo->prepare('DELETE FROM api_tokens WHERE id_usuario=:id')->execute(['id' => $usuario['id_usuario']]);
    $pdo->commit();
    exito([], 'Contraseña restablecida. Inicia sesión nuevamente.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    error_api('No fue posible restablecer la contraseña.', 500);
}
