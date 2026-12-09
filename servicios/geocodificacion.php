<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: servicios/geocodificacion.php
   PARA QUÉ SIRVE: Convierte direcciones en ubicaciones y valida la zona de Ocosingo.
   QUÉ APRENDER AQUÍ: Validación de entrada, límites geográficos y respuestas controladas.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */

session_start();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

if (empty($_SESSION['validada']) || empty($_SESSION['usuario']) || strcasecmp((string)($_SESSION['rol'] ?? ''), 'Administrador') !== 0) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'mensaje' => 'Sesión no válida.'], JSON_UNESCAPED_UNICODE);
    exit();
}

require_once __DIR__ . '/../clases/conexion.php';

$accion = $_GET['accion'] ?? '';
$cacheDir = __DIR__ . '/../cache/geocoding';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0755, true);
}

function responder($datos, $codigo = 200)
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

function leerCache($clave, $cacheDir)
{
    $archivo = $cacheDir . '/' . hash('sha256', $clave) . '.json';
    if (is_file($archivo) && (time() - filemtime($archivo)) < 2592000) {
        $contenido = file_get_contents($archivo);
        if ($contenido !== false) {
            $json = json_decode($contenido, true);
            if (is_array($json)) return $json;
        }
    }
    return null;
}

function guardarCache($clave, $cacheDir, $datos)
{
    $archivo = $cacheDir . '/' . hash('sha256', $clave) . '.json';
    @file_put_contents($archivo, json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function esperarTurnoNominatim($cacheDir)
{
    $archivo = $cacheDir . '/.rate_limit';
    $fp = @fopen($archivo, 'c+');
    if (!$fp) return;

    if (flock($fp, LOCK_EX)) {
        rewind($fp);
        $ultimo = (float) trim((string) stream_get_contents($fp));
        $ahora = microtime(true);
        $espera = 1.05 - ($ahora - $ultimo);
        if ($espera > 0) {
            usleep((int) ($espera * 1000000));
        }
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, (string) microtime(true));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
}

function solicitarNominatim($url, $cacheDir)
{
    esperarTurnoNominatim($cacheDir);
    $userAgent = 'SAP-Ocosingo/1.0 (academic web application)';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_USERAGENT => $userAgent,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Accept-Language: es-MX,es;q=0.9']
        ]);
        $respuesta = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($respuesta === false || $codigo < 200 || $codigo >= 300) {
            error_log('Nominatim error HTTP ' . $codigo . ': ' . $error);
            return null;
        }
        return json_decode($respuesta, true);
    }

    $contexto = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 12,
            'header' => "User-Agent: {$userAgent}\r\nAccept: application/json\r\nAccept-Language: es-MX,es;q=0.9\r\n"
        ]
    ]);
    $respuesta = @file_get_contents($url, false, $contexto);
    return $respuesta === false ? null : json_decode($respuesta, true);
}

if ($accion === 'buscar') {
    $q = trim((string) ($_GET['q'] ?? ''));
    $largo = function_exists('mb_strlen') ? mb_strlen($q, 'UTF-8') : strlen($q);
    if ($largo < 3 || $largo > 160) {
        responder(['ok' => false, 'mensaje' => 'Escribe al menos 3 caracteres para buscar.'], 400);
    }

    $normalizada = function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q);
    $cacheKey = 'buscar|' . $normalizada;
    $cached = leerCache($cacheKey, $cacheDir);
    if ($cached !== null) responder(['ok' => true, 'resultados' => $cached, 'cache' => true]);

    $consulta = $q . ', Ocosingo, Chiapas, México';
    $params = [
        'format' => 'jsonv2',
        'q' => $consulta,
        'countrycodes' => 'mx',
        'limit' => 5,
        'addressdetails' => 1,
        'accept-language' => 'es',
        'viewbox' => OCOSINGO_BOUNDS_WEST . ',' . OCOSINGO_BOUNDS_NORTH . ',' . OCOSINGO_BOUNDS_EAST . ',' . OCOSINGO_BOUNDS_SOUTH,
        'bounded' => 1
    ];
    $url = NOMINATIM_BASE_URL . '/search?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    $datos = solicitarNominatim($url, $cacheDir);
    if (!is_array($datos)) {
        responder(['ok' => false, 'mensaje' => 'El servicio de búsqueda no respondió. Intenta de nuevo.'], 503);
    }

    $resultados = [];
    foreach ($datos as $item) {
        if (!isset($item['lat'], $item['lon']) || !ubicacionDentroDeOcosingo($item['lat'], $item['lon'])) continue;
        $resultados[] = [
            'lat' => (float) $item['lat'],
            'lng' => (float) $item['lon'],
            'direccion' => (string) ($item['display_name'] ?? $q),
            'tipo' => (string) ($item['type'] ?? '')
        ];
    }

    guardarCache($cacheKey, $cacheDir, $resultados);
    responder(['ok' => true, 'resultados' => $resultados, 'cache' => false]);
}

if ($accion === 'reversa') {
    $lat = $_GET['lat'] ?? null;
    $lng = $_GET['lng'] ?? null;
    if (!is_numeric($lat) || !is_numeric($lng) || !ubicacionDentroDeOcosingo($lat, $lng)) {
        responder(['ok' => false, 'mensaje' => 'El punto está fuera de la zona permitida.'], 400);
    }

    $lat = round((float) $lat, 6);
    $lng = round((float) $lng, 6);
    $cacheKey = 'reversa|' . $lat . '|' . $lng;
    $cached = leerCache($cacheKey, $cacheDir);
    if ($cached !== null) responder(['ok' => true, 'resultado' => $cached, 'cache' => true]);

    $params = [
        'format' => 'jsonv2',
        'lat' => $lat,
        'lon' => $lng,
        'zoom' => 18,
        'addressdetails' => 1,
        'accept-language' => 'es'
    ];
    $url = NOMINATIM_BASE_URL . '/reverse?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    $datos = solicitarNominatim($url, $cacheDir);
    if (!is_array($datos)) {
        responder(['ok' => false, 'mensaje' => 'No fue posible obtener la dirección del punto.'], 503);
    }

    $resultado = [
        'lat' => $lat,
        'lng' => $lng,
        'direccion' => (string) ($datos['display_name'] ?? '')
    ];
    guardarCache($cacheKey, $cacheDir, $resultado);
    responder(['ok' => true, 'resultado' => $resultado, 'cache' => false]);
}

responder(['ok' => false, 'mensaje' => 'Acción no válida.'], 400);
