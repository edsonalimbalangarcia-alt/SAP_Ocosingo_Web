<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/autenticacion/verificar_correo.php
   PARA QUÉ SIRVE: Endpoint de autenticación de la app móvil.
   QUÉ APRENDER AQUÍ: Valida método, datos, contraseñas/tokens y rol Cliente.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('POST');
$datos = cuerpo();
exigir_campos($datos, ['correo', 'codigo']);
$correo = mb_strtolower(trim((string)$datos['correo']));
$codigo = preg_replace('/\D+/', '', (string)$datos['codigo']);
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($codigo) !== 6) {
    error_api('Correo o código no válido.', 422);
}
require_once dirname(__DIR__, 2) . '/seguridad/limites.php';
if (!sap_limitar('verificar_correo', $correo, 5, 900)) { error_api('Demasiados intentos. Intenta nuevamente más tarde.', 429); }

$stmt = bd()->prepare(
    "SELECT id_usuario,id_cli,username,correo,correo_verificado,codigo_verificacion_hash,verificacion_expira
     FROM usuarios WHERE correo = :correo AND rol='Cliente' LIMIT 1"
);
$stmt->execute(['correo' => $correo]);
$usuario = $stmt->fetch();
if (!$usuario) error_api('No existe una cuenta con ese correo.', 404);
if ((int)$usuario['correo_verificado'] === 1) {
    error_api('El correo ya está verificado. Inicia sesión con tu contraseña.', 409);
}
if (empty($usuario['codigo_verificacion_hash']) || empty($usuario['verificacion_expira']) || strtotime((string)$usuario['verificacion_expira']) < time()) {
    error_api('El código venció. Solicita uno nuevo.', 410);
}
if (!hash_equals((string)$usuario['codigo_verificacion_hash'], hash('sha256', $codigo))) {
    error_api('El código de verificación es incorrecto.', 422);
}

bd()->prepare(
    'UPDATE usuarios SET correo_verificado=1, fecha_verificacion=NOW(), codigo_verificacion_hash=NULL, verificacion_expira=NULL WHERE id_usuario=:id'
)->execute(['id' => $usuario['id_usuario']]);
$token = crear_token((int)$usuario['id_usuario']);
$usuario['correo_verificado'] = 1;
unset($usuario['codigo_verificacion_hash'], $usuario['verificacion_expira']);
exito(['token' => $token, 'user' => $usuario], 'Correo verificado. Tu cuenta ya está activa.');
