<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/contratos/iniciocontrato.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de contratos/tomas.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol, CSRF e integridad de relaciones.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
if (empty($_SESSION['validada']) || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
}

require_once __DIR__ . '/../../clases/contratos.php';

if (empty($_SESSION['csrf_contratos'])) $_SESSION['csrf_contratos'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_contratos'];
$servicio = new ContratosAgua();
$mensaje = '';
$tipoMensaje = '';

$idCli = isset($_GET['cliente']) ? (int)$_GET['cliente'] : 0;
$editarId = isset($_GET['editar']) ? (int)$_GET['editar'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        $mensaje = 'La sesión del formulario venció. Recarga la página e inténtalo nuevamente.';
        $tipoMensaje = 'error';
    } else {
        $accion = (string)($_POST['accion'] ?? '');
        if ($accion === 'crear') {
            $idCli = (int)($_POST['id_cli'] ?? 0);
            $r = $servicio->crear(
                $idCli,
                (string)($_POST['num_contrato'] ?? ''),
                (string)($_POST['num_medidor'] ?? ''),
                (string)($_POST['alias_propiedad'] ?? ''),
                (string)($_POST['direccion_propiedad'] ?? ''),
                (string)($_POST['tipo_servicio'] ?? 'Doméstico'),
                (string)($_POST['estado_toma'] ?? 'Activa')
            );
            $mensaje = $r['mensaje']; $tipoMensaje = $r['ok'] ? 'success' : 'error';
        } elseif ($accion === 'actualizar') {
            $editarId = (int)($_POST['id_toma'] ?? 0);
            $r = $servicio->actualizar(
                $editarId,
                (string)($_POST['num_contrato'] ?? ''),
                (string)($_POST['num_medidor'] ?? ''),
                (string)($_POST['alias_propiedad'] ?? ''),
                (string)($_POST['direccion_propiedad'] ?? ''),
                (string)($_POST['tipo_servicio'] ?? 'Doméstico'),
                (string)($_POST['estado_toma'] ?? 'Activa')
            );
            $mensaje = $r['mensaje']; $tipoMensaje = $r['ok'] ? 'success' : 'error';
            $contratoActual = $servicio->consultar($editarId);
            if ($contratoActual) $idCli = (int)$contratoActual['id_cli'];
        } elseif ($accion === 'estado') {
            $idToma = (int)($_POST['id_toma'] ?? 0);
            $r = $servicio->cambiarEstado($idToma, (string)($_POST['estado_toma'] ?? ''));
            $mensaje = $r['mensaje']; $tipoMensaje = $r['ok'] ? 'success' : 'error';
        } elseif ($accion === 'eliminar') {
            $idToma = (int)($_POST['id_toma'] ?? 0);
            $r = $servicio->eliminar($idToma);
            $mensaje = $r['mensaje']; $tipoMensaje = $r['ok'] ? 'success' : 'error';
        }
    }
}

$clientes = $servicio->listarClientes();
$clienteSeleccionado = $idCli > 0 ? $servicio->obtenerCliente($idCli) : null;
$contratos = $servicio->listar($idCli > 0 ? $idCli : null);
$contratoEditar = $editarId > 0 ? $servicio->consultar($editarId) : null;
if ($contratoEditar && !$clienteSeleccionado) {
    $idCli = (int)$contratoEditar['id_cli'];
    $clienteSeleccionado = $servicio->obtenerCliente($idCli);
}

$total = count($contratos);
$activos = $suspendidos = $pendientes = 0;
foreach ($contratos as $c) {
    if ($c['estado_toma'] === 'Activa') $activos++;
    if (in_array($c['estado_toma'], ['Suspendida','Cortada'], true)) $suspendidos++;
    if ($c['estado_toma'] === 'Pendiente') $pendientes++;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contratos | SAP Ocosingo</title>
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="../../css/estiloCliente.css?v=20260924-5">
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
  <script src="../../js/sweetalert2.all.min.js"></script>
</head>
<body class="sap-unified-admin">
<?php require __DIR__ . '/../../componentes/admin_header.php'; ?>
<main class="admin-shell">
  <section class="module-hero">
    <div>
      <div class="eyebrow"><i class="fas fa-file-contract"></i> Servicios del cliente</div>
      <h1>Contratos y tomas de agua</h1>
      <p>Trabaja siempre en este orden: <strong>1) elige al cliente y 2) registra su propiedad o toma.</strong> Cada contrato queda relacionado con la persona correcta.</p>
    </div>
    <div class="hero-actions">
      <a class="action-btn secondary" href="../clientes/iniciocliente.php"><i class="fas fa-users"></i> Clientes</a>
      <a class="action-btn ghost" href="../../index2.php"><i class="fas fa-arrow-left"></i> Panel</a>
    </div>
  </section>

  <section class="stats-grid">
    <article class="stat-card"><span class="stat-icon"><i class="fas fa-file-contract"></i></span><div><small>Contratos mostrados</small><strong><?php echo $total; ?></strong><span><?php echo $idCli ? 'Del cliente seleccionado' : 'De todos los clientes'; ?></span></div></article>
    <article class="stat-card"><span class="stat-icon"><i class="fas fa-check-circle"></i></span><div><small>Activos</small><strong><?php echo $activos; ?></strong><span>Tomas en servicio</span></div></article>
    <article class="stat-card"><span class="stat-icon"><i class="fas fa-exclamation-triangle"></i></span><div><small>Suspendidos / cortados</small><strong><?php echo $suspendidos; ?></strong><span>Requieren revisión</span></div></article>
    <article class="stat-card"><span class="stat-icon"><i class="fas fa-hourglass-half"></i></span><div><small>Pendientes</small><strong><?php echo $pendientes; ?></strong><span>Contratos pendientes de activar</span></div></article>
  </section>

  <section class="toolbar-card">
    <div class="toolbar-heading">
      <div><h2>Paso 1 · Selecciona al cliente</h2><p>Así evitas registrar una toma en la persona equivocada.</p></div>
      <?php if ($clienteSeleccionado): ?><span class="result-badge"><strong>Cliente #<?php echo (int)$clienteSeleccionado['id_cli']; ?></strong> seleccionado</span><?php endif; ?>
    </div>
    <form method="get" class="filters-grid">
      <label style="grid-column:span 3"><span>Cliente</span>
        <select name="cliente" required onchange="this.form.submit()">
          <option value="">-- Elige un cliente --</option>
          <?php foreach ($clientes as $c): ?>
            <option value="<?php echo (int)$c['id_cli']; ?>" <?php echo $idCli===(int)$c['id_cli']?'selected':''; ?>><?php echo htmlspecialchars($c['nom_cli']); ?> · #<?php echo (int)$c['id_cli']; ?> · <?php echo htmlspecialchars($c['tel_cli']); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <div class="filter-action"><a class="clear-btn" href="iniciocontrato.php"><i class="fas fa-undo-alt"></i> Ver todos</a></div>
    </form>
  </section>

  <?php if ($clienteSeleccionado): ?>
  <section class="toolbar-card">
    <div class="toolbar-heading">
      <div>
        <h2><?php echo $contratoEditar ? 'Editar contrato' : 'Paso 2 · Registrar una propiedad / toma'; ?></h2>
        <p><strong><?php echo htmlspecialchars($clienteSeleccionado['nom_cli']); ?></strong> · <?php echo htmlspecialchars($clienteSeleccionado['tel_cli']); ?> · <?php echo htmlspecialchars($clienteSeleccionado['dom_cli_1']); ?></p>
      </div>
      <?php if ($contratoEditar): ?><a class="action-btn ghost" href="iniciocontrato.php?cliente=<?php echo (int)$idCli; ?>"><i class="fas fa-times"></i> Cancelar edición</a><?php endif; ?>
    </div>
    <form method="post" class="filters-grid" autocomplete="off">
      <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>">
      <input type="hidden" name="accion" value="<?php echo $contratoEditar?'actualizar':'crear'; ?>">
      <input type="hidden" name="id_cli" value="<?php echo (int)$idCli; ?>">
      <?php if ($contratoEditar): ?><input type="hidden" name="id_toma" value="<?php echo (int)$contratoEditar['id_toma']; ?>"><?php endif; ?>

      <label><span>Número de contrato *</span><input name="num_contrato" maxlength="30" required placeholder="Ej. SAP-000125" value="<?php echo htmlspecialchars((string)($contratoEditar['num_contrato'] ?? '')); ?>"></label>
      <label><span>Número de medidor</span><input name="num_medidor" maxlength="40" placeholder="Si tiene medidor" value="<?php echo htmlspecialchars((string)($contratoEditar['num_medidor'] ?? '')); ?>"></label>
      <label><span>Nombre fácil de reconocer *</span><input name="alias_propiedad" maxlength="80" required placeholder="Casa, Negocio, Local..." value="<?php echo htmlspecialchars((string)($contratoEditar['alias_propiedad'] ?? '')); ?>"></label>
      <label><span>Tipo de servicio</span><select name="tipo_servicio"><?php foreach(['Doméstico','Comercial','Industrial','Público','Otro'] as $v): ?><option <?php echo (($contratoEditar['tipo_servicio'] ?? 'Doméstico')===$v)?'selected':''; ?>><?php echo $v; ?></option><?php endforeach; ?></select></label>
      <label style="grid-column:span 3"><span>Dirección de esta propiedad *</span><input name="direccion_propiedad" maxlength="180" required placeholder="Calle, colonia y referencia" value="<?php echo htmlspecialchars((string)($contratoEditar['direccion_propiedad'] ?? $clienteSeleccionado['dom_cli_1'])); ?>"></label>
      <label><span>Estado</span><select name="estado_toma"><?php foreach(['Activa','Pendiente','Suspendida','Cortada','Baja'] as $v): ?><option <?php echo (($contratoEditar['estado_toma'] ?? 'Activa')===$v)?'selected':''; ?>><?php echo $v; ?></option><?php endforeach; ?></select></label>
      <div class="filter-action"><button class="clear-btn" type="submit"><i class="fas fa-save"></i> <?php echo $contratoEditar?'Guardar cambios':'Registrar contrato'; ?></button></div>
    </form>
  </section>
  <?php else: ?>
  <section class="toolbar-card"><div class="toolbar-heading"><div><h2>Paso 2 · Registra el contrato</h2><p>Primero selecciona un cliente arriba. Después aparecerá aquí el formulario de su casa, negocio o local.</p></div></div></section>
  <?php endif; ?>

  <section class="data-card">
    <div class="table-responsive">
      <table class="admin-table">
        <thead><tr><th>Cliente</th><th>Propiedad / contrato</th><th>Servicio</th><th>Estado</th><th class="actions-column">Acciones</th></tr></thead>
        <tbody>
        <?php if (!$contratos): ?>
          <tr><td colspan="5"><div class="empty-state"><i class="fas fa-file-contract"></i><h3>No hay contratos registrados</h3><p>Selecciona un cliente y registra su primera toma de agua.</p></div></td></tr>
        <?php endif; ?>
        <?php foreach ($contratos as $c): ?>
          <tr>
            <td data-label="Cliente"><div class="identity-cell"><span class="avatar-circle"><?php echo htmlspecialchars(mb_strtoupper(mb_substr($c['nom_cli'],0,1))); ?></span><div><strong><?php echo htmlspecialchars($c['nom_cli']); ?></strong><small>Cliente #<?php echo (int)$c['id_cli']; ?></small></div></div></td>
            <td data-label="Contrato"><div class="address-cell"><strong><?php echo htmlspecialchars($c['alias_propiedad']); ?></strong><small><i class="fas fa-file-contract"></i> <?php echo htmlspecialchars($c['num_contrato']); ?><?php echo $c['num_medidor']?' · Medidor '.htmlspecialchars($c['num_medidor']):''; ?></small><small><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($c['direccion_propiedad']); ?></small></div></td>
            <td data-label="Servicio"><span class="soft-badge"><i class="fas fa-tint"></i> <?php echo htmlspecialchars($c['tipo_servicio']); ?></span></td>
            <td data-label="Estado">
              <form method="post">
                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>"><input type="hidden" name="accion" value="estado"><input type="hidden" name="id_toma" value="<?php echo (int)$c['id_toma']; ?>">
                <select name="estado_toma" onchange="this.form.submit()" aria-label="Cambiar estado del contrato"><?php foreach(['Activa','Pendiente','Suspendida','Cortada','Baja'] as $v): ?><option <?php echo $c['estado_toma']===$v?'selected':''; ?>><?php echo $v; ?></option><?php endforeach; ?></select>
              </form>
            </td>
            <td data-label="Acciones" class="actions-cell">
              <a class="icon-btn edit" href="iniciocontrato.php?cliente=<?php echo (int)$c['id_cli']; ?>&editar=<?php echo (int)$c['id_toma']; ?>" title="Editar contrato"><i class="fas fa-edit"></i></a>
              <button class="icon-btn delete" type="button" title="Eliminar contrato" onclick="eliminarContrato(<?php echo (int)$c['id_toma']; ?>)"><i class="fas fa-trash-alt"></i></button>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>
<form id="form-eliminar" method="post" hidden><input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id_toma" id="eliminar-id"></form>
<script>
(function(){const b=document.body,t=document.getElementById('theme-toggle'),i=document.getElementById('theme-icon'),x=document.getElementById('theme-text');function p(){const d=b.classList.contains('dark-mode');i.className=d?'fas fa-sun':'fas fa-moon';x.textContent=d?'Modo claro':'Modo oscuro';}if(localStorage.getItem('theme')==='dark')b.classList.add('dark-mode');p();t&&t.addEventListener('click',()=>{b.classList.toggle('dark-mode');localStorage.setItem('theme',b.classList.contains('dark-mode')?'dark':'light');p();});})();
function eliminarContrato(id){Swal.fire({title:'¿Eliminar este contrato?',text:'Sólo se eliminará si no tiene reportes relacionados. Si ya tiene historial, usa el estado Baja.',icon:'warning',showCancelButton:true,confirmButtonText:'Sí, eliminar',cancelButtonText:'Cancelar',confirmButtonColor:'#ff6b6b',cancelButtonColor:'#1591DC'}).then(r=>{if(r.isConfirmed){document.getElementById('eliminar-id').value=id;document.getElementById('form-eliminar').submit();}})}
<?php if($mensaje!==''): ?>Swal.fire({icon:<?php echo json_encode($tipoMensaje); ?>,title:<?php echo json_encode($tipoMensaje==='success'?'Operación completada':'Revisa la información'); ?>,text:<?php echo json_encode($mensaje,JSON_UNESCAPED_UNICODE); ?>,confirmButtonColor:'#1591DC'});<?php endif; ?>
</script>
</body>
</html>
