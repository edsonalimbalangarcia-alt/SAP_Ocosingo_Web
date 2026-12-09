<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/clientes/resumen_servicios.php
   PARA QUÉ SIRVE: Endpoint móvil con información del perfil o resumen del cliente.
   QUÉ APRENDER AQUÍ: Exige token Bearer y usa el id_cli de la sesión, no uno enviado libremente.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';

exigir_metodo('GET');
$usuario = exigir_cliente();

/*
 * Resumen simple para la app:
 * - número de contratos;
 * - contratos activos;
 * - reportes del cliente;
 * - reportes pendientes.
 */
$stmt = bd()->prepare(
    "SELECT
        (SELECT COUNT(*) FROM tomas_agua t WHERE t.id_cli = :cli1) AS contratos,
        (SELECT COUNT(*) FROM tomas_agua t WHERE t.id_cli = :cli2 AND t.estado_toma = 'Activa') AS contratos_activos,
        (SELECT COUNT(*) FROM reporte r WHERE r.id_cli = :cli3) AS reportes_total,
        (SELECT COUNT(*) FROM reporte r WHERE r.id_cli = :cli4 AND r.estado = 'Pendiente') AS reportes_pendientes"
);

$stmt->execute([
    'cli1' => $usuario['id_cli'],
    'cli2' => $usuario['id_cli'],
    'cli3' => $usuario['id_cli'],
    'cli4' => $usuario['id_cli'],
]);

exito(['data' => $stmt->fetch()]);
