<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/empleados/inicioempleado.php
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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$objEmpleado = new empleados();
$resultado = $objEmpleado->listar();
$empleados = [];
while ($fila = mysqli_fetch_assoc($resultado)) {
    $empleados[] = $fila;
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="empleados_sap_ocosingo_' . date('Y-m-d') . '.csv"');
    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    fputcsv($salida, ['ID', 'Nombre', 'Dirección', 'Teléfono', 'Salario', 'Puesto']);
    foreach ($empleados as $empleado) {
        fputcsv($salida, [$empleado['id_emp'], $empleado['nom_emp'], $empleado['dir_emp'], $empleado['tel_emp'], $empleado['salario'], $empleado['puesto']]);
    }
    fclose($salida);
    exit();
}

$totalEmpleados = count($empleados);
$nominaTotal = 0.0;
$puestos = [];
foreach ($empleados as $empleado) {
    $nominaTotal += (float)$empleado['salario'];
    $puestoNormalizado = trim((string)$empleado['puesto']);
    if ($puestoNormalizado !== '') $puestos[$puestoNormalizado] = true;
}
$salarioPromedio = $totalEmpleados ? $nominaTotal / $totalEmpleados : 0;
$totalPuestos = count($puestos);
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
  <title>Empleados | SAP Ocosingo</title>
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="../../css/estiloEmpleado.css?v=20260924-5">
  <script src="../../js/sweetalert2.all.min.js"></script>
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
</head>
<body class="sap-unified-admin">
  <?php require __DIR__ . '/../../componentes/admin_header.php'; ?>

  <main class="admin-shell">
    <section class="module-hero">
      <div>
        <div class="eyebrow"><i class="fas fa-user-tie"></i> Administración de personal</div>
        <h1>Gestión de empleados</h1>
        <p>Administra el personal de SAP Ocosingo, consulta puestos y mantén actualizados los datos de contacto y la información administrativa.</p>
      </div>
      <div class="hero-actions">
        <a class="action-btn primary" href="crearempleado.php"><i class="fas fa-user-plus"></i> Nuevo empleado</a>
        <a class="action-btn secondary" href="../../reportes/reporte_empleado.php" target="_blank" rel="noopener"><i class="fas fa-file-pdf"></i> PDF</a>
        <a class="action-btn secondary" href="?export=csv"><i class="fas fa-file-csv"></i> CSV</a>
        <a class="action-btn ghost" href="../../index2.php"><i class="fas fa-arrow-left"></i> Panel</a>
      </div>
    </section>

    <section class="stats-grid" aria-label="Resumen de empleados">
      <article class="stat-card"><span class="stat-icon"><i class="fas fa-user-tie"></i></span><div><small>Personal registrado</small><strong><?php echo $totalEmpleados; ?></strong><span>Empleados en el sistema</span></div></article>
      <article class="stat-card"><span class="stat-icon"><i class="fas fa-briefcase"></i></span><div><small>Puestos registrados</small><strong><?php echo $totalPuestos; ?></strong><span>Tipos de funciones distintas</span></div></article>
      <article class="stat-card sensitive-card"><span class="stat-icon"><i class="fas fa-wallet"></i></span><div><small>Nómina registrada</small><strong class="salary-value" data-value="$<?php echo number_format($nominaTotal, 2); ?>">$<?php echo number_format($nominaTotal, 2); ?></strong><span>Suma de salarios capturados</span></div></article>
      <article class="stat-card sensitive-card"><span class="stat-icon"><i class="fas fa-chart-line"></i></span><div><small>Salario promedio</small><strong class="salary-value" data-value="$<?php echo number_format($salarioPromedio, 2); ?>">$<?php echo number_format($salarioPromedio, 2); ?></strong><span>Promedio del personal</span></div></article>
    </section>

    <section class="toolbar-card">
      <div class="toolbar-heading">
        <div><h2>Directorio de personal</h2><p>Busca por nombre, teléfono, dirección o puesto.</p></div>
        <div class="toolbar-status"><button id="toggle-salaries" type="button" class="privacy-btn"><i class="fas fa-eye-slash"></i> Ocultar salarios</button><span class="result-badge"><strong id="visible-count"><?php echo $totalEmpleados; ?></strong> visibles</span></div>
      </div>
      <div class="filters-grid employee-filters">
        <label class="search-box"><span>Buscar</span><div><i class="fas fa-search"></i><input id="employee-search" type="search" placeholder="Nombre, ID, teléfono, dirección o puesto" autocomplete="off"></div></label>
        <label><span>Puesto</span><select id="position-filter"><option value="">Todos</option><?php foreach (array_keys($puestos) as $puesto): ?><option value="<?php echo htmlspecialchars($puesto); ?>"><?php echo htmlspecialchars($puesto); ?></option><?php endforeach; ?></select></label>
        <label><span>Ordenar</span><select id="sort-filter"><option value="recent">Registro más reciente</option><option value="name">Nombre A-Z</option><option value="salary-desc">Salario mayor</option><option value="salary-asc">Salario menor</option></select></label>
        <div class="filter-action"><button id="clear-filters" type="button" class="clear-btn"><i class="fas fa-undo-alt"></i> Limpiar</button></div>
      </div>
    </section>

    <section class="data-card">
      <div class="table-responsive">
        <table class="admin-table" id="employees-table">
          <thead><tr><th>Empleado</th><th>Contacto</th><th>Dirección</th><th>Puesto</th><th>Salario</th><th class="actions-column">Acciones</th></tr></thead>
          <tbody id="employee-body">
          <?php foreach ($empleados as $row):
              $searchText = strtolower(implode(' ', [$row['id_emp'], $row['nom_emp'], $row['tel_emp'], $row['dir_emp'], $row['puesto']]));
          ?>
            <tr class="employee-row" data-id="<?php echo (int)$row['id_emp']; ?>" data-name="<?php echo htmlspecialchars($row['nom_emp'], ENT_QUOTES, 'UTF-8'); ?>" data-position="<?php echo htmlspecialchars($row['puesto'], ENT_QUOTES, 'UTF-8'); ?>" data-salary="<?php echo htmlspecialchars((string)$row['salario']); ?>" data-search="<?php echo htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8'); ?>">
              <td data-label="Empleado"><div class="identity-cell"><span class="avatar-circle"><?php echo htmlspecialchars(inicialNombre($row['nom_emp'])); ?></span><div><strong><?php echo htmlspecialchars($row['nom_emp']); ?></strong><small>Empleado #<?php echo (int)$row['id_emp']; ?></small></div></div></td>
              <td data-label="Contacto"><a class="contact-link" href="tel:<?php echo htmlspecialchars($row['tel_emp']); ?>"><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($row['tel_emp']); ?></a></td>
              <td data-label="Dirección"><div class="address-cell"><strong><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($row['dir_emp']); ?></strong></div></td>
              <td data-label="Puesto"><span class="soft-badge"><i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($row['puesto']); ?></span></td>
              <td data-label="Salario"><strong class="salary-value salary-cell" data-value="$<?php echo number_format((float)$row['salario'], 2); ?>">$<?php echo number_format((float)$row['salario'], 2); ?></strong></td>
              <td data-label="Acciones" class="actions-cell">
                <button type="button" class="icon-btn details" title="Ver ficha" aria-label="Ver ficha de <?php echo htmlspecialchars($row['nom_emp']); ?>"
                  data-id="<?php echo (int)$row['id_emp']; ?>" data-name-full="<?php echo htmlspecialchars($row['nom_emp'], ENT_QUOTES, 'UTF-8'); ?>" data-phone="<?php echo htmlspecialchars($row['tel_emp'], ENT_QUOTES, 'UTF-8'); ?>" data-address="<?php echo htmlspecialchars($row['dir_emp'], ENT_QUOTES, 'UTF-8'); ?>" data-position-full="<?php echo htmlspecialchars($row['puesto'], ENT_QUOTES, 'UTF-8'); ?>" data-salary-full="$<?php echo number_format((float)$row['salario'], 2); ?>"><i class="fas fa-eye"></i></button>
                <a class="icon-btn edit" title="Editar" aria-label="Editar <?php echo htmlspecialchars($row['nom_emp']); ?>" href="editarempleado.php?id_emp=<?php echo (int)$row['id_emp']; ?>"><i class="fas fa-user-edit"></i></a>
                <button type="button" class="icon-btn delete" title="Eliminar" aria-label="Eliminar <?php echo htmlspecialchars($row['nom_emp']); ?>" onclick='confirmarEliminacion(<?php echo (int)$row['id_emp']; ?>, <?php echo json_encode($row['nom_emp'], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>)'><i class="fas fa-trash-alt"></i></button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div id="empty-state" class="empty-state" hidden><i class="fas fa-search"></i><h3>No hay coincidencias</h3><p>Modifica la búsqueda o limpia los filtros para mostrar nuevamente el personal.</p></div>
    </section>
  </main>

  <form id="delete-form" method="POST" action="eliminarempleado.php" hidden><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"><input type="hidden" name="id" id="delete-id" value=""></form>

  <div class="detail-modal" id="detail-modal" aria-hidden="true"><div class="detail-backdrop" data-close-modal></div><section class="detail-panel" role="dialog" aria-modal="true" aria-labelledby="detail-title"><button class="modal-close" type="button" data-close-modal aria-label="Cerrar"><i class="fas fa-times"></i></button><div class="modal-kicker">Ficha del empleado</div><h2 id="detail-title">Empleado</h2><div class="detail-grid"><div><span>ID de empleado</span><strong id="detail-id"></strong></div><div><span>Teléfono</span><strong id="detail-phone"></strong></div><div><span>Puesto</span><strong id="detail-position"></strong></div><div><span>Salario</span><strong id="detail-salary"></strong></div><div class="wide"><span>Dirección</span><strong id="detail-address"></strong></div></div><div class="modal-actions"><a id="detail-edit" class="action-btn primary" href="#"><i class="fas fa-edit"></i> Editar empleado</a><a id="detail-call" class="action-btn secondary" href="#"><i class="fas fa-phone-alt"></i> Llamar</a></div></section></div>

<script>
(() => {
  const body = document.body, themeButton = document.getElementById('theme-toggle'), themeIcon = document.getElementById('theme-icon'), themeText = document.getElementById('theme-text'), brandLogo = document.getElementById('brand-logo');
  function applyTheme(theme){ const dark=theme==='dark'; body.classList.toggle('dark-mode',dark); themeIcon.className=dark?'fas fa-sun':'fas fa-moon'; themeText.textContent=dark?'Modo claro':'Modo oscuro'; brandLogo.src=dark?'../../assets/img/logoNocturno.png':'../../assets/img/logo.png'; }
  applyTheme(localStorage.getItem('theme')==='dark'?'dark':'light'); themeButton.addEventListener('click',()=>{const next=body.classList.contains('dark-mode')?'light':'dark';localStorage.setItem('theme',next);applyTheme(next);});

  const search=document.getElementById('employee-search'), position=document.getElementById('position-filter'), sort=document.getElementById('sort-filter'), tbody=document.getElementById('employee-body'), rows=[...document.querySelectorAll('.employee-row')], count=document.getElementById('visible-count'), empty=document.getElementById('empty-state'), table=document.getElementById('employees-table');
  function normalize(v){return(v||'').toLocaleLowerCase('es').normalize('NFD').replace(/[\u0300-\u036f]/g,'');}
  function applyFilters(){ const term=normalize(search.value.trim()); let visible=0; rows.forEach(row=>{const show=(!term||normalize(row.dataset.search).includes(term))&&(!position.value||row.dataset.position===position.value); row.hidden=!show;if(show)visible++;}); const visibleRows=rows.filter(r=>!r.hidden); visibleRows.sort((a,b)=>{if(sort.value==='name')return normalize(a.dataset.name).localeCompare(normalize(b.dataset.name));if(sort.value==='salary-desc')return Number(b.dataset.salary)-Number(a.dataset.salary);if(sort.value==='salary-asc')return Number(a.dataset.salary)-Number(b.dataset.salary);return Number(b.dataset.id)-Number(a.dataset.id);}); visibleRows.forEach(r=>tbody.appendChild(r)); count.textContent=visible; empty.hidden=visible!==0; table.hidden=visible===0; }
  search.addEventListener('input',applyFilters); position.addEventListener('change',applyFilters); sort.addEventListener('change',applyFilters); document.getElementById('clear-filters').addEventListener('click',()=>{search.value='';position.value='';sort.value='recent';applyFilters();search.focus();});

  let salariesHidden=false; const salaryToggle=document.getElementById('toggle-salaries'); salaryToggle.addEventListener('click',()=>{salariesHidden=!salariesHidden;document.querySelectorAll('.salary-value').forEach(el=>el.textContent=salariesHidden?'••••••':el.dataset.value);salaryToggle.innerHTML=salariesHidden?'<i class="fas fa-eye"></i> Mostrar salarios':'<i class="fas fa-eye-slash"></i> Ocultar salarios';});

  const modal=document.getElementById('detail-modal'); document.querySelectorAll('.icon-btn.details').forEach(button=>button.addEventListener('click',()=>{document.getElementById('detail-title').textContent=button.dataset.nameFull;document.getElementById('detail-id').textContent='#'+button.dataset.id;document.getElementById('detail-phone').textContent=button.dataset.phone;document.getElementById('detail-position').textContent=button.dataset.positionFull;document.getElementById('detail-salary').textContent=salariesHidden?'Oculto':button.dataset.salaryFull;document.getElementById('detail-address').textContent=button.dataset.address;document.getElementById('detail-edit').href='editarempleado.php?id_emp='+encodeURIComponent(button.dataset.id);document.getElementById('detail-call').href='tel:'+button.dataset.phone;modal.classList.add('open');modal.setAttribute('aria-hidden','false');document.body.classList.add('detail-open');})); modal.querySelectorAll('[data-close-modal]').forEach(el=>el.addEventListener('click',()=>{modal.classList.remove('open');modal.setAttribute('aria-hidden','true');document.body.classList.remove('detail-open');})); document.addEventListener('keydown',e=>{if(e.key==='Escape'){modal.classList.remove('open');modal.setAttribute('aria-hidden','true');document.body.classList.remove('detail-open');}});
  applyFilters();
})();

<?php if ($flashSuccess !== ''): ?>
Swal.fire({icon:'success',title:'Operación completada',text:<?php echo json_encode($flashSuccess, JSON_UNESCAPED_UNICODE); ?>,confirmButtonColor:'#1591DC'});
<?php elseif ($flashError !== ''): ?>
Swal.fire({icon:'error',title:'No se pudo completar',text:<?php echo json_encode($flashError, JSON_UNESCAPED_UNICODE); ?>,confirmButtonColor:'#1591DC'});
<?php endif; ?>

function confirmarEliminacion(id,nombre){Swal.fire({title:'¿Eliminar a '+nombre+'?',text:'El registro se eliminará de forma permanente.',icon:'warning',showCancelButton:true,confirmButtonColor:'#ff6b6b',cancelButtonColor:'#1591DC',confirmButtonText:'Sí, eliminar',cancelButtonText:'Cancelar'}).then(result=>{if(result.isConfirmed){document.getElementById('delete-id').value=id;document.getElementById('delete-form').submit();}});}
function confirmarCierreSesion(){Swal.fire({title:'¿Cerrar sesión?',text:'Volverás a la pantalla de acceso.',icon:'question',showCancelButton:true,confirmButtonColor:'#ff6b6b',cancelButtonColor:'#1591DC',confirmButtonText:'Cerrar sesión',cancelButtonText:'Cancelar'}).then(result=>{if(result.isConfirmed)window.location.href='../../index2.php?salir=true';});}
</script>
</body>
</html>
