<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: index2.php
   PARA QUÉ SIRVE: Panel principal del administrador y métricas del sistema.
   QUÉ APRENDER AQUÍ: Sesiones, CSRF, consultas a MariaDB y renderizado seguro con htmlspecialchars().
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

require_once __DIR__ . '/seguridad/sesion.php';
date_default_timezone_set('America/Mexico_City');

if (isset($_GET['salir']) && $_GET['salir'] === 'true') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: index.html');
    exit();
}

if (empty($_SESSION['validada']) || empty($_SESSION['usuario']) || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: login.html');
    exit();
}

if (empty($_SESSION['csrf_dashboard'])) {
    $_SESSION['csrf_dashboard'] = bin2hex(random_bytes(24));
}

require_once 'clases/conexion.php';
$conexion = new Conexion();
$con = $conexion->getConexion();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_status'])) {
    $token = $_POST['csrf_token'] ?? '';
    $idReporte = isset($_POST['id_rep']) ? (int)$_POST['id_rep'] : 0;
    $nuevoEstado = $_POST['estado'] ?? '';
    $permitidos = ['Pendiente','Atendido','Solucionado','Cancelado','Fallido'];
    $ok = false;
    if ($idReporte > 0 && in_array($nuevoEstado, $permitidos, true) && hash_equals($_SESSION['csrf_dashboard'], $token)) {
        $stmt = $con->prepare('UPDATE reporte SET estado = ? WHERE id_rep = ?');
        if ($stmt) {
            $stmt->bind_param('si', $nuevoEstado, $idReporte);
            $ok = $stmt->execute();
            $stmt->close();
        }
    }
    header('Location: index2.php?rapido=' . ($ok ? 'ok' : 'error') . '#actividad');
    exit();
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/sapocosingo/index2.php')), '/');
$apiBaseUrl = $scheme . '://' . $host . ($basePath ? $basePath : '') . '/api';

function obtenerConteo($con, $sql) {
    $r = $con->query($sql);
    if (!$r) return 0;
    $f = $r->fetch_row();
    return (int)($f[0] ?? 0);
}

function tablaExiste($con, $tabla) {
    $tabla = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$tabla);
    $r = $con->query("SHOW TABLES LIKE '" . $con->real_escape_string($tabla) . "'");
    return $r && $r->num_rows > 0;
}

$metricas = [
    'clientes' => obtenerConteo($con, 'SELECT COUNT(*) FROM clientes'),
    'reportes' => obtenerConteo($con, 'SELECT COUNT(*) FROM reporte'),
    'empleados' => obtenerConteo($con, 'SELECT COUNT(*) FROM empleado'),
    'comentarios' => obtenerConteo($con, 'SELECT COUNT(*) FROM comentarios'),
    'pendientes' => obtenerConteo($con, "SELECT COUNT(*) FROM reporte WHERE estado = 'Pendiente'"),
    'atendidos' => obtenerConteo($con, "SELECT COUNT(*) FROM reporte WHERE estado = 'Atendido'"),
    'solucionados' => obtenerConteo($con, "SELECT COUNT(*) FROM reporte WHERE estado = 'Solucionado'"),
    'cancelados' => obtenerConteo($con, "SELECT COUNT(*) FROM reporte WHERE estado IN ('Cancelado','Fallido')"),
    'hoy' => obtenerConteo($con, "SELECT COUNT(*) FROM reporte WHERE fecha_rep = CURDATE()")
];

$modulosOperacion = [
    'asistencia' => tablaExiste($con, 'asistencia_empleados'),
    'avisos' => tablaExiste($con, 'avisos_servicio'),
];
$metricas['entradas_hoy'] = $modulosOperacion['asistencia'] ? obtenerConteo($con, "SELECT COUNT(*) FROM asistencia_empleados WHERE fecha = CURDATE() AND hora_entrada IS NOT NULL") : 0;
$metricas['salidas_hoy'] = $modulosOperacion['asistencia'] ? obtenerConteo($con, "SELECT COUNT(*) FROM asistencia_empleados WHERE fecha = CURDATE() AND hora_salida IS NOT NULL") : 0;
$metricas['avisos_activos'] = $modulosOperacion['avisos'] ? obtenerConteo($con, "SELECT COUNT(*) FROM avisos_servicio WHERE activo = 1 AND fecha_inicio <= NOW() AND (fecha_fin IS NULL OR fecha_fin >= NOW())") : 0;
$metricas['comentarios_pendientes'] = obtenerConteo($con, "SELECT COUNT(*) FROM comentarios WHERE estado = 'Enviado'");
$porcentajeResuelto = $metricas['reportes'] > 0 ? round(($metricas['solucionados'] / $metricas['reportes']) * 100) : 0;

$ultimosReportes = [];
$resultadoReportes = $con->query(
    "SELECT r.id_rep, r.tipo_rep, r.dom_rep_1, r.dom_rep_2, r.fecha_rep, r.estado, c.nom_cli
     FROM reporte r LEFT JOIN clientes c ON c.id_cli = r.id_cli
     ORDER BY r.id_rep DESC LIMIT 6"
);
if ($resultadoReportes) while ($fila = $resultadoReportes->fetch_assoc()) $ultimosReportes[] = $fila;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SAP Ocosingo - Panel de Administración</title>
  <meta name="description" content="Panel administrativo de SAP Ocosingo para gestionar incidencias, clientes, empleados y comentarios.">
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="css/googleapis.css">
  <link rel="stylesheet" href="css/estiloSecundario.css?v=20260925-2">
  <link rel="stylesheet" href="css/sapDesignSystem.css?v=20260925-6">
</head>
<body>
  <?php require __DIR__ . '/componentes/admin_header.php'; ?>

  <main id="inicio" class="admin-main">
    <section class="admin-welcome-section">
      <div class="container-fluid px-lg-5">
        <div class="admin-welcome-card">
          <div class="admin-welcome-copy">
            <span class="admin-eyebrow">Panel administrativo</span>
            <h1>Centro de control de SAP Ocosingo</h1>
            <p>Prioriza incidencias, registra asistencia y administra clientes y personal desde una sola pantalla. Las tareas frecuentes están disponibles sin recorrer varios menús.</p>
            <div class="welcome-actions">
              <a href="vistas/usuarios/iniciousuario.php" class="admin-primary-action"><i class="fas fa-mobile-alt"></i> Cuentas móviles</a>
              <a href="vistas/reportes/inicioreporte.php?filtro_estado=Pendiente" class="admin-secondary-action"><i class="fas fa-clock"></i> Ver pendientes</a>
              <a href="vistas/clientes/crearcliente.php" class="admin-text-action"><i class="fas fa-user-plus"></i> Nuevo cliente</a>
            </div>
            
            <div class="welcome-context">
              <span><i class="fas fa-user-shield"></i> Sesión: administrador</span>
              <span><i class="fas fa-map-marker-alt"></i> Cobertura: Ocosingo, Chiapas</span>
              <span><i class="fas fa-tint"></i> Gestión operativa del agua</span>
            </div>
          </div>
          <div class="admin-welcome-visual"><img src="assets/img/slide1.png" alt="Servicio de agua potable SAP Ocosingo"></div>
        </div>
      </div>
    </section>

    <section id="resumen" class="admin-section">
      <div class="container-fluid px-lg-5">
        <div class="section-heading-row"><div><span class="admin-eyebrow">Prioridad operativa</span><h2 class="dynamic-heading">Estado de los reportes</h2></div><p class="dynamic-text-muted mb-0">Primero se muestran las fichas que requieren atención.</p></div>
        <div class="admin-metrics-grid priority-metrics">
          <a href="vistas/reportes/inicioreporte.php?filtro_estado=Pendiente" class="admin-metric-card metric-priority"><div class="metric-icon"><i class="fas fa-clock"></i></div><div><span>Pendientes</span><strong><?php echo $metricas['pendientes']; ?></strong><small>Requieren revisión</small></div></a>
          <a href="vistas/reportes/inicioreporte.php?filtro_estado=Atendido" class="admin-metric-card"><div class="metric-icon"><i class="fas fa-tools"></i></div><div><span>En atención</span><strong><?php echo $metricas['atendidos']; ?></strong><small>Trabajo en proceso</small></div></a>
          <a href="vistas/reportes/inicioreporte.php?filtro_estado=Solucionado" class="admin-metric-card"><div class="metric-icon"><i class="fas fa-check-circle"></i></div><div><span>Solucionados</span><strong><?php echo $metricas['solucionados']; ?></strong><small><?php echo $porcentajeResuelto; ?>% del total</small></div></a>
          <a href="vistas/reportes/inicioreporte.php" class="admin-metric-card"><div class="metric-icon"><i class="fas fa-clipboard-list"></i></div><div><span>Total de reportes</span><strong><?php echo $metricas['reportes']; ?></strong><small><?php echo $metricas['hoy']; ?> registrados hoy</small></div></a>
        </div>
      </div>
    </section>


    <section class="admin-section admin-soft-section" id="operacion-diaria">
      <div class="container-fluid px-lg-5">
        <div class="section-heading-row"><div><span class="admin-eyebrow">Operación diaria</span><h2 class="dynamic-heading">Servicio y personal</h2></div><p class="dynamic-text-muted mb-0">Accede directamente a las tareas que cambian durante el día.</p></div>
        <div class="admin-metrics-grid operational-metrics">
          <a href="vistas/asistencia/inicioasistencia.php" class="admin-metric-card"><div class="metric-icon"><i class="fas fa-sign-in-alt"></i></div><div><span>Entradas hoy</span><strong><?php echo $metricas['entradas_hoy']; ?></strong><small><?php echo $metricas['salidas_hoy']; ?> salidas registradas</small></div></a>
          <a href="vistas/avisos/inicioaviso.php" class="admin-metric-card"><div class="metric-icon"><i class="fas fa-bullhorn"></i></div><div><span>Avisos activos</span><strong><?php echo $metricas['avisos_activos']; ?></strong><small>Visibles para usuarios</small></div></a>
          <a href="vistas/comentarios/iniciocomentario.php" class="admin-metric-card"><div class="metric-icon"><i class="fas fa-envelope"></i></div><div><span>Comentarios por revisar</span><strong><?php echo $metricas['comentarios_pendientes']; ?></strong><small>Mensajes pendientes</small></div></a>
        </div>
      </div>
    </section>

    <section class="admin-section">
      <div class="container-fluid px-lg-5">
        <div class="admin-two-column">
          <article class="admin-panel-card">
            <div class="panel-card-heading"><div><span class="admin-eyebrow">Indicadores</span><h3 class="dynamic-heading">Operación actual</h3></div><a href="vistas/reportes/inicioreporte.php" class="panel-link">Abrir reportes <i class="fas fa-arrow-right"></i></a></div>
            <div class="report-status-grid">
              <div class="report-status-item"><span class="status-dot pending"></span><div><strong><?php echo $metricas['pendientes']; ?></strong><small>Pendientes</small></div></div>
              <div class="report-status-item"><span class="status-dot progress"></span><div><strong><?php echo $metricas['atendidos']; ?></strong><small>En atención</small></div></div>
              <div class="report-status-item"><span class="status-dot done"></span><div><strong><?php echo $metricas['solucionados']; ?></strong><small>Solucionados</small></div></div>
            </div>
            <div class="admin-progress-wrap"><div class="admin-progress-label"><span>Resolución acumulada</span><strong><?php echo $porcentajeResuelto; ?>%</strong></div><div class="admin-progress-track"><span style="width: <?php echo max(0,min(100,$porcentajeResuelto)); ?>%"></span></div></div>
            <div class="status-explanation dynamic-text-muted">Los reportes cancelados o fallidos (<?php echo $metricas['cancelados']; ?>) se conservan para trazabilidad.</div>
          </article>
          <article class="admin-panel-card">
            <div class="panel-card-heading"><div><span class="admin-eyebrow">Catálogos</span><h3 class="dynamic-heading">Información administrativa</h3></div></div>
            <div class="catalog-stats">
              <a href="vistas/clientes/iniciocliente.php"><i class="fas fa-users"></i><div><strong><?php echo $metricas['clientes']; ?></strong><span>Clientes</span></div></a>
              <a href="vistas/empleados/inicioempleado.php"><i class="fas fa-user-tie"></i><div><strong><?php echo $metricas['empleados']; ?></strong><span>Empleados</span></div></a>
              <a href="vistas/comentarios/iniciocomentario.php"><i class="fas fa-comments"></i><div><strong><?php echo $metricas['comentarios']; ?></strong><span>Comentarios</span></div></a>
            </div>
          </article>
        </div>
      </div>
    </section>

    <section id="actividad" class="admin-section">
      <div class="container-fluid px-lg-5">
        <div class="section-heading-row"><div><span class="admin-eyebrow">Actividad reciente</span><h2 class="dynamic-heading">Últimos reportes</h2></div><a href="vistas/reportes/inicioreporte.php" class="panel-link">Ver todos <i class="fas fa-arrow-right"></i></a></div>
        <div class="recent-reports-card">
          <?php if (count($ultimosReportes)): foreach($ultimosReportes as $reporte): $claseEstado = strtolower(str_replace(' ', '-', $reporte['estado'])); ?>
            <div class="recent-report-row recent-report-operable">
              <a class="recent-report-mainlink" href="vistas/reportes/seguimientoreporte.php?id_rep=<?php echo (int)$reporte['id_rep']; ?>">
                <span class="recent-folio">REP-<?php echo (int)$reporte['id_rep']; ?></span>
                <div class="recent-main"><strong><?php echo htmlspecialchars($reporte['tipo_rep']); ?></strong><small><?php echo htmlspecialchars($reporte['nom_cli'] ?? 'Cliente no disponible'); ?> · <?php echo htmlspecialchars($reporte['dom_rep_1']); ?></small><?php if(!empty($reporte['dom_rep_2'])): ?><small class="recent-reference"><?php echo htmlspecialchars($reporte['dom_rep_2']); ?></small><?php endif; ?></div>
                <span class="dashboard-status status-<?php echo htmlspecialchars($claseEstado); ?>"><?php echo htmlspecialchars($reporte['estado']); ?></span>
                <span class="recent-date"><?php echo htmlspecialchars($reporte['fecha_rep']); ?></span>
              </a>
              <div class="recent-quick-actions">
                <?php if ($reporte['estado'] === 'Pendiente'): ?>
                  <form method="POST"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_dashboard']); ?>"><input type="hidden" name="id_rep" value="<?php echo (int)$reporte['id_rep']; ?>"><input type="hidden" name="estado" value="Atendido"><button type="submit" name="quick_status" value="1" title="Marcar en atención"><i class="fas fa-tools"></i><span>Atender</span></button></form>
                <?php elseif ($reporte['estado'] === 'Atendido'): ?>
                  <form method="POST"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_dashboard']); ?>"><input type="hidden" name="id_rep" value="<?php echo (int)$reporte['id_rep']; ?>"><input type="hidden" name="estado" value="Solucionado"><button type="submit" name="quick_status" value="1" title="Marcar solucionado"><i class="fas fa-check"></i><span>Solucionar</span></button></form>
                <?php endif; ?>
                <a href="vistas/reportes/seguimientoreporte.php?id_rep=<?php echo (int)$reporte['id_rep']; ?>" title="Dar seguimiento"><i class="fas fa-route"></i><span>Seguimiento</span></a>
              </div>
            </div>
          <?php endforeach; else: ?><div class="dashboard-empty"><i class="fas fa-clipboard"></i><span>Aún no hay reportes registrados.</span></div><?php endif; ?>
        </div>
      </div>
    </section>

    <section class="admin-section admin-soft-section">
      <div class="container-fluid px-lg-5">
        <div class="section-heading-row"><div><span class="admin-eyebrow">Integración técnica</span><h2 class="dynamic-heading">Web, base de datos y aplicación móvil</h2></div><p class="dynamic-text-muted mb-0">La información corporativa se movió al sitio público; aquí quedan solo herramientas operativas.</p></div>
        <div class="integration-grid">
          <article class="integration-card"><span class="integration-icon"><i class="fas fa-database"></i></span><div><small>Base de datos compartida</small><h3>MariaDB · <code>agua</code></h3><p>La web y la API guardan y consultan los mismos registros. El archivo SQL está en <code>database/</code>.</p></div></article>
          <article class="integration-card"><span class="integration-icon"><i class="fas fa-plug"></i></span><div><small>API para Flutter</small><h3><code>/api</code></h3><p id="api-status-text">Lista para probar la conexión desde este mismo servidor.</p><div class="integration-actions"><button type="button" onclick="probarApi()"><i class="fas fa-heartbeat"></i> Probar API</button><button type="button" onclick="copiarApi()"><i class="fas fa-copy"></i> Copiar URL</button></div></div></article>
          <article class="integration-card"><span class="integration-icon"><i class="fas fa-mobile-alt"></i></span><div><small>URL para la aplicación</small><h3 class="api-url-text" id="api-base-url"><?php echo htmlspecialchars($apiBaseUrl); ?></h3><p>En un teléfono físico usa la IP o dominio accesible del servidor; en producción utiliza HTTPS.</p></div></article>
        </div>
      </div>
    </section>
  </main>

  <footer class="pt-4 pb-3 dynamic-footer text-white admin-footer"><div class="container-fluid px-lg-5"><div class="row align-items-center"><div class="col-md-6 mb-3 mb-md-0"><strong>SAP Ocosingo</strong><p class="mb-0 text-light opacity-80">Panel administrativo para la gestión del servicio de agua potable.</p></div><div class="col-md-6 text-md-right"><span class="text-light opacity-80"><i class="fas fa-map-marker-alt mr-1"></i> Ocosingo, Chiapas</span></div></div><div class="copyright text-center mt-3 border-top border-secondary pt-3"><p class="mb-0 text-light opacity-80">Copyright &copy; 2026 SAP Ocosingo.</p></div></div></footer>

  <script src="js/jquery.min.js"></script><script src="js/popper.min.js"></script><script src="js/bootstrap.min.js"></script><script src="js/sweetalert2.all.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded',function(){const b=document.body,t=document.getElementById('theme-toggle'),i=document.getElementById('theme-icon'),x=document.getElementById('theme-text'),logo=document.getElementById('brand-logo');function aplicar(){const d=b.classList.contains('dark-mode');i.classList.toggle('fa-moon',!d);i.classList.toggle('fa-sun',d);x.textContent=d?'Modo claro':'Modo oscuro';if(logo)logo.src=d?'assets/img/logoNocturno.png':'assets/img/logo.png';}if(localStorage.getItem('theme')==='dark')b.classList.add('dark-mode');aplicar();t.addEventListener('click',()=>{b.classList.toggle('dark-mode');localStorage.setItem('theme',b.classList.contains('dark-mode')?'dark':'light');aplicar();});document.querySelectorAll('a[href^="#"]').forEach(a=>a.addEventListener('click',function(e){const d=document.querySelector(this.getAttribute('href'));if(d){e.preventDefault();d.scrollIntoView({behavior:'smooth',block:'start'});}}));const r=new URLSearchParams(location.search).get('rapido');if(r==='ok')Swal.fire({toast:true,position:'top-end',icon:'success',title:'Estado actualizado',showConfirmButton:false,timer:1600});if(r==='error')Swal.fire({toast:true,position:'top-end',icon:'error',title:'No se pudo actualizar',showConfirmButton:false,timer:2200});});
    function irAFolio(event){event.preventDefault();const id=parseInt(document.getElementById('folioRapido').value,10);if(id>0)window.location.href='vistas/reportes/seguimientoreporte.php?id_rep='+id;}
    async function probarApi(){const label=document.getElementById('api-status-text');label.textContent='Comprobando conexión...';try{const r=await fetch('api/estado.php',{headers:{Accept:'application/json'},cache:'no-store'});const d=await r.json();if(!r.ok||d.success!==true)throw new Error(d.message||'Error');label.textContent=d.message;Swal.fire({icon:'success',title:'API disponible',text:d.message,confirmButtonColor:'#1591DC'});}catch(e){label.textContent='No fue posible validar la API.';Swal.fire({icon:'error',title:'API no disponible',text:e.message||'Revisa MariaDB y la configuración del servidor.',confirmButtonColor:'#1591DC'});}}
    async function copiarApi(){const value=document.getElementById('api-base-url').textContent.trim();try{await navigator.clipboard.writeText(value);Swal.fire({toast:true,position:'top-end',icon:'success',title:'URL de API copiada',showConfirmButton:false,timer:1600});}catch(e){Swal.fire({icon:'info',title:'URL de la API',text:value,confirmButtonColor:'#1591DC'});}}
    function confirmarCierreSesion(event){event.preventDefault();Swal.fire({title:'¿Cerrar sesión?',text:'Tendrás que volver a iniciar sesión para entrar al panel.',icon:'question',showCancelButton:true,confirmButtonColor:'#ff6b6b',cancelButtonColor:'#1591DC',confirmButtonText:'Sí, salir',cancelButtonText:'Cancelar'}).then(r=>{if(r.isConfirmed)window.location.href='index2.php?salir=true';});}
  </script>
</body>
</html>
