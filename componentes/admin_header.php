<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: componentes/admin_header.php
   PARA QUÉ SIRVE: Cabecera, navegación rápida, cambio de tema y tutorial compartido del panel.
   QUÉ APRENDER AQUÍ: Reutilización de componentes y salida HTML escapada.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

/* Encabezado y navegación administrativa compartidos.
   Requiere una sesión de Administrador ya validada por la página que lo incluye. */
$__sapScript = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
$__sapVistasPos = strpos($__sapScript, '/vistas/');
if ($__sapVistasPos !== false) {
    $__sapBase = substr($__sapScript, 0, $__sapVistasPos);
} else {
    $__sapBase = rtrim(str_replace('\\', '/', dirname($__sapScript)), '/');
}
if ($__sapBase === '/' || $__sapBase === '.') $__sapBase = '';
$__sapBaseEsc = htmlspecialchars($__sapBase, ENT_QUOTES, 'UTF-8');
$__sapUsuario = htmlspecialchars((string)($_SESSION['usuario'] ?? 'Administrador'), ENT_QUOTES, 'UTF-8');

$__sapSection = 'panel';
foreach (['reportes','clientes','contratos','empleados','asistencia','avisos','comentarios','usuarios'] as $__candidate) {
    if (strpos($__sapScript, '/vistas/' . $__candidate . '/') !== false) {
        $__sapSection = $__candidate;
        break;
    }
}
$__sapLinks = [
    'panel' => ['Panel', 'fa-th-large', $__sapBase . '/index2.php'],
    'reportes' => ['Reportes', 'fa-clipboard-list', $__sapBase . '/vistas/reportes/inicioreporte.php'],
    'clientes' => ['Clientes', 'fa-users', $__sapBase . '/vistas/clientes/iniciocliente.php'],
    'contratos' => ['Contratos', 'fa-file-contract', $__sapBase . '/vistas/contratos/iniciocontrato.php'],
    'empleados' => ['Personal', 'fa-user-tie', $__sapBase . '/vistas/empleados/inicioempleado.php'],
    'asistencia' => ['Asistencia', 'fa-user-clock', $__sapBase . '/vistas/asistencia/inicioasistencia.php'],
    'avisos' => ['Avisos', 'fa-bullhorn', $__sapBase . '/vistas/avisos/inicioaviso.php'],
    'comentarios' => ['Comentarios', 'fa-comments', $__sapBase . '/vistas/comentarios/iniciocomentario.php'],
    'usuarios' => ['Usuarios', 'fa-mobile-alt', $__sapBase . '/vistas/usuarios/iniciousuario.php'],
];
?>
<header class="admin-topbar sap-global-topbar">
  <a class="brand-area sap-global-brand" href="<?= $__sapBaseEsc ?>/index2.php" aria-label="Ir al panel de SAP Ocosingo">
    <img id="brand-logo" src="<?= $__sapBaseEsc ?>/assets/img/logo.png" alt="SAP Ocosingo">
    <span class="brand-copy"><strong>SAP Ocosingo</strong><small>Panel administrativo</small></span>
  </a>
  <div class="topbar-actions sap-global-actions">
    <span class="admin-chip"><i class="fas fa-user-circle"></i> <?= $__sapUsuario ?></span>
    <button id="theme-toggle" class="topbar-btn" type="button" aria-label="Cambiar tema"><i class="fas fa-moon" id="theme-icon"></i><span id="theme-text">Modo oscuro</span></button>
    <a class="topbar-btn" href="<?= $__sapBaseEsc ?>/index.html" target="_blank" rel="noopener noreferrer"><i class="fas fa-globe-americas"></i><span>Sitio público</span></a>
    <a class="topbar-btn danger-outline" href="<?= $__sapBaseEsc ?>/index2.php?salir=true"><i class="fas fa-sign-out-alt"></i><span>Salir</span></a>
  </div>
</header>
<nav class="module-quick-nav sap-flat-quick-nav" aria-label="Navegación administrativa rápida">
<?php foreach ($__sapLinks as $__key => $__item): $active = $__sapSection === $__key; ?>
  <a href="<?= htmlspecialchars($__item[2], ENT_QUOTES, 'UTF-8') ?>" class="<?= $active ? 'active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>><i class="fas <?= htmlspecialchars($__item[1], ENT_QUOTES, 'UTF-8') ?>"></i><span><?= htmlspecialchars($__item[0], ENT_QUOTES, 'UTF-8') ?></span></a>
<?php endforeach; ?>
</nav>

<!-- Ayuda rápida: no altera la distribución de la interfaz; permanece fija sobre la página. -->
<button type="button" id="sap-tutorial-open" class="sap-tutorial-launcher" aria-haspopup="dialog" aria-controls="sap-tutorial-dialog" title="Ver tutorial de uso">
  <i class="fas fa-question-circle" aria-hidden="true"></i><span>Tutorial</span>
</button>

<div id="sap-tutorial-dialog" class="sap-tutorial-overlay" role="dialog" aria-modal="true" aria-labelledby="sap-tutorial-title" aria-hidden="true">
  <div class="sap-tutorial-card" role="document">
    <div class="sap-tutorial-head">
      <div>
        <span class="sap-tutorial-kicker">Ayuda rápida</span>
        <h2 id="sap-tutorial-title">Cómo usar SAP Ocosingo</h2>
      </div>
      <button type="button" class="sap-tutorial-close" id="sap-tutorial-close" aria-label="Cerrar tutorial"><i class="fas fa-times"></i></button>
    </div>

    <div class="sap-tutorial-progress" aria-label="Progreso del tutorial">
      <span id="sap-tutorial-counter">1 de 7</span>
      <div class="sap-tutorial-progressbar"><span id="sap-tutorial-progressbar-fill"></span></div>
    </div>

    <div class="sap-tutorial-body">
      <section class="sap-tutorial-step is-active" data-step="0">
        <div class="sap-tutorial-step-icon"><i class="fas fa-th-large"></i></div>
        <div>
          <h3>1. Panel</h3>
          <p>Es el resumen del sistema. Aquí puedes revisar cantidades, actividad reciente y entrar rápidamente a los módulos principales.</p>
          <div class="sap-tutorial-tip"><i class="fas fa-lightbulb"></i><span>Si ves un reporte reciente, usa <strong>Seguimiento</strong> para atenderlo.</span></div>
        </div>
      </section>

      <section class="sap-tutorial-step" data-step="1">
        <div class="sap-tutorial-step-icon"><i class="fas fa-clipboard-list"></i></div>
        <div>
          <h3>2. Reportes</h3>
          <p>Los reportes los crea el cliente desde la app móvil. En la web puedes <strong>consultarlos, filtrarlos, dar seguimiento, cambiar su estado o eliminarlos</strong>.</p>
          <div class="sap-tutorial-tip"><i class="fas fa-route"></i><span>No se crean ni editan reportes desde el panel administrativo.</span></div>
        </div>
      </section>

      <section class="sap-tutorial-step" data-step="2">
        <div class="sap-tutorial-step-icon"><i class="fas fa-users"></i></div>
        <div>
          <h3>3. Clientes y Usuarios</h3>
          <p><strong>Clientes</strong> sirve para consultar y mantener sus datos. <strong>Usuarios</strong> administra las cuentas que usan la aplicación móvil.</p>
          <div class="sap-tutorial-tip"><i class="fas fa-mobile-alt"></i><span>Desde Usuarios puedes crear, activar, suspender o restablecer la contraseña de una cuenta móvil.</span></div>
        </div>
      </section>

      <section class="sap-tutorial-step" data-step="3">
        <div class="sap-tutorial-step-icon"><i class="fas fa-file-contract"></i></div>
        <div>
          <h3>4. Contratos</h3>
          <p>En <strong>Contratos</strong> eliges al cliente y registras cada casa, negocio o local asociado a su servicio de agua.</p>
          <div class="sap-tutorial-tip"><i class="fas fa-link"></i><span>Verifica el nombre del cliente y el número de contrato antes de guardar cambios.</span></div>
        </div>
      </section>

      <section class="sap-tutorial-step" data-step="4">
        <div class="sap-tutorial-step-icon"><i class="fas fa-user-tie"></i></div>
        <div>
          <h3>5. Personal y Asistencia</h3>
          <p>En <strong>Personal</strong> administras empleados y en <strong>Asistencia</strong> registras sus entradas y salidas.</p>
          <div class="sap-tutorial-tip"><i class="fas fa-check-circle"></i><span>Revisa los datos antes de guardarlos; cada módulo conserva su propia información operativa.</span></div>
        </div>
      </section>

      <section class="sap-tutorial-step" data-step="5">
        <div class="sap-tutorial-step-icon"><i class="fas fa-bullhorn"></i></div>
        <div>
          <h3>6. Avisos y Comentarios</h3>
          <p><strong>Avisos</strong> comunica información del servicio. En <strong>Comentarios</strong> puedes revisar los mensajes enviados por los usuarios.</p>
          <div class="sap-tutorial-tip"><i class="fas fa-comments"></i><span>Usa estos módulos para mantener informados a los clientes sin modificar sus reportes.</span></div>
        </div>
      </section>

      <section class="sap-tutorial-step" data-step="6">
        <div class="sap-tutorial-step-icon"><i class="fas fa-shield-alt"></i></div>
        <div>
          <h3>7. Acciones generales</h3>
          <p><strong>Modo claro/oscuro</strong> cambia sólo la apariencia. <strong>Sitio público</strong> abre la vista para usuarios y <strong>Salir</strong> cierra la sesión administrativa.</p>
          <div class="sap-tutorial-tip"><i class="fas fa-redo-alt"></i><span>Cuando necesites recordar el flujo, pulsa nuevamente el botón <strong>Tutorial</strong>.</span></div>
        </div>
      </section>
    </div>

    <div class="sap-tutorial-actions">
      <button type="button" id="sap-tutorial-prev" class="sap-tutorial-btn secondary" disabled><i class="fas fa-arrow-left"></i> Anterior</button>
      <button type="button" id="sap-tutorial-next" class="sap-tutorial-btn primary">Siguiente <i class="fas fa-arrow-right"></i></button>
    </div>
  </div>
</div>

<style>
/* Tutorial administrativo aislado: clases prefijadas para no alterar el CSS existente. */
.sap-tutorial-launcher{position:fixed;right:22px;bottom:22px;z-index:1980;display:inline-flex;align-items:center;gap:8px;border:1px solid rgba(75,184,250,.55);background:#0C1B3F;color:#fff;border-radius:999px;padding:11px 16px;font:inherit;font-weight:700;box-shadow:0 10px 28px rgba(0,0,0,.22);cursor:pointer;transition:transform .18s ease,box-shadow .18s ease,background .18s ease}
.sap-tutorial-launcher:hover{transform:translateY(-2px);background:#1591DC;box-shadow:0 14px 30px rgba(0,0,0,.28)}
.sap-tutorial-launcher i{color:#4BB8FA}.sap-tutorial-launcher:hover i{color:#fff}
.sap-tutorial-overlay{position:fixed;inset:0;z-index:99990;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(5,12,23,.70);backdrop-filter:blur(4px)}
.sap-tutorial-overlay.is-open{display:flex}
.sap-tutorial-card{width:min(620px,100%);max-height:min(720px,92vh);overflow:auto;background:#fff;color:#17263b;border:1px solid #d7e6f2;border-radius:20px;box-shadow:0 24px 70px rgba(0,0,0,.34)}
.dark-mode .sap-tutorial-card{background:#121C2D;color:#eef6ff;border-color:#2D3748}
.sap-tutorial-head{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;padding:24px 26px 16px;border-bottom:1px solid #e3edf5}.dark-mode .sap-tutorial-head{border-color:#2D3748}
.sap-tutorial-kicker{display:block;color:#1591DC;font-size:.76rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em;margin-bottom:3px}
.sap-tutorial-head h2{margin:0;font-size:1.45rem;font-weight:800;color:inherit}
.sap-tutorial-close{border:0;background:transparent;color:#5C7C9C;width:38px;height:38px;border-radius:10px;cursor:pointer;font-size:1.1rem}.sap-tutorial-close:hover{background:#edf6fc;color:#1591DC}.dark-mode .sap-tutorial-close:hover{background:#1E293B}
.sap-tutorial-progress{display:flex;align-items:center;gap:14px;padding:15px 26px 0;color:#5C7C9C;font-size:.86rem;font-weight:700}.dark-mode .sap-tutorial-progress{color:#8BA2B5}
.sap-tutorial-progressbar{height:6px;flex:1;background:#e8f1f7;border-radius:99px;overflow:hidden}.dark-mode .sap-tutorial-progressbar{background:#1E293B}.sap-tutorial-progressbar span{display:block;height:100%;width:16.666%;background:#1591DC;border-radius:99px;transition:width .2s ease}
.sap-tutorial-body{padding:22px 26px 12px}.sap-tutorial-step{display:none;grid-template-columns:54px 1fr;gap:18px;align-items:flex-start}.sap-tutorial-step.is-active{display:grid}.sap-tutorial-step-icon{display:flex;align-items:center;justify-content:center;width:52px;height:52px;border-radius:15px;background:#e9f6fe;color:#1591DC;font-size:1.2rem}.dark-mode .sap-tutorial-step-icon{background:#0C1B3F;color:#4BB8FA}.sap-tutorial-step h3{margin:2px 0 8px;font-size:1.16rem;font-weight:800;color:inherit}.sap-tutorial-step p{margin:0;color:#5C7C9C;line-height:1.65}.dark-mode .sap-tutorial-step p{color:#b8c8d8}.sap-tutorial-tip{display:flex;gap:9px;align-items:flex-start;margin-top:16px;padding:12px 14px;border-radius:12px;background:#f2f8fc;color:#36566f;font-size:.9rem;line-height:1.45}.dark-mode .sap-tutorial-tip{background:#0B1320;color:#b8c8d8}.sap-tutorial-tip i{color:#1591DC;margin-top:2px}
.sap-tutorial-actions{display:flex;justify-content:space-between;gap:12px;padding:18px 26px 24px}.sap-tutorial-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:12px;padding:10px 16px;font:inherit;font-weight:800;cursor:pointer;border:1px solid transparent}.sap-tutorial-btn.primary{background:#1591DC;color:#fff}.sap-tutorial-btn.primary:hover{background:#2C5EAD}.sap-tutorial-btn.secondary{background:transparent;color:#1591DC;border-color:#9ccbea}.dark-mode .sap-tutorial-btn.secondary{color:#4BB8FA;border-color:#2C5EAD}.sap-tutorial-btn:disabled{opacity:.45;cursor:not-allowed}
body.sap-tutorial-lock{overflow:hidden}
@media(max-width:640px){.sap-tutorial-launcher{right:14px;bottom:14px;padding:11px 13px}.sap-tutorial-launcher span{display:none}.sap-tutorial-overlay{padding:10px}.sap-tutorial-card{border-radius:16px}.sap-tutorial-head,.sap-tutorial-body,.sap-tutorial-actions{padding-left:18px;padding-right:18px}.sap-tutorial-progress{padding-left:18px;padding-right:18px}.sap-tutorial-step{grid-template-columns:44px 1fr;gap:13px}.sap-tutorial-step-icon{width:44px;height:44px;border-radius:12px}}
</style>

<script>
(function(){
  const overlayId='sap-tutorial-dialog';
  let paso=0;
  let ultimoFoco=null;
  function elementos(){
    return {
      overlay:document.getElementById(overlayId),
      open:document.getElementById('sap-tutorial-open'),
      close:document.getElementById('sap-tutorial-close'),
      prev:document.getElementById('sap-tutorial-prev'),
      next:document.getElementById('sap-tutorial-next'),
      counter:document.getElementById('sap-tutorial-counter'),
      fill:document.getElementById('sap-tutorial-progressbar-fill'),
      steps:Array.from(document.querySelectorAll('.sap-tutorial-step'))
    };
  }
  function render(){
    const e=elementos(); if(!e.overlay||!e.steps.length) return;
    e.steps.forEach((s,i)=>s.classList.toggle('is-active',i===paso));
    e.counter.textContent=(paso+1)+' de '+e.steps.length;
    e.fill.style.width=(((paso+1)/e.steps.length)*100)+'%';
    e.prev.disabled=paso===0;
    e.next.innerHTML=paso===e.steps.length-1?'Finalizar <i class="fas fa-check"></i>':'Siguiente <i class="fas fa-arrow-right"></i>';
  }
  function abrir(){
    const e=elementos(); if(!e.overlay) return;
    ultimoFoco=document.activeElement; paso=0; render();
    e.overlay.classList.add('is-open'); e.overlay.setAttribute('aria-hidden','false');
    document.body.classList.add('sap-tutorial-lock');
    setTimeout(()=>e.close&&e.close.focus(),0);
  }
  function cerrar(){
    const e=elementos(); if(!e.overlay) return;
    e.overlay.classList.remove('is-open'); e.overlay.setAttribute('aria-hidden','true');
    document.body.classList.remove('sap-tutorial-lock');
    if(ultimoFoco&&typeof ultimoFoco.focus==='function') ultimoFoco.focus();
  }
  document.addEventListener('DOMContentLoaded',function(){
    const e=elementos(); if(!e.overlay) return;
    e.open&&e.open.addEventListener('click',abrir);
    e.close&&e.close.addEventListener('click',cerrar);
    e.prev&&e.prev.addEventListener('click',()=>{if(paso>0){paso--;render();}});
    e.next&&e.next.addEventListener('click',()=>{if(paso<e.steps.length-1){paso++;render();}else cerrar();});
    e.overlay.addEventListener('click',ev=>{if(ev.target===e.overlay)cerrar();});
    document.addEventListener('keydown',ev=>{
      if(!e.overlay.classList.contains('is-open')) return;
      if(ev.key==='Escape') cerrar();
      if(ev.key==='ArrowRight'&&paso<e.steps.length-1){paso++;render();}
      if(ev.key==='ArrowLeft'&&paso>0){paso--;render();}
    });
  });
})();
</script>

<script>
(function(){
  function actualizarLogoGlobal(){
    const logo=document.getElementById('brand-logo');
    if(!logo) return;
    const oscuro=document.body.classList.contains('dark-mode');
    const src=logo.getAttribute('src')||'';
    logo.setAttribute('src',src.replace(/logo(?:Nocturno)?\.png$/i,oscuro?'logoNocturno.png':'logo.png'));
  }
  document.addEventListener('DOMContentLoaded',actualizarLogoGlobal);
  new MutationObserver(actualizarLogoGlobal).observe(document.body,{attributes:true,attributeFilter:['class']});
})();
</script>
