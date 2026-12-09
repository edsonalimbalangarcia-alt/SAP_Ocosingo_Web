<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/autenticacion/activar_cuenta.php
   PARA QUÉ SIRVE: Endpoint de autenticación de la app móvil.
   QUÉ APRENDER AQUÍ: Valida método, datos, contraseñas/tokens y rol Cliente.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
require_once dirname(__DIR__, 2) . '/servicios/correo.php';
exigir_metodo('POST');

$datos = cuerpo();
exigir_campos($datos, ['id_cli', 'telefono', 'fecha_nac', 'username', 'correo', 'password']);

$idCliente = (int)$datos['id_cli'];
$usuarioNuevo = limpiar_texto((string)$datos['username'], 50);
$correo = mb_strtolower(trim((string)$datos['correo']));
$contrasena = (string)$datos['password'];

if ($idCliente <= 0) error_api('Número de cliente no válido.', 422);
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) error_api('Escribe un correo electrónico válido.', 422);
if (!preg_match('/^[A-Za-z0-9._-]{4,50}$/', $usuarioNuevo)) {
    error_api('El usuario debe tener entre 4 y 50 caracteres y usar letras, números, punto, guion o guion bajo.', 422);
}
if (strlen($contrasena) < 8) error_api('La contraseña debe tener al menos 8 caracteres.', 422);

$stmt = bd()->prepare('SELECT id_cli,tel_cli,fecha_nac FROM clientes WHERE id_cli = :id LIMIT 1');
$stmt->execute(['id' => $idCliente]);
$cliente = $stmt->fetch();
if (!$cliente) error_api('No existe un cliente con ese número.', 404);

if (normalizar_telefono((string)$cliente['tel_cli']) !== normalizar_telefono((string)$datos['telefono']) ||
    (string)$cliente['fecha_nac'] !== trim((string)$datos['fecha_nac'])) {
    error_api('Los datos no coinciden con el registro del cliente.', 403);
}

$stmt = bd()->prepare('SELECT id_usuario FROM usuarios WHERE id_cli = :id LIMIT 1');
$stmt->execute(['id' => $idCliente]);
if ($stmt->fetch()) error_api('Este cliente ya tiene una cuenta de acceso.', 409);

$stmt = bd()->prepare('SELECT id_usuario FROM usuarios WHERE username = :username OR correo = :correo LIMIT 1');
$stmt->execute(['username' => $usuarioNuevo, 'correo' => $correo]);
if ($stmt->fetch()) error_api('Ese usuario o correo ya está ocupado.', 409);

$enlaceToken = bin2hex(random_bytes(32));
$hash = password_hash($contrasena, PASSWORD_DEFAULT);
$stmt = bd()->prepare(
    "INSERT INTO usuarios
     (id_cli, username, correo, correo_verificado, codigo_verificacion_hash, verificacion_expira, password_hash, rol, estado)
     VALUES (:id_cli,:username,:correo,0,:codigo,DATE_ADD(NOW(), INTERVAL 10 MINUTE),:hash,'Cliente',0)"
);
$stmt->execute([
    'id_cli' => $idCliente,
    'username' => $usuarioNuevo,
    'correo' => $correo,
    'codigo' => hash('sha256', $enlaceToken),
    'hash' => $hash,
]);
$idUsuario = (int)bd()->lastInsertId();
$correoOk = enviar_enlace_verificacion($correo, $idUsuario, $enlaceToken);

exito([
    'user' => [
        'id_usuario' => $idUsuario,
        'username' => $usuarioNuevo,
        'correo' => $correo,
        'correo_verificado' => 0,
        'rol' => 'Cliente',
        'estado' => 0,
        'id_cli' => $idCliente,
    ],
    'correo_enviado' => $correoOk,
], 'Cuenta creada. Abre el enlace enviado a tu correo para activar tu cuenta.');
