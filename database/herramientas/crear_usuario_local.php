<?php
// Configura la cuenta que Laravel usa en la MariaDB local de XAMPP.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$raiz = dirname(__DIR__, 2);
$envRuta = $raiz.'/backend/.env';
if (!is_file($envRuta)) {
    throw new RuntimeException('No se encontró backend/.env');
}

$variables = [];
foreach (file($envRuta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
    $linea = trim($linea);
    if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) {
        continue;
    }
    [$clave, $valor] = explode('=', $linea, 2);
    $valor = trim(trim($valor), "'\"");
    $variables[trim($clave)] = $valor;
}

$contrasenaApp = $variables['DB_PASSWORD'] ?? '';
if ($contrasenaApp === '') {
    throw new RuntimeException('DB_PASSWORD está vacía en backend/.env');
}

$base = $variables['DB_DATABASE'] ?? 'agenda';
$pdo = new PDO(
    'mysql:unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;charset=utf8mb4',
    getenv('AGENDA_ADMIN_USER') ?: 'root',
    getenv('AGENDA_ADMIN_PASSWORD') ?: '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$valorSql = static fn (string $valor): string =>
    "'".str_replace(["\\", "'"], ["\\\\", "\\'"], $valor)."'";
$identificadorSql = static fn (string $valor): string =>
    chr(96).str_replace(chr(96), chr(96).chr(96), $valor).chr(96);

$cuenta = $valorSql('agenda_catalogo')."@'localhost'";
$pdo->exec("CREATE USER IF NOT EXISTS $cuenta IDENTIFIED BY ".$valorSql($contrasenaApp));
$pdo->exec("ALTER USER $cuenta IDENTIFIED BY ".$valorSql($contrasenaApp));
$esquema = $identificadorSql($base);

$permisos = [
    "SELECT (id,nombre,slug,moneda,zona,intervalo_min,descanso_min,dias_anticipacion,tema,logo) ON $esquema.negocios",
    "SELECT (id,negocio_id,nombre,asesoria_min) ON $esquema.categorias",
    "SELECT (id,negocio_id,nombre,telefono) ON $esquema.especialistas",
    "SELECT (id,negocio_id,usuario,password,rol), INSERT (negocio_id,usuario,password,rol) ON $esquema.usuarios",
    "UPDATE (usuario_id) ON $esquema.especialistas",
    "SELECT (negocio_id,especialista_id,dia_iso,apertura,cierre) ON $esquema.horarios",
    "SELECT ON $esquema.configuracion_publica",
    "SELECT (id,negocio_id,nombre,telefono), INSERT (negocio_id,nombre,telefono) ON $esquema.clientes",
    "SELECT (negocio_id,especialista_id,inicio_utc,fin_utc) ON $esquema.bloqueos",
    "SELECT (id,negocio_id,especialista_id,cliente_id,folio,estado,fecha_preferida,hora_preferida,inicio_utc,fin_utc,descanso_min,solicitud,creada_utc), INSERT (negocio_id,especialista_id,cliente_id,estado,fecha_preferida,hora_preferida,inicio_utc,fin_utc,descanso_min,creada_utc,folio,solicitud), UPDATE (estado,inicio_utc,fin_utc) ON $esquema.citas",
    "SELECT (id,negocio_id,cita_id,categoria_id,servicio_id,requiere_asesoria,minutos_reservados), INSERT (negocio_id,cita_id,categoria_id,servicio_id,requiere_asesoria,minutos_reservados) ON $esquema.cita_servicios",
    "SELECT (id,negocio_id,cita_id,importe,estado,referencia,registrado_utc), INSERT (negocio_id,cita_id,importe,estado,referencia,registrado_utc), UPDATE (estado) ON $esquema.anticipos",
    "SELECT (id,negocio_id,categoria_id,nombre,foto,precio,duracion_min,activo) ON $esquema.servicios",
];

$pdo->exec("REVOKE ALL PRIVILEGES, GRANT OPTION FROM $cuenta");
foreach ($permisos as $permiso) {
    $pdo->exec("GRANT $permiso TO $cuenta");
}

echo "agenda_catalogo quedó configurado. La contraseña se tomó de backend/.env y no se mostró.\n";
