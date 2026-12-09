<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/reportes/crear.php
   PARA QUÉ SIRVE: Endpoint móvil para trabajar con reportes del cliente.
   QUÉ APRENDER AQUÍ: Exige token Bearer y verifica que el reporte pertenezca al cliente autenticado.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('POST');
$usuario = exigir_cliente();
$datos = cuerpo();
exigir_campos($datos, ['tipo_rep', 'descripcion', 'dom_rep_1']);

$tipos = ['Fuga de agua', 'Falta de suministro', 'Agua turbia', 'Falla en el medidor'];
$tipo = trim((string)$datos['tipo_rep']);
if (!in_array($tipo, $tipos, true)) error_api('Tipo de reporte no válido.', 422);

$descripcion = limpiar_texto((string)$datos['descripcion'], 500);
$ubicacion = limpiar_texto((string)$datos['dom_rep_1'], 180);
$referencia = limpiar_texto((string)($datos['dom_rep_2'] ?? ''), 180);
if (mb_strlen($descripcion) < 8) error_api('La descripción es demasiado corta.', 422);
if (mb_strlen($ubicacion) < 3) error_api('Escribe una dirección o lugar válido.', 422);

$latitud = isset($datos['latitud']) && $datos['latitud'] !== '' && is_numeric($datos['latitud']) ? (float)$datos['latitud'] : null;
$longitud = isset($datos['longitud']) && $datos['longitud'] !== '' && is_numeric($datos['longitud']) ? (float)$datos['longitud'] : null;
$idToma = isset($datos['id_toma']) && $datos['id_toma'] !== '' ? (int)$datos['id_toma'] : null;
if ($idToma !== null && $idToma > 0) {
    $stmt = bd()->prepare('SELECT id_toma FROM tomas_agua WHERE id_toma=:toma AND id_cli=:cliente LIMIT 1');
    $stmt->execute(['toma'=>$idToma,'cliente'=>$usuario['id_cli']]);
    if (!$stmt->fetch()) error_api('El contrato seleccionado no pertenece a tu cuenta.', 403);
} else {
    $idToma = null;
}
if (($latitud === null) !== ($longitud === null)) {
    error_api('La ubicación del mapa está incompleta.', 422);
}
if ($latitud !== null && !ubicacion_valida_ocosingo($latitud, $longitud)) {
    error_api('La ubicación seleccionada está fuera del área de servicio de Ocosingo.', 422);
}

$stmt = bd()->prepare(
    "INSERT INTO reporte
       (id_cli,id_toma,tipo_rep,descripcion,dom_rep_1,dom_rep_2,fecha_rep,estado,latitud,longitud)
     VALUES
       (:cliente,:toma,:tipo,:descripcion,:ubicacion,:referencia,CURDATE(),'Pendiente',:latitud,:longitud)"
);
$stmt->execute([
    'cliente' => $usuario['id_cli'],
    'toma' => $idToma,
    'tipo' => $tipo,
    'descripcion' => $descripcion,
    'ubicacion' => $ubicacion,
    'referencia' => $referencia === '' ? null : $referencia,
    'latitud' => $latitud,
    'longitud' => $longitud,
]);
$id = (int)bd()->lastInsertId();

// El trigger de la base registra los cambios posteriores. Esta entrada deja
// trazabilidad desde el momento exacto en que nace el reporte.
$stmt = bd()->prepare(
    "INSERT INTO historial_reporte (id_rep,estado_anterior,estado_nuevo,origen)
     VALUES (:id,NULL,'Pendiente','Aplicación cliente')"
);
$stmt->execute(['id' => $id]);

exito(['data' => reporte_cliente($id, (int)$usuario['id_cli'])], 'Reporte registrado correctamente.');
