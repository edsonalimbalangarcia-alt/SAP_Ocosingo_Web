<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/empleados/editarempleado.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de empleados.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol y valida las operaciones de escritura.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

  session_start();
  if (empty($_SESSION['validada']) || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
  }

  require_once('../../clases/empleados.php');
  if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); } 
  $empleado = new empleados();
  
  // Establecer zona horaria
  date_default_timezone_set('America/Mexico_City');
  
  if(isset($_GET['id_emp']) && ctype_digit((string) $_GET['id_emp'])){
    $empleado->set('id_emp', (int) $_GET['id_emp']);
    $row = $empleado->consultar();
    if (!$row) {
      header('Location: inicioempleado.php');
      exit();
    }
  } else {
    header('Location: inicioempleado.php'); 
    exit;
  }

  $mostrar_exito = false;

  if(isset($_POST['registrar'])){
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
      $error_php = 'La sesión del formulario expiró. Recarga la página e inténtalo nuevamente.';
    } else {
    $idEmpleado = $_POST['id_emp_oculto'] ?? '';
    $nomEmp = trim((string) ($_POST['nom_emp'] ?? ''));
    $dirEmp = trim((string) ($_POST['dir_emp'] ?? ''));
    $telEmp = trim((string) ($_POST['tel_emp'] ?? ''));
    $salario = trim((string) ($_POST['salario'] ?? ''));
    $puesto = trim((string) ($_POST['puesto'] ?? ''));
    $regexNombre = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑ]+(?:\s+[a-zA-ZáéíóúÁÉÍÓÚñÑ]+)+$/';

    if (!ctype_digit((string) $idEmpleado)) {
      $error_php = 'El empleado seleccionado no es válido.';
    } elseif (!preg_match($regexNombre, $nomEmp)) {
      $error_php = 'El nombre debe incluir al menos un nombre y un apellido.';
    } elseif ($dirEmp === '' || !preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/', $dirEmp)) {
      $error_php = 'La dirección debe contener al menos una letra.';
    } elseif (!preg_match('/^[0-9]{10}$/', $telEmp)) {
      $error_php = 'El teléfono debe tener exactamente 10 dígitos.';
    } elseif ($empleado->verificarTelefonoDuplicado($telEmp, (int)$idEmpleado)) {
      $error_php = 'Este número de teléfono ya está registrado por otro empleado.';
    } elseif (!is_numeric($salario) || (float) $salario <= 0) {
      $error_php = 'El salario debe ser mayor a cero.';
    } elseif ($puesto === '') {
      $error_php = 'Selecciona el puesto del empleado.';
    } else {
      $empleado->set('id_emp', (int) $idEmpleado);
      $empleado->set('nom_emp', $nomEmp);
      $empleado->set('dir_emp', $dirEmp);
      $empleado->set('tel_emp', $telEmp);
      $empleado->set('salario', $salario);
      $empleado->set('puesto', $puesto);
      $mostrar_exito = $empleado->editar();
      if ($mostrar_exito) { $row = $empleado->consultar(); }
    }
    }
  }
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar Empleado - SAP Ocosingo</title>
  
  <!-- SEO: Meta description -->
  <meta name="description" content="Formulario para editar la información y actualizar los datos de los empleados en el sistema SAP Ocosingo.">
  
  <!-- CSS locales -->
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link href="../../css/googleapis.css" rel="stylesheet">
  <link rel="stylesheet" href="../../css/estiloEditarEmpleado.css?v=20260924-4">

  <style>
    /* Estilos extra para las alertas de validación inline */
    .error-msg {
        display: none;
        color: #dc3545;
        font-size: 0.85rem;
        margin-top: 5px;
        font-weight: 500;
    }
    .input-error {
        border-color: #dc3545 !important;
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
    }
  </style>
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
</head>
<body class="sap-unified-admin">

  <!-- Accesibilidad: Etiqueta header para la navegación principal -->
  <?php require __DIR__ . '/../../componentes/admin_header.php'; ?>

  <!-- Accesibilidad: Etiqueta main para el contenido principal -->
  <main class="form-wrapper">
    <section class="form-card">
      <h3 class="form-title">
        <i class="fas fa-user-edit mr-2" aria-hidden="true"></i> Editar Datos del Empleado
      </h3>

      <?php if(isset($error_php)): ?>
        <div class="alert alert-danger text-center p-2 mb-3"><?php echo htmlspecialchars($error_php); ?></div>
      <?php endif; ?>
      
      <!-- Se eliminó el onsubmit inline y se agregó novalidate para usar JS -->
      <form action="" method="post" id="frmEditarEmpleado" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        
        <!-- CORRECCIÓN: Input oculto para mantener el ID del empleado en el formulario -->
        <input type="hidden" name="id_emp_oculto" value="<?php echo htmlspecialchars($_GET['id_emp']); ?>">

        <!-- Nombre -->
        <div class="form-group mb-3">
          <label for="nom_emp" class="font-weight-bold text-muted">Nombre Completo:</label>
          <div class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text">
                <i class="fas fa-user" aria-hidden="true"></i>
              </span>
            </div>
            <input type="text" class="form-control" name="nom_emp" id="nom_emp" value="<?php echo htmlspecialchars($row['nom_emp']); ?>" placeholder="Ej. Ana López" required>
          </div>
          <div id="error-nom" class="error-msg">Por favor, ingresa un nombre válido (solo letras y espacios).</div>
        </div>

        <!-- Dirección -->
        <div class="form-group mb-3">
          <label for="dir_emp" class="font-weight-bold text-muted">Dirección:</label>
          <div class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text">
                <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
              </span>
            </div>
            <input type="text" class="form-control" name="dir_emp" id="dir_emp" value="<?php echo htmlspecialchars($row['dir_emp']); ?>" placeholder="Dirección del empleado" required>
          </div>
          <div id="error-dir" class="error-msg">La dirección no puede estar vacía ni superar las 150 palabras.</div>
        </div>

        <!-- Teléfono -->
        <div class="form-group mb-3">
          <label for="tel_emp" class="font-weight-bold text-muted">Teléfono:</label>
          <div class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text">
                <i class="fas fa-phone" aria-hidden="true"></i>
              </span>
            </div>
            <input type="tel" class="form-control" name="tel_emp" id="tel_emp" value="<?php echo htmlspecialchars($row['tel_emp']); ?>" minlength="10" maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '');" placeholder="Ej. 9191234567" required>
          </div>
          <div id="error-tel" class="error-msg">Ingresa un número de teléfono válido (solo números, exactamente 10 dígitos).</div>
        </div>

        <!-- Salario -->
        <div class="form-group mb-3">
          <label for="salario" class="font-weight-bold text-muted">Salario:</label>
          <div class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text">
                <i class="fas fa-money-bill-wave" aria-hidden="true"></i>
              </span>
            </div>
            <input type="number" step="0.01" class="form-control" name="salario" id="salario" value="<?php echo htmlspecialchars($row['salario']); ?>" placeholder="0.00" required>
          </div>
          <div id="error-salario" class="error-msg">Ingresa un salario válido mayor a 0.</div>
        </div>

        <!-- Puesto -->
        <div class="form-group mb-3">
          <label for="puesto" class="font-weight-bold text-muted">Puesto:</label>
          <div class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text">
                <i class="fas fa-briefcase" aria-hidden="true"></i>
              </span>
            </div>
            <select class="form-control" name="puesto" id="puesto" required>
              <option value="" disabled hidden>Seleccionar...</option>
              <option value="Atencion al cliente" <?php echo ($row['puesto'] == 'Atencion al cliente') ? 'selected' : ''; ?>>Atención al cliente</option>
              <option value="Tecnico" <?php echo ($row['puesto'] == 'Tecnico') ? 'selected' : ''; ?>>Técnico</option>
              <option value="Administrativo" <?php echo ($row['puesto'] == 'Administrativo') ? 'selected' : ''; ?>>Administrativo</option>
              <option value="Administrador" <?php echo ($row['puesto'] == 'Administrador') ? 'selected' : ''; ?>>Administrador</option>
            </select>
          </div>
          <div id="error-puesto" class="error-msg">Por favor, selecciona un puesto.</div>
        </div>

        <button type="submit" name="registrar" class="btn btn-submit mt-3 w-100" aria-label="Guardar cambios del empleado">
          <i class="fas fa-save mr-2" aria-hidden="true"></i> Guardar Cambios
        </button>

      </form>
    </section>
  </main>

  <!-- Scripts -->
  <!-- CORRECCIÓN: SweetAlert ahora carga desde tu carpeta local JS en lugar de internet -->
<script src="../../js/sweetalert2.all.min.js"></script>  <script>
    document.addEventListener("DOMContentLoaded", () => {
        
        // --- 1. MODO OSCURO ---
        const themeToggleBtn = document.getElementById('theme-toggle');
        const body = document.body;
        const icon = document.getElementById('theme-icon');
        const text = document.getElementById('theme-text');

        function updateTheme(isDark) {
            if (isDark) {
                body.classList.add('dark-mode');
                icon.classList.replace('fa-moon', 'fa-sun');
                text.textContent = 'Modo claro';
            } else {
                body.classList.remove('dark-mode');
                icon.classList.replace('fa-sun', 'fa-moon');
                text.textContent = 'Modo oscuro';
            }
        }

        if (localStorage.getItem('theme') === 'dark') { 
            updateTheme(true);
        }

        themeToggleBtn.addEventListener('click', () => {
            const isDark = !body.classList.contains('dark-mode');
            updateTheme(isDark);
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        });

        // --- 2. VALIDACIÓN INLINE EN FRONTEND ---
        const form = document.getElementById('frmEditarEmpleado');
        
        function toggleError(inputId, errorId, hasError) {
            const input = document.getElementById(inputId);
            const errorMsg = document.getElementById(errorId);
            if(hasError) {
                input.classList.add('input-error');
                errorMsg.style.display = 'block';
            } else {
                input.classList.remove('input-error');
                errorMsg.style.display = 'none';
            }
        }

        form.addEventListener('submit', function(e) {
            let formValido = true;

            const nomEmp = document.getElementById('nom_emp').value.trim();
            const dirEmp = document.getElementById('dir_emp').value.trim();
            const telEmp = document.getElementById('tel_emp').value.trim();
            const salario = document.getElementById('salario').value.trim();
            const puesto = document.getElementById('puesto').value;

            // Validar Nombre
            const regexLetras = /^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/;
            if(nomEmp === "" || !regexLetras.test(nomEmp)) {
                toggleError('nom_emp', 'error-nom', true);
                formValido = false;
            } else {
                toggleError('nom_emp', 'error-nom', false);
            }

            // Validar Dirección (no vacía y max 150 palabras)
            let palabras = dirEmp.split(/\s+/).filter(word => word.length > 0);
            if(dirEmp === "" || palabras.length > 150) {
                toggleError('dir_emp', 'error-dir', true);
                formValido = false;
            } else {
                toggleError('dir_emp', 'error-dir', false);
            }

            // Validar Teléfono (solo números, max 11)
            const regexTel = /^[0-9]{10}$/;
            if(telEmp === "" || !regexTel.test(telEmp)) {
                toggleError('tel_emp', 'error-tel', true);
                formValido = false;
            } else {
                toggleError('tel_emp', 'error-tel', false);
            }

            // Validar Salario
            if(salario === "" || isNaN(salario) || Number(salario) <= 0) {
                toggleError('salario', 'error-salario', true);
                formValido = false;
            } else {
                toggleError('salario', 'error-salario', false);
            }

            // Validar Puesto
            if(puesto === "") {
                toggleError('puesto', 'error-puesto', true);
                formValido = false;
            } else {
                toggleError('puesto', 'error-puesto', false);
            }

            if(!formValido) {
                e.preventDefault(); 
            }
        });

        // --- 3. ALERTA DE ÉXITO AUTOMÁTICA (2 SEGUNDOS) ---
        <?php if($mostrar_exito): ?>
            Swal.fire({
                icon: 'success',
                title: 'Empleado actualizado exitosamente',
                text: 'Redirigiendo a la lista de empleados...',
                showConfirmButton: false,
                timer: 2000, 
                timerProgressBar: true,
                allowOutsideClick: false
            }).then(() => {
                window.location.href = 'inicioempleado.php';
            });
        <?php endif; ?>
    });
  </script>
</body>
</html>
