<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/avisos/listar.php
   PARA QUÉ SIRVE: Endpoint de sólo lectura para avisos del servicio.
   QUÉ APRENDER AQUÍ: Devuelve JSON controlado y no modifica datos.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('GET');
exigir_cliente();

$stmt = bd()->query(
    "SELECT id_aviso,titulo,mensaje,tipo,fecha_inicio,fecha_fin
     FROM avisos_servicio
     WHERE activo = 1
       AND fecha_inicio <= NOW()
       AND (fecha_fin IS NULL OR fecha_fin >= NOW())
     ORDER BY CASE tipo WHEN 'Urgente' THEN 1 WHEN 'Corte' THEN 2 WHEN 'Mantenimiento' THEN 3 ELSE 4 END,
              fecha_inicio DESC"
);
exito(['data' => $stmt->fetchAll()]);
