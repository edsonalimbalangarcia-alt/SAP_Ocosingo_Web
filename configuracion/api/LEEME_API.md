# API de SAP Ocosingo — versión limpia

Esta carpeta contiene los endpoints que consume la aplicación móvil del cliente.

## Seguridad que se conserva

- Autenticación con token Bearer.
- Tokens guardados como hash SHA-256 en MariaDB.
- Contraseñas con `password_hash()` / `password_verify()`.
- Consultas preparadas mediante PDO.
- Validación de rol `Cliente`.
- Verificación de que cada contrato y reporte pertenezca al cliente autenticado.
- Validación de ubicación para reportes dentro de la zona permitida de Ocosingo.
- Recuperación y verificación de correo cuando la base de datos cuenta con esas columnas.

## Endpoints principales

### Autenticación
- `POST autenticacion/registrar.php`
- `POST autenticacion/iniciar_sesion.php`
- `POST autenticacion/cerrar_sesion.php`
- `GET autenticacion/sesion_actual.php`
- `POST autenticacion/cambiar_contrasena.php`
- `POST autenticacion/solicitar_recuperacion.php`
- `POST autenticacion/restablecer_contrasena.php`
- `POST autenticacion/verificar_correo.php`
- `POST autenticacion/reenviar_verificacion.php`
- `POST autenticacion/activar_cuenta.php`

### Cliente y contratos
- `GET clientes/perfil.php`
- `GET clientes/resumen_servicios.php`
- `GET contratos/listar.php`
- `GET contratos/detalle.php`
- `POST contratos/registrar.php`

### Reportes
- `GET reportes/listar.php`
- `GET reportes/historial.php?id_rep=N`
- `POST reportes/crear.php`
- `POST reportes/cancelar.php`

### Avisos, comentarios y notificaciones
- `GET avisos/listar.php`
- `GET comentarios/listar.php`
- `POST comentarios/crear.php`
- `GET notificaciones/listar.php`
- `POST notificaciones/marcar_leida.php`
- `POST notificaciones/registrar_dispositivo.php`

## Módulos retirados

A petición del proyecto, esta versión ya no incluye:

- recibos o facturación;
- deudas o pagos;
- horarios de abastecimiento.

Por eso tampoco existen endpoints para esos módulos.

## Prueba rápida

Abre en el navegador:

`https://TUCUENTA.alwaysdata.net/api/estado.php`

Si el servidor y la base de datos están configurados, recibirás una respuesta JSON.
