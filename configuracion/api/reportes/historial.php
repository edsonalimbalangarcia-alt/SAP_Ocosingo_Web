<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/reportes/historial.php
   PARA QUÉ SIRVE: Endpoint móvil para trabajar con reportes del cliente.
   QUÉ APRENDER AQUÍ: Exige token Bearer y verifica que el reporte pertenezca al cliente autenticado.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('GET');
$usuario = exigir_cliente();
$id = isset($_GET['id_rep']) ? (int)$_GET['id_rep'] : 0;
if ($id <= 0) error_api('Falta el folio del reporte.', 422);
reporte_cliente($id, (int)$usuario['id_cli']);

$stmt = bd()->prepare(
    'SELECT id_historial,id_rep,estado_anterior,estado_nuevo,fecha_cambio,origen
     FROM historial_reporte
     WHERE id_rep = :id
     ORDER BY fecha_cambio ASC, id_historial ASC'
);
$stmt->execute(['id' => $id]);
exito(['data' => $stmt->fetchAll()]);
