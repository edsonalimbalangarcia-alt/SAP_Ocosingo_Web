<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/avisos/inicioaviso.php
   PARA QUÉ SIRVE: Interfaz administrativa para publicar avisos del servicio.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol y protege formularios con CSRF.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

// 1) Inicia la sesión y define la zona horaria usada en fechas y horas.
session_start();
date_default_timezone_set('America/Mexico_City');

// 2) SEGURIDAD: sólo un Administrador autenticado puede entrar a esta página.
if (
    empty($_SESSION['validada']) ||
    strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0
) {
    header('Location: ../../login.html');
    exit();
}

// 3) Abre la conexión a MariaDB.
require_once '../../clases/conexion.php';
$con = (new Conexion())->getConexion();

// 4) SEGURIDAD CSRF: token que evita envíos de formularios desde otros sitios.
if (empty($_SESSION['csrf_avisos'])) {
    $_SESSION['csrf_avisos'] = bin2hex(random_bytes(32));
}

// 5) Comprueba que la tabla del módulo exista antes de usarla.
$tablaOk = false;
$consultaTabla = $con->query("SHOW TABLES LIKE 'avisos_servicio'");
if ($consultaTabla && $consultaTabla->num_rows > 0) {
    $tablaOk = true;
}

$flash = '';
$error = '';

// 6) Procesa las acciones del formulario: guardar, publicar/ocultar o eliminar.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tablaOk) {
    $token = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_avisos'], $token)) {
        $error = 'La sesión del formulario expiró.';
    } else {
        $accion = (string)($_POST['accion'] ?? '');
        $idAviso = (int)($_POST['id_aviso'] ?? 0);

        if ($accion === 'guardar') {
            $titulo = trim((string)($_POST['titulo'] ?? ''));
            $mensaje = trim((string)($_POST['mensaje'] ?? ''));
            $tipo = (string)($_POST['tipo'] ?? 'Informativo');
            $fechaInicio = str_replace('T', ' ', (string)($_POST['fecha_inicio'] ?? ''));
            $fechaFin = str_replace('T', ' ', (string)($_POST['fecha_fin'] ?? ''));
            $tiposPermitidos = ['Informativo', 'Corte', 'Mantenimiento', 'Urgente'];

            if (
                $titulo === '' ||
                $mensaje === '' ||
                $fechaInicio === '' ||
                !in_array($tipo, $tiposPermitidos, true)
            ) {
                $error = 'Completa título, mensaje, tipo y fecha de inicio.';
            } else {
                $fechaFin = $fechaFin !== '' ? $fechaFin : null;

                if ($idAviso > 0) {
                    // Edita un aviso existente.
                    $stmt = $con->prepare(
                        'UPDATE avisos_servicio
                         SET titulo = ?, mensaje = ?, tipo = ?, fecha_inicio = ?, fecha_fin = ?
                         WHERE id_aviso = ?'
                    );
                    $stmt->bind_param('sssssi', $titulo, $mensaje, $tipo, $fechaInicio, $fechaFin, $idAviso);
                } else {
                    // Crea un aviso nuevo.
                    $stmt = $con->prepare(
                        'INSERT INTO avisos_servicio
                         (titulo, mensaje, tipo, fecha_inicio, fecha_fin)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $stmt->bind_param('sssss', $titulo, $mensaje, $tipo, $fechaInicio, $fechaFin);
                }

                $stmt->execute();
                $flash = $idAviso > 0 ? 'Aviso actualizado.' : 'Aviso publicado.';
            }
        } elseif ($accion === 'toggle') {
            // Cambia entre visible y oculto sin borrar el aviso.
            $stmt = $con->prepare(
                'UPDATE avisos_servicio
                 SET activo = IF(activo = 1, 0, 1)
                 WHERE id_aviso = ?'
            );
            $stmt->bind_param('i', $idAviso);
            $stmt->execute();
            $flash = 'Estado del aviso actualizado.';
        } elseif ($accion === 'eliminar') {
            // Elimina el aviso seleccionado.
            $stmt = $con->prepare('DELETE FROM avisos_servicio WHERE id_aviso = ?');
            $stmt->bind_param('i', $idAviso);
            $stmt->execute();
            $flash = 'Aviso eliminado.';
        }
    }
}

// 7) Carga los avisos para mostrarlos en pantalla.
$avisos = [];
if ($tablaOk) {
    $resultado = $con->query(
        'SELECT * FROM avisos_servicio
         ORDER BY activo DESC, fecha_inicio DESC'
    );

    if ($resultado) {
        while ($fila = $resultado->fetch_assoc()) {
            $avisos[] = $fila;
        }
    }
}

// 8) Calcula las métricas de las tarjetas superiores.
$activos = count(array_filter($avisos, fn($aviso) => (int)$aviso['activo'] === 1));
$urgentes = count(array_filter(
    $avisos,
    fn($aviso) => $aviso['tipo'] === 'Urgente' && (int)$aviso['activo'] === 1
));
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Avisos | SAP Ocosingo</title>
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="../../css/estiloComentarios.css">
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
  <script src="../../js/sweetalert2.all.min.js"></script>
</head>
<body class="sap-unified-admin">
  <?php require __DIR__ . '/../../componentes/admin_header.php'; ?>

  <main class="admin-shell">
    <section class="module-hero">
      <div>
        <div class="eyebrow"><i class="fas fa-bullhorn"></i> Comunicación operativa</div>
        <h1>Avisos del servicio</h1>
        <p>Publica comunicados que aparecerán en la página de inicio y estarán disponibles para la aplicación móvil mediante la API.</p>
      </div>
      <div class="hero-actions">
        <a class="action-btn secondary" href="../../index.html#avisos" target="_blank" rel="noopener noreferrer">
          <i class="fas fa-eye"></i> Ver sitio público
        </a>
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
          <span class="stat-icon"><i class="fas fa-bullhorn"></i></span>
          <div><small>Total</small><strong><?= count($avisos) ?></strong><span>Avisos registrados</span></div>
        </article>
        <article class="stat-card">
          <span class="stat-icon"><i class="fas fa-eye"></i></span>
          <div><small>Activos</small><strong><?= $activos ?></strong><span>Visibles para usuarios</span></div>
        </article>
        <article class="stat-card priority">
          <span class="stat-icon"><i class="fas fa-exclamation-triangle"></i></span>
          <div><small>Urgentes</small><strong><?= $urgentes ?></strong><span>Comunicados prioritarios</span></div>
        </article>
        <article class="stat-card">
          <span class="stat-icon"><i class="fas fa-globe"></i></span>
          <div><small>Publicación</small><strong>Web</strong><span>También disponible vía API</span></div>
        </article>
      </section>

      <section class="toolbar-card operation-form-card">
        <div class="toolbar-heading">
          <div>
            <h2 id="notice-form-title">Publicar aviso</h2>
            <p>Escribe un mensaje breve y específico. Evita información técnica que no sea útil para el ciudadano.</p>
          </div>
          <button class="clear-btn" type="button" id="reset-notice"><i class="fas fa-plus"></i> Nuevo</button>
        </div>

        <form method="post" id="notice-form" class="operation-form-grid">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_avisos']) ?>">
          <input type="hidden" name="accion" value="guardar">
          <input type="hidden" name="id_aviso" id="id_aviso">

          <label>
            <span>Título *</span>
            <input class="sap-field" name="titulo" id="titulo" maxlength="120" required placeholder="Ej. Mantenimiento en red principal">
          </label>

          <label>
            <span>Tipo *</span>
            <select class="sap-field" name="tipo" id="tipo">
              <option>Informativo</option>
              <option>Corte</option>
              <option>Mantenimiento</option>
              <option>Urgente</option>
            </select>
          </label>

          <label>
            <span>Publicar desde *</span>
            <input class="sap-field" type="datetime-local" name="fecha_inicio" id="fecha_inicio" value="<?= date('Y-m-d\TH:i') ?>" required>
          </label>

          <label>
            <span>Ocultar después</span>
            <input class="sap-field" type="datetime-local" name="fecha_fin" id="fecha_fin">
          </label>

          <label class="wide-field">
            <span>Mensaje *</span>
            <textarea class="sap-field" name="mensaje" id="mensaje" maxlength="800" rows="3" required placeholder="Explica qué ocurre, a quién afecta y qué debe hacer el usuario."></textarea>
          </label>

          <div class="wide-field form-submit-row">
            <button class="action-btn primary"><i class="fas fa-paper-plane"></i> Guardar aviso</button>
          </div>
        </form>
      </section>

      <section class="comments-grid">
        <?php if ($avisos): ?>
          <?php foreach ($avisos as $aviso): ?>
            <article class="comment-card">
              <div class="comment-card-head">
                <div class="comment-avatar">
                  <i class="fas <?= $aviso['tipo'] === 'Urgente' ? 'fa-exclamation' : 'fa-bullhorn' ?>"></i>
                </div>
                <div class="comment-identity">
                  <strong><?= htmlspecialchars($aviso['titulo']) ?></strong>
                  <span><?= htmlspecialchars($aviso['tipo']) ?> · <?= htmlspecialchars(date('d/m/Y H:i', strtotime($aviso['fecha_inicio']))) ?></span>
                </div>
                <span class="status-chip <?= (int)$aviso['activo'] === 1 ? 'reviewed' : 'pending' ?>">
                  <?= (int)$aviso['activo'] === 1 ? 'Publicado' : 'Oculto' ?>
                </span>
              </div>

              <p class="comment-message"><?= nl2br(htmlspecialchars($aviso['mensaje'])) ?></p>

              <div class="comment-actions">
                <button
                  class="card-action primary"
                  type="button"
                  onclick='editarAviso(<?= json_encode($aviso, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                  <i class="fas fa-edit"></i> Editar
                </button>

                <form method="post" class="inline-form">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_avisos']) ?>">
                  <input type="hidden" name="accion" value="toggle">
                  <input type="hidden" name="id_aviso" value="<?= (int)$aviso['id_aviso'] ?>">
                  <button class="card-action primary">
                    <i class="fas fa-toggle-on"></i> <?= (int)$aviso['activo'] === 1 ? 'Ocultar' : 'Publicar' ?>
                  </button>
                </form>

                <form method="post" class="inline-form" onsubmit="return confirm('¿Eliminar este aviso?')">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_avisos']) ?>">
                  <input type="hidden" name="accion" value="eliminar">
                  <input type="hidden" name="id_aviso" value="<?= (int)$aviso['id_aviso'] ?>">
                  <button class="card-action danger"><i class="fas fa-trash"></i> Eliminar</button>
                </form>
              </div>
            </article>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="empty-state">
            <i class="fas fa-bullhorn"></i>
            <h3>No hay avisos</h3>
            <p>Los avisos publicados aparecerán aquí y en la página principal.</p>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>

  <script>
    // Cambia únicamente la apariencia; no modifica datos del sistema.
    function pintarTema() {
      const oscuro = document.body.classList.contains('dark-mode');
      const icono = document.getElementById('theme-icon');
      const texto = document.getElementById('theme-text');
      const logo = document.getElementById('brand-logo');

      icono.className = oscuro ? 'fas fa-sun' : 'fas fa-moon';
      texto.textContent = oscuro ? 'Modo claro' : 'Modo oscuro';
      logo.src = oscuro ? '../../assets/img/logoNocturno.png' : '../../assets/img/logo.png';
    }

    function convertirFechaLocal(valor) {
      return valor ? String(valor).replace(' ', 'T').slice(0, 16) : '';
    }

    // Coloca los datos de un aviso en el formulario para editarlo.
    function editarAviso(aviso) {
      document.getElementById('id_aviso').value = aviso.id_aviso;
      document.getElementById('titulo').value = aviso.titulo || '';
      document.getElementById('tipo').value = aviso.tipo || 'Informativo';
      document.getElementById('fecha_inicio').value = convertirFechaLocal(aviso.fecha_inicio);
      document.getElementById('fecha_fin').value = convertirFechaLocal(aviso.fecha_fin);
      document.getElementById('mensaje').value = aviso.mensaje || '';
      document.getElementById('notice-form-title').textContent = 'Editar aviso';
      document.querySelector('.operation-form-card').scrollIntoView({ behavior: 'smooth' });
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

      document.getElementById('reset-notice')?.addEventListener('click', () => {
        document.getElementById('notice-form').reset();
        document.getElementById('id_aviso').value = '';
        document.getElementById('fecha_inicio').value = '<?= date('Y-m-d\TH:i') ?>';
        document.getElementById('notice-form-title').textContent = 'Publicar aviso';
      });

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
        title: 'Revisa los datos',
        text: <?= json_encode($error) ?>,
        confirmButtonColor: '#1591DC'
      });
      <?php endif; ?>
    });
  </script>
</body>
</html>
