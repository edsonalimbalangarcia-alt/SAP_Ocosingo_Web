<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: clases/contratos.php
   PARA QUÉ SIRVE: CRUD de contratos/tomas de agua vinculados a clientes.
   QUÉ APRENDER AQUÍ: Integridad relacional y consultas preparadas.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


require_once __DIR__ . '/conexion.php';

/**
 * Gestión administrativa de tomas/contratos de agua.
 * La relación siempre parte de un cliente existente.
 */
class ContratosAgua
{
    private mysqli $con;

    public function __construct()
    {
        $this->con = (new Conexion())->getConexion();
    }

    public function listarClientes(): array
    {
        $sql = "SELECT c.id_cli, c.nom_cli, c.tel_cli, c.dom_cli_1,
                       COUNT(t.id_toma) AS total_contratos
                FROM clientes c
                LEFT JOIN tomas_agua t ON t.id_cli = c.id_cli
                GROUP BY c.id_cli, c.nom_cli, c.tel_cli, c.dom_cli_1
                ORDER BY c.nom_cli ASC, c.id_cli ASC";
        $r = $this->con->query($sql);
        $datos = [];
        if ($r) while ($fila = $r->fetch_assoc()) $datos[] = $fila;
        return $datos;
    }

    public function obtenerCliente(int $idCli): ?array
    {
        $stmt = $this->con->prepare(
            "SELECT id_cli, nom_cli, tel_cli, dom_cli_1, dom_cli_2
             FROM clientes WHERE id_cli = ? LIMIT 1"
        );
        $stmt->bind_param('i', $idCli);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        return $fila ?: null;
    }

    public function listar(?int $idCli = null): array
    {
        // Lista cada contrato junto con los datos básicos del cliente propietario.
        $sql = "SELECT t.id_toma, t.id_cli, t.num_contrato, t.num_medidor,
                       t.alias_propiedad, t.direccion_propiedad, t.tipo_servicio,
                       t.estado_toma, t.fecha_alta,
                       c.nom_cli, c.tel_cli
                FROM tomas_agua t
                INNER JOIN clientes c ON c.id_cli = t.id_cli";

        if ($idCli !== null && $idCli > 0) {
            $sql .= " WHERE t.id_cli = ?";
        }

        $sql .= " ORDER BY c.nom_cli ASC, t.alias_propiedad ASC, t.id_toma DESC";

        if ($idCli !== null && $idCli > 0) {
            $stmt = $this->con->prepare($sql);
            $stmt->bind_param('i', $idCli);
            $stmt->execute();
            $resultado = $stmt->get_result();
        } else {
            $resultado = $this->con->query($sql);
        }

        $datos = [];
        if ($resultado) {
            while ($fila = $resultado->fetch_assoc()) {
                $datos[] = $fila;
            }
        }

        return $datos;
    }

    public function consultar(int $idToma): ?array
    {
        $stmt = $this->con->prepare(
            "SELECT t.*, c.nom_cli, c.tel_cli, c.dom_cli_1
             FROM tomas_agua t
             INNER JOIN clientes c ON c.id_cli = t.id_cli
             WHERE t.id_toma = ? LIMIT 1"
        );
        $stmt->bind_param('i', $idToma);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        return $fila ?: null;
    }

    public function crear(
        int $idCli,
        string $numContrato,
        ?string $numMedidor,
        string $alias,
        string $direccion,
        string $tipo,
        string $estado
    ): array {
        $idCli = (int)$idCli;
        $numContrato = trim($numContrato);
        $numMedidor = trim((string)$numMedidor);
        $numMedidor = $numMedidor === '' ? null : $numMedidor;
        $alias = trim($alias);
        $direccion = trim($direccion);
        $permitidosTipo = ['Doméstico','Comercial','Industrial','Público','Otro'];
        $permitidosEstado = ['Pendiente','Activa','Suspendida','Cortada','Baja'];

        if ($idCli <= 0 || $numContrato === '' || $alias === '' || $direccion === '') {
            return ['ok'=>false,'mensaje'=>'Selecciona un cliente y completa contrato, nombre de la propiedad y dirección.'];
        }
        if (!in_array($tipo, $permitidosTipo, true)) $tipo = 'Doméstico';
        if (!in_array($estado, $permitidosEstado, true)) $estado = 'Activa';
        if (!$this->obtenerCliente($idCli)) {
            return ['ok'=>false,'mensaje'=>'El cliente seleccionado no existe.'];
        }

        $stmt = $this->con->prepare(
            "INSERT INTO tomas_agua
             (id_cli,num_contrato,num_medidor,alias_propiedad,direccion_propiedad,tipo_servicio,estado_toma,fecha_alta)
             VALUES (?,?,?,?,?,?,?,CURDATE())"
        );
        $stmt->bind_param('issssss', $idCli, $numContrato, $numMedidor, $alias, $direccion, $tipo, $estado);
        try {
            $ok = $stmt->execute();
            return ['ok'=>$ok,'mensaje'=>$ok?'Contrato registrado correctamente.':'No fue posible registrar el contrato.'];
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return ['ok'=>false,'mensaje'=>'El número de contrato o medidor ya está registrado, o los datos no son válidos.'];
        }
    }

    public function actualizar(
        int $idToma,
        string $numContrato,
        ?string $numMedidor,
        string $alias,
        string $direccion,
        string $tipo,
        string $estado
    ): array {
        $actual = $this->consultar($idToma);
        if (!$actual) return ['ok'=>false,'mensaje'=>'El contrato ya no existe.'];

        $numContrato = trim($numContrato);
        $numMedidor = trim((string)$numMedidor);
        $numMedidor = $numMedidor === '' ? null : $numMedidor;
        $alias = trim($alias);
        $direccion = trim($direccion);
        $permitidosTipo = ['Doméstico','Comercial','Industrial','Público','Otro'];
        $permitidosEstado = ['Pendiente','Activa','Suspendida','Cortada','Baja'];

        if ($numContrato === '' || $alias === '' || $direccion === '') {
            return ['ok'=>false,'mensaje'=>'Contrato, nombre de la propiedad y dirección son obligatorios.'];
        }
        if (!in_array($tipo, $permitidosTipo, true)) $tipo = (string)$actual['tipo_servicio'];
        if (!in_array($estado, $permitidosEstado, true)) $estado = (string)$actual['estado_toma'];

        $stmt = $this->con->prepare(
            "UPDATE tomas_agua
             SET num_contrato=?, num_medidor=?, alias_propiedad=?, direccion_propiedad=?, tipo_servicio=?, estado_toma=?
             WHERE id_toma=?"
        );
        $stmt->bind_param('ssssssi', $numContrato, $numMedidor, $alias, $direccion, $tipo, $estado, $idToma);
        try {
            $ok = $stmt->execute();
            return ['ok'=>$ok,'mensaje'=>$ok?'Contrato actualizado correctamente.':'No fue posible actualizar el contrato.'];
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return ['ok'=>false,'mensaje'=>'El número de contrato o medidor ya está registrado en otra propiedad.'];
        }
    }

    public function cambiarEstado(int $idToma, string $estado): array
    {
        $permitidos = ['Pendiente','Activa','Suspendida','Cortada','Baja'];
        if (!in_array($estado, $permitidos, true)) {
            return ['ok'=>false,'mensaje'=>'Estado de contrato no válido.'];
        }
        $stmt = $this->con->prepare('UPDATE tomas_agua SET estado_toma=? WHERE id_toma=?');
        $stmt->bind_param('si', $estado, $idToma);
        $ok = $stmt->execute();
        return ['ok'=>$ok,'mensaje'=>$ok?'Estado del contrato actualizado.':'No fue posible actualizar el estado.'];
    }

    public function eliminar(int $idToma): array
    {
        // Seguridad de integridad: no se borra un contrato si todavía tiene reportes relacionados.
        $stmt = $this->con->prepare(
            "SELECT COUNT(*) AS reportes
             FROM reporte
             WHERE id_toma = ?"
        );
        $stmt->bind_param('i', $idToma);
        $stmt->execute();
        $uso = $stmt->get_result()->fetch_assoc();

        if (!$uso) {
            return ['ok' => false, 'mensaje' => 'No fue posible validar el contrato.'];
        }

        if ((int)$uso['reportes'] > 0) {
            return [
                'ok' => false,
                'mensaje' => 'No se puede eliminar este contrato porque tiene reportes relacionados. Puedes cambiar su estado a Baja.'
            ];
        }

        $del = $this->con->prepare('DELETE FROM tomas_agua WHERE id_toma = ?');
        $del->bind_param('i', $idToma);
        $ok = $del->execute();

        return [
            'ok' => $ok,
            'mensaje' => $ok ? 'Contrato eliminado.' : 'No fue posible eliminar el contrato.'
        ];
    }
}

