<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: vistas/usuarios/iniciousuario.php
   PARA QUÉ SIRVE: Interfaz administrativa para cuentas móviles de clientes.
   QUÉ APRENDER AQUÍ: Comprueba sesión/rol y protege cambios de cuentas/contraseñas.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
if (empty($_SESSION['validada']) || $_SESSION['validada'] != 1 || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    header('Location: ../../login.html');
    exit();
}
require_once '../../clases/usuarios.php';
$usuarios = new usuariosMoviles();
if (empty($_SESSION['csrf_usuarios'])) $_SESSION['csrf_usuarios'] = bin2hex(random_bytes(32));

$flash = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_usuarios'], $token)) {
        $error = 'La sesión del formulario expiró. Recarga la página.';
    } else {
        $accion = (string)($_POST['accion'] ?? '');
        if ($accion === 'crear') {
            $r = $usuarios->crear((int)($_POST['id_cli'] ?? 0), (string)($_POST['username'] ?? ''), (string)($_POST['correo'] ?? ''), (string)($_POST['password'] ?? ''));
        } elseif ($accion === 'usuario') {
            $r = $usuarios->cambiarUsuario((int)($_POST['id_usuario'] ?? 0), (string)($_POST['username'] ?? ''));
        } elseif ($accion === 'reenviar_verificacion') {
            $r = $usuarios->reenviarVerificacion((int)($_POST['id_usuario'] ?? 0));
        } elseif ($accion === 'password') {
            $r = $usuarios->restablecerPassword((int)($_POST['id_usuario'] ?? 0), (string)($_POST['password'] ?? ''));
        } elseif ($accion === 'estado') {
            $r = $usuarios->alternarEstado((int)($_POST['id_usuario'] ?? 0));
        } elseif ($accion === 'eliminar') {
            $r = $usuarios->eliminar((int)($_POST['id_usuario'] ?? 0));
        } else {
            $r = ['ok'=>false,'mensaje'=>'Acción no reconocida.'];
        }
        if (!empty($r['ok'])) $flash = $r['mensaje']; else $error = $r['mensaje'];
    }
}

$disponible = $usuarios->disponible();
$datos = $disponible ? $usuarios->listar() : [];
$totalClientes = count($datos);
$cuentasActivas = 0; $cuentasSuspendidas = 0; $sinCuenta = 0;
foreach ($datos as $fila) {
    if (empty($fila['id_usuario'])) $sinCuenta++;
    elseif ((int)$fila['estado'] === 1) $cuentasActivas++;
    else $cuentasSuspendidas++;
}
$clientesSinCuenta = array_values(array_filter($datos, fn($x)=>empty($x['id_usuario'])));
$clienteSeleccionado = (int)($_GET['cliente'] ?? 0);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Usuarios móviles | SAP Ocosingo</title>
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
  <link rel="stylesheet" href="../../css/estiloCliente.css?v=20260925-5">
  <link rel="stylesheet" href="../../css/sapDesignSystem.css?v=20260925-6">
  <script src="../../js/sweetalert2.all.min.js"></script>
<style>.icon-btn .sap-action-svg{display:block;width:18px;height:18px;flex-shrink:0;pointer-events:none}</style>
</head>
<body class="sap-unified-admin">
<?php require __DIR__ . '/../../componentes/admin_header.php'; ?>

<main class="admin-shell">
  <section class="module-hero">
    <div>
      <div class="eyebrow"><i class="fas fa-mobile-alt"></i> Aplicación móvil</div>
      <h1>Usuarios y cuentas del teléfono</h1>
      <p>Administra únicamente el acceso de los clientes a la aplicación móvil. Los datos personales continúan administrándose desde el módulo Clientes.</p>
    </div>
    <div class="hero-actions"><a class="action-btn ghost" href="../../index2.php"><i class="fas fa-arrow-left"></i> Panel</a></div>
  </section>

  <?php if (!$disponible): ?>
    <section class="sap-card"><h2>Módulo pendiente de instalar</h2><p>Ejecuta <code>database/006_multicontrato_auth_notificaciones.sql</code> en HeidiSQL y recarga esta página.</p></section>
  <?php else: ?>
  <section class="stats-grid">
    <article class="stat-card"><span class="stat-icon"><i class="fas fa-users"></i></span><div><small>Clientes</small><strong><?= $totalClientes ?></strong><span>Registros del padrón</span></div></article>
    <article class="stat-card"><span class="stat-icon"><i class="fas fa-mobile-alt"></i></span><div><small>Cuentas activas</small><strong><?= $cuentasActivas ?></strong><span>Con acceso al teléfono</span></div></article>
    <article class="stat-card"><span class="stat-icon"><i class="fas fa-user-lock"></i></span><div><small>Suspendidas</small><strong><?= $cuentasSuspendidas ?></strong><span>Acceso temporalmente bloqueado</span></div></article>
    <article class="stat-card"><span class="stat-icon"><i class="fas fa-user-plus"></i></span><div><small>Sin cuenta</small><strong><?= $sinCuenta ?></strong><span>Clientes disponibles para alta</span></div></article>
  </section>

  <section class="toolbar-card operation-form-card">
    <div class="toolbar-heading"><div><h2>Crear cuenta móvil</h2><p>Selecciona un cliente, define su usuario y asigna una contraseña inicial.</p></div></div>
    <form method="post" class="operation-form-grid" id="form-cuenta">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_usuarios']) ?>">
      <input type="hidden" name="accion" value="crear">
      <label><span>Cliente *</span><select class="sap-field" name="id_cli" id="id_cli" required><option value="">Selecciona...</option><?php foreach($clientesSinCuenta as $c): ?><option value="<?= (int)$c['id_cli'] ?>" data-phone="<?= htmlspecialchars($c['tel_cli'],ENT_QUOTES,'UTF-8') ?>" <?= $clienteSeleccionado===(int)$c['id_cli']?'selected':'' ?>><?= htmlspecialchars($c['nom_cli']) ?> · <?= htmlspecialchars($c['tel_cli']) ?></option><?php endforeach; ?></select></label>
      <label><span>Usuario *</span><input class="sap-field" name="username" id="username" maxlength="50" required placeholder="Ej. 9161234567"></label>
      <label><span>Correo electrónico *</span><input class="sap-field" type="email" name="correo" maxlength="160" required autocomplete="email" placeholder="cliente@correo.com"></label>
      <label><span>Contraseña inicial *</span><input class="sap-field" type="password" name="password" minlength="8" required autocomplete="new-password" placeholder="Mínimo 8 caracteres"></label>
      <div class="wide-field form-submit-row"><button class="action-btn primary" type="submit" <?= !$clientesSinCuenta ? 'disabled' : '' ?>><i class="fas fa-user-plus"></i> Crear cuenta</button></div>
    </form>
  </section>

  <section class="data-card">
    <div class="table-responsive">
      <table class="admin-table">
        <thead><tr><th>Cliente</th><th>Teléfono</th><th>Cuenta móvil</th><th>Reportes</th><th>Estado</th><th class="actions-column">Acciones</th></tr></thead>
        <tbody>
        <?php foreach($datos as $row): $tieneCuenta=!empty($row['id_usuario']); ?>
          <tr>
            <td data-label="Cliente"><div class="address-cell"><strong><?= htmlspecialchars($row['nom_cli']) ?></strong><small>Cliente #<?= (int)$row['id_cli'] ?> · <?= htmlspecialchars($row['dom_cli_1']) ?></small></div></td>
            <td data-label="Teléfono"><a class="contact-link" href="tel:<?= htmlspecialchars($row['tel_cli']) ?>"><i class="fas fa-phone-alt"></i> <?= htmlspecialchars($row['tel_cli']) ?></a></td>
            <td data-label="Cuenta"><?php if($tieneCuenta): ?><strong><?= htmlspecialchars($row['username']) ?></strong><small style="display:block"><?= htmlspecialchars((string)($row['correo'] ?? 'Sin correo')) ?></small><small style="display:block">Correo: <?= (int)($row['correo_verificado'] ?? 0)===1?'Verificado':'Pendiente de verificar' ?></small><?php else: ?><span class="soft-badge">Sin cuenta</span><?php endif; ?></td>
            <td data-label="Reportes"><a href="../reportes/inicioreporte.php?cliente=<?= (int)$row['id_cli'] ?>" class="soft-badge"><i class="fas fa-clipboard-list"></i> <?= (int)$row['total_reportes'] ?></a></td>
            <td data-label="Estado"><?php if($tieneCuenta): ?><span class="soft-badge"><i class="fas <?= (int)$row['estado']===1?'fa-check-circle':'fa-ban' ?>"></i> <?= (int)$row['estado']===1?'Activa':'Suspendida' ?></span><?php else: ?>—<?php endif; ?></td>
            <td data-label="Acciones" class="actions-cell">
              <?php if($tieneCuenta): ?>
                <button class="icon-btn edit" type="button" title="Cambiar usuario" onclick='cambiarUsuario(<?= (int)$row['id_usuario'] ?>, <?= json_encode($row['username'],JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>)'><svg class="sap-action-svg" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 3a4 4 0 0 1 0 8"/><path d="M10 3a4 4 0 1 0 0 8"/><path d="M3 21v-2a5 5 0 0 1 5-5h2"/><path d="m15 19 5-5 2 2-5 5-3 1z"/></svg></button>
                <button class="icon-btn details" type="button" title="Restablecer contraseña" onclick="cambiarPassword(<?= (int)$row['id_usuario'] ?>)"><svg class="sap-action-svg" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="15" r="5"/><path d="m12 11 8-8 2 2-2 2 1 1-2 2-2-2-2 2"/></svg></button>
                <?php if((int)($row['correo_verificado'] ?? 0)!==1): ?><button class="icon-btn details" type="button" title="Reenviar enlace de verificación" onclick="reenviarVerificacion(<?= (int)$row['id_usuario'] ?>)"><svg class="sap-action-svg" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 6 10 7L22 6"/></svg></button><?php endif; ?>
                <button class="icon-btn report" type="button" title="Activar o suspender" onclick='cambiarEstado(<?= (int)$row['id_usuario'] ?>, <?= json_encode((int)$row['estado']===1?'suspender':'activar') ?>)'><?= (int)$row['estado']===1 ? '<svg class="sap-action-svg" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="7" r="4"/><path d="M2 21v-2a6 6 0 0 1 10-4.5"/><rect x="14" y="16" width="8" height="6" rx="1"/><path d="M16 16v-2a2 2 0 1 1 4 0v2"/></svg>' : '<svg class="sap-action-svg" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="4"/><path d="M2 21v-2a6 6 0 0 1 10-4.5"/><path d="m15 18 2 2 5-6"/></svg>' ?></button>
                <button class="icon-btn delete" type="button" title="Eliminar cuenta móvil" onclick="eliminarCuenta(<?= (int)$row['id_usuario'] ?>)"><svg class="sap-action-svg" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M5 6l1 15h12l1-15M10 10v7M14 10v7"/></svg></button>
              <?php else: ?><span class="soft-badge">Crear arriba</span><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <?php endif; ?>
</main>

<form id="accion-cuenta" method="post" hidden>
  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_usuarios']) ?>">
  <input type="hidden" name="accion" id="accion">
  <input type="hidden" name="id_usuario" id="accion-id">
  <input type="hidden" name="username" id="accion-username">
  <input type="hidden" name="password" id="accion-password">
</form>
<script>
function aplicarTema(){const b=document.body,i=document.getElementById('theme-icon'),t=document.getElementById('theme-text'),l=document.getElementById('brand-logo'),d=b.classList.contains('dark-mode');if(i)i.className=d?'fas fa-sun':'fas fa-moon';if(t)t.textContent=d?'Modo claro':'Modo oscuro';if(l)l.src=d?'../../assets/img/logoNocturno.png':'../../assets/img/logo.png'}
document.addEventListener('DOMContentLoaded',()=>{if(localStorage.getItem('theme')==='dark')document.body.classList.add('dark-mode');aplicarTema();document.getElementById('theme-toggle')?.addEventListener('click',()=>{document.body.classList.toggle('dark-mode');localStorage.setItem('theme',document.body.classList.contains('dark-mode')?'dark':'light');aplicarTema()});const cliente=document.getElementById('id_cli');cliente?.addEventListener('change',function(){const o=this.options[this.selectedIndex];if(o&&o.dataset.phone)document.getElementById('username').value=o.dataset.phone;});if(cliente&&cliente.value){const o=cliente.options[cliente.selectedIndex];if(o&&o.dataset.phone)document.getElementById('username').value=o.dataset.phone;}<?php if($flash): ?>Swal.fire({toast:true,position:'top-end',icon:'success',title:<?= json_encode($flash,JSON_UNESCAPED_UNICODE) ?>,showConfirmButton:false,timer:2200});<?php endif; ?><?php if($error): ?>Swal.fire({icon:'error',title:'No se pudo completar',text:<?= json_encode($error,JSON_UNESCAPED_UNICODE) ?>,confirmButtonColor:'#1591DC'});<?php endif; ?>});
function enviarAccion(accion,id,usuario='',password=''){document.getElementById('accion').value=accion;document.getElementById('accion-id').value=id;document.getElementById('accion-username').value=usuario;document.getElementById('accion-password').value=password;document.getElementById('accion-cuenta').submit();}
async function cambiarUsuario(id,actual){const r=await Swal.fire({title:'Cambiar usuario',input:'text',inputValue:actual,inputLabel:'Usuario para iniciar sesión en el teléfono',showCancelButton:true,confirmButtonText:'Guardar',cancelButtonText:'Cancelar',confirmButtonColor:'#1591DC',inputValidator:v=>!v.trim()?'Escribe un usuario.':undefined});if(r.isConfirmed)enviarAccion('usuario',id,r.value.trim());}
async function cambiarPassword(id){const r=await Swal.fire({title:'Restablecer contraseña',input:'password',inputLabel:'Nueva contraseña (mínimo 8 caracteres)',showCancelButton:true,confirmButtonText:'Guardar',cancelButtonText:'Cancelar',confirmButtonColor:'#1591DC',inputValidator:v=>v.length<8?'Debe tener al menos 8 caracteres.':undefined});if(r.isConfirmed)enviarAccion('password',id,'',r.value);}
function reenviarVerificacion(id){Swal.fire({title:'¿Reenviar enlace?',text:'Se enviará un enlace de verificación válido durante 10 minutos al correo registrado.',icon:'question',showCancelButton:true,confirmButtonText:'Reenviar',cancelButtonText:'Cancelar',confirmButtonColor:'#1591DC'}).then(r=>{if(r.isConfirmed)enviarAccion('reenviar_verificacion',id)});}
function cambiarEstado(id,accion){Swal.fire({title:'¿'+(accion==='activar'?'Activar':'Suspender')+' esta cuenta?',text:'La sesión actual del teléfono se cerrará.',icon:'question',showCancelButton:true,confirmButtonText:'Sí, '+accion,cancelButtonText:'Cancelar',confirmButtonColor:'#1591DC'}).then(r=>{if(r.isConfirmed)enviarAccion('estado',id)});}
function eliminarCuenta(id){Swal.fire({title:'¿Eliminar la cuenta móvil?',text:'El cliente y sus reportes no se eliminarán.',icon:'warning',showCancelButton:true,confirmButtonText:'Sí, eliminar cuenta',cancelButtonText:'Cancelar',confirmButtonColor:'#ff6b6b'}).then(r=>{if(r.isConfirmed)enviarAccion('eliminar',id)});}
</script>
</body></html>
