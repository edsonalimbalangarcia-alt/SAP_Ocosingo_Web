<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/comentarios/iniciocomentario.php
   PARA QUÉ SIRVE: Interfaz administrativa del módulo de comentarios.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol y controla las acciones sobre mensajes.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
if (empty($_SESSION['validada']) || $_SESSION['validada'] != 1 || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
}

require_once('../../modulos/controlador.php');
if (empty($_SESSION['csrf_comentarios'])) {
    $_SESSION['csrf_comentarios'] = bin2hex(random_bytes(24));
}

$ctrlComentario = new controladorcomentario();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_estado'])) {
    $token = $_POST['csrf_token'] ?? '';
    $id = isset($_POST['id_comentario']) ? (int)$_POST['id_comentario'] : 0;
    $estado = $_POST['estado'] ?? '';
    $ok = $id > 0 && hash_equals($_SESSION['csrf_comentarios'], $token) && $ctrlComentario->cambiarEstado($id, $estado);
    header('Location: iniciocomentario.php?actualizado=' . ($ok ? 'ok' : 'error'));
    exit();
}

$resultado = $ctrlComentario->index();
$comentarios = [];
$resumen = ['total' => 0, 'Enviado' => 0, 'Revisado' => 0, 'app' => 0, 'web' => 0];
if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $comentarios[] = $fila;
        $resumen['total']++;
        $estado = $fila['estado'] ?: 'Enviado';
        if (isset($resumen[$estado])) $resumen[$estado]++;
        if (!empty($fila['id_cli'])) $resumen['app']++; else $resumen['web']++;
    }
}
$usuario = $_SESSION['usuario'] ?? 'Administrador';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Comentarios | SAP Ocosingo</title>
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="../../css/googleapis.css">
  <link rel="stylesheet" href="../../css/estiloComentarios.css?v=20260925-2">
  <script src="../../js/sweetalert2.all.min.js"></script>
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
</head>
<body class="sap-unified-admin">
  <?php require __DIR__ . '/../../componentes/admin_header.php'; ?>

  <main class="admin-shell">
    <section class="module-hero">
      <div>
        <div class="eyebrow"><i class="fas fa-comments"></i> Comunicación con usuarios</div>
        <h1>Gestión de comentarios</h1>
        <p>Revisa sugerencias y mensajes enviados desde la página pública y desde la aplicación móvil. Puedes marcarlos como revisados sin abrir otra pantalla.</p>
      </div>
      <div class="hero-actions">
        <a class="action-btn secondary" href="../../index.html#comentarios" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> Ver formulario público</a>
        <a class="action-btn ghost" href="../../index2.php"><i class="fas fa-arrow-left"></i> Panel</a>
      </div>
    </section>

    <section class="stats-grid" aria-label="Resumen de comentarios">
      <article class="stat-card"><span class="stat-icon"><i class="fas fa-comments"></i></span><div><small>Total</small><strong><?php echo $resumen['total']; ?></strong><span>Mensajes registrados</span></div></article>
      <article class="stat-card priority"><span class="stat-icon"><i class="fas fa-envelope"></i></span><div><small>Por revisar</small><strong><?php echo $resumen['Enviado']; ?></strong><span>Requieren lectura</span></div></article>
      <article class="stat-card"><span class="stat-icon"><i class="fas fa-check-circle"></i></span><div><small>Revisados</small><strong><?php echo $resumen['Revisado']; ?></strong><span>Atendidos por administración</span></div></article>
      <article class="stat-card"><span class="stat-icon"><i class="fas fa-mobile-alt"></i></span><div><small>Desde app</small><strong><?php echo $resumen['app']; ?></strong><span><?php echo $resumen['web']; ?> desde la web pública</span></div></article>
    </section>

    <section class="toolbar-card">
      <div class="toolbar-heading">
        <div><h2>Bandeja de comentarios</h2><p>Busca por nombre, asunto o texto y filtra por estado u origen.</p></div>
        <span class="result-badge"><strong id="visible-count"><?php echo $resumen['total']; ?></strong> visibles</span>
      </div>
      <div class="filters-grid">
        <label class="search-box"><span>Buscar</span><div><i class="fas fa-search"></i><input id="comment-search" type="search" placeholder="Nombre, asunto o mensaje" autocomplete="off"></div></label>
        <label><span>Estado</span><select id="status-filter"><option value="">Todos</option><option value="Enviado">Por revisar</option><option value="Revisado">Revisados</option></select></label>
        <label><span>Origen</span><select id="source-filter"><option value="">Todos</option><option value="app">Aplicación móvil</option><option value="web">Página pública</option></select></label>
        <div class="filter-action"><button id="clear-filters" type="button" class="clear-btn"><i class="fas fa-undo-alt"></i> Limpiar</button></div>
      </div>
    </section>

    <section class="comments-grid" id="comments-grid">
      <?php if ($comentarios): foreach ($comentarios as $fila):
        $id = (int)$fila['id_comentario'];
        $nombre = trim((string)($fila['cliente'] ?: $fila['nombre'] ?: 'Usuario no registrado'));
        $asunto = trim((string)($fila['asunto'] ?: 'Sugerencia'));
        $estado = trim((string)($fila['estado'] ?: 'Enviado'));
        $origen = !empty($fila['id_cli']) ? 'app' : 'web';
        $fecha = date('d/m/Y H:i', strtotime((string)$fila['fecha_creacion']));
        $mensaje = trim((string)$fila['mensaje']);
        $busqueda = strtolower($nombre . ' ' . $asunto . ' ' . $mensaje . ' ' . $estado);
      ?>
      <article class="comment-card" data-search="<?php echo htmlspecialchars($busqueda); ?>" data-status="<?php echo htmlspecialchars($estado); ?>" data-source="<?php echo $origen; ?>">
        <div class="comment-card-head">
          <div class="comment-avatar"><?php echo htmlspecialchars(mb_strtoupper(mb_substr($nombre, 0, 1))); ?></div>
          <div class="comment-identity"><strong><?php echo htmlspecialchars($nombre); ?></strong><span><i class="fas <?php echo $origen === 'app' ? 'fa-mobile-alt' : 'fa-globe'; ?>"></i> <?php echo $origen === 'app' ? 'Aplicación móvil' : 'Página pública'; ?> · <?php echo htmlspecialchars($fecha); ?></span></div>
          <span class="status-chip <?php echo $estado === 'Revisado' ? 'reviewed' : 'pending'; ?>"><?php echo $estado === 'Revisado' ? 'Revisado' : 'Por revisar'; ?></span>
        </div>
        <div class="comment-subject"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($asunto); ?></div>
        <p class="comment-message"><?php echo nl2br(htmlspecialchars($mensaje)); ?></p>
        <div class="comment-actions">
          <form method="POST" class="inline-form">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_comentarios']); ?>">
            <input type="hidden" name="id_comentario" value="<?php echo $id; ?>">
            <input type="hidden" name="estado" value="<?php echo $estado === 'Revisado' ? 'Enviado' : 'Revisado'; ?>">
            <button class="card-action primary" type="submit" name="cambiar_estado" value="1"><i class="fas <?php echo $estado === 'Revisado' ? 'fa-undo' : 'fa-check'; ?>"></i> <?php echo $estado === 'Revisado' ? 'Marcar pendiente' : 'Marcar revisado'; ?></button>
          </form>
          <button class="card-action danger" type="button" onclick="confirmarEliminacionComentario(<?php echo $id; ?>)"><i class="fas fa-trash-alt"></i> Eliminar</button>
        </div>
      </article>
      <?php endforeach; else: ?>
        <div class="empty-state"><i class="fas fa-comment-slash"></i><h3>No hay comentarios</h3><p>Los mensajes enviados desde la web o la app aparecerán aquí.</p></div>
      <?php endif; ?>
    </section>

    <div id="no-results" class="empty-state d-none"><i class="fas fa-search"></i><h3>Sin coincidencias</h3><p>Cambia los filtros o limpia la búsqueda.</p></div>
  </main>

  <form id="delete-comment-form" method="POST" action="eliminarcomentario.php" hidden>
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_comentarios']); ?>">
    <input type="hidden" name="id" id="delete-comment-id" value="">
  </form>

  <script>
    const cards = Array.from(document.querySelectorAll('.comment-card'));
    const search = document.getElementById('comment-search');
    const statusFilter = document.getElementById('status-filter');
    const sourceFilter = document.getElementById('source-filter');
    const count = document.getElementById('visible-count');
    const noResults = document.getElementById('no-results');

    function applyFilters() {
      const q = (search.value || '').trim().toLowerCase();
      const status = statusFilter.value;
      const source = sourceFilter.value;
      let visible = 0;
      cards.forEach(card => {
        const ok = (!q || card.dataset.search.includes(q)) && (!status || card.dataset.status === status) && (!source || card.dataset.source === source);
        card.classList.toggle('d-none', !ok);
        if (ok) visible++;
      });
      count.textContent = visible;
      if (noResults) noResults.classList.toggle('d-none', visible !== 0 || cards.length === 0);
    }
    [search, statusFilter, sourceFilter].forEach(el => el && el.addEventListener(el === search ? 'input' : 'change', applyFilters));
    document.getElementById('clear-filters').addEventListener('click', () => { search.value=''; statusFilter.value=''; sourceFilter.value=''; applyFilters(); });

    document.addEventListener('DOMContentLoaded', () => {
      const body = document.body, toggle = document.getElementById('theme-toggle'), icon = document.getElementById('theme-icon'), text = document.getElementById('theme-text'), logo = document.getElementById('brand-logo');
      function paint(){ const dark=body.classList.contains('dark-mode'); icon.classList.toggle('fa-moon',!dark); icon.classList.toggle('fa-sun',dark); text.textContent=dark?'Modo claro':'Modo oscuro'; logo.src=dark?'../../assets/img/logoNocturno.png':'../../assets/img/logo.png'; }
      if(localStorage.getItem('theme')==='dark') body.classList.add('dark-mode'); paint();
      toggle.addEventListener('click',()=>{body.classList.toggle('dark-mode');localStorage.setItem('theme',body.classList.contains('dark-mode')?'dark':'light');paint();});
      const p = new URLSearchParams(location.search).get('actualizado');
      if(p==='ok') Swal.fire({toast:true,position:'top-end',icon:'success',title:'Comentario actualizado',showConfirmButton:false,timer:1700});
      if(p==='error') Swal.fire({toast:true,position:'top-end',icon:'error',title:'No fue posible actualizarlo',showConfirmButton:false,timer:2200});
    });

    function confirmarEliminacionComentario(id){Swal.fire({title:'¿Eliminar comentario?',text:'Esta acción no se puede deshacer.',icon:'warning',showCancelButton:true,confirmButtonColor:'#ff6b6b',cancelButtonColor:'#1591DC',confirmButtonText:'Sí, eliminar',cancelButtonText:'Cancelar'}).then(r=>{if(r.isConfirmed){document.getElementById('delete-comment-id').value=id;document.getElementById('delete-comment-form').submit();}});}
    function confirmarCierreSesion(){Swal.fire({title:'¿Cerrar sesión?',text:'Tendrás que iniciar sesión nuevamente.',icon:'question',showCancelButton:true,confirmButtonColor:'#ff6b6b',cancelButtonColor:'#1591DC',confirmButtonText:'Sí, salir',cancelButtonText:'Cancelar'}).then(r=>{if(r.isConfirmed)location.href='../../index2.php?salir=true';});}
  </script>
</body>
</html>
