<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/contratos/detalle.php
   PARA QUÉ SIRVE: Endpoint móvil para consultar o registrar contratos del cliente.
   QUÉ APRENDER AQUÍ: Exige token Bearer y limita los datos al cliente autenticado.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';

exigir_metodo('GET');
$usuario = exigir_cliente();

$idToma = (int)($_GET['id_toma'] ?? 0);
if ($idToma <= 0) {
    error_api('Contrato no válido.', 422);
}

/*
 * La condición id_cli impide que un cliente consulte el contrato de otra persona
 * cambiando manualmente el número de id_toma en la URL.
 */
$stmt = bd()->prepare(
    "SELECT id_toma, id_cli, num_contrato, num_medidor, alias_propiedad,
            direccion_propiedad, tipo_servicio, estado_toma, fecha_alta
     FROM tomas_agua
     WHERE id_toma = :id_toma
       AND id_cli = :id_cli
     LIMIT 1"
);

$stmt->execute([
    'id_toma' => $idToma,
    'id_cli' => $usuario['id_cli'],
]);

$data = $stmt->fetch();
if (!$data) {
    error_api('Contrato no encontrado.', 404);
}

exito(['data' => $data]);
