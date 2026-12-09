<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/clientes/editarcliente.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de clientes.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol y mantiene tokens CSRF en operaciones sensibles.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

  session_start();
  if (empty($_SESSION['validada']) || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
  }
  /* ========================================================================== */
  /* 1. INICIALIZACIÓN Y CONFIGURACIÓN BÁSICA                                   */
  /* ========================================================================== */
  require_once('../../clases/clientes.php');
  if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); } 
  $cliente = new clientes();
  date_default_timezone_set('America/Mexico_City');
  
  /* ========================================================================== */
  /* 2. RECEPCIÓN DE DATOS (MÉTODO GET) - CARGAR DATOS ACTUALES                 */
  /* ========================================================================== */
  if(isset($_GET['id_cli']) && ctype_digit((string) $_GET['id_cli'])){
    $id_actual = (int) $_GET['id_cli'];
    $cliente->set('id_cli', $id_actual);
    $row = $cliente->consultar();
    if (!$row) {
      header('Location: iniciocliente.php');
      exit();
    }
  } else {
    header('Location: iniciocliente.php'); 
    exit;
  }

  $mostrar_exito = false;

  /* ========================================================================== */
  /* 3. PROCESAMIENTO DEL FORMULARIO (POST) - ACTUALIZAR DATOS                  */
  /* ========================================================================== */
  if(isset($_POST['registrar'])){
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
      $error_php = 'La sesión del formulario expiró. Recarga la página e inténtalo nuevamente.';
    } else {
    $cliente->set('id_cli', $id_actual);
    
    $nom_cli = trim($_POST['nom_cli']);
    $dom_cli_1 = trim($_POST['dom_cli_1']);
    $dom_cli_2 = trim($_POST['dom_cli_2']);
    $tel_cli = trim($_POST['tel_cli']);
    $fecha_nac = $_POST['fecha_nac'];
    $sexo = $_POST['sexo'];

    $fecha_nac_dt = DateTime::createFromFormat('Y-m-d', $fecha_nac);
    $hoy = new DateTime();
    $edad = $fecha_nac_dt && $fecha_nac_dt->format('Y-m-d') === $fecha_nac
      ? $hoy->diff($fecha_nac_dt)->y
      : null;

    $regex_nombre_completo = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑ]+(?:\s+[a-zA-ZáéíóúÁÉÍÓÚñÑ]+)+$/';

    if(empty($nom_cli) || !preg_match($regex_nombre_completo, $nom_cli)){
        $error_php = "El nombre debe incluir al menos un nombre y un apellido.";
    } 
    elseif(empty($dom_cli_1) || strlen($dom_cli_1) < 10 || strlen($dom_cli_1) > 80 || !preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/', $dom_cli_1)) {
        $error_php = "El Domicilio 1 es obligatorio, debe tener entre 10 y 80 caracteres.";
    } 
    elseif(!empty($dom_cli_2) && strtolower($dom_cli_1) === strtolower($dom_cli_2)) {
        $error_php = "No puede poner el mismo domicilio 2 veces.";
    }
    elseif(!empty($dom_cli_2) && (strlen($dom_cli_2) < 3 || strlen($dom_cli_2) > 50 || !preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/', $dom_cli_2))) {
        $error_php = "El Domicilio 2 debe tener entre 3 y 50 caracteres.";
    }
    elseif(!preg_match('/^[0-9]{10}$/', $tel_cli)) {
        $error_php = "El teléfono debe tener exactamente 10 dígitos numéricos.";
    }
    /* NUEVA REGLA: Validación de Teléfono Duplicado al Editar */
    elseif($cliente->verificarTelefonoDuplicado($tel_cli, $id_actual)) {
        $error_php = "Este número de teléfono ya está registrado por otro cliente. Por favor, agregue otro.";
    }
    elseif($edad === null) {
        $error_php = "La fecha de nacimiento no es válida.";
    }
    elseif($edad < 18 || $edad > 90) {
        $error_php = "Error: El cliente debe tener entre 18 y 90 años.";
    } 
    else {
        $cliente->set('nom_cli', $nom_cli);
        $cliente->set('dom_cli_1', $dom_cli_1);
        $cliente->set('dom_cli_2', $dom_cli_2);
        $cliente->set('tel_cli', $tel_cli);
        $cliente->set('fecha_nac', $fecha_nac);
        $cliente->set('sexo', $sexo);

        if($cliente->editar()){
            $mostrar_exito = true;
        }
    }
    }
  }

  $fecha_maxima = date('Y-m-d', strtotime('-18 years'));
  $fecha_minima = date('Y-m-d', strtotime('-90 years'));
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar Cliente - SAP Ocosingo</title>
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="../../css/estiloEditarCliente.css?v=20260924-4">
  <style>
    .error-msg { color: #ff4d4d; font-size: 0.85rem; margin-top: 5px; display: none; font-weight: 500; }
    .input-error { border-color: #ff4d4d !important; box-shadow: 0 0 5px rgba(255, 77, 77, 0.3) !important; }
  </style>
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
</head>
<body class="sap-unified-admin">
  <?php require __DIR__ . '/../../componentes/admin_header.php'; ?>

  <div class="form-wrapper">
    <div class="form-card">
      <h3 class="form-title"><i class="fas fa-user-edit mr-2"></i> Editar Datos del Cliente</h3>
      
      <?php if(isset($error_php)): ?>
        <div class="alert alert-danger text-center p-2 mb-3">
            <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error_php; ?>
        </div>
      <?php endif; ?>

      <form action="" method="post" id="frmEditarCliente" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div class="form-group mb-3">
          <label class="font-weight-bold text-muted">Nombre Completo:</label>
          <input type="text" class="form-control" name="nom_cli" id="nom_cli" value="<?php echo htmlspecialchars($row['nom_cli']); ?>" required>
        </div>

        <div class="form-group mb-3">
          <label class="font-weight-bold text-muted">Domicilio 1:</label>
          <input type="text" class="form-control" name="dom_cli_1" id="dom_cli_1" value="<?php echo htmlspecialchars($row['dom_cli_1']); ?>" required>
        </div>

        <div class="form-group mb-3">
          <label class="font-weight-bold text-muted">Domicilio 2 (Opcional):</label>
          <input type="text" class="form-control" name="dom_cli_2" id="dom_cli_2" value="<?php echo htmlspecialchars($row['dom_cli_2'] ?? ''); ?>">
        </div>

        <div class="form-group mb-3">
          <label class="font-weight-bold text-muted">Teléfono:</label>
          <input type="text" class="form-control" name="tel_cli" id="tel_cli" 
                 value="<?php echo htmlspecialchars($row['tel_cli']); ?>" 
                 maxlength="10" 
                 oninput="this.value = this.value.replace(/[^0-9]/g, '')" required>
        </div>

        <div class="form-group mb-3">
          <label class="font-weight-bold text-muted">Fecha de Nacimiento:</label>
          <input type="date" class="form-control" name="fecha_nac" id="fecha_nac" value="<?php echo htmlspecialchars($row['fecha_nac']); ?>" min="<?php echo $fecha_minima; ?>" max="<?php echo $fecha_maxima; ?>" required>
        </div>

        <div class="form-group mb-4">
          <label class="font-weight-bold text-muted">Sexo:</label>
          <select class="form-control" name="sexo" id="sexo" required>
            <option value="Mujer" <?php if($row['sexo'] == 'Mujer') echo 'selected'; ?>>Mujer</option>
            <option value="Hombre" <?php if($row['sexo'] == 'Hombre') echo 'selected'; ?>>Hombre</option>
          </select>
        </div>

        <button type="submit" name="registrar" class="btn btn-primary w-100">Guardar Cambios</button>
      </form>
    </div>
  </div>

  <script src="../../js/jquery.min.js"></script>
  <script src="../../js/sweetalert2.all.min.js"></script>
  <script>
    /* Lógica de Tema y Autoguardado */
    document.addEventListener("DOMContentLoaded", () => {
        // MODO OSCURO
        const toggleBtn = document.getElementById("theme-toggle");
        const icon = document.getElementById("theme-icon");
        const text = document.getElementById("theme-text");
        if (localStorage.getItem("theme") === "dark") { 
            document.body.classList.add("dark-mode"); icon.classList.replace("fa-moon", "fa-sun"); text.textContent = "Modo claro"; 
        }
        toggleBtn.addEventListener("click", () => {
            document.body.classList.toggle("dark-mode");
            const isDark = document.body.classList.contains("dark-mode");
            icon.classList.replace(isDark ? "fa-moon" : "fa-sun", isDark ? "fa-sun" : "fa-moon");
            text.textContent = isDark ? "Modo claro" : "Modo oscuro";
            localStorage.setItem("theme", isDark ? "dark" : "light");
        });

        // AUTOGUARDADO (Google Forms style)
        const campos = ['nom_cli', 'dom_cli_1', 'dom_cli_2', 'tel_cli', 'sexo', 'fecha_nac'];
        campos.forEach(id => {
            const el = document.getElementById(id);
            const saved = localStorage.getItem('borrador_edit_' + id);
            if (saved) el.value = saved;
            el.addEventListener('input', () => localStorage.setItem('borrador_edit_' + id, el.value));
        });

        <?php if($mostrar_exito): ?>
            campos.forEach(id => localStorage.removeItem('borrador_edit_' + id));
            Swal.fire({icon: 'success', title: 'Actualizado', timer: 2000, showConfirmButton: false}).then(() => window.location.href = 'iniciocliente.php');
        <?php endif; ?>
    });

    function limpiarBorrador() {
        const campos = ['nom_cli', 'dom_cli_1', 'dom_cli_2', 'tel_cli', 'sexo', 'fecha_nac'];
        campos.forEach(id => localStorage.removeItem('borrador_edit_' + id));
    }
  </script>
</body>
</html>