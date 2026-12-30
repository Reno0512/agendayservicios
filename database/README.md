# Base de datos de La Guapería

## Instalación nueva en yare.laguaperia.com

1. Selecciona una base vacía en phpMyAdmin. Comprueba que no tenga tablas.
2. En Importar, selecciona solo database/instalacion_inicial.sql y ejecuta la importación.
3. Comprueba que haya 13 tablas y 11 servicios. Configura la conexión de Laravel con el nombre de base, usuario, contraseña y servidor asignados por el hosting. No copies el socket local de XAMPP.
4. Revisa los precios y horarios. La plantilla inicial incluye Clásicas a $450 MXN y 90 minutos internos para elegir la técnica al llegar.

El SQL contiene estructura, índices y datos de arranque. No crea la base, cuentas de servidor o usuarios de la aplicación. No incluye clientas ni citas. No es una copia de seguridad. Mantén la carpeta database fuera de la raíz pública en el hosting.

## Usuario local agenda_catalogo

La cuenta local se crea o se actualiza con php database/herramientas/crear_usuario_local.php. El comando obtiene DB_PASSWORD desde backend/.env, la misma credencial de conexión que Laravel. No muestra la contraseña ni la guarda en un SQL. Requiere permisos administrativos de MariaDB. En esta instalación local, root no tiene contraseña.

Los archivos permisos.sql y reservas.sql contienen concesiones históricas para XAMPP. El comando anterior es la forma vigente de crear y configurar la cuenta local. En Hostinger se usa el usuario que se crea en hPanel y se configura aparte en el .env de producción.

## Actualizaciones

Para una base ya instalada, respalda primero y aplica solo los cambios pendientes. No importes el consolidado encima de una instalación. MariaDB confirma automáticamente cambios de estructura y un error a mitad de la importación puede dejar tablas creadas.

Los antecedentes esquema.sql y configuracion.sql también están en ajustes como 001 y 002. El generador omite archivos anteriores a 010 y solo agrega migraciones nuevas numeradas desde ese valor. Los GRANT de permisos.sql y reservas.sql hacen referencia al usuario y la base de XAMPP. No los ejecutes en Hostinger. configurar.php sirve para el ajuste histórico de configuración local.

## Mantenimiento del archivo inicial

1. Guarda cada nuevo cambio de estructura en database/ajustes con un nombre ordenado, por ejemplo 010_nuevo_campo.sql. Los cambios se aplican en orden de nombre antes de los datos iniciales. Deja fuera los permisos y las credenciales.
2. Para cambios de los datos iniciales, actualiza laguaperia.json y, si cambian las columnas, el generador. No se exportan automáticamente los datos operativos de MariaDB.
3. Desde la raíz del proyecto ejecuta los comandos siguientes y guarda en Git el ajuste y el SQL regenerado.

```sh
/Applications/XAMPP/xamppfiles/bin/php database/generar.php
/Applications/XAMPP/xamppfiles/bin/php database/generar.php --verificar
```

La verificación compara archivos. Antes de publicar una versión, importa también en una base de prueba vacía. Para una instalación local nueva, instalar.php usa ese mismo consolidado y crea la base agenda en XAMPP. No lo ejecutes si agenda ya existe.

## Cómo leer las tablas

- **negocios** guarda la identidad y las reglas de cada negocio. Las tablas hijas llevan negocio_id. Las claves foráneas compuestas impiden asociar registros de negocios distintos. El servidor deberá autorizar y filtrar cada consulta según el negocio autenticado.
- **usuarios** da acceso al personal. **especialistas** identifica a quien atiende. **clientes** permite solicitar una cita sin cuenta ni teléfono obligatorio.
- **categorias** agrupa los **servicios**. Un importe o tiempo desconocido se guarda como NULL. La categoría Pestañas tendrá 90 en asesoria_min, tomado de eleccionEnCita.duracionInternaMin al importar el catálogo.
- **horarios** contiene turnos locales por especialista. El lunes es 1 y el domingo es 7. Sin turno, el día está cerrado. **bloqueos** excluye intervalos por ausencias o descansos.
- **citas** contiene una solicitud o reserva. **cita_servicios** vincula cada servicio elegido con la cita. Para elegir al llegar, guardar categoria_id, servicio_id nulo, requiere_asesoria verdadero y minutos_reservados 90. Al decidir, asignar la técnica y el precio final. Conservar el indicador como historial.
- **anticipos** registra importes y su verificación. **recordatorios** separa canal, persona y anticipación de 1440 o 60 minutos. El envío requiere integrar proveedores y permisos.

## De solicitud a reserva

La fecha y hora preferidas se interpretan en la zona del negocio. Una solicitud no ocupa agenda. Para reservar, confirmar todas las duraciones y convertir el intervalo a UTC. Los 15 minutos entre clientas se guardan aparte del tiempo de atención.

El servidor deberá iniciar una transacción y bloquear la fila de la especialista con SELECT FOR UPDATE. Revisar turnos, bloqueos y citas reservadas o confirmadas, incluido el descanso de la cita anterior y la nueva. Repetir la revisión al reagendar o ampliar una cita. Guardar y confirmar la transacción solo si cabe el intervalo. Usar el mismo bloqueo al crear ausencias. El esquema por sí solo no evita traslapes.

## Acceso al panel local

La pantalla del panel está en localhost/agenda/panel. El formulario usa una sesión protegida por Laravel. Para crear el acceso de Yare, define temporalmente AGENDA_PANEL_USER y AGENDA_PANEL_PASSWORD en la terminal y ejecuta php database/herramientas/crear_admin_local.php. La contraseña debe tener al menos 12 caracteres y se almacena como hash en usuarios. No se guarda en el repositorio.


## Primer acceso al panel

Desde la raíz del proyecto, ejecuta:

    /Applications/XAMPP/xamppfiles/bin/php database/herramientas/crear_admin_local.php

El comando solicita usuario y contraseña en la terminal. La contraseña se escribe sin mostrarse. El panel local está en http://localhost/agenda/panel. En Hostinger, configura por separado las credenciales de Laravel y el acceso administrativo de esa base.
