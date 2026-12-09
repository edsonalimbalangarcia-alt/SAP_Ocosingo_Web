SAP OCOSINGO - MAPA WEB SIN GOOGLE MAPS API

1. Ejecuta database/001_ubicacion_reportes.sql una sola vez en la base de datos agua.
2. La página usa Leaflet para mostrar el mapa y OpenStreetMap para los mosaicos.
3. La búsqueda de direcciones pasa por servicios/geocodificacion.php.
4. El usuario ve y escribe direcciones/referencias; latitud y longitud son internas.
5. El área se valida dos veces: en JavaScript y en PHP.
6. Para un despliegue de alto tráfico, cambia el proveedor de mosaicos/geocodificación o aloja uno propio. La configuración está centralizada en clases/conexion.php.
