<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: clases/empleados.php
   PARA QUÉ SIRVE: CRUD de empleados.
   QUÉ APRENDER AQUÍ: Validación y consultas preparadas.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


require_once __DIR__ . '/conexion.php';

class empleados
{
    private $id_emp;
    private $nom_emp;
    private $dir_emp;
    private $tel_emp;
    private $salario;
    private $puesto;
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
        return $this->con->query('SELECT * FROM empleado ORDER BY id_emp DESC');
    }

    public function filtrar($valor)
    {
        $busqueda = trim((string) $valor) . '%';
        $stmt = $this->con->prepare('SELECT * FROM empleado WHERE nom_emp LIKE ? ORDER BY nom_emp ASC');
        $stmt->bind_param('s', $busqueda);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function crear()
    {
        $salario = (float) $this->salario;
        $stmt = $this->con->prepare(
            'INSERT INTO empleado (nom_emp, dir_emp, tel_emp, salario, puesto)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('sssds', $this->nom_emp, $this->dir_emp, $this->tel_emp, $salario, $this->puesto);
        return $stmt->execute();
    }

    public function eliminar()
    {
        $id = (int) $this->id_emp;
        $stmt = $this->con->prepare('DELETE FROM empleado WHERE id_emp = ?');
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }

    public function consultar()
    {
        $id = (int) $this->id_emp;
        $stmt = $this->con->prepare('SELECT * FROM empleado WHERE id_emp = ? LIMIT 1');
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

    public function verificarTelefonoExistente($telefono)
    {
        $stmt = $this->con->prepare('SELECT id_emp FROM empleado WHERE tel_emp = ? LIMIT 1');
        $stmt->bind_param('s', $telefono);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    public function verificarTelefonoDuplicado($telefono, $id_emp)
    {
        $id = (int) $id_emp;
        $stmt = $this->con->prepare('SELECT id_emp FROM empleado WHERE tel_emp = ? AND id_emp != ? LIMIT 1');
        $stmt->bind_param('si', $telefono, $id);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    public function editar()
    {
        $id = (int) $this->id_emp;
        $salario = (float) $this->salario;
        $stmt = $this->con->prepare(
            'UPDATE empleado
             SET nom_emp = ?, dir_emp = ?, tel_emp = ?, salario = ?, puesto = ?
             WHERE id_emp = ?'
        );
        $stmt->bind_param('sssdsi', $this->nom_emp, $this->dir_emp, $this->tel_emp, $salario, $this->puesto, $id);
        return $stmt->execute();
    }
}
