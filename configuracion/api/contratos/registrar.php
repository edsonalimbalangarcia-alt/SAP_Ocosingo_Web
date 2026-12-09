<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/contratos/registrar.php
   PARA QUÉ SIRVE: Endpoint móvil para consultar o registrar contratos del cliente.
   QUÉ APRENDER AQUÍ: Exige token Bearer y limita los datos al cliente autenticado.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('POST');
$usuario = exigir_cliente();
$datos = cuerpo();
exigir_campos($datos, ['alias_propiedad', 'direccion_propiedad', 'tipo_servicio']);

$alias = limpiar_texto((string)$datos['alias_propiedad'], 80);
$direccion = limpiar_texto((string)$datos['direccion_propiedad'], 180);
$medidor = limpiar_texto((string)($datos['num_medidor'] ?? ''), 40);
$tipo = (string)$datos['tipo_servicio'];
$tipos = ['Doméstico','Comercial','Industrial','Público','Otro'];
if (!in_array($tipo, $tipos, true)) error_api('Tipo de servicio no válido.', 422);

$pdo = bd();
for ($i=0; $i<5; $i++) {
    $contrato = 'SAP-' . date('Y') . '-' . random_int(100000, 999999);
    $stmt = $pdo->prepare('SELECT id_toma FROM tomas_agua WHERE num_contrato=:c LIMIT 1');
    $stmt->execute(['c' => $contrato]);
    if (!$stmt->fetch()) break;
}

if ($medidor !== '') {
    $stmt = $pdo->prepare('SELECT id_toma FROM tomas_agua WHERE num_medidor=:m LIMIT 1');
    $stmt->execute(['m' => $medidor]);
    if ($stmt->fetch()) error_api('Ese número de medidor ya está registrado.', 409);
}

$stmt = $pdo->prepare(
    "INSERT INTO tomas_agua
     (id_cli,num_contrato,num_medidor,alias_propiedad,direccion_propiedad,tipo_servicio,estado_toma)
     VALUES (:id_cli,:contrato,:medidor,:alias,:direccion,:tipo,'Pendiente')"
);
$stmt->execute([
    'id_cli' => $usuario['id_cli'],
    'contrato' => $contrato,
    'medidor' => $medidor === '' ? null : $medidor,
    'alias' => $alias,
    'direccion' => $direccion,
    'tipo' => $tipo,
]);
exito([
    'id_toma' => (int)$pdo->lastInsertId(),
    'num_contrato' => $contrato,
    'estado_toma' => 'Pendiente',
], 'Propiedad registrada. Quedó pendiente de validación administrativa.');
