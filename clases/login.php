<?php
/* ================================================================
   GUÍA DE ESTUDIO DEL ARCHIVO
   ARCHIVO: clases/login.php
   PARA QUÉ SIRVE: Valida las credenciales del administrador.
   QUÉ APRENDER AQUÍ: Consultas preparadas, password_verify() y mensajes neutros de autenticación.
   NOTA: Los comentarios explicativos no cambian el funcionamiento.
   ================================================================ */


require_once __DIR__ . '/conexion.php';

/**
 * Autenticación exclusiva del panel web administrativo.
 *
 * La aplicación móvil usa los endpoints /api/autenticacion/* y solamente
 * acepta usuarios con rol Cliente. El panel web, por el contrario, sólo
 * acepta el único usuario con rol Administrador.
 */
class Login
{
    private string $user;
    private string $pass;
    private mysqli $con;

    public function __construct($user, $pass)
    {
        $this->user = trim((string) $user);
        $this->pass = (string) $pass;
        $this->con = (new Conexion())->getConexion();
    }

    public function validar(): array
    {
        if ($this->user === '' || $this->pass === '') {
            return ['ok' => false, 'mensaje' => 'Escribe tu usuario y contraseña.'];
        }

        $sql = "SELECT id_usuario, username, password_hash, rol, estado
                FROM usuarios
                WHERE username = ?
                  AND rol = 'Administrador'
                LIMIT 1";
        $consulta = $this->con->prepare($sql);

        if (!$consulta) {
            error_log('Error al preparar el inicio de sesión: ' . $this->con->error);
            return ['ok' => false, 'mensaje' => 'No fue posible iniciar sesión.'];
        }

        $consulta->bind_param('s', $this->user);
        $consulta->execute();
        $resultado = $consulta->get_result();
        $fila = $resultado->fetch_assoc();
        $consulta->close();

        // Mensaje neutro: no confirma si el usuario existe o si pertenece a móvil.
        if (!$fila || !password_verify($this->pass, (string) $fila['password_hash'])) {
            return ['ok' => false, 'mensaje' => 'Usuario o contraseña incorrectos.'];
        }

        if ((int) $fila['estado'] !== 1) {
            return ['ok' => false, 'mensaje' => 'La cuenta administrativa está inactiva.'];
        }

        return [
            'ok' => true,
            'id_usuario' => (int) $fila['id_usuario'],
            'usuario' => (string) $fila['username'],
            'rol' => (string) $fila['rol'],
        ];
    }
}
