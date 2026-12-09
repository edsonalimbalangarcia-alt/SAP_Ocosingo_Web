<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: clases/clientes.php
   PARA QUÉ SIRVE: CRUD de clientes.
   QUÉ APRENDER AQUÍ: Consultas preparadas, validaciones y relaciones con la base de datos.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


require_once __DIR__ . '/conexion.php';

class clientes
{
    private $id_cli;
    private $nom_cli;
    private $dom_cli_1;
    private $dom_cli_2;
    private $tel_cli;
    private $fecha_nac;
    private $sexo;
    private $con;

    public function __construct()
    {
        $conexion = new Conexion();
        $this->con = $conexion->getConexion();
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
        return $this->con->query('SELECT * FROM clientes ORDER BY id_cli DESC');
    }

    public function filtrar($valor)
    {
        $busqueda = trim((string) $valor) . '%';
        $stmt = $this->con->prepare('SELECT * FROM clientes WHERE nom_cli LIKE ? ORDER BY nom_cli ASC');
        $stmt->bind_param('s', $busqueda);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function crear()
    {
        $domicilioDos = trim((string) $this->dom_cli_2);
        $domicilioDos = $domicilioDos === '' ? null : $domicilioDos;

        $stmt = $this->con->prepare(
            'INSERT INTO clientes (nom_cli, dom_cli_1, dom_cli_2, tel_cli, fecha_nac, sexo)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param(
            'ssssss',
            $this->nom_cli,
            $this->dom_cli_1,
            $domicilioDos,
            $this->tel_cli,
            $this->fecha_nac,
            $this->sexo
        );
        return $stmt->execute();
    }

    public function eliminar()
    {
        $id = (int) $this->id_cli;
        $stmt = $this->con->prepare('DELETE FROM clientes WHERE id_cli = ?');
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    public function consultar()
    {
        $id = (int) $this->id_cli;
        $stmt = $this->con->prepare('SELECT * FROM clientes WHERE id_cli = ? LIMIT 1');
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
        $id = (int) $this->id_cli;
        $domicilioDos = trim((string) $this->dom_cli_2);
        $domicilioDos = $domicilioDos === '' ? null : $domicilioDos;

        $stmt = $this->con->prepare(
            'UPDATE clientes
             SET nom_cli = ?, dom_cli_1 = ?, dom_cli_2 = ?, tel_cli = ?, fecha_nac = ?, sexo = ?
             WHERE id_cli = ?'
        );
        $stmt->bind_param(
            'ssssssi',
            $this->nom_cli,
            $this->dom_cli_1,
            $domicilioDos,
            $this->tel_cli,
            $this->fecha_nac,
            $this->sexo,
            $id
        );
        return $stmt->execute();
    }

    // --- NUEVAS FUNCIONES DE VALIDACIÓN DE TELÉFONO ---

    // Se usa al CREAR un cliente (verifica toda la tabla)
    public function verificarTelefonoExistente($telefono) {
        $stmt = $this->con->prepare('SELECT id_cli FROM clientes WHERE tel_cli = ? LIMIT 1');
        $stmt->bind_param('s', $telefono);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            return true; // El teléfono ya existe
        } else {
            return false; // El teléfono está libre
        }
    }

    // Se usa al EDITAR un cliente (ignora el ID del cliente actual)
    public function verificarTelefonoDuplicado($telefono, $id_cli) {
        $stmt = $this->con->prepare('SELECT id_cli FROM clientes WHERE tel_cli = ? AND id_cli != ? LIMIT 1');
        $stmt->bind_param('si', $telefono, $id_cli);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            return true; // El teléfono ya lo tiene OTRO cliente
        } else {
            return false; // El teléfono está libre
        }
    }
}