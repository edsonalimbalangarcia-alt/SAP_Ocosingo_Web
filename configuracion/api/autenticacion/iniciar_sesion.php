<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/autenticacion/iniciar_sesion.php
   PARA QUÉ SIRVE: Endpoint de autenticación de la app móvil.
   QUÉ APRENDER AQUÍ: Valida método, datos, contraseñas/tokens y rol Cliente.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('POST');

$datos = cuerpo();
$identificador = trim((string)($datos['identificador'] ?? $datos['username'] ?? $datos['correo'] ?? ''));
$contrasena = (string)($datos['password'] ?? '');
if ($identificador === '' || $contrasena === '') {
    error_api('Correo/usuario y contraseña son obligatorios.', 422);
}
require_once dirname(__DIR__, 2) . '/seguridad/limites.php';
if (!sap_limitar('iniciar_sesion', $identificador, 8, 900)) { error_api('Demasiados intentos. Intenta nuevamente más tarde.', 429); }

$tieneCorreo = columna_bd_existe('usuarios', 'correo');
if ($tieneCorreo) {
    $stmt = bd()->prepare(
        "SELECT id_usuario, username, correo, correo_verificado, password_hash, rol, estado, id_cli
         FROM usuarios
         WHERE (username = :identificador OR correo = :identificador)
           AND rol = 'Cliente'
         LIMIT 1"
    );
} else {
    $stmt = bd()->prepare(
        "SELECT id_usuario, username, NULL AS correo, 1 AS correo_verificado, password_hash, rol, estado, id_cli
         FROM usuarios
         WHERE username = :identificador AND rol = 'Cliente'
         LIMIT 1"
    );
}
$stmt->execute(['identificador' => $identificador]);
$usuario = $stmt->fetch();

if (!$usuario || (int)$usuario['estado'] !== 1 || !password_verify($contrasena, (string)$usuario['password_hash'])) {
    error_api('Correo/usuario o contraseña incorrectos.', 401);
}
if ($usuario['id_cli'] === null) {
    error_api('La cuenta aún no está vinculada al padrón de clientes.', 409);
}
if (!empty($usuario['correo']) && (int)$usuario['correo_verificado'] !== 1) {
    error_api('Debes verificar tu correo electrónico antes de iniciar sesión.', 403);
}

if ($tieneCorreo && columna_bd_existe('usuarios', 'ultimo_acceso')) {
    bd()->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = :id')
        ->execute(['id' => $usuario['id_usuario']]);
}

$token = crear_token((int)$usuario['id_usuario']);
unset($usuario['password_hash']);
exito(['token' => $token, 'user' => $usuario], 'Inicio de sesión correcto.');
