<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/asistencia/inicioasistencia.php
   PARA QUÉ SIRVE: Interfaz administrativa para registrar entrada y salida de empleados.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol y protege formularios con CSRF.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

// 1) Inicia sesión y usa la hora local de México para registrar asistencia.
session_start();
date_default_timezone_set('America/Mexico_City');

// 2) SEGURIDAD: sólo el Administrador puede usar este módulo.
if (
    empty($_SESSION['validada']) ||
    strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0
) {
    header('Location: ../../login.html');
    exit();
}

// 3) Conexión con MariaDB.
require_once '../../clases/conexion.php';
$con = (new Conexion())->getConexion();

// 4) SEGURIDAD CSRF para los botones de entrada y salida.
if (empty($_SESSION['csrf_asistencia'])) {
    $_SESSION['csrf_asistencia'] = bin2hex(random_bytes(32));
}

// 5) Comprueba que la tabla de asistencia exista.
$tablaOk = false;
$consultaTabla = $con->query("SHOW TABLES LIKE 'asistencia_empleados'");
if ($consultaTabla && $consultaTabla->num_rows > 0) {
    $tablaOk = true;
}

$flash = '';
$error = '';

// 6) Procesa una entrada o salida enviada desde el formulario rápido.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tablaOk) {
    $token = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_asistencia'], $token)) {
        $error = 'La sesión del formulario expiró.';
    } else {
        $idEmpleado = (int)($_POST['id_emp'] ?? 0);
        $accion = (string)($_POST['accion'] ?? '');
        $observaciones = trim((string)($_POST['observaciones'] ?? ''));

        if ($idEmpleado <= 0) {
            $error = 'Selecciona un empleado.';
        } elseif ($accion === 'entrada') {
            /*
             * INSERT ... ON DUPLICATE KEY:
             * la base sólo permite un registro por empleado y fecha.
             * Si ya existe, conserva la primera entrada y sólo actualiza
             * la observación cuando se escribió una nueva.
             */
            $stmt = $con->prepare(
                "INSERT INTO asistencia_empleados
                 (id_emp, fecha, hora_entrada, estado, observaciones)
                 VALUES (?, CURDATE(), CURTIME(), 'Incompleto', ?)
                 ON DUPLICATE KEY UPDATE
                   hora_entrada = COALESCE(hora_entrada, CURTIME()),
                   observaciones = IF(? = '', observaciones, ?)"
            );
            $stmt->bind_param('isss', $idEmpleado, $observaciones, $observaciones, $observaciones);
            $stmt->execute();
            $flash = 'Entrada registrada.';
        } elseif ($accion === 'salida') {
            // Sólo registra salida si antes existe una entrada de hoy.
            $stmt = $con->prepare(
                "UPDATE asistencia_empleados
                 SET hora_salida = CURTIME(),
                     estado = 'Presente',
                     observaciones = IF(? = '', observaciones, ?)
                 WHERE id_emp = ?
                   AND fecha = CURDATE()
                   AND hora_entrada IS NOT NULL"
            );
            $stmt->bind_param('ssi', $observaciones, $observaciones, $idEmpleado);
            $stmt->execute();
            $flash = $stmt->affected_rows > 0
                ? 'Salida registrada.'
                : 'Primero registra la entrada del empleado.';
        }
    }
}

// 7) Fecha que se desea consultar. Si es inválida, se usa hoy.
$fecha = (string)($_GET['fecha'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    $fecha = date('Y-m-d');
}

// 8) Lista de empleados para el selector del formulario.
$empleados = [];
$resultadoEmpleados = $con->query('SELECT id_emp, nom_emp, puesto FROM empleado ORDER BY nom_emp');
if ($resultadoEmpleados) {
    while ($fila = $resultadoEmpleados->fetch_assoc()) {
        $empleados[] = $fila;
    }
}

// 9) Une empleados + asistencia de la fecha consultada.
$registros = [];
if ($tablaOk) {
    $stmt = $con->prepare(
        'SELECT e.id_emp, e.nom_emp, e.puesto,
                a.id_asistencia, a.fecha, a.hora_entrada, a.hora_salida,
                a.estado, a.observaciones
         FROM empleado e
         LEFT JOIN asistencia_empleados a
           ON a.id_emp = e.id_emp
          AND a.fecha = ?
         ORDER BY e.nom_emp'
    );
    $stmt->bind_param('s', $fecha);
    $stmt->execute();
    $resultado = $stmt->get_result();

    while ($fila = $resultado->fetch_assoc()) {
        $registros[] = $fila;
    }
}

// 10) Métricas de la fecha consultada.
$entradas = count(array_filter($registros, fn($fila) => !empty($fila['hora_entrada'])));
$salidas = count(array_filter($registros, fn($fila) => !empty($fila['hora_salida'])));
$pendientes = count(array_filter(
    $registros,
    fn($fila) => !empty($fila['hora_entrada']) && empty($fila['hora_salida'])
));
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Asistencia | SAP Ocosingo</title>
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="../../css/estiloCliente.css">
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
  <script src="../../js/sweetalert2.all.min.js"></script>
</head>
<body class="sap-unified-admin">
  <?php require __DIR__ . '/../../componentes/admin_header.php'; ?>

  <main class="admin-shell">
    <section class="module-hero">
      <div>
        <div class="eyebrow"><i class="fas fa-user-clock"></i> Personal</div>
        <h1>Entradas y salidas de empleados</h1>
        <p>Registra la asistencia diaria con dos acciones directas. El sistema evita duplicar un registro del mismo empleado en la misma fecha.</p>
      </div>
      <div class="hero-actions">
        <a class="action-btn secondary" href="../empleados/inicioempleado.php"><i class="fas fa-user-tie"></i> Empleados</a>
        <a class="action-btn ghost" href="../../index2.php"><i class="fas fa-arrow-left"></i> Panel</a>
      </div>
    </section>

    <?php if (!$tablaOk): ?>
      <section class="sap-card">
        <h2>Módulo pendiente de instalar</h2>
        <p>Ejecuta <code>database/agua_sap_ocosingo_limpia.sql</code> en HeidiSQL.</p>
      </section>
    <?php else: ?>
      <section class="stats-grid">
        <article class="stat-card">
          <span class="stat-icon"><i class="fas fa-users"></i></span>
          <div><small>Personal</small><strong><?= count($registros) ?></strong><span>Empleados registrados</span></div>
        </article>
        <article class="stat-card">
          <span class="stat-icon"><i class="fas fa-sign-in-alt"></i></span>
          <div><small>Entradas</small><strong><?= $entradas ?></strong><span>En la fecha consultada</span></div>
        </article>
        <article class="stat-card">
          <span class="stat-icon"><i class="fas fa-sign-out-alt"></i></span>
          <div><small>Salidas</small><strong><?= $salidas ?></strong><span>Jornadas cerradas</span></div>
        </article>
        <article class="stat-card priority">
          <span class="stat-icon"><i class="fas fa-hourglass-half"></i></span>
          <div><small>Pendientes</small><strong><?= $pendientes ?></strong><span>Entrada sin salida</span></div>
        </article>
      </section>

      <section class="toolbar-card">
        <div class="toolbar-heading">
          <div>
            <h2>Registro rápido de hoy</h2>
            <p>Selecciona un empleado y pulsa Entrada o Salida. No necesitas abrir otra página.</p>
          </div>
          <span class="result-badge"><?= date('d/m/Y') ?></span>
        </div>

        <form method="post" class="attendance-quick-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_asistencia']) ?>">

          <label>
            <span>Empleado</span>
            <select class="sap-field" name="id_emp" required>
              <option value="">Seleccionar empleado</option>
              <?php foreach ($empleados as $empleado): ?>
                <option value="<?= (int)$empleado['id_emp'] ?>">
                  <?= htmlspecialchars($empleado['nom_emp'] . ' · ' . $empleado['puesto']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </label>

          <label class="attendance-note">
            <span>Observación opcional</span>
            <input class="sap-field" name="observaciones" maxlength="250" placeholder="Ej. salida a trabajo de campo">
          </label>

          <div class="attendance-buttons">
            <button class="action-btn primary" name="accion" value="entrada">
              <i class="fas fa-sign-in-alt"></i> Registrar entrada
            </button>
            <button class="action-btn secondary" name="accion" value="salida">
              <i class="fas fa-sign-out-alt"></i> Registrar salida
            </button>
          </div>
        </form>
      </section>

      <section class="toolbar-card compact-toolbar">
        <form method="get" class="date-filter-form">
          <label>
            <span>Consultar fecha</span>
            <input class="sap-field" type="date" name="fecha" value="<?= htmlspecialchars($fecha) ?>">
          </label>
          <button class="action-btn secondary"><i class="fas fa-search"></i> Consultar</button>
          <?php if ($fecha !== date('Y-m-d')): ?>
            <a class="action-btn ghost" href="inicioasistencia.php">Hoy</a>
          <?php endif; ?>
        </form>
      </section>

      <section class="data-card">
        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Empleado</th>
                <th>Entrada</th>
                <th>Salida</th>
                <th>Estado</th>
                <th>Observación</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($registros as $registro): ?>
                <tr>
                  <td data-label="Empleado">
                    <div class="identity-cell">
                      <span class="avatar-circle"><?= htmlspecialchars(strtoupper(substr($registro['nom_emp'], 0, 1))) ?></span>
                      <div>
                        <strong><?= htmlspecialchars($registro['nom_emp']) ?></strong>
                        <small><?= htmlspecialchars($registro['puesto']) ?></small>
                      </div>
                    </div>
                  </td>
                  <td data-label="Entrada">
                    <?= !empty($registro['hora_entrada'])
                      ? '<span class="soft-badge"><i class="fas fa-sign-in-alt"></i> ' . htmlspecialchars(substr($registro['hora_entrada'], 0, 5)) . '</span>'
                      : '—' ?>
                  </td>
                  <td data-label="Salida">
                    <?= !empty($registro['hora_salida'])
                      ? '<span class="soft-badge"><i class="fas fa-sign-out-alt"></i> ' . htmlspecialchars(substr($registro['hora_salida'], 0, 5)) . '</span>'
                      : '—' ?>
                  </td>
                  <td data-label="Estado"><span class="soft-badge"><?= htmlspecialchars($registro['estado'] ?? 'Sin registro') ?></span></td>
                  <td data-label="Observación"><?= htmlspecialchars($registro['observaciones'] ?? '—') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <script>
    // Mantiene el tema claro/oscuro igual que el resto del panel.
    function pintarTema() {
      const oscuro = document.body.classList.contains('dark-mode');
      const icono = document.getElementById('theme-icon');
      const texto = document.getElementById('theme-text');
      const logo = document.getElementById('brand-logo');

      icono.className = oscuro ? 'fas fa-sun' : 'fas fa-moon';
      texto.textContent = oscuro ? 'Modo claro' : 'Modo oscuro';
      logo.src = oscuro ? '../../assets/img/logoNocturno.png' : '../../assets/img/logo.png';
    }

    document.addEventListener('DOMContentLoaded', () => {
      if (localStorage.getItem('theme') === 'dark') {
        document.body.classList.add('dark-mode');
      }
      pintarTema();

      document.getElementById('theme-toggle').onclick = () => {
        document.body.classList.toggle('dark-mode');
        localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light');
        pintarTema();
      };

      <?php if ($flash): ?>
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: <?= json_encode($flash) ?>,
        showConfirmButton: false,
        timer: 1800
      });
      <?php endif; ?>

      <?php if ($error): ?>
      Swal.fire({
        icon: 'error',
        title: 'No se pudo registrar',
        text: <?= json_encode($error) ?>,
        confirmButtonColor: '#1591DC'
      });
      <?php endif; ?>
    });
  </script>
</body>
</html>
