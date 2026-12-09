<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/reportes/seguimientoreporte.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de reportes.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol; el administrador da seguimiento sin crear reportes nuevos.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
if (empty($_SESSION['validada']) || $_SESSION['validada'] != 1 || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
}
require_once '../../modulos/controlador.php';
$controlador = new controladorreporte();
if (empty($_SESSION['csrf_reportes'])) $_SESSION['csrf_reportes'] = bin2hex(random_bytes(24));
$estadosPermitidos = ['Pendiente','Atendido','Solucionado','Cancelado','Fallido'];
$id = isset($_GET['id_rep']) ? (int)$_GET['id_rep'] : (int)($_POST['id_rep'] ?? 0);
if ($id <= 0) { header('Location: inicioreporte.php'); exit(); }

$flash = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_estado'])) {
    $token = (string)($_POST['csrf_token'] ?? '');
    $estado = (string)($_POST['estado'] ?? '');
    if (!hash_equals($_SESSION['csrf_reportes'], $token) || !in_array($estado, $estadosPermitidos, true)) {
        $error = 'No fue posible validar el cambio de estado.';
    } else {
        $ok = $controlador->cambiarEstado($id, $estado);
        $flash = $ok ? 'Seguimiento actualizado.' : '';
        $error = $ok ? '' : 'No fue posible actualizar el seguimiento.';
    }
}
$reporte = $controlador->consultarDetalle($id);
if (!$reporte) { header('Location: inicioreporte.php'); exit(); }
$historial = $controlador->historial($id);
$lat = isset($reporte['latitud']) && is_numeric($reporte['latitud']) ? (float)$reporte['latitud'] : null;
$lng = isset($reporte['longitud']) && is_numeric($reporte['longitud']) ? (float)$reporte['longitud'] : null;
$mapaUrl = ($lat !== null && $lng !== null)
  ? 'https://www.openstreetmap.org/?mlat='.rawurlencode((string)$lat).'&mlon='.rawurlencode((string)$lng).'#map=18/'.rawurlencode((string)$lat).'/'.rawurlencode((string)$lng)
  : 'https://www.openstreetmap.org/search?query='.rawurlencode(trim((string)$reporte['dom_rep_1']).', Ocosingo, Chiapas');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Seguimiento REP-<?= (int)$id ?> | SAP Ocosingo</title>
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="../../css/estiloCliente.css?v=20260925-5">
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
  <script src="../../js/sweetalert2.all.min.js"></script>
</head>
<body class="sap-unified-admin">
<?php require __DIR__ . '/../../componentes/admin_header.php'; ?>
<main class="admin-shell">
  <section class="module-hero">
    <div><div class="eyebrow"><i class="fas fa-route"></i> Seguimiento</div><h1>REP-<?= (int)$id ?></h1><p>Consulta la información enviada por el cliente y actualiza únicamente el estado del reporte. Los datos originales del reporte son de solo lectura.</p></div>
    <div class="hero-actions"><a class="action-btn ghost" href="inicioreporte.php"><i class="fas fa-arrow-left"></i> Reportes</a></div>
  </section>

  <section class="stats-grid">
    <article class="stat-card"><span class="stat-icon"><i class="fas fa-user"></i></span><div><small>Cliente</small><strong style="font-size:1.05rem"><?= htmlspecialchars($reporte['nom_cli'] ?? 'Cliente no disponible') ?></strong><span>Cliente #<?= (int)$reporte['id_cli'] ?></span></div></article>
    <article class="stat-card"><span class="stat-icon"><i class="fas fa-exclamation-circle"></i></span><div><small>Incidencia</small><strong style="font-size:1.05rem"><?= htmlspecialchars($reporte['tipo_rep']) ?></strong><span>Tipo reportado</span></div></article>
    <article class="stat-card"><span class="stat-icon"><i class="fas fa-calendar-alt"></i></span><div><small>Fecha</small><strong style="font-size:1.05rem"><?= htmlspecialchars($reporte['fecha_rep']) ?></strong><span>Fecha del reporte</span></div></article>
    <article class="stat-card"><span class="stat-icon"><i class="fas fa-info-circle"></i></span><div><small>Estado actual</small><strong style="font-size:1.05rem"><?= htmlspecialchars($reporte['estado']) ?></strong><span>Seguimiento vigente</span></div></article>
  </section>

  <section class="toolbar-card operation-form-card">
    <div class="toolbar-heading"><div><h2>Información del reporte</h2><p>Estos datos fueron registrados por el cliente y no se pueden editar desde el panel administrativo.</p></div><a class="action-btn secondary" href="<?= htmlspecialchars($mapaUrl) ?>" target="_blank" rel="noopener"><i class="fas fa-map-marked-alt"></i> Ver ubicación</a></div>
    <div class="operation-form-grid">
      <label><span>Cliente</span><input class="sap-field" value="<?= htmlspecialchars($reporte['nom_cli'] ?? 'Cliente no disponible',ENT_QUOTES,'UTF-8') ?>" readonly></label>
      <label><span>Teléfono</span><input class="sap-field" value="<?= htmlspecialchars($reporte['tel_cli'] ?? '',ENT_QUOTES,'UTF-8') ?>" readonly></label>
      <label><span>Tipo de incidencia</span><input class="sap-field" value="<?= htmlspecialchars($reporte['tipo_rep'],ENT_QUOTES,'UTF-8') ?>" readonly></label>
      <label><span>Fecha</span><input class="sap-field" value="<?= htmlspecialchars($reporte['fecha_rep'],ENT_QUOTES,'UTF-8') ?>" readonly></label>
      <label class="wide-field"><span>Contrato / propiedad</span><input class="sap-field" value="<?= htmlspecialchars(!empty($reporte['num_contrato']) ? (($reporte['alias_propiedad'] ?? 'Propiedad').' · '.$reporte['num_contrato']) : 'Sin contrato asociado',ENT_QUOTES,'UTF-8') ?>" readonly></label>
      <label class="wide-field"><span>Dirección</span><input class="sap-field" value="<?= htmlspecialchars($reporte['dom_rep_1'],ENT_QUOTES,'UTF-8') ?>" readonly></label>
      <label class="wide-field"><span>Referencia</span><input class="sap-field" value="<?= htmlspecialchars((string)($reporte['dom_rep_2'] ?? ''),ENT_QUOTES,'UTF-8') ?>" readonly></label>
      <label class="wide-field"><span>Descripción</span><textarea class="sap-field" rows="4" readonly><?= htmlspecialchars($reporte['descripcion']) ?></textarea></label>
    </div>
  </section>

  <section class="toolbar-card operation-form-card">
    <div class="toolbar-heading"><div><h2>Dar seguimiento</h2><p>El administrador sólo puede modificar el estado operativo del reporte.</p></div></div>
    <form method="post" class="operation-form-grid">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_reportes']) ?>">
      <input type="hidden" name="id_rep" value="<?= (int)$id ?>">
      <input type="hidden" name="actualizar_estado" value="1">
      <label><span>Estado del reporte</span><select class="sap-field" name="estado" required><?php foreach($estadosPermitidos as $e): ?><option value="<?= htmlspecialchars($e) ?>" <?= $reporte['estado']===$e?'selected':'' ?>><?= htmlspecialchars($e) ?></option><?php endforeach; ?></select></label>
      <div class="wide-field form-submit-row"><button class="action-btn primary" type="submit"><i class="fas fa-save"></i> Guardar seguimiento</button></div>
    </form>
  </section>

  <section class="data-card">
    <div class="toolbar-heading"><div><h2>Historial del seguimiento</h2><p>Cambios de estado registrados para este reporte.</p></div></div>
    <div class="table-responsive">
      <table class="admin-table"><thead><tr><th>Fecha</th><th>Estado anterior</th><th>Estado nuevo</th><th>Origen</th></tr></thead><tbody>
      <?php if($historial): foreach($historial as $h): ?><tr><td data-label="Fecha"><?= htmlspecialchars($h['fecha_cambio']) ?></td><td data-label="Anterior"><?= htmlspecialchars($h['estado_anterior'] ?: 'Estado inicial') ?></td><td data-label="Nuevo"><span class="soft-badge"><?= htmlspecialchars($h['estado_nuevo']) ?></span></td><td data-label="Origen"><?= htmlspecialchars($h['origen'] ?: 'Cambio de estado') ?></td></tr><?php endforeach; else: ?><tr><td colspan="4"><div class="empty-state"><i class="fas fa-history"></i><h3>Sin historial adicional</h3><p>El estado actual continúa disponible en la parte superior.</p></div></td></tr><?php endif; ?>
      </tbody></table>
    </div>
  </section>
</main>
<script>
function aplicarTema(){const b=document.body,i=document.getElementById('theme-icon'),t=document.getElementById('theme-text'),l=document.getElementById('brand-logo'),d=b.classList.contains('dark-mode');if(i)i.className=d?'fas fa-sun':'fas fa-moon';if(t)t.textContent=d?'Modo claro':'Modo oscuro';if(l)l.src=d?'../../assets/img/logoNocturno.png':'../../assets/img/logo.png'}
document.addEventListener('DOMContentLoaded',()=>{if(localStorage.getItem('theme')==='dark')document.body.classList.add('dark-mode');aplicarTema();document.getElementById('theme-toggle')?.addEventListener('click',()=>{document.body.classList.toggle('dark-mode');localStorage.setItem('theme',document.body.classList.contains('dark-mode')?'dark':'light');aplicarTema()});<?php if($flash): ?>Swal.fire({toast:true,position:'top-end',icon:'success',title:<?= json_encode($flash,JSON_UNESCAPED_UNICODE) ?>,showConfirmButton:false,timer:1800});<?php endif; ?><?php if($error): ?>Swal.fire({icon:'error',title:'No se pudo actualizar',text:<?= json_encode($error,JSON_UNESCAPED_UNICODE) ?>,confirmButtonColor:'#1591DC'});<?php endif; ?>});
</script>
</body></html>
