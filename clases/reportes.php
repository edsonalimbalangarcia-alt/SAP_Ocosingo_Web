<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: clases/reportes.php
   PARA QUÉ SIRVE: Consulta, seguimiento y administración permitida de reportes.
   QUÉ APRENDER AQUÍ: Estados permitidos, integridad y consultas preparadas.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


require_once __DIR__ . '/conexion.php';

class reportes
{
    private $id_rep;
    private $id_cli;
    private $tipo_rep;
    private $descripcion;
    private $dom_rep_1;
    private $dom_rep_2;
    private $fecha_rep;
    private $estado;
    private $latitud;
    private $longitud;
    private $con;
    private $columnasUbicacionDisponibles = false;
    private $historialDisponible = false;

    public function __construct()
    {
        $conexion = new Conexion();
        $this->con = $conexion->getConexion();
        $this->prepararColumnasUbicacion();
        $this->historialDisponible = $this->existeTabla('historial_reporte');
    }

    private function existeTabla($tabla)
    {
        $tabla = $this->con->real_escape_string((string)$tabla);
        $r = $this->con->query("SHOW TABLES LIKE '{$tabla}'");
        return $r && $r->num_rows > 0;
    }

    private function registrarHistorialInicial($idReporte, $estado, $origen = 'Panel web')
    {
        if (!$this->historialDisponible || $idReporte <= 0) return;
        $stmt = $this->con->prepare(
            'INSERT INTO historial_reporte (id_rep, estado_anterior, estado_nuevo, fecha_cambio, origen) '
            . 'VALUES (?, NULL, ?, NOW(), ?)'
        );
        if (!$stmt) return;
        $stmt->bind_param('iss', $idReporte, $estado, $origen);
        $stmt->execute();
        $stmt->close();
    }

    private function prepararColumnasUbicacion()
    {
        $latitudExiste = $this->con->query("SHOW COLUMNS FROM reporte LIKE 'latitud'");
        $longitudExiste = $this->con->query("SHOW COLUMNS FROM reporte LIKE 'longitud'");

        $tieneLatitud = $latitudExiste && $latitudExiste->num_rows > 0;
        $tieneLongitud = $longitudExiste && $longitudExiste->num_rows > 0;

        // La estructura se actualiza mediante database/001_ubicacion_reportes.sql.
        // No se ejecutan ALTER TABLE durante las peticiones normales del sitio.
        $this->columnasUbicacionDisponibles = $tieneLatitud && $tieneLongitud;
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

    public function listar()
    {
        $sql = 'SELECT r.*, c.nom_cli, t.num_contrato, t.alias_propiedad, t.num_medidor
                FROM reporte AS r
                LEFT JOIN clientes AS c ON r.id_cli = c.id_cli
                LEFT JOIN tomas_agua AS t ON r.id_toma = t.id_toma
                ORDER BY r.id_rep DESC';
        return $this->con->query($sql);
    }

    public function listarClientes()
    {
        return $this->con->query(
            'SELECT id_cli, nom_cli, dom_cli_1, dom_cli_2 FROM clientes ORDER BY nom_cli ASC'
        );
    }

    public function crear()
    {
        $idCliente = (int) $this->id_cli;
        $domicilioDos = trim((string) $this->dom_rep_2);
        $domicilioDos = $domicilioDos === '' ? null : $domicilioDos;

        if ($this->columnasUbicacionDisponibles) {
            $latitud = $this->normalizarCoordenada($this->latitud, -90, 90);
            $longitud = $this->normalizarCoordenada($this->longitud, -180, 180);

            // Las coordenadas son opcionales, pero si se proporcionan deben venir completas
            // y pertenecer a la zona operativa de Ocosingo.
            if (($latitud === null) !== ($longitud === null)) {
                return false;
            }
            if ($latitud !== null && !ubicacionDentroDeOcosingo($latitud, $longitud)) {
                return false;
            }

            $stmt = $this->con->prepare(
                'INSERT INTO reporte (id_cli, tipo_rep, descripcion, dom_rep_1, dom_rep_2, fecha_rep, estado, latitud, longitud)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'issssssdd',
                $idCliente,
                $this->tipo_rep,
                $this->descripcion,
                $this->dom_rep_1,
                $domicilioDos,
                $this->fecha_rep,
                $this->estado,
                $latitud,
                $longitud
            );
            $ok = $stmt->execute();
            if ($ok) $this->registrarHistorialInicial((int)$this->con->insert_id, (string)$this->estado);
            return $ok;
        }

        $stmt = $this->con->prepare(
            'INSERT INTO reporte (id_cli, tipo_rep, descripcion, dom_rep_1, dom_rep_2, fecha_rep, estado)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'issssss',
            $idCliente,
            $this->tipo_rep,
            $this->descripcion,
            $this->dom_rep_1,
            $domicilioDos,
            $this->fecha_rep,
            $this->estado
        );
        $ok = $stmt->execute();
        if ($ok) $this->registrarHistorialInicial((int)$this->con->insert_id, (string)$this->estado);
        return $ok;
    }

    public function eliminar()
    {
        $id = (int) $this->id_rep;
        $stmt = $this->con->prepare('DELETE FROM reporte WHERE id_rep = ?');
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    public function consultar()
    {
        $id = (int) $this->id_rep;
        $stmt = $this->con->prepare('SELECT * FROM reporte WHERE id_rep = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row) {
            return null;
        }

        foreach ($row as $atributo => $valor) {
            if (property_exists($this, $atributo)) {
                $this->$atributo = $valor;
            }
        }

        return $row;
    }

    public function editar()
    {
        $id = (int) $this->id_rep;
        $idCliente = (int) $this->id_cli;
        $domicilioDos = trim((string) $this->dom_rep_2);
        $domicilioDos = $domicilioDos === '' ? null : $domicilioDos;

        if ($this->columnasUbicacionDisponibles) {
            $latitud = $this->normalizarCoordenada($this->latitud, -90, 90);
            $longitud = $this->normalizarCoordenada($this->longitud, -180, 180);

            // Las coordenadas son opcionales, pero si se proporcionan deben venir completas
            // y pertenecer a la zona operativa de Ocosingo.
            if (($latitud === null) !== ($longitud === null)) {
                return false;
            }
            if ($latitud !== null && !ubicacionDentroDeOcosingo($latitud, $longitud)) {
                return false;
            }

            $stmt = $this->con->prepare(
                'UPDATE reporte
                 SET id_cli = ?, tipo_rep = ?, descripcion = ?, dom_rep_1 = ?, dom_rep_2 = ?, fecha_rep = ?, estado = ?, latitud = ?, longitud = ?
                 WHERE id_rep = ?'
            );
            $stmt->bind_param(
                'issssssddi',
                $idCliente,
                $this->tipo_rep,
                $this->descripcion,
                $this->dom_rep_1,
                $domicilioDos,
                $this->fecha_rep,
                $this->estado,
                $latitud,
                $longitud,
                $id
            );
            return $stmt->execute();
        }

        $stmt = $this->con->prepare(
            'UPDATE reporte
             SET id_cli = ?, tipo_rep = ?, descripcion = ?, dom_rep_1 = ?, dom_rep_2 = ?, fecha_rep = ?, estado = ?
             WHERE id_rep = ?'
        );
        $stmt->bind_param(
            'issssssi',
            $idCliente,
            $this->tipo_rep,
            $this->descripcion,
            $this->dom_rep_1,
            $domicilioDos,
            $this->fecha_rep,
            $this->estado,
            $id
        );
        return $stmt->execute();
    }

    public function consultarDetalle($idReporte)
    {
        $id = (int)$idReporte;
        $stmt = $this->con->prepare(
            'SELECT r.*, c.nom_cli, c.tel_cli, c.dom_cli_1 AS domicilio_cliente, '
            . 't.num_contrato, t.alias_propiedad, t.num_medidor '
            . 'FROM reporte r LEFT JOIN clientes c ON c.id_cli = r.id_cli '
            . 'LEFT JOIN tomas_agua t ON t.id_toma = r.id_toma '
            . 'WHERE r.id_rep = ? LIMIT 1'
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function historial($idReporte)
    {
        if (!$this->historialDisponible) return [];
        $id = (int)$idReporte;
        $stmt = $this->con->prepare(
            'SELECT id_historial, estado_anterior, estado_nuevo, fecha_cambio, origen '
            . 'FROM historial_reporte WHERE id_rep = ? ORDER BY fecha_cambio DESC, id_historial DESC'
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $r = $stmt->get_result();
        $datos = [];
        while ($fila = $r->fetch_assoc()) $datos[] = $fila;
        return $datos;
    }

    public function cambiarEstado($nuevo_estado)
    {
        $id = (int) $this->id_rep;
        $estado = trim((string) $nuevo_estado);
        $actual = null;
        $prev = $this->con->prepare('SELECT estado FROM reporte WHERE id_rep = ? LIMIT 1');
        if ($prev) {
            $prev->bind_param('i', $id);
            $prev->execute();
            $fila = $prev->get_result()->fetch_assoc();
            $actual = $fila['estado'] ?? null;
        }
        if ($actual === null || $actual === $estado) return $actual !== null;

        $stmt = $this->con->prepare('UPDATE reporte SET estado = ? WHERE id_rep = ?');
        $stmt->bind_param('si', $estado, $id);
        $ok = $stmt->execute();
        if (!$ok || !$this->historialDisponible) return $ok;

        // Si existe el trigger de la integración móvil, él ya registra el cambio.
        // Si no existe, se agrega aquí para conservar el seguimiento.
        $ultimo = $this->con->prepare(
            'SELECT estado_nuevo FROM historial_reporte WHERE id_rep = ? ORDER BY fecha_cambio DESC, id_historial DESC LIMIT 1'
        );
        $ultimo->bind_param('i', $id);
        $ultimo->execute();
        $hist = $ultimo->get_result()->fetch_assoc();
        if (($hist['estado_nuevo'] ?? null) !== $estado) {
            $origen = 'Página web / Administrador';
            $ins = $this->con->prepare(
                'INSERT INTO historial_reporte (id_rep, estado_anterior, estado_nuevo, fecha_cambio, origen) VALUES (?, ?, ?, NOW(), ?)'
            );
            if ($ins) {
                $ins->bind_param('isss', $id, $actual, $estado, $origen);
                $ins->execute();
            }
        }
        return true;
    }

    private function normalizarCoordenada($valor, $min, $max)
    {
        if ($valor === null || $valor === '' || !is_numeric($valor)) {
            return null;
        }

        $numero = (float) $valor;
        if ($numero < $min || $numero > $max) {
            return null;
        }

        return $numero;
    }
}
