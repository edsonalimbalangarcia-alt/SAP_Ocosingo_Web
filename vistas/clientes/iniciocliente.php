<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/clientes/iniciocliente.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de clientes.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol y mantiene tokens CSRF en operaciones sensibles.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
if (empty($_SESSION['validada']) || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
}

require_once('../../clases/clientes.php');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$objCliente = new clientes();
$resultado = $objCliente->listar();
$clientes = [];
while ($fila = mysqli_fetch_assoc($resultado)) {
    $clientes[] = $fila;
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="clientes_sap_ocosingo_' . date('Y-m-d') . '.csv"');
    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    fputcsv($salida, ['ID', 'Nombre', 'Domicilio principal', 'Domicilio alterno', 'Teléfono', 'Fecha de nacimiento', 'Sexo']);
    foreach ($clientes as $cliente) {
        fputcsv($salida, [
            $cliente['id_cli'],
            $cliente['nom_cli'],
            $cliente['dom_cli_1'],
            $cliente['dom_cli_2'] ?? '',
            $cliente['tel_cli'],
            $cliente['fecha_nac'],
            $cliente['sexo']
        ]);
    }
    fclose($salida);
    exit();
}

$totalClientes = count($clientes);
$totalHombres = 0;
$totalMujeres = 0;
$totalDomicilioAlterno = 0;
foreach ($clientes as $cliente) {
    if (strcasecmp((string)$cliente['sexo'], 'Hombre') === 0) $totalHombres++;
    if (strcasecmp((string)$cliente['sexo'], 'Mujer') === 0) $totalMujeres++;
    if (!empty(trim((string)($cliente['dom_cli_2'] ?? '')))) $totalDomicilioAlterno++;
}

function inicialNombre($nombre) {
    $nombre = trim((string)$nombre);
    if ($nombre === '') return '?';
    if (preg_match('/^./u', $nombre, $m)) {
        return function_exists('mb_strtoupper') ? mb_strtoupper($m[0], 'UTF-8') : strtoupper($m[0]);
    }
    return strtoupper(substr($nombre, 0, 1));
}
$usuario = $_SESSION['usuario'] ?? 'Administrador';
$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Clientes | SAP Ocosingo</title>
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="../../css/estiloCliente.css?v=20260924-5">
  <script src="../../js/sweetalert2.all.min.js"></script>
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
</head>
<body class="sap-unified-admin">
  <?php require __DIR__ . '/../../componentes/admin_header.php'; ?>

  <main class="admin-shell">
    <section class="module-hero">
      <div>
        <div class="eyebrow"><i class="fas fa-users"></i> Administración de usuarios</div>
        <h1>Gestión de clientes</h1>
        <p>Consulta, registra y actualiza los datos de los clientes. Desde cada cliente puedes entrar a sus contratos y cuenta móvil sin mezclar información entre personas.</p>
      </div>
      <div class="hero-actions">
        <a class="action-btn primary" href="crearcliente.php"><i class="fas fa-user-plus"></i> Nuevo cliente</a>
        <a class="action-btn secondary" href="../../reportes/reporte_cliente.php" target="_blank" rel="noopener"><i class="fas fa-file-pdf"></i> PDF</a>
        <a class="action-btn secondary" href="?export=csv"><i class="fas fa-file-csv"></i> CSV</a>
        <a class="action-btn ghost" href="../../index2.php"><i class="fas fa-arrow-left"></i> Panel</a>
      </div>
    </section>

    <section class="stats-grid" aria-label="Resumen de clientes">
      <article class="stat-card"><span class="stat-icon"><i class="fas fa-users"></i></span><div><small>Total registrados</small><strong><?php echo $totalClientes; ?></strong><span>Clientes activos en el padrón</span></div></article>
      <article class="stat-card"><span class="stat-icon"><i class="fas fa-male"></i></span><div><small>Hombres</small><strong><?php echo $totalHombres; ?></strong><span><?php echo $totalClientes ? round(($totalHombres / $totalClientes) * 100) : 0; ?>% del registro</span></div></article>
      <article class="stat-card"><span class="stat-icon"><i class="fas fa-female"></i></span><div><small>Mujeres</small><strong><?php echo $totalMujeres; ?></strong><span><?php echo $totalClientes ? round(($totalMujeres / $totalClientes) * 100) : 0; ?>% del registro</span></div></article>
      <article class="stat-card"><span class="stat-icon"><i class="fas fa-map-marker-alt"></i></span><div><small>Domicilio alterno</small><strong><?php echo $totalDomicilioAlterno; ?></strong><span>Registros con segunda referencia</span></div></article>
    </section>

    <section class="toolbar-card">
      <div class="toolbar-heading">
        <div><h2>Directorio de clientes</h2><p>Usa los filtros para localizar rápidamente un registro.</p></div>
        <span class="result-badge"><strong id="visible-count"><?php echo $totalClientes; ?></strong> visibles</span>
      </div>
      <div class="filters-grid">
        <label class="search-box"><span>Buscar</span><div><i class="fas fa-search"></i><input id="client-search" type="search" placeholder="Nombre, ID, teléfono o domicilio" autocomplete="off"></div></label>
        <label><span>Sexo</span><select id="sex-filter"><option value="">Todos</option><option value="Hombre">Hombre</option><option value="Mujer">Mujer</option></select></label>
        <label><span>Domicilio alterno</span><select id="address-filter"><option value="">Todos</option><option value="si">Con domicilio alterno</option><option value="no">Sin domicilio alterno</option></select></label>
        <div class="filter-action"><button id="clear-filters" type="button" class="clear-btn"><i class="fas fa-undo-alt"></i> Limpiar</button></div>
      </div>
    </section>

    <section class="data-card">
      <div class="table-responsive">
        <table class="admin-table" id="clients-table">
          <thead>
            <tr>
              <th>Cliente</th>
              <th>Contacto</th>
              <th>Domicilio principal</th>
              <th>Datos personales</th>
              <th class="actions-column">Acciones</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($clientes as $row):
              $domAlterno = trim((string)($row['dom_cli_2'] ?? ''));
              $searchText = strtolower(implode(' ', [$row['id_cli'], $row['nom_cli'], $row['tel_cli'], $row['dom_cli_1'], $domAlterno, $row['sexo']]));
          ?>
            <tr class="client-row" data-search="<?php echo htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8'); ?>" data-sex="<?php echo htmlspecialchars($row['sexo']); ?>" data-alt="<?php echo $domAlterno !== '' ? 'si' : 'no'; ?>">
              <td data-label="Cliente">
                <div class="identity-cell"><span class="avatar-circle"><?php echo htmlspecialchars(inicialNombre($row['nom_cli'])); ?></span><div><strong><?php echo htmlspecialchars($row['nom_cli']); ?></strong><small>Cliente #<?php echo (int)$row['id_cli']; ?></small></div></div>
              </td>
              <td data-label="Contacto"><a class="contact-link" href="tel:<?php echo htmlspecialchars($row['tel_cli']); ?>"><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($row['tel_cli']); ?></a></td>
              <td data-label="Domicilio"><div class="address-cell"><strong><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($row['dom_cli_1']); ?></strong><small><?php echo $domAlterno !== '' ? '<i class="fas fa-location-arrow"></i> ' . htmlspecialchars($domAlterno) : 'Sin domicilio alterno'; ?></small></div></td>
              <td data-label="Datos"><div class="personal-data"><span class="soft-badge"><i class="fas fa-venus-mars"></i> <?php echo htmlspecialchars($row['sexo']); ?></span><small><i class="fas fa-calendar-alt"></i> <?php echo htmlspecialchars($row['fecha_nac']); ?></small></div></td>
              <td data-label="Acciones" class="actions-cell">
                <button type="button" class="icon-btn details" title="Ver ficha" aria-label="Ver ficha de <?php echo htmlspecialchars($row['nom_cli']); ?>"
                  data-id="<?php echo (int)$row['id_cli']; ?>"
                  data-name="<?php echo htmlspecialchars($row['nom_cli'], ENT_QUOTES, 'UTF-8'); ?>"
                  data-phone="<?php echo htmlspecialchars($row['tel_cli'], ENT_QUOTES, 'UTF-8'); ?>"
                  data-address="<?php echo htmlspecialchars($row['dom_cli_1'], ENT_QUOTES, 'UTF-8'); ?>"
                  data-address2="<?php echo htmlspecialchars($domAlterno, ENT_QUOTES, 'UTF-8'); ?>"
                  data-birth="<?php echo htmlspecialchars($row['fecha_nac'], ENT_QUOTES, 'UTF-8'); ?>"
                  data-sex="<?php echo htmlspecialchars($row['sexo'], ENT_QUOTES, 'UTF-8'); ?>"><i class="fas fa-eye"></i></button>
                <a class="icon-btn details" title="Contratos" aria-label="Ver contratos de <?php echo htmlspecialchars($row['nom_cli']); ?>" href="../contratos/iniciocontrato.php?cliente=<?php echo (int)$row['id_cli']; ?>"><i class="fas fa-file-contract"></i></a>
                <a class="icon-btn report" title="Cuenta móvil" aria-label="Administrar cuenta móvil de <?php echo htmlspecialchars($row['nom_cli']); ?>" href="../usuarios/iniciousuario.php?cliente=<?php echo (int)$row['id_cli']; ?>"><i class="fas fa-mobile-alt"></i></a>
                <a class="icon-btn edit" title="Editar" aria-label="Editar <?php echo htmlspecialchars($row['nom_cli']); ?>" href="editarcliente.php?id_cli=<?php echo (int)$row['id_cli']; ?>"><i class="fas fa-user-edit"></i></a>
                <button type="button" class="icon-btn delete" title="Eliminar" aria-label="Eliminar <?php echo htmlspecialchars($row['nom_cli']); ?>" onclick='confirmarEliminacion(<?php echo (int)$row['id_cli']; ?>, <?php echo json_encode($row['nom_cli'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>)'><i class="fas fa-trash-alt"></i></button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div id="empty-state" class="empty-state" hidden><i class="fas fa-search"></i><h3>No hay coincidencias</h3><p>Modifica la búsqueda o limpia los filtros para mostrar nuevamente los clientes.</p></div>
    </section>
  </main>

  <form id="delete-form" method="POST" action="eliminarcliente.php" hidden>
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
    <input type="hidden" name="id" id="delete-id" value="">
  </form>

  <div class="detail-modal" id="detail-modal" aria-hidden="true">
    <div class="detail-backdrop" data-close-modal></div>
    <section class="detail-panel" role="dialog" aria-modal="true" aria-labelledby="detail-title">
      <button class="modal-close" type="button" data-close-modal aria-label="Cerrar"><i class="fas fa-times"></i></button>
      <div class="modal-kicker">Ficha del cliente</div>
      <h2 id="detail-title">Cliente</h2>
      <div class="detail-grid">
        <div><span>ID de cliente</span><strong id="detail-id"></strong></div>
        <div><span>Teléfono</span><strong id="detail-phone"></strong></div>
        <div><span>Sexo</span><strong id="detail-sex"></strong></div>
        <div><span>Fecha de nacimiento</span><strong id="detail-birth"></strong></div>
        <div class="wide"><span>Domicilio principal</span><strong id="detail-address"></strong></div>
        <div class="wide"><span>Domicilio alterno</span><strong id="detail-address2"></strong></div>
      </div>
      <div class="modal-actions"><a id="detail-contracts" class="action-btn primary" href="#"><i class="fas fa-file-contract"></i> Contratos</a><a id="detail-report" class="action-btn secondary" href="#"><i class="fas fa-mobile-alt"></i> Cuenta móvil</a><a id="detail-edit" class="action-btn secondary" href="#"><i class="fas fa-edit"></i> Editar cliente</a></div>
    </section>
  </div>

<script>
(() => {
  const body = document.body;
  const themeButton = document.getElementById('theme-toggle');
  const themeIcon = document.getElementById('theme-icon');
  const themeText = document.getElementById('theme-text');
  const brandLogo = document.getElementById('brand-logo');
  function applyTheme(theme) {
    const dark = theme === 'dark';
    body.classList.toggle('dark-mode', dark);
    themeIcon.className = dark ? 'fas fa-sun' : 'fas fa-moon';
    themeText.textContent = dark ? 'Modo claro' : 'Modo oscuro';
    brandLogo.src = dark ? '../../assets/img/logoNocturno.png' : '../../assets/img/logo.png';
  }
  applyTheme(localStorage.getItem('theme') === 'dark' ? 'dark' : 'light');
  themeButton.addEventListener('click', () => {
    const next = body.classList.contains('dark-mode') ? 'light' : 'dark';
    localStorage.setItem('theme', next); applyTheme(next);
  });

  const search = document.getElementById('client-search');
  const sex = document.getElementById('sex-filter');
  const alt = document.getElementById('address-filter');
  const rows = [...document.querySelectorAll('.client-row')];
  const count = document.getElementById('visible-count');
  const empty = document.getElementById('empty-state');
  const table = document.getElementById('clients-table');
  function normalize(value) { return (value || '').toLocaleLowerCase('es').normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
  function filterRows() {
    const term = normalize(search.value.trim());
    let visible = 0;
    rows.forEach(row => {
      const matchesText = !term || normalize(row.dataset.search).includes(term);
      const matchesSex = !sex.value || row.dataset.sex === sex.value;
      const matchesAlt = !alt.value || row.dataset.alt === alt.value;
      const show = matchesText && matchesSex && matchesAlt;
      row.hidden = !show; if (show) visible++;
    });
    count.textContent = visible;
    empty.hidden = visible !== 0;
    table.hidden = visible === 0;
  }
  [search, sex, alt].forEach(el => el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', filterRows));
  document.getElementById('clear-filters').addEventListener('click', () => { search.value=''; sex.value=''; alt.value=''; filterRows(); search.focus(); });

  const modal = document.getElementById('detail-modal');
  document.querySelectorAll('.icon-btn.details').forEach(button => button.addEventListener('click', () => {
    document.getElementById('detail-title').textContent = button.dataset.name;
    document.getElementById('detail-id').textContent = '#' + button.dataset.id;
    document.getElementById('detail-phone').textContent = button.dataset.phone;
    document.getElementById('detail-sex').textContent = button.dataset.sex;
    document.getElementById('detail-birth').textContent = button.dataset.birth;
    document.getElementById('detail-address').textContent = button.dataset.address;
    document.getElementById('detail-address2').textContent = button.dataset.address2 || 'No registrado';
    document.getElementById('detail-contracts').href = '../contratos/iniciocontrato.php?cliente=' + encodeURIComponent(button.dataset.id);
    document.getElementById('detail-report').href = '../usuarios/iniciousuario.php?cliente=' + encodeURIComponent(button.dataset.id);
    document.getElementById('detail-edit').href = 'editarcliente.php?id_cli=' + encodeURIComponent(button.dataset.id);
    modal.classList.add('open'); modal.setAttribute('aria-hidden','false'); document.body.classList.add('detail-open');
  }));
  modal.querySelectorAll('[data-close-modal]').forEach(el => el.addEventListener('click', () => { modal.classList.remove('open'); modal.setAttribute('aria-hidden','true'); document.body.classList.remove('detail-open'); }));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { modal.classList.remove('open'); modal.setAttribute('aria-hidden','true'); document.body.classList.remove('detail-open'); } });
  filterRows();
})();


<?php if ($flashSuccess !== ''): ?>
Swal.fire({icon:'success',title:'Operación completada',text:<?php echo json_encode($flashSuccess, JSON_UNESCAPED_UNICODE); ?>,confirmButtonColor:'#1591DC'});
<?php elseif ($flashError !== ''): ?>
Swal.fire({icon:'error',title:'No se pudo completar',text:<?php echo json_encode($flashError, JSON_UNESCAPED_UNICODE); ?>,confirmButtonColor:'#1591DC'});
<?php endif; ?>

function confirmarEliminacion(id, nombre) {
  Swal.fire({
    title: '¿Eliminar a ' + nombre + '?',
    html: 'El registro se eliminará de forma permanente.<br><small>Si el cliente tiene reportes relacionados, la base de datos puede impedir la eliminación para conservar la integridad de la información.</small>',
    icon: 'warning', showCancelButton: true, confirmButtonColor: '#ff6b6b', cancelButtonColor: '#1591DC',
    confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar'
  }).then(result => { if (result.isConfirmed) { document.getElementById('delete-id').value = id; document.getElementById('delete-form').submit(); } });
}
function confirmarCierreSesion() {
  Swal.fire({title:'¿Cerrar sesión?', text:'Volverás a la pantalla de acceso.', icon:'question', showCancelButton:true, confirmButtonColor:'#ff6b6b', cancelButtonColor:'#1591DC', confirmButtonText:'Cerrar sesión', cancelButtonText:'Cancelar'})
  .then(result => { if (result.isConfirmed) window.location.href='../../index2.php?salir=true'; });
}
</script>
</body>
</html>
