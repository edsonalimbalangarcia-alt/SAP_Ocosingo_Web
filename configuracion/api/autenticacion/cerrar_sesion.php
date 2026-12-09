<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/autenticacion/cerrar_sesion.php
   PARA QUÉ SIRVE: Endpoint de autenticación de la app móvil.
   QUÉ APRENDER AQUÍ: Valida método, datos, contraseñas/tokens y rol Cliente.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);
require_once __DIR__ . '/../_base.php';
exigir_metodo('POST');
exigir_cliente();

$token = token_portador();
if ($token) {
    $stmt = bd()->prepare('DELETE FROM api_tokens WHERE token_hash = :hash');
    $stmt->execute(['hash' => hash('sha256', $token)]);
}
exito([], 'Sesión cerrada.');
