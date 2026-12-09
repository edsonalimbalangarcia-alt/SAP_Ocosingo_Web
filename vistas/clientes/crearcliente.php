<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/clientes/crearcliente.php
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
  /* 1. CONFIGURACIÓN INICIAL                                                   */
  /* ========================================================================== */
  require_once('../../clases/clientes.php');
  if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); }
  
  /* Establecemos zona horaria de Chiapas */
  date_default_timezone_set('America/Mexico_City');

  $mostrar_exito = false;

  /* ========================================================================== */
  /* 2. PROCESAMIENTO DEL FORMULARIO POST                                       */
  /* ========================================================================== */
  if(isset($_POST['registrar'])){
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
      $error_php = 'La sesión del formulario expiró. Recarga la página e inténtalo nuevamente.';
    } else {
    /* trim quita los espacios al inicio y al final, pero conserva los del medio */
    $nom_cli = trim($_POST['nom_cli']);
    $dom_cli_1 = trim($_POST['dom_cli_1']);
    $dom_cli_2 = trim($_POST['dom_cli_2']);
    $tel_cli = trim($_POST['tel_cli']);
    $fecha_nac = $_POST['fecha_nac'];
    
    /* VALIDACIÓN ESTRICTA DE EDAD EN PHP (Tercer Candado) */
    $fecha_nac_dt = DateTime::createFromFormat('Y-m-d', $fecha_nac);
    $hoy = new DateTime();
    $edad = $fecha_nac_dt && $fecha_nac_dt->format('Y-m-d') === $fecha_nac
      ? $hoy->diff($fecha_nac_dt)->y
      : null;

    /* Expresión regular: Obliga a que haya letras, al menos un espacio, y más letras (Nombre Completo) */
    $regex_nombre_completo = '/^[a-zA-ZáéíóúÁÉÍÓÚñÑ]+(?:\s+[a-zA-ZáéíóúÁÉÍÓÚñÑ]+)+$/';

    /* Instanciamos la clase clientes para usarla en las validaciones y el guardado */
    $nuevo = new clientes();

    /* Validación del Nombre */
    if(empty($nom_cli) || !preg_match($regex_nombre_completo, $nom_cli)){
        $error_php = "El nombre debe contener solo letras y debe incluir al menos un nombre y un apellido.";
    } 
    /* Validación del Domicilio 1 (Obligatorio, min 10, max 80) */
    elseif(empty($dom_cli_1) || strlen($dom_cli_1) < 10 || strlen($dom_cli_1) > 80 || !preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/', $dom_cli_1)) {
        $error_php = "El Domicilio 1 es obligatorio, debe tener entre 10 y 80 caracteres y contener letras.";
    } 
    /* NUEVA REGLA: Domicilio 2 idéntico al Domicilio 1 */
    elseif(!empty($dom_cli_2) && strtolower($dom_cli_1) === strtolower($dom_cli_2)) {
        $error_php = "No puede poner el mismo domicilio 2 veces, agregue otro.";
    }
    /* Validación del Domicilio 2 (Opcional, pero si tiene datos: min 3, max 50) */
    elseif(!empty($dom_cli_2) && (strlen($dom_cli_2) < 3 || strlen($dom_cli_2) > 50 || !preg_match('/[a-zA-ZáéíóúÁÉÍÓÚñÑ]/', $dom_cli_2))) {
        $error_php = "El Domicilio 2 debe tener entre 3 y 50 caracteres y contener al menos una letra.";
    }
    /* Validación del Teléfono (Formato) */
    elseif(!preg_match('/^[0-9]{10}$/', $tel_cli)) {
        $error_php = "El teléfono debe tener exactamente 10 dígitos.";
    }
    /* NUEVA REGLA: Validación de Teléfono Duplicado en BD */
    elseif($nuevo->verificarTelefonoExistente($tel_cli)) {
        $error_php = "Este número de teléfono ya está registrado. Por favor, agregue otro.";
    }
    /* Validaciones de Edad */
    elseif($edad === null) {
        $error_php = "La fecha de nacimiento no es válida.";
    } elseif($edad < 18) {
        $error_php = "Error: El cliente debe ser mayor de edad (mínimo 18 años).";
    } elseif($edad > 90) {
        $error_php = "Error: La edad del cliente no puede superar los 90 años.";
    } else {
        /* Guardado en Base de Datos */
        $nuevo->set('nom_cli', $nom_cli);
        $nuevo->set('dom_cli_1', $dom_cli_1);
        $nuevo->set('dom_cli_2', $dom_cli_2);
        $nuevo->set('tel_cli', $tel_cli);
        $nuevo->set('fecha_nac', $fecha_nac);
        $nuevo->set('sexo', $_POST['sexo']);
        
        if($nuevo->crear()){
          $mostrar_exito = true;
        }
    }
    }
  }

  /* CÁLCULO DE LÍMITES PARA EL CALENDARIO (Primer Candado) */
  $fecha_maxima = date('Y-m-d', strtotime('-18 years'));
  $fecha_minima = date('Y-m-d', strtotime('-90 years'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registrar Cliente - SAP</title>
  
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="../../css/estiloRegistroCliente.css?v=20260924-4">
  
  <style>
    .error-msg {
        color: #ff4d4d;
        font-size: 0.85rem;
        margin-top: 5px;
        display: none;
        font-weight: 500;
    }
    .input-error {
        border-color: #ff4d4d !important;
        box-shadow: 0 0 5px rgba(255, 77, 77, 0.3);
    }
  </style>
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
</head>
<body class="sap-unified-admin">
  <?php require __DIR__ . '/../../componentes/admin_header.php'; ?>

  <div class="main-container">
    <div class="form-card shadow-lg">
      
      <div class="card-header-custom text-center">
        <img id="form-logo" src="../../assets/img/logo.png" alt="SAP Logo" class="logo-small">
        <h3>Registro de Cliente</h3>
        <p>Ingresa los datos del nuevo usuario en el sistema</p>
      </div>

      <?php if(isset($error_php)): ?>
        <div class="alert alert-danger text-center p-2 mb-3" style="border-radius: 8px;">
            <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error_php; ?>
        </div>
      <?php endif; ?>

      <form action="" method="POST" id="frmCrearCliente" class="mt-4" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        
        <?php /* CAMPO: NOMBRE COMPLETO */ ?>
        <div class="input-group-custom">
          <label><i class="fas fa-user"></i> Nombre Completo <span class="text-danger">*</span></label>
          <input type="text" id="nom_cli" name="nom_cli" placeholder="Ej. Omar Perez" required 
                 oninput="this.value = this.value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑ\s]/g, '')">
          <div id="error-nom" class="error-msg">Ingresa un nombre válido (solo letras, mínimo nombre y un apellido).</div>
        </div>

        <?php /* CAMPO: DOMICILIO 1 (Obligatorio) */ ?>
        <div class="input-group-custom">
          <label><i class="fas fa-map-marker-alt"></i> Domicilio 1 <span class="text-danger">*</span></label>
          <input type="text" id="dom_cli_1" name="dom_cli_1" minlength="10" maxlength="80" placeholder="Ejemplo: Calle 12 oriente, Centro" required>
          <div id="error-dom1" class="error-msg">El domicilio 1 es obligatorio y debe tener entre 10 y 80 caracteres.</div>
        </div>

        <?php /* CAMPO: DOMICILIO 2 (Opcional - Condicionado) */ ?>
        <div class="input-group-custom">
          <label><i class="fas fa-map-marker-alt"></i> Domicilio 2 (Opcional)</label>
          <input type="text" id="dom_cli_2" name="dom_cli_2" minlength="3" maxlength="50" placeholder="Ejemplo: Ref. Casa azul" disabled title="Primero llena el Domicilio 1">
          <div id="error-dom2" class="error-msg">El domicilio 2 debe tener entre 3 y 50 caracteres si decides llenarlo.</div>
          <div id="error-dom2-match" class="error-msg">No puede poner el mismo domicilio 2 veces, agregue otro.</div>
        </div>

        <div class="row">
          <?php /* CAMPO: TELÉFONO */ ?>
          <div class="col-md-6">
            <div class="input-group-custom">
              <label><i class="fas fa-phone"></i> Teléfono <span class="text-danger">*</span></label>
              <input type="text" id="tel_cli" name="tel_cli" minlength="10" maxlength="10" placeholder="Ej. 9671234567" required>
              <div id="error-tel" class="error-msg">El teléfono debe tener exactamente 10 dígitos numéricos.</div>
            </div>
          </div>
          
          <?php /* CAMPO: SEXO */ ?>
          <div class="col-md-6">
            <div class="input-group-custom">
              <label><i class="fas fa-venus-mars"></i> Sexo <span class="text-danger">*</span></label>
              <select name="sexo" id="sexo" required>
                <option value="">Seleccionar...</option>
                <option value="Hombre">Hombre</option>
                <option value="Mujer">Mujer</option>
              </select>
              <div id="error-sexo" class="error-msg">Por favor, selecciona una opción.</div>
            </div>
          </div>
        </div>

        <?php /* CAMPO: FECHA DE NACIMIENTO */ ?>
        <div class="input-group-custom">
          <label><i class="fas fa-calendar-alt"></i> Fecha de Nacimiento <span class="text-danger">*</span></label>
          <input type="date" id="fecha_nac" name="fecha_nac" min="<?php echo $fecha_minima; ?>" max="<?php echo $fecha_maxima; ?>" required>
          <div id="error-fecha" class="error-msg">Solo se permiten registros de personas mayores de 18 años y hasta 90 años.</div>
        </div>

        <div class="btn-group-custom">
          <button type="submit" name="registrar" class="btn-save">Guardar Cliente</button>
          <?php /* Al dar cancelar, mandamos llamar la función para borrar el borrador */ ?>
          <a href="iniciocliente.php" class="btn-cancel" onclick="limpiarBorrador()">Cancelar</a>
        </div>
      </form>
    </div>
  </div>

  <script src="../../js/jquery.min.js"></script>
  <script src="../../js/sweetalert2.all.min.js"></script>

  <script>
    /* Función para borrar los datos guardados en caso de cancelar o guardar con éxito */
    function limpiarBorrador() {
        const campos = ['nom_cli', 'dom_cli_1', 'dom_cli_2', 'tel_cli', 'sexo', 'fecha_nac'];
        campos.forEach(id => {
            localStorage.removeItem('borrador_cliente_' + id);
        });
    }

    document.addEventListener("DOMContentLoaded", () => {
        
        /* ========================================================================== */
        /* SCRIPT 1: MODO OSCURO                                                      */
        /* ========================================================================== */
        const themeBtn = document.getElementById("theme-toggle");
        const icon = document.getElementById("theme-icon");
        const text = document.getElementById("theme-text");
        const formLogo = document.getElementById("form-logo");

        function updateLogo(isDark) {
            if (formLogo) {
                formLogo.src = isDark ? "../../assets/img/logoNocturno.png" : "../../assets/img/logo.png";
            }
        }

        if (localStorage.getItem("theme") === "dark") {
            document.body.classList.add("dark-mode"); 
            icon.classList.replace("fa-moon", "fa-sun"); 
            text.textContent = "Modo claro";
            updateLogo(true);
        }

        themeBtn.addEventListener("click", () => {
            document.body.classList.toggle("dark-mode");
            const isDark = document.body.classList.contains("dark-mode");
            
            if (isDark) {
                icon.classList.replace("fa-moon", "fa-sun"); 
                text.textContent = "Modo claro"; 
                localStorage.setItem("theme", "dark");
            } else {
                icon.classList.replace("fa-sun", "fa-moon"); 
                text.textContent = "Modo oscuro"; 
                localStorage.setItem("theme", "light");
            }
            updateLogo(isDark);
        });

        /* ========================================================================== */
        /* SCRIPT 2: SISTEMA DE AUTOGUARDADO ESTILO GOOGLE FORMS                      */
        /* ========================================================================== */
        const camposAutoguardado = ['nom_cli', 'dom_cli_1', 'dom_cli_2', 'tel_cli', 'sexo', 'fecha_nac'];
        
        /* 1. Al cargar la página, recuperar los datos si existen */
        camposAutoguardado.forEach(id => {
            const inputElement = document.getElementById(id);
            const valorGuardado = localStorage.getItem('borrador_cliente_' + id);
            
            if (valorGuardado !== null && valorGuardado !== "") {
                inputElement.value = valorGuardado;
            }
            
            /* 2. Escuchar cada vez que el usuario escribe/cambia y guardar al instante */
            inputElement.addEventListener('input', () => {
                localStorage.setItem('borrador_cliente_' + id, inputElement.value);
            });
            inputElement.addEventListener('change', () => {
                localStorage.setItem('borrador_cliente_' + id, inputElement.value);
            });
        });

        /* ========================================================================== */
        /* SCRIPT 3: CONDICIÓN DE DOMICILIOS (Habilita Dom 2 solo si Dom 1 está lleno)*/
        /* ========================================================================== */
        const inputDom1 = document.getElementById('dom_cli_1');
        const inputDom2 = document.getElementById('dom_cli_2');

        function revisarDomicilio1() {
            if(inputDom1.value.trim().length > 0) {
                inputDom2.disabled = false;
                inputDom2.title = "";
            } else {
                inputDom2.disabled = true;
                inputDom2.value = ""; 
                inputDom2.title = "Primero llena el Domicilio 1";
                document.getElementById('error-dom2').style.display = 'none';
                document.getElementById('error-dom2-match').style.display = 'none';
                inputDom2.classList.remove('input-error');
                localStorage.removeItem('borrador_cliente_dom_cli_2'); /* Limpia el borrador del dom 2 si borran el dom 1 */
            }
        }

        /* Ejecutar la revisión al escribir y también al cargar la página (por si restauró un borrador) */
        inputDom1.addEventListener('input', revisarDomicilio1);
        revisarDomicilio1();

        /* ========================================================================== */
        /* SCRIPT 4: VALIDACIONES INLINE (Segundo Candado)                            */
        /* ========================================================================== */
        const form = document.getElementById('frmCrearCliente');
        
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

            const nomCli = document.getElementById('nom_cli').value.trim();
            const domCli1 = document.getElementById('dom_cli_1').value.trim();
            const domCli2 = document.getElementById('dom_cli_2').value.trim();
            const telCli = document.getElementById('tel_cli').value.trim();
            const sexo = document.getElementById('sexo').value;
            const fechaNac = document.getElementById('fecha_nac').value;

            /* 1. Nombre Completo */
            const regexNombreCompleto = /^[a-zA-ZáéíóúÁÉÍÓÚñÑ]+(?:\s+[a-zA-ZáéíóúÁÉÍÓÚñÑ]+)+$/;
            if(nomCli === "" || !regexNombreCompleto.test(nomCli)) {
                toggleError('nom_cli', 'error-nom', true);
                formValido = false;
            } else {
                toggleError('nom_cli', 'error-nom', false);
            }

            /* 2. Domicilio 1 */
            const regexLetrasDir = /[a-zA-ZáéíóúÁÉÍÓÚñÑ]/;
            if(domCli1 === "" || domCli1.length < 10 || domCli1.length > 80 || !regexLetrasDir.test(domCli1)) {
                toggleError('dom_cli_1', 'error-dom1', true);
                formValido = false;
            } else {
                toggleError('dom_cli_1', 'error-dom1', false);
            }

            /* 3. Domicilio 2 */
            if(domCli2 !== "") {
                if(domCli2.toLowerCase() === domCli1.toLowerCase()) {
                    toggleError('dom_cli_2', 'error-dom2-match', true);
                    document.getElementById('error-dom2').style.display = 'none';
                    formValido = false;
                }
                else if(domCli2.length < 3 || domCli2.length > 50 || !regexLetrasDir.test(domCli2)) {
                    toggleError('dom_cli_2', 'error-dom2', true);
                    document.getElementById('error-dom2-match').style.display = 'none';
                    formValido = false;
                } 
                else {
                    toggleError('dom_cli_2', 'error-dom2', false);
                    toggleError('dom_cli_2', 'error-dom2-match', false);
                }
            } else {
                toggleError('dom_cli_2', 'error-dom2', false);
                toggleError('dom_cli_2', 'error-dom2-match', false);
            }

            /* 4. Teléfono */
            const regexTelefono = /^[0-9]{10}$/;
            if(!regexTelefono.test(telCli)) {
                toggleError('tel_cli', 'error-tel', true);
                formValido = false;
            } else {
                toggleError('tel_cli', 'error-tel', false);
            }

            /* 5. Sexo */
            if(sexo === "") {
                toggleError('sexo', 'error-sexo', true);
                formValido = false;
            } else {
                toggleError('sexo', 'error-sexo', false);
            }

            /* 6. Fecha de Nacimiento */
            if(fechaNac === "") {
                toggleError('fecha_nac', 'error-fecha', true);
                formValido = false;
            } else {
                const partesFecha = fechaNac.split('-');
                const birthDate = new Date(partesFecha[0], partesFecha[1] - 1, partesFecha[2]);
                const today = new Date();
                today.setHours(0,0,0,0);
                
                let age = today.getFullYear() - birthDate.getFullYear();
                const m = today.getMonth() - birthDate.getMonth();
                
                if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
                    age--;
                }
                
                if(age < 18 || age > 90) {
                    toggleError('fecha_nac', 'error-fecha', true);
                    formValido = false;
                } else {
                    toggleError('fecha_nac', 'error-fecha', false);
                }
            }

            if(!formValido) {
                e.preventDefault(); 
            }
        });

        /* ========================================================================== */
        /* SCRIPT 5: ALERTA DE ÉXITO                                                  */
        /* ========================================================================== */
        <?php if($mostrar_exito): ?>
            /* Si se guardó en la base de datos con éxito, borramos el borrador */
            limpiarBorrador();
            
            Swal.fire({
                icon: 'success',
                title: 'Cliente guardado con éxito',
                text: 'Redirigiendo...',
                showConfirmButton: false,
                timer: 2000, 
                timerProgressBar: true,
                allowOutsideClick: false
            }).then(() => {
                window.location.href = 'iniciocliente.php';
            });
        <?php endif; ?>
    });
  </script>
</body>
</html>