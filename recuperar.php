<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: recuperar.php
   PARA QUÉ SIRVE: Pantalla y proceso web para recuperar la contraseña del administrador.
   QUÉ APRENDER AQUÍ: Tokens de recuperación, validación de datos y cambio seguro de contraseña.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

require_once __DIR__ . '/seguridad/sesion.php';
require_once __DIR__ . '/clases/conexion.php';
require_once __DIR__ . '/servicios/correo.php';
require_once __DIR__ . '/seguridad/limites.php';

if (empty($_SESSION['csrf_recuperacion_admin'])) {
    $_SESSION['csrf_recuperacion_admin'] = bin2hex(random_bytes(32));
}

$mensaje = '';
$tipoMensaje = 'info';
$paso = $_SESSION['recuperacion_admin_paso'] ?? 'solicitar';
$correoSesion = $_SESSION['recuperacion_admin_correo'] ?? '';

function correoAdmin(mysqli $con, string $correo): ?array
{
    $stmt = $con->prepare("SELECT id_usuario, username, correo, estado
                           FROM usuarios
                           WHERE correo = ? AND rol = 'Administrador'
                           LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('s', $correo);
    $stmt->execute();
    $fila = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $fila ?: null;
}

try {
    $con = (new Conexion())->getConexion();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrf = (string)($_POST['csrf'] ?? '');
        if (!hash_equals((string)$_SESSION['csrf_recuperacion_admin'], $csrf)) {
            throw new RuntimeException('La sesión del formulario venció. Recarga la página e inténtalo nuevamente.');
        }

        $accion = (string)($_POST['accion'] ?? '');

        if ($accion === 'solicitar') {
            $correo = mb_strtolower(trim((string)($_POST['correo'] ?? '')));
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Escribe un correo electrónico válido.');
            }

            if (!sap_limitar('admin_solicitar', $correo, 3, 900)) {
                throw new RuntimeException('Demasiadas solicitudes. Intenta más tarde.');
            }
            $admin = correoAdmin($con, $correo);
            // Respuesta neutra para no revelar cuentas administrativas.
            if ($admin && (int)$admin['estado'] === 1) {
                $codigo = (string)random_int(100000, 999999);
                $codigoHash = hash('sha256', $codigo);
                $stmt = $con->prepare("UPDATE usuarios
                                       SET token_recuperacion_hash = ?,
                                           recuperacion_expira = DATE_ADD(NOW(), INTERVAL 10 MINUTE)
                                       WHERE id_usuario = ? AND rol = 'Administrador'");
                $idAdmin = (int)$admin['id_usuario'];
                $stmt->bind_param('si', $codigoHash, $idAdmin);
                $stmt->execute();
                $stmt->close();
                enviar_codigo_recuperacion($correo, $codigo);
            }

            $_SESSION['recuperacion_admin_correo'] = $correo;
            $_SESSION['recuperacion_admin_paso'] = 'restablecer';
            $correoSesion = $correo;
            $paso = 'restablecer';
            $mensaje = 'Si el correo pertenece al administrador y SMTP está configurado, recibirás un código válido por 10 minutos.';
            $tipoMensaje = 'info';
        }

        if ($accion === 'restablecer') {
            $correo = mb_strtolower(trim((string)($_SESSION['recuperacion_admin_correo'] ?? '')));
            $codigo = preg_replace('/\D+/', '', (string)($_POST['codigo'] ?? ''));
            $nueva = (string)($_POST['password_nueva'] ?? '');
            $confirmar = (string)($_POST['password_confirmar'] ?? '');

            if (!sap_limitar('admin_restablecer', $correo, 5, 900)) {
                throw new RuntimeException('Demasiados intentos. Intenta más tarde.');
            }
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($codigo) !== 6) {
                throw new RuntimeException('El código de recuperación no es válido.');
            }
            if (strlen($nueva) < 10) {
                throw new RuntimeException('La nueva contraseña debe tener al menos 10 caracteres.');
            }
            if ($nueva !== $confirmar) {
                throw new RuntimeException('Las contraseñas no coinciden.');
            }

            $stmt = $con->prepare("SELECT id_usuario, token_recuperacion_hash, recuperacion_expira
                                   FROM usuarios
                                   WHERE correo = ? AND rol = 'Administrador' AND estado = 1
                                   LIMIT 1");
            $stmt->bind_param('s', $correo);
            $stmt->execute();
            $admin = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$admin || empty($admin['token_recuperacion_hash']) || empty($admin['recuperacion_expira'])) {
                throw new RuntimeException('El código no es válido o ya fue utilizado.');
            }
            // La caducidad se comprueba con NOW() en la actualización atómica.
            if (!hash_equals((string)$admin['token_recuperacion_hash'], hash('sha256', $codigo))) {
                throw new RuntimeException('El código es incorrecto.');
            }

            $con->begin_transaction();
            try {
                $hash = password_hash($nueva, PASSWORD_DEFAULT);
                $idAdmin = (int)$admin['id_usuario'];
                $up = $con->prepare("UPDATE usuarios
                                     SET password_hash = ?,
                                         token_recuperacion_hash = NULL,
                                         recuperacion_expira = NULL
                                     WHERE id_usuario = ? AND rol = 'Administrador'
                                       AND token_recuperacion_hash = ?
                                       AND recuperacion_expira > NOW()");
                $codigoHash = hash('sha256', $codigo);
                $up->bind_param('sis', $hash, $idAdmin, $codigoHash);
                $up->execute();
                if ($up->affected_rows !== 1) {
                    throw new RuntimeException('El código ya fue utilizado o ha expirado.');
                }
                $up->close();

                $del = $con->prepare('DELETE FROM api_tokens WHERE id_usuario = ?');
                if ($del) {
                    $del->bind_param('i', $idAdmin);
                    $del->execute();
                    $del->close();
                }
                $con->commit();
            } catch (Throwable $e) {
                $con->rollback();
                throw $e;
            }

            unset($_SESSION['recuperacion_admin_correo'], $_SESSION['recuperacion_admin_paso']);
            $paso = 'completado';
            $mensaje = 'Contraseña actualizada correctamente. Ya puedes iniciar sesión con el usuario administrador.';
            $tipoMensaje = 'success';
        }

        if ($accion === 'reiniciar') {
            unset($_SESSION['recuperacion_admin_correo'], $_SESSION['recuperacion_admin_paso']);
            $paso = 'solicitar';
            $correoSesion = '';
        }
    }
} catch (Throwable $e) {
    $mensaje = $e->getMessage();
    $tipoMensaje = 'danger';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Recuperación del acceso administrativo a SAP Ocosingo.">
  <title>Recuperar acceso | SAP Ocosingo</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="css/googleapis.css">
  <link rel="stylesheet" href="css/estiloPrincipal.css">
  <link rel="stylesheet" href="css/styleLogin.css?v=20260925-2">
  <link rel="stylesheet" href="css/sapDesignSystem.css?v=20260925-6">
</head>
<body class="login-page">
  <header class="public-global-topbar login-global-topbar">
    <a class="public-brand" href="index.html" aria-label="Volver al inicio de SAP Ocosingo">
      <img id="login-logo" src="assets/img/logo.png" alt="SAP Ocosingo">
      <span><strong>SAP Ocosingo</strong><small>Acceso administrativo</small></span>
    </a>
    <div class="public-global-actions">
      <button id="theme-toggle" class="sap-top-utility" type="button"><i class="fas fa-moon" id="theme-icon"></i><span id="theme-text">Modo oscuro</span></button>
      <a href="login.html" class="sap-top-utility"><i class="fas fa-sign-in-alt"></i><span>Iniciar sesión</span></a>
    </div>
  </header>

  <main class="login-main">
    <div class="login-background"><img src="assets/img/fondo.png" alt=""></div>
    <div class="login-overlay"></div>
    <div class="container-fluid login-shell">
      <section class="login-info-panel">
        <span class="sap-eyebrow">Seguridad</span>
        <h1>Recuperar acceso administrativo</h1>
        <p>El panel web utiliza una sola cuenta de Administrador. Las cuentas de clientes continúan destinadas exclusivamente a la aplicación móvil.</p>
        <div class="login-security-note"><i class="fas fa-shield-alt"></i><span>El código de recuperación vence en 10 minutos y sólo puede utilizarse una vez.</span></div>
      </section>

      <section class="login-card" aria-labelledby="recovery-title">
        <div class="login-card-heading">
          <span class="login-icon"><i class="fas fa-key"></i></span>
          <div><span class="sap-eyebrow">Recuperación</span><h2 id="recovery-title">Restablecer contraseña</h2></div>
        </div>

        <?php if ($mensaje !== ''): ?>
          <div class="alert alert-<?= htmlspecialchars($tipoMensaje, ENT_QUOTES, 'UTF-8') ?>" role="alert"><?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($paso === 'solicitar'): ?>
          <form method="post" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_recuperacion_admin'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion" value="solicitar">
            <div class="input-group-custom">
              <label for="correo">Correo del administrador</label>
              <div class="login-input-wrap"><i class="fas fa-envelope"></i><input type="email" name="correo" id="correo" placeholder="Correo registrado" autocomplete="email" required></div>
            </div>
            <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Enviar código</button>
          </form>
        <?php elseif ($paso === 'restablecer'): ?>
          <form method="post" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_recuperacion_admin'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion" value="restablecer">
            <div class="input-group-custom">
              <label>Correo</label>
              <div class="login-input-wrap"><i class="fas fa-envelope"></i><input type="email" value="<?= htmlspecialchars($correoSesion, ENT_QUOTES, 'UTF-8') ?>" readonly></div>
            </div>
            <div class="input-group-custom">
              <label for="codigo">Código de 6 dígitos</label>
              <div class="login-input-wrap"><i class="fas fa-shield-alt"></i><input type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" name="codigo" id="codigo" placeholder="000000" required></div>
            </div>
            <div class="input-group-custom">
              <label for="password_nueva">Nueva contraseña</label>
              <div class="login-input-wrap"><i class="fas fa-lock"></i><input type="password" name="password_nueva" id="password_nueva" minlength="10" required></div>
            </div>
            <div class="input-group-custom">
              <label for="password_confirmar">Confirmar contraseña</label>
              <div class="login-input-wrap"><i class="fas fa-lock"></i><input type="password" name="password_confirmar" id="password_confirmar" minlength="10" required></div>
            </div>
            <button type="submit" class="btn-submit"><i class="fas fa-key"></i> Cambiar contraseña</button>
          </form>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_recuperacion_admin'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion" value="reiniciar">
            <center><button type="submit" class="forgot-password" style="border:0;background:transparent;">Solicitar otro código</button></center>
          </form>
        <?php else: ?>
          <a href="login.html" class="btn-submit"><i class="fas fa-sign-in-alt"></i> Volver al inicio de sesión</a>
        <?php endif; ?>
      </section>
    </div>
  </main>

  <footer class="login-footer"><span>© 2026 SAP Ocosingo · Ocosingo, Chiapas</span><a href="login.html">Acceso administrativo</a></footer>
  <script>
    document.addEventListener('DOMContentLoaded',()=>{
      const body=document.body,toggle=document.getElementById('theme-toggle'),icon=document.getElementById('theme-icon'),text=document.getElementById('theme-text'),logo=document.getElementById('login-logo');
      function pintar(){const dark=body.classList.contains('dark-mode');icon.classList.toggle('fa-moon',!dark);icon.classList.toggle('fa-sun',dark);text.textContent=dark?'Modo claro':'Modo oscuro';logo.src=dark?'assets/img/logoNocturno.png':'assets/img/logo.png';}
      if(localStorage.getItem('theme')==='dark')body.classList.add('dark-mode');pintar();
      toggle.addEventListener('click',()=>{body.classList.toggle('dark-mode');localStorage.setItem('theme',body.classList.contains('dark-mode')?'dark':'light');pintar();});
    });
  </script>
</body>
</html>
