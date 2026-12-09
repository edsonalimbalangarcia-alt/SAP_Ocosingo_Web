<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/reportes/listar.php
   PARA QUÉ SIRVE: Endpoint móvil para trabajar con reportes del cliente.
   QUÉ APRENDER AQUÍ: Exige token Bearer y verifica que el reporte pertenezca al cliente autenticado.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('GET');
$usuario = exigir_cliente();

$stmt = bd()->prepare(
    'SELECT r.id_rep,r.id_cli,r.id_toma,r.tipo_rep,r.descripcion,r.dom_rep_1,r.dom_rep_2,r.fecha_rep,r.estado,r.latitud,r.longitud,
            t.num_contrato,t.alias_propiedad,t.num_medidor
     FROM reporte r
     LEFT JOIN tomas_agua t ON t.id_toma=r.id_toma
     WHERE r.id_cli = :id_cli
     ORDER BY r.fecha_rep DESC, r.id_rep DESC'
);
$stmt->execute(['id_cli' => $usuario['id_cli']]);
exito(['data' => $stmt->fetchAll()]);
