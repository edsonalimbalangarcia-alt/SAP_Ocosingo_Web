<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/empleados/crearempleado.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de empleados.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol y valida las operaciones de escritura.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

  // --- SEGURIDAD ---
  session_start();
  if(!isset($_SESSION['validada']) || $_SESSION['validada'] != 1 || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
      header("Location: ../../index.html");
      exit(); 
  }
  // -----------------

  require_once('../../clases/empleados.php');
  if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
  $empleadosModel = new empleados();
  
  $mostrar_exito = false;

  if(isset($_POST['registrar'])){
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
      $error_php = 'La sesión del formulario expiró. Recarga la página e inténtalo nuevamente.';
    } else {
    
    $nom_emp = trim($_POST['nom_emp']);
    $dir_emp = trim($_POST['dir_emp']);
    $tel_emp = trim($_POST['tel_emp']);
    $puesto = $_POST['puesto'] ?? '';
    $salario = trim($_POST['salario']);

    // Expresión regular: Obliga a que haya letras, al menos un espacio, y más letras (Nombre Completo)
    $regex_nombre_completo = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑ]+(?:\s+[a-zA-ZáéíóúÁÉÍÓÚñÑ]+)+$/';

    // VALIDACIÓN ESTRICTA EN PHP
    if(empty($nom_emp) || !preg_match($regex_nombre_completo, $nom_emp)){
        $error_php = "El nombre debe contener solo letras y debe incluir al menos un nombre y un apellido.";
    } elseif(empty($dir_emp) || !preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/', $dir_emp)) {
        $error_php = "La dirección debe contener al menos una letra válida.";
    } elseif(!preg_match('/^[0-9]{10}$/', $tel_emp)) {
        $error_php = "El teléfono debe tener exactamente 10 dígitos numéricos.";
    } elseif($empleadosModel->verificarTelefonoExistente($tel_emp)) {
        $error_php = "Este número de teléfono ya está registrado por otro empleado.";
    } elseif(empty($puesto)) {
        $error_php = "Por favor, seleccione el puesto del empleado.";
    } elseif(empty($salario) || !is_numeric($salario) || $salario <= 0) {
        $error_php = "El salario debe ser un número válido mayor a cero.";
    } else {
        $nuevo = $empleadosModel;
        $nuevo->set('nom_emp', $nom_emp);
        $nuevo->set('dir_emp', $dir_emp);
        $nuevo->set('tel_emp', $tel_emp);
        $nuevo->set('salario', $salario);
        $nuevo->set('puesto', $puesto);
        
        if($nuevo->crear()){
          $mostrar_exito = true;
        }
    }
    }
  }
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nuevo Empleado - SAP Ocosingo</title>
  
  <!-- ESTILOS LOCALES -->
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<link href="../../css/googleapis.css" rel="stylesheet">
  <link rel="stylesheet" href="../../css/estiloCrearEmpleado.css?v=20260924-4">

  <style>
    /* Estilos para los mensajes de error inline */
    .error-msg {
        color: #ff4d4d;
        font-size: 0.85rem;
        margin-top: 5px;
        display: none;
        font-weight: 500;
    }
    .input-error {
        border-color: #ff4d4d !important;
        box-shadow: 0 0 5px rgba(255, 77, 77, 0.3) !important;
    }
  </style>
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
</head>
<body class="sap-unified-admin">
  <?php require __DIR__ . '/../../componentes/admin_header.php'; ?>

  <div class="form-card">
    <div class="form-header">
      <i class="fas fa-user-tie fa-3x mb-3" style="color: var(--label-color);"></i>
      <h3>Registro de Empleado</h3>
      <p>Ingresa los datos del nuevo empleado en el sistema</p>
    </div>

    <!-- Muestra errores si logran saltar el JS -->
    <?php if(isset($error_php)): ?>
      <div class="alert alert-danger text-center p-2 mb-3" style="border-radius: 8px;">
          <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error_php; ?>
      </div>
    <?php endif; ?>

    <form action="" method="POST" id="frmCrearEmpleado" novalidate>
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
      
      <div class="form-group">
        <label><i class="fas fa-user"></i> Nombre Completo</label>
        <!-- Atributo oninput remueve cualquier número o carácter raro en tiempo real -->
        <input type="text" class="form-control" name="nom_emp" id="nom_emp" placeholder="Ej. Enry Garcia" required 
               oninput="this.value = this.value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑ\s]/g, '')">
        <div id="error-nom" class="error-msg">Ingresa un nombre válido (solo letras, mínimo nombre y un apellido).</div>
      </div>

      <div class="form-group">
        <label><i class="fas fa-map-marker-alt"></i> Dirección</label>
        <input type="text" class="form-control" name="dir_emp" id="dir_emp" placeholder="Ej. Calle 12 oriente" required>
        <div id="error-dir" class="error-msg">La dirección debe contener al menos una letra válida.</div>
      </div>

      <div class="row-custom">
        <div class="form-group">
          <label><i class="fas fa-phone-alt"></i> Teléfono</label>
          <input type="text" class="form-control" name="tel_emp" id="tel_emp" placeholder="Ej. 9671234567" minlength="10" maxlength="10" required>
          <div id="error-tel" class="error-msg">El teléfono debe tener exactamente 10 dígitos numéricos.</div>
        </div>

        <div class="form-group">
          <label><i class="fas fa-briefcase"></i> Puesto</label>
          <select class="form-control" name="puesto" id="puesto" required>
            <option value="" disabled selected hidden>Seleccionar...</option>
            <option value="Atencion al cliente">Atención al cliente</option>
            <option value="Tecnico">Técnico</option>
            <option value="Administrativo">Administrativo</option>
            <option value="Administrador">Administrador</option>
          </select>
          <div id="error-puesto" class="error-msg">Por favor, selecciona un puesto.</div>
        </div>
      </div>

      <div class="form-group">
        <label><i class="fas fa-money-bill-wave"></i> Salario</label>
        <input type="number" step="0.01" class="form-control" name="salario" id="salario" placeholder="Ej. 2500.00" required>
        <div id="error-salario" class="error-msg">Ingresa un salario numérico válido y mayor a cero.</div>
      </div>

      <button type="submit" name="registrar" class="btn-submit mt-3">Guardar Empleado</button>
      <a href="inicioempleado.php" class="btn-cancel text-center d-block mt-2">Cancelar</a>
    </form>
  </div>

  <script src="../../js/jquery.min.js"></script>
  <script src="../../js/sweetalert2.all.min.js"></script>

  <script>
    document.addEventListener("DOMContentLoaded", () => {
        
        // --- 1. MODO OSCURO ---
        const themeToggleBtn = document.getElementById('theme-toggle');
        const body = document.body;
        const icon = themeToggleBtn.querySelector('i');
        const text = themeToggleBtn.querySelector('span');

        function updateButtonState() {
          if (body.classList.contains('dark-mode')) {
            icon.classList.remove('fa-moon');
            icon.classList.add('fa-sun');
            text.textContent = 'Modo claro';
          } else {
            icon.classList.remove('fa-sun');
            icon.classList.add('fa-moon');
            text.textContent = 'Modo oscuro';
          }
        }

        if (localStorage.getItem('theme') === 'dark') {
          body.classList.add('dark-mode');
        }
        updateButtonState();

        themeToggleBtn.addEventListener('click', () => {
          body.classList.toggle('dark-mode');
          if (body.classList.contains('dark-mode')) {
            localStorage.setItem('theme', 'dark');
          } else {
            localStorage.setItem('theme', 'light');
          }
          updateButtonState();
        });

        // --- 2. VALIDACIÓN INLINE EN FRONTEND ---
        const form = document.getElementById('frmCrearEmpleado');
        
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
            const puesto = document.getElementById('puesto').value;
            const salario = document.getElementById('salario').value.trim();

            // Validar Nombre (Obligatorio mínimo un espacio entre dos palabras puras de letras)
            const regexNombreCompleto = /^[a-zA-ZáéíóúÁÉÍÓÚñÑ]+(?:\s+[a-zA-ZáéíóúÁÉÍÓÚñÑ]+)+$/;
            if(nomEmp === "" || !regexNombreCompleto.test(nomEmp)) {
                toggleError('nom_emp', 'error-nom', true);
                formValido = false;
            } else {
                toggleError('nom_emp', 'error-nom', false);
            }

            // Validar Dirección (Mantenemos la validación simple para que acepte números y letras como "Calle 12")
            const regexLetrasDir = /[a-zA-ZáéíóúÁÉÍÓÚñÑ]/;
            if(dirEmp === "" || !regexLetrasDir.test(dirEmp)) {
                toggleError('dir_emp', 'error-dir', true);
                formValido = false;
            } else {
                toggleError('dir_emp', 'error-dir', false);
            }

            // Validar Teléfono (10 dígitos exactos)
            const regexTelefono = /^[0-9]{10}$/;
            if(!regexTelefono.test(telEmp)) {
                toggleError('tel_emp', 'error-tel', true);
                formValido = false;
            } else {
                toggleError('tel_emp', 'error-tel', false);
            }

            // Validar Puesto
            if(puesto === "") {
                toggleError('puesto', 'error-puesto', true);
                formValido = false;
            } else {
                toggleError('puesto', 'error-puesto', false);
            }

            // Validar Salario
            if(salario === "" || isNaN(salario) || Number(salario) <= 0) {
                toggleError('salario', 'error-salario', true);
                formValido = false;
            } else {
                toggleError('salario', 'error-salario', false);
            }

            // Prevenir envío si algo falló
            if(!formValido) {
                e.preventDefault(); 
            }
        });

        // --- 3. ALERTA DE ÉXITO AUTOMÁTICA (2 SEGUNDOS) ---
        <?php if($mostrar_exito): ?>
            Swal.fire({
                icon: 'success',
                title: 'Empleado registrado con éxito',
                text: 'Redirigiendo a la lista...',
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