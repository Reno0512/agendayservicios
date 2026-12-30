# Catálogo de La Guapería

La entrada pública local es /agenda/catalogo.php. El archivo carga Laravel 12 y la ruta GET de routes/api.php. La consulta usa el negocio yare, incluye solo servicios activos y permite precios y tiempos sin definir. No inserta citas.

La pantalla lee la configuración pública y los servicios en una petición a catalogo.php. El JSON es una plantilla para instalaciones nuevas. Editarlo no actualiza MariaDB. La versión actual publica una especialista y un turno por día.

Para una instalación nueva importa únicamente database/instalacion_inicial.sql en una base vacía. Consulta database/README.md para distinguir una instalación de una actualización.

## Entorno local

Usa los servicios Apache y MySQL de XAMPP. Desde esta carpeta puedes revisar las rutas con el comando siguiente.

    /Applications/XAMPP/xamppfiles/bin/php artisan route:list

La cuenta agenda_catalogo solo lee las columnas necesarias del catálogo y de la configuración pública. Las credenciales locales viven en .env y se excluyen de Git. Conserva composer.lock. Si reinstalas dependencias usa composer install y regenera el caché de descubrimiento con php artisan package:discover antes de servir la aplicación.

## Despliegue pendiente

En Hostinger coloca el backend fuera de la raíz pública, ajusta las rutas de catalogo.php y configura credenciales y clave propias del servidor. No publiques .env, archivos SQL ni el repositorio Git. La regla .htaccess de esta carpeta está pensada para Apache local.

## Registro de citas

Destino previsto de producción https://yare.laguaperia.com/ con la interfaz en la raíz y catalogo.php como entrada. Mantener las rutas relativas del manifiesto. Configurar el subdominio, certificado TLS y APP_URL en el servidor antes de publicar.

Los folios y las claves de reintento de database/reservas.sql ya están en el consolidado. La cuenta local también puede insertar clientes, citas y sus servicios y consultar los campos necesarios para detectar coincidencias y traslapes. No tiene permisos de edición o borrado. Adaptar las concesiones al usuario de producción.

POST a catalogo.php registra una solicitud. Solo aparta si se conocen fecha, hora y todas las duraciones. El navegador reutiliza el identificador del intento mientras se mantenga la misma solicitud en la página. No se verifican números por SMS ni se envían mensajes automáticos. Antes de exponer la escritura en internet, configurar límites de solicitudes persistentes, revisar permisos y preparar la gestión de cancelaciones.

El panel local está en http://localhost/agenda/panel. Para crear el acceso administrativo ejecuta database/herramientas/crear_admin_local.php desde una terminal. El comando pide usuario y contraseña, oculta la contraseña al escribirla y guarda un hash en usuarios.
