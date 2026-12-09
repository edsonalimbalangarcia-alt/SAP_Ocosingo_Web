<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/comentarios/listar.php
   PARA QUÉ SIRVE: Endpoint móvil para comentarios.
   QUÉ APRENDER AQUÍ: Exige autenticación cuando corresponde y valida los datos recibidos.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('GET');
$usuario = exigir_cliente();

$stmt = bd()->prepare(
    'SELECT id_comentario,mensaje,fecha_creacion,asunto,estado
     FROM comentarios
     WHERE id_cli = :id_cli
     ORDER BY fecha_creacion DESC,id_comentario DESC'
);
$stmt->execute(['id_cli' => $usuario['id_cli']]);
exito(['data' => $stmt->fetchAll()]);
