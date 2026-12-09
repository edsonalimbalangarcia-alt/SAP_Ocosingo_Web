<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: clases/usuarios.php
   PARA QUÉ SIRVE: Administración de cuentas móviles de clientes.
   QUÉ APRENDER AQUÍ: Hash de contraseñas, estados de cuenta y relaciones con clientes.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


require_once __DIR__ . '/conexion.php';
require_once dirname(__DIR__) . '/servicios/correo.php';

class usuariosMoviles
{
    private $con;

    public function __construct()
    {
        $this->con = (new Conexion())->getConexion();
    }

    private function tablaExiste($tabla)
    {
        $tabla = $this->con->real_escape_string((string)$tabla);
        $r = $this->con->query("SHOW TABLES LIKE '{$tabla}'");
        return $r && $r->num_rows > 0;
    }

    private function columnaExiste($tabla, $columna)
    {
        $tabla = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$tabla);
        $columna = $this->con->real_escape_string((string)$columna);
        $r = $this->con->query("SHOW COLUMNS FROM `{$tabla}` LIKE '{$columna}'");
        return $r && $r->num_rows > 0;
    }

    public function disponible()
    {
        return $this->tablaExiste('usuarios')
            && $this->tablaExiste('clientes')
            && $this->columnaExiste('usuarios', 'id_cli')
            && $this->columnaExiste('usuarios', 'correo');
    }

    public function tieneTokens()
    {
        return $this->tablaExiste('api_tokens');
    }

    public function listar()
    {
        if (!$this->disponible()) return [];
        $sql = "SELECT c.id_cli, c.nom_cli, c.tel_cli, c.dom_cli_1,
                       u.id_usuario, u.username, u.correo, u.correo_verificado, u.estado, u.fecha_creacion,
                       (SELECT COUNT(*) FROM reporte r WHERE r.id_cli = c.id_cli) AS total_reportes
                FROM clientes c
                LEFT JOIN usuarios u
                  ON u.id_cli = c.id_cli AND u.rol = 'Cliente'
                ORDER BY c.nom_cli ASC, c.id_cli ASC";
        $r = $this->con->query($sql);
        $datos = [];
        if ($r) while ($fila = $r->fetch_assoc()) $datos[] = $fila;
        return $datos;
    }

    public function crear($idCli, $username, $correo, $password)
    {
        if (!$this->disponible()) return ['ok'=>false,'mensaje'=>'El módulo de cuentas móviles aún no está instalado en la base de datos.'];
        $idCli = (int)$idCli;
        $username = trim((string)$username);
        $correo = mb_strtolower(trim((string)$correo));
        $password = (string)$password;
        if ($idCli <= 0 || $username === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            return ['ok'=>false,'mensaje'=>'Completa cliente, usuario, correo válido y una contraseña de al menos 8 caracteres.'];
        }
        $check = $this->con->prepare("SELECT id_usuario FROM usuarios WHERE (username = ? OR correo = ? OR id_cli = ?) AND rol = 'Cliente' LIMIT 1");
        $check->bind_param('ssi', $username, $correo, $idCli);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            return ['ok'=>false,'mensaje'=>'Ese cliente, usuario o correo ya tiene una cuenta móvil registrada.'];
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $enlaceToken = bin2hex(random_bytes(32));
        $codigoHash = hash('sha256', $enlaceToken);
        $rol = 'Cliente';
        $estado = 0; // Hasta verificar el correo mediante el enlace.
        $stmt = $this->con->prepare("INSERT INTO usuarios (id_cli, username, correo, correo_verificado, codigo_verificacion_hash, verificacion_expira, password_hash, rol, estado) VALUES (?, ?, ?, 0, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE), ?, ?, ?)");
        if (!$stmt) return ['ok'=>false,'mensaje'=>'No fue posible preparar el registro de la cuenta.'];
        $stmt->bind_param('isssssi', $idCli, $username, $correo, $codigoHash, $hash, $rol, $estado);
        if (!$stmt->execute()) {
            return ['ok'=>false,'mensaje'=>'No fue posible crear la cuenta. Verifica que usuario/correo no estén repetidos.'];
        }
        $idUsuario = (int)$this->con->insert_id;
        $correoOk = enviar_enlace_verificacion($correo, $idUsuario, $enlaceToken);
        return ['ok'=>true,'mensaje'=>$correoOk
            ? 'Cuenta creada. Se envió un enlace de verificación al correo del cliente.'
            : 'Cuenta creada, pero no fue posible enviar el correo de verificación.'];
    }

    public function reenviarVerificacion($idUsuario)
    {
        $idUsuario = (int)$idUsuario;
        $stmt = $this->con->prepare("SELECT correo,correo_verificado FROM usuarios WHERE id_usuario=? AND rol='Cliente' LIMIT 1");
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();
        if (!$u || empty($u['correo'])) return ['ok'=>false,'mensaje'=>'La cuenta no tiene correo registrado.'];
        if ((int)$u['correo_verificado'] === 1) return ['ok'=>true,'mensaje'=>'El correo ya está verificado.'];
        $enlaceToken = bin2hex(random_bytes(32));
        $codigoHash = hash('sha256', $enlaceToken);
        $up = $this->con->prepare('UPDATE usuarios SET codigo_verificacion_hash=?, verificacion_expira=DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE id_usuario=?');
        $up->bind_param('si', $codigoHash, $idUsuario);
        $up->execute();
        $ok = enviar_enlace_verificacion((string)$u['correo'], $idUsuario, $enlaceToken);
        return ['ok'=>$ok,'mensaje'=>$ok?'Enlace de verificación reenviado al correo.':'No fue posible enviar el correo.'];
    }

    public function cambiarUsuario($idUsuario, $username)
    {
        $idUsuario = (int)$idUsuario;
        $username = trim((string)$username);
        if ($idUsuario <= 0 || $username === '') return ['ok'=>false,'mensaje'=>'Escribe un nombre de usuario válido.'];
        $check = $this->con->prepare('SELECT id_usuario FROM usuarios WHERE username = ? AND id_usuario <> ? LIMIT 1');
        $check->bind_param('si', $username, $idUsuario);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) return ['ok'=>false,'mensaje'=>'Ese nombre de usuario ya está ocupado.'];
        $stmt = $this->con->prepare("UPDATE usuarios SET username = ? WHERE id_usuario = ? AND rol = 'Cliente'");
        $stmt->bind_param('si', $username, $idUsuario);
        $ok = $stmt->execute();
        return ['ok'=>$ok,'mensaje'=>$ok?'Nombre de usuario actualizado.':'No fue posible actualizar el usuario.'];
    }

    public function restablecerPassword($idUsuario, $password)
    {
        $idUsuario = (int)$idUsuario;
        $password = (string)$password;
        if ($idUsuario <= 0 || strlen($password) < 8) return ['ok'=>false,'mensaje'=>'La nueva contraseña debe tener al menos 8 caracteres.'];
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->con->prepare("UPDATE usuarios SET password_hash = ? WHERE id_usuario = ? AND rol = 'Cliente'");
        $stmt->bind_param('si', $hash, $idUsuario);
        $ok = $stmt->execute();
        if ($ok) $this->cerrarSesiones($idUsuario);
        return ['ok'=>$ok,'mensaje'=>$ok?'Contraseña restablecida. El teléfono deberá iniciar sesión nuevamente.':'No fue posible cambiar la contraseña.'];
    }

    public function alternarEstado($idUsuario)
    {
        $idUsuario = (int)$idUsuario;
        $stmt = $this->con->prepare("UPDATE usuarios SET estado = IF(estado=1,0,1) WHERE id_usuario = ? AND rol = 'Cliente'");
        $stmt->bind_param('i', $idUsuario);
        $ok = $stmt->execute();
        if ($ok) $this->cerrarSesiones($idUsuario);
        return ['ok'=>$ok,'mensaje'=>$ok?'Estado de la cuenta actualizado.':'No fue posible cambiar el estado.'];
    }

    public function eliminar($idUsuario)
    {
        $idUsuario = (int)$idUsuario;
        $this->cerrarSesiones($idUsuario);
        $stmt = $this->con->prepare("DELETE FROM usuarios WHERE id_usuario = ? AND rol = 'Cliente'");
        $stmt->bind_param('i', $idUsuario);
        $ok = $stmt->execute();
        return ['ok'=>$ok,'mensaje'=>$ok?'Cuenta móvil eliminada. El cliente y sus reportes se conservaron.':'No fue posible eliminar la cuenta móvil.'];
    }

    private function cerrarSesiones($idUsuario)
    {
        if (!$this->tieneTokens()) return;
        $idUsuario = (int)$idUsuario;
        $stmt = $this->con->prepare('DELETE FROM api_tokens WHERE id_usuario = ?');
        if ($stmt) {
            $stmt->bind_param('i', $idUsuario);
            $stmt->execute();
        }
    }
}
