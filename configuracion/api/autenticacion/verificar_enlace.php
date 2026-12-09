<?php
declare(strict_types=1);
// ===== CONFIRMACIÓN DE CORREO DESDE UN ENLACE DE GMAIL =====
// Endpoint público: solo verifica cuentas Cliente, con token aleatorio de un solo uso.
// No exige sesión porque el propio enlace constituye la prueba de posesión del correo.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, max-age=0');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");

$mensaje = 'El enlace no es válido, ya se utilizó o ha expirado. Puedes solicitar otro desde SAP Ocosingo.';
$exito = false;
$metodo = $_SERVER['REQUEST_METHOD'] ?? '';
$id = $_GET['uid'] ?? '';
$token = $_GET['token'] ?? '';
if ($metodo === 'GET' && is_string($id) && ctype_digit($id) && (int)$id > 0 &&
    is_string($token) && preg_match('/\A[a-f0-9]{64}\z/D', $token) === 1) {
    try {
        require_once __DIR__ . '/../configuracion/base_datos.php';
        $stmt = bd()->prepare(
            "UPDATE usuarios SET correo_verificado=1, estado=1, fecha_verificacion=NOW(),
                    codigo_verificacion_hash=NULL, verificacion_expira=NULL
             WHERE id_usuario=:id AND rol='Cliente' AND correo_verificado=0
               AND codigo_verificacion_hash=:hash AND verificacion_expira>NOW()"
        );
        $stmt->execute(['id' => (int)$id, 'hash' => hash('sha256', $token)]);
        if ($stmt->rowCount() === 1) {
            $exito = true;
            $mensaje = 'Tu correo se verificó correctamente. Tu cuenta ya puede iniciar sesión.';
        }
    } catch (Throwable $e) {
        error_log('SAP verificación por enlace: error interno.');
        $mensaje = 'No fue posible completar la verificación. Inténtalo más tarde.';
    }
}
http_response_code($exito ? 200 : 410);
$titulo = $exito ? 'Correo verificado' : 'Correo no verificado';
?>
<!doctype html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?> - SAP Ocosingo</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f3f7fc;color:#14243e;font:16px system-ui,Arial,sans-serif}
main{max-width:450px;margin:20px;padding:34px;border-radius:16px;background:#fff;box-shadow:0 8px 32px #12233a18;text-align:center}
h1{font-size:25px}p{line-height:1.6}span{display:inline-block;font-size:43px;color:<?= $exito ? "'#168853'" : "'#b35b16'" ?>}
</style></head><body><main><span aria-hidden="true"><?= $exito ? '✓' : '!' ?></span>
<h1><?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?></h1>
<p><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></p></main></body></html>
