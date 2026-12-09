<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/reportes/inicioreporte.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de reportes.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol; el administrador da seguimiento sin crear reportes nuevos.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
if (empty($_SESSION['validada']) || $_SESSION['validada'] != 1 || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
}

require_once('../../modulos/controlador.php');
$controlador = new controladorreporte();

if (empty($_SESSION['csrf_reportes'])) {
    $_SESSION['csrf_reportes'] = bin2hex(random_bytes(24));
}

$estadosPermitidos = ['Pendiente','Atendido','Solucionado','Cancelado','Fallido'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_estado'])) {
    $token = $_POST['csrf_token'] ?? '';
    $idReporte = isset($_POST['id_rep']) ? (int)$_POST['id_rep'] : 0;
    $nuevoEstado = $_POST['estado'] ?? '';

    if ($idReporte > 0 && in_array($nuevoEstado, $estadosPermitidos, true) && hash_equals($_SESSION['csrf_reportes'], $token)) {
        $ok = $controlador->cambiarEstado($idReporte, $nuevoEstado);
        header('Location: inicioreporte.php?estado=' . ($ok ? 'ok' : 'error'));
        exit();
    }
    header('Location: inicioreporte.php?estado=error');
    exit();
}

$datos = $controlador->index();
$reportes = [];
$resumen = ['total'=>0,'Pendiente'=>0,'Atendido'=>0,'Solucionado'=>0,'Cancelado'=>0,'Fallido'=>0];
$reportesConUbicacion = [];

while ($row = mysqli_fetch_assoc($datos)) {
    $reportes[] = $row;
    $resumen['total']++;
    if (isset($resumen[$row['estado']])) $resumen[$row['estado']]++;

    $lat = isset($row['latitud']) && is_numeric($row['latitud']) ? (float)$row['latitud'] : null;
    $lng = isset($row['longitud']) && is_numeric($row['longitud']) ? (float)$row['longitud'] : null;
    if ($lat !== null && $lng !== null && ubicacionDentroDeOcosingo($lat, $lng)) {
        $reportesConUbicacion[] = [
            'id'=>(int)$row['id_rep'], 'cliente'=>$row['nom_cli'] ?? 'Cliente no disponible', 'tipo'=>$row['tipo_rep'],
            'domicilio'=>$row['dom_rep_1'], 'referencia'=>$row['dom_rep_2'] ?? '', 'estado'=>$row['estado'], 'lat'=>$lat, 'lng'=>$lng
        ];
    }
}

$zonaMapa = [
    'centro'=>['lat'=>(float)OCOSINGO_CENTER_LAT,'lng'=>(float)OCOSINGO_CENTER_LNG],
    'radioKm'=>(float)OCOSINGO_ALLOWED_RADIUS_KM,
    'bounds'=>['north'=>(float)OCOSINGO_BOUNDS_NORTH,'south'=>(float)OCOSINGO_BOUNDS_SOUTH,'east'=>(float)OCOSINGO_BOUNDS_EAST,'west'=>(float)OCOSINGO_BOUNDS_WEST]
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gestión de Reportes - SAP Ocosingo</title>
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="../../css/googleapis.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
  <link rel="stylesheet" href="../../css/estiloReporte.css?v=20260925-3">
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
</head>
<body class="sap-unified-admin">
  <?php require __DIR__ . '/../../componentes/admin_header.php'; ?>

  <main class="report-page">
    <section class="report-hero">
      <div class="report-hero-copy">
        <span class="eyebrow">Administración de incidencias</span>
        <h1>Gestión de reportes</h1>
        <p>Consulta, filtra y actualiza incidencias. La dirección y la referencia son los datos visibles; el punto del mapa se mantiene como apoyo técnico.</p>
      </div>
      <div class="report-hero-note"><i class="fas fa-map-marker-alt"></i><div><strong><?php echo count($reportesConUbicacion); ?></strong><span>reportes con punto validado</span></div></div>
    </section>

    <section class="summary-grid" aria-label="Resumen de reportes">
      <article class="summary-card"><span>Total</span><strong><?php echo $resumen['total']; ?></strong><i class="fas fa-clipboard-list"></i></article>
      <article class="summary-card"><span>Pendientes</span><strong><?php echo $resumen['Pendiente']; ?></strong><i class="fas fa-clock"></i></article>
      <article class="summary-card"><span>En atención</span><strong><?php echo $resumen['Atendido']; ?></strong><i class="fas fa-tools"></i></article>
      <article class="summary-card"><span>Solucionados</span><strong><?php echo $resumen['Solucionado']; ?></strong><i class="fas fa-check-circle"></i></article>
    </section>

    <section class="filter-card">
      <div class="filter-grid">
        <div class="filter-field search-field"><label for="buscarReporte">Buscar</label><div class="search-box"><i class="fas fa-search"></i><input type="search" id="buscarReporte" placeholder="Folio, cliente, dirección, referencia o descripción"></div></div>
        <div class="filter-field"><label for="filtroEstado">Estado</label><select id="filtroEstado"><option value="">Todos</option><?php foreach($estadosPermitidos as $estado): ?><option value="<?php echo htmlspecialchars($estado); ?>"><?php echo htmlspecialchars($estado); ?></option><?php endforeach; ?></select></div>
        <div class="filter-field"><label for="filtroTipo">Tipo</label><select id="filtroTipo"><option value="">Todos</option><?php foreach(['Fuga de agua','Falta de suministro','Agua turbia','Falla en el medidor'] as $tipo): ?><option value="<?php echo htmlspecialchars($tipo); ?>"><?php echo htmlspecialchars($tipo); ?></option><?php endforeach; ?></select></div>
        <div class="filter-field filter-reset-wrap"><button type="button" id="limpiarFiltros" class="btn-filter-reset"><i class="fas fa-undo-alt"></i> Limpiar</button></div>
      </div>
      <div class="filter-result"><span id="contadorResultados"><?php echo count($reportes); ?></span> reportes visibles</div>
    </section>

    <section class="report-table-card">
      <div class="table-responsive">
        <table class="table table-custom report-table" id="tablaReportes">
          <thead><tr><th>Folio</th><th>Cliente / incidencia</th><th>Dirección y referencia</th><th>Fecha</th><th>Estado</th><th class="text-center">Acciones</th></tr></thead>
          <tbody>
          <?php foreach ($reportes as $row):
              $lat = isset($row['latitud']) && is_numeric($row['latitud']) ? (float)$row['latitud'] : null;
              $lng = isset($row['longitud']) && is_numeric($row['longitud']) ? (float)$row['longitud'] : null;
              $tieneUbicacion = $lat !== null && $lng !== null && ubicacionDentroDeOcosingo($lat, $lng);
              $referencia = trim((string)($row['dom_rep_2'] ?? ''));
              $textoBusqueda = strtolower('REP-'.$row['id_rep'].' '.($row['nom_cli'] ?? '').' '.$row['tipo_rep'].' '.$row['dom_rep_1'].' '.$referencia.' '.$row['descripcion'].' '.$row['estado']);
              $estadoClase = strtolower(str_replace(' ', '-', $row['estado']));
              $osmUrl = $tieneUbicacion
                ? 'https://www.openstreetmap.org/?mlat='.rawurlencode((string)$lat).'&mlon='.rawurlencode((string)$lng).'#map=18/'.rawurlencode((string)$lat).'/'.rawurlencode((string)$lng)
                : 'https://www.openstreetmap.org/search?query='.rawurlencode(trim($row['dom_rep_1']).', Ocosingo, Chiapas');
          ?>
            <tr class="report-row" data-search="<?php echo htmlspecialchars($textoBusqueda); ?>" data-estado="<?php echo htmlspecialchars($row['estado']); ?>" data-tipo="<?php echo htmlspecialchars($row['tipo_rep']); ?>" data-cliente="<?php echo (int)$row['id_cli']; ?>">
              <td><span class="folio-badge">REP-<?php echo (int)$row['id_rep']; ?></span></td>
              <td><div class="cell-primary"><?php echo htmlspecialchars($row['nom_cli'] ?? 'Cliente no disponible'); ?></div><?php if (!empty($row['num_contrato'])): ?><div class="cell-secondary"><i class="fas fa-file-contract"></i> <?php echo htmlspecialchars(($row['alias_propiedad'] ?? 'Propiedad') . ' · ' . $row['num_contrato']); ?></div><?php else: ?><div class="cell-secondary"><i class="fas fa-file-contract"></i> Sin contrato asociado</div><?php endif; ?><div class="cell-secondary"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($row['tipo_rep']); ?></div><div class="description-preview" title="<?php echo htmlspecialchars($row['descripcion']); ?>"><?php echo htmlspecialchars($row['descripcion']); ?></div></td>
              <td>
                <div class="cell-primary location-address"><i class="fas fa-map-marker-alt"></i><span><?php echo htmlspecialchars($row['dom_rep_1']); ?></span></div>
                <?php if ($referencia !== ''): ?><span class="reference-line"><i class="fas fa-landmark"></i> <?php echo htmlspecialchars($referencia); ?></span><?php endif; ?>
                <div class="map-location-actions">
                  <?php if ($tieneUbicacion): ?><button type="button" class="inline-map-btn" data-id="<?php echo (int)$row['id_rep']; ?>"><i class="fas fa-map"></i> Ver en mapa</button><?php else: ?><span class="text-location-only"><i class="fas fa-font"></i> Sin punto guardado</span><?php endif; ?>
                  <a class="osm-external-link" href="<?php echo htmlspecialchars($osmUrl); ?>" target="_blank" rel="noopener noreferrer"><i class="fas fa-external-link-alt"></i> Abrir mapa externo</a>
                </div>
              </td>
              <td><div class="cell-primary"><?php echo htmlspecialchars($row['fecha_rep']); ?></div></td>
              <td>
                <span class="status-badge status-<?php echo htmlspecialchars($estadoClase); ?>"><?php echo htmlspecialchars($row['estado']); ?></span>
                <form method="POST" class="quick-status-form mt-2">
                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_reportes']); ?>">
                  <input type="hidden" name="id_rep" value="<?php echo (int)$row['id_rep']; ?>"><input type="hidden" name="actualizar_estado" value="1">
                  <select name="estado" class="quick-status" aria-label="Cambiar estado de REP-<?php echo (int)$row['id_rep']; ?>" onchange="this.form.submit()">
                    <?php foreach($estadosPermitidos as $estado): ?><option value="<?php echo $estado; ?>" <?php echo $row['estado'] === $estado ? 'selected' : ''; ?>><?php echo $estado; ?></option><?php endforeach; ?>
                  </select>
                </form>
              </td>
              <td class="text-center"><div class="action-group"><a class="action-btn edit" href="seguimientoreporte.php?id_rep=<?php echo (int)$row['id_rep']; ?>" title="Dar seguimiento"><i class="fas fa-route"></i></a><button type="button" class="action-btn delete" onclick="confirmarEliminacion(<?php echo (int)$row['id_rep']; ?>)" title="Eliminar reporte"><i class="fas fa-trash-alt"></i></button></div></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div id="sinResultados" class="empty-state d-none"><i class="fas fa-search"></i><strong>No hay coincidencias</strong><span>Prueba con otros filtros o términos.</span></div>
    </section>
    <form id="delete-report-form" method="POST" action="eliminareporte.php" hidden>
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_reportes']); ?>">
      <input type="hidden" name="id" id="delete-report-id" value="">
    </form>
  </main>

  <div class="modal fade" id="mapModal" tabindex="-1" role="dialog" aria-labelledby="mapModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document"><div class="modal-content map-modal-content"><div class="modal-header map-modal-header"><div><span class="eyebrow">Ocosingo, Chiapas</span><h5 class="modal-title" id="mapModalTitle">Mapa de reportes</h5></div><button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button></div><div class="modal-body p-0"><div id="reportMap" class="general-map"></div></div></div></div>
  </div>

  <script src="../../js/jquery.min.js"></script><script src="../../js/popper.min.js"></script><script src="../../js/bootstrap.min.js"></script><script src="../../js/sweetalert2.all.min.js"></script>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <script src="../../js/mapaOcosingo.js?v=20260925-1"></script>
  <script>
    const reportesMapa = <?php echo json_encode($reportesConUbicacion, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const zonaOcosingo = <?php echo json_encode($zonaMapa, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    const mapaGeneral = new SAPMapa.General({ mapId:'reportMap', zona:zonaOcosingo, tileUrl:<?php echo json_encode(OSM_TILE_URL); ?> });

    function abrirMapa(reportes, titulo) {
      document.getElementById('mapModalTitle').textContent = titulo;
      $('#mapModal').modal('show');
      setTimeout(() => mapaGeneral.render(reportes), 220);
    }
    document.getElementById('btnMapaGeneral')?.addEventListener('click', () => { if (reportesMapa.length) abrirMapa(reportesMapa, 'Mapa general de incidencias'); });
    document.querySelectorAll('.inline-map-btn').forEach(btn => btn.addEventListener('click', function(){ const id=Number(this.dataset.id); const r=reportesMapa.find(x=>Number(x.id)===id); if(r) abrirMapa([r], 'Ubicación de REP-'+id); }));

    function aplicarFiltros(){const texto=document.getElementById('buscarReporte').value.trim().toLowerCase(), estado=document.getElementById('filtroEstado').value, tipo=document.getElementById('filtroTipo').value, cliente=new URLSearchParams(window.location.search).get('cliente')||''; let visibles=0; document.querySelectorAll('.report-row').forEach(row=>{const mostrar=(!texto||row.dataset.search.includes(texto))&&(!estado||row.dataset.estado===estado)&&(!tipo||row.dataset.tipo===tipo)&&(!cliente||row.dataset.cliente===cliente); row.style.display=mostrar?'':'none'; if(mostrar) visibles++;}); document.getElementById('contadorResultados').textContent=visibles; document.getElementById('sinResultados').classList.toggle('d-none',visibles!==0);}
    ['buscarReporte','filtroEstado','filtroTipo'].forEach(id=>document.getElementById(id).addEventListener(id==='buscarReporte'?'input':'change',aplicarFiltros));
    document.getElementById('limpiarFiltros').addEventListener('click',()=>{document.getElementById('buscarReporte').value='';document.getElementById('filtroEstado').value='';document.getElementById('filtroTipo').value='';aplicarFiltros();});

    document.addEventListener('DOMContentLoaded',()=>{const toggle=document.getElementById('theme-toggle'),icon=document.getElementById('theme-icon'),text=document.getElementById('theme-text'); function t(){const d=document.body.classList.contains('dark-mode');icon.classList.toggle('fa-moon',!d);icon.classList.toggle('fa-sun',d);text.textContent=d?'Modo claro':'Modo oscuro';} if(localStorage.getItem('theme')==='dark')document.body.classList.add('dark-mode');t();toggle.addEventListener('click',()=>{document.body.classList.toggle('dark-mode');localStorage.setItem('theme',document.body.classList.contains('dark-mode')?'dark':'light');t();});
      const parametros = new URLSearchParams(window.location.search);
      const filtroInicial = parametros.get('filtro_estado');
      if (filtroInicial && [...document.getElementById('filtroEstado').options].some(o => o.value === filtroInicial)) { document.getElementById('filtroEstado').value = filtroInicial; aplicarFiltros(); }
      <?php if(isset($_GET['estado']) && $_GET['estado']==='ok'): ?>Swal.fire({toast:true,position:'top-end',icon:'success',title:'Estado actualizado',showConfirmButton:false,timer:1700});<?php elseif(isset($_GET['estado']) && $_GET['estado']==='error'): ?>Swal.fire({toast:true,position:'top-end',icon:'error',title:'No fue posible actualizar el estado',showConfirmButton:false,timer:2200});<?php endif; ?>
    });
    function confirmarEliminacion(id){Swal.fire({title:'¿Eliminar este reporte?',text:'Se eliminará la incidencia y su ubicación asociada.',icon:'warning',showCancelButton:true,confirmButtonColor:'#ff6b6b',cancelButtonColor:'#1591DC',confirmButtonText:'Sí, eliminar',cancelButtonText:'Cancelar'}).then(r=>{if(r.isConfirmed){document.getElementById('delete-report-id').value=id;document.getElementById('delete-report-form').submit();}});}
    function confirmarCierreSesion(event){event.preventDefault();Swal.fire({title:'¿Cerrar sesión?',text:'Tendrás que iniciar sesión nuevamente.',icon:'question',showCancelButton:true,confirmButtonColor:'#ff6b6b',cancelButtonColor:'#1591DC',confirmButtonText:'Sí, salir',cancelButtonText:'Cancelar'}).then(r=>{if(r.isConfirmed)window.location.href='../../index2.php?salir=true';});}
  </script>
</body>
</html>
