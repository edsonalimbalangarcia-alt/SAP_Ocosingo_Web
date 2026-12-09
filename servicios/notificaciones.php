<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: servicios/notificaciones.php
   PARA QUÉ SIRVE: Guarda notificaciones persistentes para la app móvil.
   QUÉ APRENDER AQUÍ: Consultas preparadas PDO y datos limitados por parámetros.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


declare(strict_types=1);

/**
 * Crea una notificación persistente para la aplicación móvil.
 *
 * La función sólo guarda la alerta en MariaDB. El envío push, si se utiliza,
 * puede procesarse por separado sin perder la notificación dentro de la app.
 */
function crear_notificacion(
    PDO $pdo,
    int $idUsuario,
    string $titulo,
    string $mensaje,
    string $tipo = 'Sistema',
    ?int $idToma = null,
    ?string $claveEvento = null
): void {
    $sql = "INSERT IGNORE INTO notificaciones
            (id_usuario, id_toma, titulo, mensaje, tipo_alerta, canal, clave_evento)
            VALUES (:usuario, :toma, :titulo, :mensaje, :tipo, 'Ambos', :clave)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'usuario' => $idUsuario,
        'toma' => $idToma,
        'titulo' => $titulo,
        'mensaje' => $mensaje,
        'tipo' => $tipo,
        'clave' => $claveEvento,
    ]);
}
