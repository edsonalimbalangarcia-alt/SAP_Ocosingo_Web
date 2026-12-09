<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/comentarios/crear.php
   PARA QUÉ SIRVE: Endpoint móvil para comentarios.
   QUÉ APRENDER AQUÍ: Exige autenticación cuando corresponde y valida los datos recibidos.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('POST');
$usuario = exigir_cliente();
$datos = cuerpo();
exigir_campos($datos, ['asunto', 'mensaje']);

$asuntos = ['Sugerencia', 'Duda', 'Atención al cliente', 'Problema con la app', 'Otro'];
$asunto = trim((string)$datos['asunto']);
if (!in_array($asunto, $asuntos, true)) error_api('Asunto no válido.', 422);
$mensaje = limpiar_texto((string)$datos['mensaje'], 500);
if (mb_strlen($mensaje) < 5) error_api('El mensaje es demasiado corto.', 422);

$stmt = bd()->prepare('SELECT nom_cli FROM clientes WHERE id_cli = :id LIMIT 1');
$stmt->execute(['id' => $usuario['id_cli']]);
$nombre = (string)($stmt->fetchColumn() ?: $usuario['username']);

$stmt = bd()->prepare(
    "INSERT INTO comentarios (id_cli,asunto,mensaje,estado,nombre_usuario)
     VALUES (:cliente,:asunto,:mensaje,'Enviado',:nombre)"
);
$stmt->execute([
    'cliente' => $usuario['id_cli'],
    'asunto' => $asunto,
    'mensaje' => $mensaje,
    'nombre' => $nombre,
]);
$id = (int)bd()->lastInsertId();

$stmt = bd()->prepare(
    'SELECT id_comentario,mensaje,fecha_creacion,asunto,estado
     FROM comentarios WHERE id_comentario = :id LIMIT 1'
);
$stmt->execute(['id' => $id]);
exito(['data' => $stmt->fetch()], 'Mensaje enviado al administrador.');
