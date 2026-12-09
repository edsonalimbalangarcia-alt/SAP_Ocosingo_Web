<?php
declare(strict_types=1);
/** Centraliza las variables para la WEB mysqli y la API PDO.
 * En hosting crea configuracion/privada.php (NO se incluye en el ZIP).
 * También permite variables reales del panel de hosting (tienen prioridad).
 */
if (!defined('SAP_CONFIG_CARGADA')) {
    define('SAP_CONFIG_CARGADA', true);
    $privada = __DIR__ . '/privada.php';
    if (is_file($privada)) {
        $valores = require $privada;
        if (!is_array($valores)) throw new RuntimeException('Configuración privada inválida.');
        foreach ($valores as $clave => $valor) {
            if (preg_match('/^[A-Z][A-Z0-9_]*$/', (string)$clave) && is_scalar($valor) && getenv($clave) === false) {
                putenv($clave . '=' . (string)$valor);
            }
        }
    }
}
