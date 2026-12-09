<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: servicios/avisos_publicos.php
   PARA QUÉ SIRVE: Entrega avisos activos a la página pública.
   QUÉ APRENDER AQUÍ: Respuesta JSON y consulta de sólo lectura.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    require_once __DIR__ . '/../clases/conexion.php';
    $conexion = new Conexion();
    $con = $conexion->getConexion();

    $existe = $con->query("SHOW TABLES LIKE 'avisos_servicio'");
    if (!$existe || $existe->num_rows === 0) {
        http_response_code(503);
        echo json_encode(['success'=>false,'message'=>'El módulo de avisos aún no está instalado.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $sql = "SELECT id_aviso,titulo,mensaje,tipo,fecha_inicio,fecha_fin
            FROM avisos_servicio
            WHERE activo = 1
              AND fecha_inicio <= NOW()
              AND (fecha_fin IS NULL OR fecha_fin >= NOW())
            ORDER BY CASE tipo WHEN 'Urgente' THEN 1 WHEN 'Corte' THEN 2 WHEN 'Mantenimiento' THEN 3 ELSE 4 END,
                     fecha_inicio DESC
            LIMIT 6";
    $r = $con->query($sql);
    $data = [];
    if ($r) while ($row = $r->fetch_assoc()) $data[] = $row;
    echo json_encode(['success'=>true,'data'=>$data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['success'=>false,'message'=>'No fue posible consultar los avisos.'], JSON_UNESCAPED_UNICODE);
}
