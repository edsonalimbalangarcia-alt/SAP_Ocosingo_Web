<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/reportes/cancelar.php
   PARA QUÉ SIRVE: Endpoint móvil para trabajar con reportes del cliente.
   QUÉ APRENDER AQUÍ: Exige token Bearer y verifica que el reporte pertenezca al cliente autenticado.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('PUT');
$usuario = exigir_cliente();
$datos = cuerpo();
exigir_campos($datos, ['id_rep']);
$id = (int)$datos['id_rep'];
$reporte = reporte_cliente($id, (int)$usuario['id_cli']);

if ($reporte['estado'] !== 'Pendiente') {
    error_api('Solo puedes cancelar reportes que todavía están Pendientes.', 409);
}
$stmt = bd()->prepare("UPDATE reporte SET estado = 'Cancelado' WHERE id_rep = :id AND id_cli = :cliente");
$stmt->execute(['id' => $id, 'cliente' => $usuario['id_cli']]);
exito(['data' => reporte_cliente($id, (int)$usuario['id_cli'])], 'Reporte cancelado.');
