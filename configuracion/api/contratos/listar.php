<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/contratos/listar.php
   PARA QUÉ SIRVE: Endpoint móvil para consultar o registrar contratos del cliente.
   QUÉ APRENDER AQUÍ: Exige token Bearer y limita los datos al cliente autenticado.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';

exigir_metodo('GET');
$usuario = exigir_cliente();

if (!tabla_bd_existe('tomas_agua')) {
    error_api('El módulo de contratos aún no está instalado.', 503);
}

/* Devuelve únicamente los contratos que pertenecen al cliente autenticado. */
$stmt = bd()->prepare(
    "SELECT id_toma, num_contrato, num_medidor, alias_propiedad,
            direccion_propiedad, tipo_servicio, estado_toma, fecha_alta
     FROM tomas_agua
     WHERE id_cli = :id_cli
     ORDER BY id_toma DESC"
);

$stmt->execute(['id_cli' => $usuario['id_cli']]);
exito(['data' => $stmt->fetchAll()]);
