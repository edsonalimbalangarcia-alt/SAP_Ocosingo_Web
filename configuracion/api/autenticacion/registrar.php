<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/autenticacion/registrar.php
   PARA QUÉ SIRVE: Endpoint de autenticación de la app móvil.
   QUÉ APRENDER AQUÍ: Valida método, datos, contraseñas/tokens y rol Cliente.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
require_once dirname(__DIR__, 2) . '/servicios/correo.php';
exigir_metodo('POST');

if (!columna_bd_existe('usuarios', 'correo')) {
    error_api('Ejecuta primero database/006_multicontrato_auth_notificaciones.sql.', 503);
}

$datos = cuerpo();
exigir_campos($datos, ['nombre', 'correo', 'telefono', 'direccion_fiscal', 'password']);

$nombre = limpiar_texto((string)$datos['nombre'], 50);
$correo = mb_strtolower(trim((string)$datos['correo']));
$telefono = limpiar_texto((string)$datos['telefono'], 20);
$direccion = limpiar_texto((string)$datos['direccion_fiscal'], 80);
$password = (string)$datos['password'];
$idClienteExistente = (int)($datos['id_cli'] ?? 0);
$usernameSolicitado = trim((string)($datos['username'] ?? ''));
$fechaNac = trim((string)($datos['fecha_nac'] ?? ''));
$sexo = trim((string)($datos['sexo'] ?? ''));

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    error_api('Escribe un correo electrónico válido.', 422);
}
if (strlen(normalizar_telefono($telefono)) < 10) {
    error_api('El teléfono debe contener al menos 10 dígitos.', 422);
}
if (strlen($password) < 8) {
    error_api('La contraseña debe tener al menos 8 caracteres.', 422);
}

$stmt = bd()->prepare('SELECT id_usuario FROM usuarios WHERE correo = :correo LIMIT 1');
$stmt->execute(['correo' => $correo]);
if ($stmt->fetch()) {
    error_api('Ese correo ya está registrado.', 409);
}

$pdo = bd();
$pdo->beginTransaction();
try {
    if ($idClienteExistente > 0) {
        $stmt = $pdo->prepare('SELECT id_cli,nom_cli,tel_cli,dom_cli_1 FROM clientes WHERE id_cli = :id LIMIT 1');
        $stmt->execute(['id' => $idClienteExistente]);
        $cliente = $stmt->fetch();
        if (!$cliente) {
            throw new RuntimeException('No existe el cliente indicado.');
        }
        if (normalizar_telefono((string)$cliente['tel_cli']) !== normalizar_telefono($telefono)) {
            throw new RuntimeException('El teléfono no coincide con el cliente registrado.');
        }
        $idCli = (int)$cliente['id_cli'];
        $nombre = (string)$cliente['nom_cli'];
        $stmt = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE id_cli = :id LIMIT 1');
        $stmt->execute(['id' => $idCli]);
        if ($stmt->fetch()) {
            throw new RuntimeException('Ese cliente ya tiene una cuenta de acceso.');
        }
    } else {
        $fechaSql = $fechaNac !== '' ? $fechaNac : null;
        $sexoSql = in_array($sexo, ['Hombre', 'Mujer', 'Otro'], true) ? $sexo : null;
        $stmt = $pdo->prepare(
            'INSERT INTO clientes (nom_cli,dom_cli_1,dom_cli_2,tel_cli,fecha_nac,sexo)
             VALUES (:nombre,:direccion,NULL,:telefono,:fecha,:sexo)'
        );
        $stmt->execute([
            'nombre' => $nombre,
            'direccion' => $direccion,
            'telefono' => $telefono,
            'fecha' => $fechaSql,
            'sexo' => $sexoSql,
        ]);
        $idCli = (int)$pdo->lastInsertId();
    }

    $username = $usernameSolicitado !== '' ? $usernameSolicitado : ('cliente' . $idCli);
    if (!preg_match('/^[A-Za-z0-9._-]{4,50}$/', $username)) {
        throw new RuntimeException('El nombre de usuario debe tener entre 4 y 50 caracteres y usar letras, números, punto, guion o guion bajo.');
    }
    $stmt = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE username = :username LIMIT 1');
    $stmt->execute(['username' => $username]);
    if ($stmt->fetch()) {
        $username = 'cliente' . $idCli . '_' . random_int(10, 99);
    }

    $enlaceToken = bin2hex(random_bytes(32));
    $codigoHash = hash('sha256', $enlaceToken);
    $stmt = $pdo->prepare(
        "INSERT INTO usuarios
         (id_cli,username,correo,correo_verificado,codigo_verificacion_hash,verificacion_expira,password_hash,rol,estado)
         VALUES (:id_cli,:username,:correo,0,:codigo,DATE_ADD(NOW(), INTERVAL 10 MINUTE),:hash,'Cliente',0)"
    );
    $stmt->execute([
        'id_cli' => $idCli,
        'username' => $username,
        'correo' => $correo,
        'codigo' => $codigoHash,
        'hash' => password_hash($password, PASSWORD_DEFAULT),
    ]);
    $idUsuario = (int)$pdo->lastInsertId();
    $pdo->commit();

    $correoOk = enviar_enlace_verificacion($correo, $idUsuario, $enlaceToken);
    exito([
        'user' => [
            'id_usuario' => $idUsuario,
            'id_cli' => $idCli,
            'username' => $username,
            'correo' => $correo,
            'correo_verificado' => 0,
        ],
        'correo_enviado' => $correoOk,
    ], $correoOk ? 'Cuenta creada. Revisa tu correo y pulsa el enlace de verificación para activarla.'
       : 'Cuenta creada, pero no se pudo enviar el correo. Revisa la configuración SMTP o reintenta más tarde.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage());
    error_api($e instanceof RuntimeException ? $e->getMessage() : 'No fue posible registrar la cuenta.', 409);
}
