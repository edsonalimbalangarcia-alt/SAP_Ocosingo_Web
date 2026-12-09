<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/estado.php
   PARA QUÉ SIRVE: Comprueba que la API y las tablas principales estén disponibles.
   QUÉ APRENDER AQUÍ: Diagnóstico sin ejecutar operaciones de escritura.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/_base.php';
exigir_metodo('GET');

try {
    $db = bd();
    $db->query('SELECT 1')->fetchColumn();

    $tablasCore = ['clientes','comentarios','empleado','reporte','usuarios','api_tokens','historial_reporte'];
    $tablasOperacion = ['asistencia_empleados','avisos_servicio'];

    $comprobar = static function (array $tablas) use ($db): array {
        $faltantes = [];
        foreach ($tablas as $tabla) {
            $stmt = $db->prepare(
                'SELECT COUNT(*) FROM information_schema.tables '
                . 'WHERE table_schema = DATABASE() AND table_name = :tabla'
            );
            $stmt->execute(['tabla' => $tabla]);
            if ((int)$stmt->fetchColumn() === 0) $faltantes[] = $tabla;
        }
        return $faltantes;
    };

    $faltantesCore = $comprobar($tablasCore);
    if ($faltantesCore) {
        error_api('La API está activa, pero faltan tablas principales: ' . implode(', ', $faltantesCore) . '.', 503);
    }

    $faltantesOperacion = $comprobar($tablasOperacion);
    exito([
        'api' => 'SAP Ocosingo - API móvil',
        'version' => '2.3',
        'database' => 'conectada',
        'hora_servidor' => date('c'),
        'modulos_operativos' => $faltantesOperacion ? 'pendientes' : 'listos',
        'tablas_operativas_faltantes' => $faltantesOperacion,
    ], $faltantesOperacion
        ? 'Servidor conectado a MariaDB. La API principal está lista; faltan módulos operativos opcionales.'
        : 'Servidor SAP Ocosingo disponible y conectado a MariaDB.');
} catch (Throwable $e) {
    error_api('La API responde, pero no pudo conectarse con la base de datos.', 503);
}
