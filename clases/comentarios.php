<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: clases/comentarios.php
   PARA QUÉ SIRVE: Consulta y administración de comentarios.
   QUÉ APRENDER AQUÍ: Validación de estados y consultas seguras.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


require_once __DIR__ . '/conexion.php';

class comentarios
{
    private $id_comentario;
    private $id_cli;
    private $asunto;
    private $nombre_usuario;
    private $mensaje;
    private $estado;
    private $fecha_creacion;
    private $con;
    private $columnasExtendidas = false;

    public function __construct()
    {
        $conexion = new Conexion();
        $this->con = $conexion->getConexion();
        $this->columnasExtendidas = $this->existeColumna('id_cli') && $this->existeColumna('asunto') && $this->existeColumna('estado');
    }

    private function existeColumna($columna)
    {
        $columna = $this->con->real_escape_string($columna);
        $r = $this->con->query("SHOW COLUMNS FROM comentarios LIKE '{$columna}'");
        return $r && $r->num_rows > 0;
    }

    public function set($atributo, $contenido)
    {
        if (property_exists($this, $atributo)) {
            $this->$atributo = $contenido;
        }
    }

    public function get($atributo)
    {
        return property_exists($this, $atributo) ? $this->$atributo : null;
    }

    public function tieneColumnasExtendidas()
    {
        return $this->columnasExtendidas;
    }

    public function listar()
    {
        if ($this->columnasExtendidas) {
            return $this->con->query(
                "SELECT co.id_comentario, co.id_cli, co.asunto, co.mensaje, co.estado,
                        co.fecha_creacion, co.nombre_usuario AS nombre,
                        c.nom_cli AS cliente
                 FROM comentarios co
                 LEFT JOIN clientes c ON c.id_cli = co.id_cli
                 ORDER BY co.fecha_creacion DESC, co.id_comentario DESC"
            );
        }

        return $this->con->query(
            "SELECT id_comentario, NULL AS id_cli, NULL AS asunto, mensaje,
                    'Enviado' AS estado, fecha_creacion, nombre_usuario AS nombre,
                    NULL AS cliente
             FROM comentarios
             ORDER BY fecha_creacion DESC, id_comentario DESC"
        );
    }

    public function crear()
    {
        $nombre = trim((string) $this->nombre_usuario);
        $mensaje = trim((string) $this->mensaje);
        $asunto = trim((string) $this->asunto);
        if ($asunto === '') $asunto = 'Sugerencia';

        if ($nombre === '' || mb_strlen($nombre) > 80) {
            return false;
        }

        if (!preg_match('/^[\p{L}\p{N} ._\'-]+$/u', $nombre)) {
            return false;
        }

        if ($mensaje === '' || mb_strlen($mensaje) > 500 || !preg_match('/\p{L}/u', $mensaje)) {
            return false;
        }

        if ($this->columnasExtendidas) {
            $stmt = $this->con->prepare(
                "INSERT INTO comentarios (id_cli, asunto, nombre_usuario, mensaje, estado)
                 VALUES (NULL, ?, ?, ?, 'Enviado')"
            );
            $stmt->bind_param('sss', $asunto, $nombre, $mensaje);
            return $stmt->execute();
        }

        $stmt = $this->con->prepare('INSERT INTO comentarios (nombre_usuario, mensaje) VALUES (?, ?)');
        $stmt->bind_param('ss', $nombre, $mensaje);
        return $stmt->execute();
    }

    public function consultar()
    {
        $id = (int) $this->id_comentario;
        if ($this->columnasExtendidas) {
            $stmt = $this->con->prepare(
                'SELECT id_comentario,id_cli,asunto,nombre_usuario AS nombre,mensaje,estado,fecha_creacion
                 FROM comentarios WHERE id_comentario = ? LIMIT 1'
            );
        } else {
            $stmt = $this->con->prepare(
                "SELECT id_comentario,NULL AS id_cli,NULL AS asunto,nombre_usuario AS nombre,mensaje,'Enviado' AS estado,fecha_creacion
                 FROM comentarios WHERE id_comentario = ? LIMIT 1"
            );
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function editar()
    {
        $id = (int) $this->id_comentario;
        $mensaje = trim((string) $this->mensaje);

        if ($mensaje === '' || mb_strlen($mensaje) > 500) {
            return false;
        }

        $stmt = $this->con->prepare('UPDATE comentarios SET mensaje = ? WHERE id_comentario = ?');
        $stmt->bind_param('si', $mensaje, $id);
        return $stmt->execute();
    }

    public function cambiarEstado($nuevoEstado)
    {
        if (!$this->columnasExtendidas) return false;
        $permitidos = ['Enviado', 'Revisado'];
        $estado = trim((string)$nuevoEstado);
        if (!in_array($estado, $permitidos, true)) return false;
        $id = (int)$this->id_comentario;
        $stmt = $this->con->prepare('UPDATE comentarios SET estado = ? WHERE id_comentario = ?');
        $stmt->bind_param('si', $estado, $id);
        return $stmt->execute();
    }

    public function eliminar()
    {
        $id = (int) $this->id_comentario;
        $stmt = $this->con->prepare('DELETE FROM comentarios WHERE id_comentario = ?');
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }
}
