<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: modulos/controlador.php
   PARA QUÉ SIRVE: Controladores que conectan las vistas con las clases de clientes, empleados, comentarios y reportes.
   QUÉ APRENDER AQUÍ: Separación básica entre interfaz y lógica de negocio.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


require_once __DIR__ . '/../clases/clientes.php';
require_once __DIR__ . '/../clases/empleados.php';
require_once __DIR__ . '/../clases/comentarios.php';
require_once __DIR__ . '/../clases/reportes.php';

class controladorcliente
{
    private $cliente;

    public function __construct()
    {
        $this->cliente = new clientes();
    }

    public function index()
    {
        return $this->cliente->listar();
    }

    public function crear($nom_cli, $dom_cli_1, $dom_cli_2, $tel_cli, $fecha_nac, $sexo)
    {
        $this->cliente->set('nom_cli', $nom_cli);
        $this->cliente->set('dom_cli_1', $dom_cli_1);
        $this->cliente->set('dom_cli_2', $dom_cli_2);
        $this->cliente->set('tel_cli', $tel_cli);
        $this->cliente->set('fecha_nac', $fecha_nac);
        $this->cliente->set('sexo', $sexo);
        return $this->cliente->crear();
    }

    public function eliminar($id_cli)
    {
        $this->cliente->set('id_cli', $id_cli);
        return $this->cliente->eliminar();
    }

    public function consultar($id_cli)
    {
        $this->cliente->set('id_cli', $id_cli);
        return $this->cliente->consultar();
    }

    public function editar($id_cli, $nom_cli, $dom_cli_1, $dom_cli_2, $tel_cli, $fecha_nac, $sexo)
    {
        $this->cliente->set('id_cli', $id_cli);
        $this->cliente->set('nom_cli', $nom_cli);
        $this->cliente->set('dom_cli_1', $dom_cli_1);
        $this->cliente->set('dom_cli_2', $dom_cli_2);
        $this->cliente->set('tel_cli', $tel_cli);
        $this->cliente->set('fecha_nac', $fecha_nac);
        $this->cliente->set('sexo', $sexo);
        return $this->cliente->editar();
    }
}

class controladorempleado
{
    private $empleado;

    public function __construct()
    {
        $this->empleado = new empleados();
    }

    public function index()
    {
        return $this->empleado->listar();
    }

    public function crear($nom_emp, $dir_emp, $tel_emp, $salario, $puesto)
    {
        $this->empleado->set('nom_emp', $nom_emp);
        $this->empleado->set('dir_emp', $dir_emp);
        $this->empleado->set('tel_emp', $tel_emp);
        $this->empleado->set('salario', $salario);
        $this->empleado->set('puesto', $puesto);
        return $this->empleado->crear();
    }

    public function eliminar($id_emp)
    {
        $this->empleado->set('id_emp', $id_emp);
        return $this->empleado->eliminar();
    }

    public function consultar($id_emp)
    {
        $this->empleado->set('id_emp', $id_emp);
        return $this->empleado->consultar();
    }

    public function editar($id_emp, $nom_emp, $dir_emp, $tel_emp, $salario, $puesto)
    {
        $this->empleado->set('id_emp', $id_emp);
        $this->empleado->set('nom_emp', $nom_emp);
        $this->empleado->set('dir_emp', $dir_emp);
        $this->empleado->set('tel_emp', $tel_emp);
        $this->empleado->set('salario', $salario);
        $this->empleado->set('puesto', $puesto);
        return $this->empleado->editar();
    }
}

class controladorcomentario
{
    private $comentario;

    public function __construct()
    {
        $this->comentario = new comentarios();
    }

    public function index()
    {
        return $this->comentario->listar();
    }

    public function crear($nombre, $mensaje)
    {
        $this->comentario->set('nombre_usuario', $nombre);
        $this->comentario->set('mensaje', $mensaje);
        return $this->comentario->crear();
    }

    public function eliminar($id_comentario)
    {
        $this->comentario->set('id_comentario', $id_comentario);
        return $this->comentario->eliminar();
    }

    public function cambiarEstado($id_comentario, $estado)
    {
        $this->comentario->set('id_comentario', $id_comentario);
        return $this->comentario->cambiarEstado($estado);
    }
}

class controladorreporte
{
    private $reporte;

    public function __construct()
    {
        $this->reporte = new reportes();
    }

    public function index()
    {
        return $this->reporte->listar();
    }

    public function obtenerClientes()
    {
        return $this->reporte->listarClientes();
    }

    public function crear($id_cli, $tipo_rep, $descripcion, $dom_rep_1, $dom_rep_2, $fecha_rep, $estado, $latitud = null, $longitud = null)
    {
        $this->reporte->set('id_cli', $id_cli);
        $this->reporte->set('tipo_rep', $tipo_rep);
        $this->reporte->set('descripcion', $descripcion);
        $this->reporte->set('dom_rep_1', $dom_rep_1);
        $this->reporte->set('dom_rep_2', $dom_rep_2);
        $this->reporte->set('fecha_rep', $fecha_rep);
        $this->reporte->set('estado', $estado);
        $this->reporte->set('latitud', $latitud);
        $this->reporte->set('longitud', $longitud);
        return $this->reporte->crear();
    }

    public function eliminar($id_rep)
    {
        $this->reporte->set('id_rep', $id_rep);
        return $this->reporte->eliminar();
    }

    public function consultar($id_rep)
    {
        $this->reporte->set('id_rep', $id_rep);
        return $this->reporte->consultar();
    }

    public function editar($id_rep, $id_cli, $tipo_rep, $descripcion, $dom_rep_1, $dom_rep_2, $fecha_rep, $estado, $latitud = null, $longitud = null)
    {
        $this->reporte->set('id_rep', $id_rep);
        $this->reporte->set('id_cli', $id_cli);
        $this->reporte->set('tipo_rep', $tipo_rep);
        $this->reporte->set('descripcion', $descripcion);
        $this->reporte->set('dom_rep_1', $dom_rep_1);
        $this->reporte->set('dom_rep_2', $dom_rep_2);
        $this->reporte->set('fecha_rep', $fecha_rep);
        $this->reporte->set('estado', $estado);
        $this->reporte->set('latitud', $latitud);
        $this->reporte->set('longitud', $longitud);
        return $this->reporte->editar();
    }

    public function cambiarEstado($id_rep, $nuevo_estado)
    {
        $this->reporte->set('id_rep', $id_rep);
        return $this->reporte->cambiarEstado($nuevo_estado);
    }

    public function consultarDetalle($id_rep)
    {
        return $this->reporte->consultarDetalle($id_rep);
    }

    public function historial($id_rep)
    {
        return $this->reporte->historial($id_rep);
    }
}
