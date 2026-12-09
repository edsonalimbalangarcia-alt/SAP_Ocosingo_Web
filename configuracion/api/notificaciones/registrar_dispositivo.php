<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/notificaciones/registrar_dispositivo.php
   PARA QUÉ SIRVE: Endpoint móvil para notificaciones.
   QUÉ APRENDER AQUÍ: Exige token Bearer y sólo accede a notificaciones del usuario autenticado.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('POST');
$usuario = exigir_cliente();
$datos = cuerpo();
exigir_campos($datos, ['token_push']);
$token = limpiar_texto((string)$datos['token_push'], 512);
$plataforma = (string)($datos['plataforma'] ?? 'Android');
if (!in_array($plataforma, ['Android','iOS','Web'], true)) $plataforma = 'Android';

$stmt = bd()->prepare(
    "INSERT INTO dispositivos_push (id_usuario,token_push,plataforma,activo,ultimo_acceso)
     VALUES (:usuario,:token,:plataforma,1,NOW())
     ON DUPLICATE KEY UPDATE id_usuario=VALUES(id_usuario),plataforma=VALUES(plataforma),activo=1,ultimo_acceso=NOW()"
);
$stmt->execute(['usuario' => $usuario['id_usuario'], 'token' => $token, 'plataforma' => $plataforma]);
exito([], 'Dispositivo registrado para notificaciones.');
