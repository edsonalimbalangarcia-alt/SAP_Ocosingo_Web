<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: modulos/controladorLogin.php
   PARA QUÉ SIRVE: Recibe el formulario de login y crea la sesión del administrador.
   QUÉ APRENDER AQUÍ: Validación de rol, regeneración del ID de sesión y manejo de errores.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


require_once __DIR__ . '/../clases/login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.html');
    exit();
}

require_once __DIR__ . '/../seguridad/sesion.php';

require_once __DIR__ . '/../seguridad/limites.php';
$identificador = trim((string)($_POST['usuario'] ?? ''));
if (!sap_limitar('web_login', $identificador, 8, 900)) {
    http_response_code(429);
    exit('Demasiados intentos de inicio de sesión. Intenta nuevamente más tarde.');
}
$login = new Login($_POST['usuario'] ?? '', $_POST['pass'] ?? '');
$resultado = $login->validar();

if ($resultado['ok'] && strcasecmp((string)$resultado['rol'], 'Administrador') === 0) {
    session_regenerate_id(true);
    $_SESSION['id_usuario'] = $resultado['id_usuario'];
    $_SESSION['usuario'] = $resultado['usuario'];
    $_SESSION['rol'] = $resultado['rol'];
    $_SESSION['validada'] = 1;

    header('Location: ../index2.php');
    exit();
}

if ($resultado['ok']) {
    $resultado = ['ok' => false, 'mensaje' => 'El panel web administrativo sólo permite cuentas con rol Administrador.'];
}

$mensaje = json_encode($resultado['mensaje'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
header('Content-Type: text/html; charset=UTF-8');
echo '<script>alert(' . $mensaje . '); window.location.href = "../login.html";</script>';
