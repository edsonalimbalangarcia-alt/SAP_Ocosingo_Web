<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: api/_base.php
   PARA QUÉ SIRVE: Funciones comunes para todos los endpoints de la aplicación móvil.
   QUÉ APRENDER AQUÍ: CORS controlado, JSON, PDO, tokens Bearer, validaciones y autorización por cliente.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);

// Respuestas JSON consistentes, incluso cuando una consulta o configuración falle.
// Las trazas técnicas se registran solo en logs privados del servidor.
ini_set('display_errors', '0');
ini_set('html_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
ob_start();

function sap_api_fallo_interno(Throwable $error): void
{
    error_log('[SAP API] ' . get_class($error) . ': ' . $error->getMessage());
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo json_encode([
        'success' => false,
        'message' => 'Error interno de la API. Revisa los registros PHP de alwaysdata.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

set_exception_handler(static function (Throwable $error): void {
    sap_api_fallo_interno($error);
});

register_shutdown_function(static function (): void {
    $ultimo = error_get_last();
    if ($ultimo === null || !in_array($ultimo['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        return;
    }
    sap_api_fallo_interno(new RuntimeException('Fatal en PHP: ' . $ultimo['message']));
});

require_once __DIR__ . '/configuracion/base_datos.php';

header('Content-Type: application/json; charset=utf-8');
// No se permite cualquier origen web. Flutter nativo no depende de CORS.
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
$permitidos = array_filter(array_map('trim', explode(',', getenv('CORS_ORIGINS') ?: '')));
if ($origen !== '' && in_array($origen, $permitidos, true)) {
    header('Access-Control-Allow-Origin: ' . $origen);
    header('Vary: Origin');
}
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function responder(array $contenido, int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode($contenido, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function exito(array $datos = [], string $mensaje = 'OK'): never
{
    responder(array_merge(['success' => true, 'message' => $mensaje], $datos));
}

function error_api(string $mensaje, int $codigo = 400): never
{
    responder(['success' => false, 'message' => $mensaje], $codigo);
}

function cuerpo(): array
{
    $raw = file_get_contents('php://input') ?: '';
    if ($raw === '') {
        return $_POST ?: [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        error_api('El cuerpo de la solicitud debe ser JSON válido.', 400);
    }
    return $data;
}

function exigir_metodo(string ...$metodos): void
{
    $actual = strtoupper($_SERVER['REQUEST_METHOD'] ?? '');
    if (!in_array($actual, $metodos, true)) {
        header('Allow: ' . implode(', ', $metodos));
        error_api('Método HTTP no permitido.', 405);
    }
}

function exigir_campos(array $datos, array $campos): void
{
    foreach ($campos as $campo) {
        if (!array_key_exists($campo, $datos) || trim((string)$datos[$campo]) === '') {
            error_api("El campo {$campo} es obligatorio.", 422);
        }
    }
}


function columna_bd_existe(string $tabla, string $columna): bool
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $tabla) || !preg_match('/^[A-Za-z0-9_]+$/', $columna)) {
        return false;
    }
    $stmt = bd()->prepare("SHOW COLUMNS FROM `{$tabla}` LIKE :columna");
    $stmt->execute(['columna' => $columna]);
    return (bool)$stmt->fetch();
}

function tabla_bd_existe(string $tabla): bool
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $tabla)) {
        return false;
    }
    $stmt = bd()->prepare('SHOW TABLES LIKE :tabla');
    $stmt->execute(['tabla' => $tabla]);
    return (bool)$stmt->fetchColumn();
}

function token_portador(): ?string
{
    $cabecera = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($cabecera === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        $cabecera = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }
    if (preg_match('/Bearer\s+(\S+)/i', $cabecera, $coincidencia) === 1) {
        return $coincidencia[1];
    }
    return null;
}

function exigir_cliente(): array
{
    $token = token_portador();
    if (!$token) {
        error_api('Token de acceso requerido.', 401);
    }

    $hash = hash('sha256', $token);
    $camposCorreo = columna_bd_existe('usuarios', 'correo')
        ? ', u.correo, u.correo_verificado'
        : ", NULL AS correo, 1 AS correo_verificado";
    $sql = "SELECT u.id_usuario, u.username, u.rol, u.estado, u.id_cli{$camposCorreo}
            FROM api_tokens t
            INNER JOIN usuarios u ON u.id_usuario = t.id_usuario
            WHERE t.token_hash = :hash
              AND t.expires_at > NOW()
              AND u.estado = 1
              AND u.rol = 'Cliente'
            LIMIT 1";
    $stmt = bd()->prepare($sql);
    $stmt->execute(['hash' => $hash]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        error_api('La sesión no es válida o ha expirado.', 401);
    }
    if ($usuario['id_cli'] === null) {
        error_api('La cuenta no está vinculada a un cliente.', 409);
    }
    // Compatibilidad: las cuentas antiguas sin correo siguen operativas durante la migración.
    // Toda cuenta nueva sí exige correo y, si existe, debe estar verificado.
    if (!empty($usuario['correo']) && (int)$usuario['correo_verificado'] !== 1) {
        error_api('Debes verificar tu correo electrónico antes de continuar.', 403);
    }
    return $usuario;
}

function crear_token(int $idUsuario): string
{
    bd()->prepare('DELETE FROM api_tokens WHERE expires_at <= NOW()')->execute();
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $stmt = bd()->prepare(
        'INSERT INTO api_tokens (id_usuario, token_hash, expires_at)
         VALUES (:id, :hash, DATE_ADD(NOW(), INTERVAL 24 HOUR))'
    );
    $stmt->execute(['id' => $idUsuario, 'hash' => $hash]);
    return $token;
}

function limpiar_texto(?string $valor, int $maximo): string
{
    $texto = trim((string)$valor);
    if (mb_strlen($texto) > $maximo) {
        error_api("El texto supera el máximo de {$maximo} caracteres.", 422);
    }
    return $texto;
}

function normalizar_telefono(string $telefono): string
{
    return preg_replace('/\D+/', '', $telefono) ?: '';
}

function ubicacion_valida_ocosingo(float $latitud, float $longitud, float $radioKm = 15.0): bool
{
    $latCentro = 16.90634377;
    $lngCentro = -92.09349108;
    if ($latitud < -90 || $latitud > 90 || $longitud < -180 || $longitud > 180) {
        return false;
    }
    $lat1 = deg2rad($latCentro);
    $lon1 = deg2rad($lngCentro);
    $lat2 = deg2rad($latitud);
    $lon2 = deg2rad($longitud);
    $dLat = $lat2 - $lat1;
    $dLon = $lon2 - $lon1;
    $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLon / 2) ** 2;
    $a = min(1, max(0, $a));
    $distancia = 6371.0088 * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    return $distancia <= $radioKm;
}

function reporte_cliente(int $idReporte, int $idCliente): array
{
    $stmt = bd()->prepare(
        'SELECT r.id_rep,r.id_cli,r.id_toma,r.tipo_rep,r.descripcion,r.dom_rep_1,r.dom_rep_2,r.fecha_rep,r.estado,r.latitud,r.longitud,
                t.num_contrato,t.alias_propiedad,t.num_medidor
         FROM reporte r
         LEFT JOIN tomas_agua t ON t.id_toma=r.id_toma
         WHERE r.id_rep = :id AND r.id_cli = :cliente
         LIMIT 1'
    );
    $stmt->execute(['id' => $idReporte, 'cliente' => $idCliente]);
    $reporte = $stmt->fetch();
    if (!$reporte) {
        error_api('Reporte no encontrado.', 404);
    }
    return $reporte;
}
