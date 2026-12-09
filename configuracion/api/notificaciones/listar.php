<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/notificaciones/listar.php
   PARA QUÉ SIRVE: Endpoint móvil para notificaciones.
   QUÉ APRENDER AQUÍ: Exige token Bearer y sólo accede a notificaciones del usuario autenticado.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';

exigir_metodo('GET');
$usuario = exigir_cliente();

$soloNoLeidas = ($_GET['no_leidas'] ?? '') === '1';

$sql = "SELECT id_notificacion, id_toma, titulo, mensaje, fecha_envio, leido, tipo_alerta, canal
        FROM notificaciones
        WHERE id_usuario = :usuario"
        . ($soloNoLeidas ? ' AND leido = 0' : '') .
       " ORDER BY fecha_envio DESC, id_notificacion DESC
         LIMIT 100";

$stmt = bd()->prepare($sql);
$stmt->execute(['usuario' => $usuario['id_usuario']]);

exito(['data' => $stmt->fetchAll()]);
