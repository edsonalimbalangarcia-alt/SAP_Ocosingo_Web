<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/api/configuracion/base_datos.php';
/** Cuenta intentos para frenar ataques a códigos de seis dígitos.
 * No registra IP ni correo en claro. Tabla auth_intentos incluida en SQL.
 */
function sap_limitar(string $accion, string $identificador, int $maximo=5, int $periodo=900): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
    $datos = [$ip, strtolower(trim($identificador))];
    $desde = date('Y-m-d H:i:s', time() - $periodo);
    $db = bd();
    $check = $db->prepare('SELECT COUNT(*) FROM auth_intentos WHERE clave=:clave AND momento >= :desde');
    $insert = $db->prepare('INSERT INTO auth_intentos (clave,momento) VALUES (:clave,NOW())');
    foreach ($datos as $i => $dato) {
        $clave = hash('sha256', $accion . '|' . $i . '|' . $dato);
        $check->execute(['clave' => $clave, 'desde' => $desde]);
        if ((int)$check->fetchColumn() >= $maximo) return false;
    }
    foreach ($datos as $i => $dato) {
        $clave = hash('sha256', $accion . '|' . $i . '|' . $dato);
        $insert->execute(['clave' => $clave]);
    }
    if (random_int(1, 100) === 1) $db->exec('DELETE FROM auth_intentos WHERE momento < DATE_SUB(NOW(), INTERVAL 2 DAY)');
    return true;
}
