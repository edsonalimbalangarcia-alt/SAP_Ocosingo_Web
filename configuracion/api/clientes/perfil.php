<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/clientes/perfil.php
   PARA QUÉ SIRVE: Endpoint móvil con información del perfil o resumen del cliente.
   QUÉ APRENDER AQUÍ: Exige token Bearer y usa el id_cli de la sesión, no uno enviado libremente.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
$usuario = exigir_cliente();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    $stmt = bd()->prepare(
        'SELECT id_cli,nom_cli,dom_cli_1,dom_cli_2,tel_cli,fecha_nac,sexo
         FROM clientes WHERE id_cli = :id LIMIT 1'
    );
    $stmt->execute(['id' => $usuario['id_cli']]);
    $cliente = $stmt->fetch();
    if (!$cliente) error_api('Cliente no encontrado.', 404);
    exito(['data' => $cliente]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'PUT') {
    $datos = cuerpo();
    exigir_campos($datos, ['dom_cli_1', 'tel_cli']);
    $dom1 = limpiar_texto((string)$datos['dom_cli_1'], 80);
    $dom2 = limpiar_texto((string)($datos['dom_cli_2'] ?? ''), 80);
    $telefono = limpiar_texto((string)$datos['tel_cli'], 20);
    if (strlen(normalizar_telefono($telefono)) < 10) error_api('El teléfono no es válido.', 422);

    $stmt = bd()->prepare(
        'UPDATE clientes SET dom_cli_1 = :dom1, dom_cli_2 = :dom2, tel_cli = :tel
         WHERE id_cli = :id'
    );
    $stmt->execute([
        'dom1' => $dom1,
        'dom2' => $dom2 === '' ? null : $dom2,
        'tel' => $telefono,
        'id' => $usuario['id_cli'],
    ]);

    $stmt = bd()->prepare(
        'SELECT id_cli,nom_cli,dom_cli_1,dom_cli_2,tel_cli,fecha_nac,sexo
         FROM clientes WHERE id_cli = :id LIMIT 1'
    );
    $stmt->execute(['id' => $usuario['id_cli']]);
    exito(['data' => $stmt->fetch()], 'Perfil actualizado.');
}

error_api('Método HTTP no permitido.', 405);
