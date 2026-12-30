<?php
// Construye el SQL sin conectar a MariaDB ni leer datos de clientes.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
function leer(string $ruta): string {
    $texto = file_get_contents(__DIR__.'/'.$ruta);
    if ($texto === false || trim($texto) === '') throw new RuntimeException($ruta);
    return trim($texto);
}
function literal(mixed $valor): string {
    if ($valor === null) return 'NULL';
    if (is_int($valor) || is_float($valor)) return (string)$valor;
    // Evitar diferencias entre los modos de escape de MySQL y MariaDB.
    if (str_contains($valor, "\\") || str_contains($valor, "\0")) {
        return 'CONVERT(0x'.bin2hex($valor).' USING utf8mb4)';
    }
    return "'".str_replace("'", "''", $valor)."'";
}
function fila(string $tabla, array $valores): string {
    return "INSERT INTO $tabla (".implode(', ',array_keys($valores)).") VALUES (".
        implode(', ',array_map('literal',array_values($valores))).");";
}
function jsonPublico($valor): string {
    return json_encode($valor, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

$partes = [
    "-- LA GUAPERÍA | Instalación completa solo en una base vacía.\n-- Archivo generado por database/generar.php. No editar directamente.",
    leer('esquema.sql'),
    leer('configuracion.sql')
];
// reservas.sql contiene también GRANT locales. Para una base nueva solo se necesita el ALTER.
$reservas = explode(';', leer('reservas.sql'), 2)[0].';';
$partes[] = str_replace('IF NOT EXISTS ', '', $reservas);
foreach (glob(__DIR__.'/ajustes/*.sql') as $ruta) {
    if (basename($ruta) < '010_') continue;
    $archivo = basename($ruta);
    $partes[] = "-- Ajuste: $archivo\n".leer('ajustes/'.$archivo);
}
foreach ($partes as $parte) {
    if (preg_match('/^\s*(GRANT|REVOKE|USE|CREATE (DATABASE|USER)|DROP DATABASE)\b/im',$parte)) {
        throw new RuntimeException('Separar los permisos del esquema de instalación.');
    }
}

$d = json_decode(leer('../laguaperia.json'), true, 512, JSON_THROW_ON_ERROR);
$agenda = $d['agenda'];
$asesoria = $d['eleccionEnCita'];
$datos = ['-- Datos iniciales de La Guapería', 'START TRANSACTION;'];
$datos[] = fila('negocios', [
    'id'=>1, 'nombre'=>$d['negocio'], 'slug'=>$d['slug'], 'zona'=>$agenda['zona'],
    'moneda'=>$d['moneda'], 'intervalo_min'=>$agenda['intervaloMin'],
    'descanso_min'=>$agenda['descansoMin'], 'dias_anticipacion'=>$agenda['diasAnticipacion'],
    'tema'=>jsonPublico($d['tema']), 'logo'=>'img/logo.png'
]);
$dias = ['lunes','martes','miércoles','jueves','viernes','sábado','domingo'];
foreach ($d['especialistas'] as $i=>$persona) {
    $datos[] = fila('especialistas', ['id'=>$i+1,'negocio_id'=>1,
        'nombre'=>$persona['nombre'],'telefono'=>$persona['telefono']]);
    foreach ($dias as $j=>$dia) {
        $turno = $agenda['semana'][$dia];
        if ($turno === null) continue;
        $datos[] = fila('horarios',['negocio_id'=>1,'especialista_id'=>$i+1,
            'dia_iso'=>$j+1,'apertura'=>$turno[0],'cierre'=>$turno[1]]);
    }
}

$categorias = [];
foreach ($d['servicios'] as $servicio) {
    $categoria = $servicio['categoria'];
    if (!isset($categorias[$categoria])) {
        $categorias[$categoria] = count($categorias)+1;
        $datos[] = fila('categorias',['id'=>$categorias[$categoria],'negocio_id'=>1,
            'nombre'=>$categoria, 'asesoria_min'=>$categoria === $asesoria['categoria'] ? $asesoria['duracionInternaMin'] : null]);
    }
    $datos[] = fila('servicios',['negocio_id'=>1,'categoria_id'=>$categorias[$categoria],
        'nombre'=>$servicio['nombre'],'precio'=>$servicio['precioMXN'] ?? null,
        'duracion_min'=>$servicio['duracionMin'] ?? null,'foto'=>$servicio['foto'] ?? null]);
}
$opciones = array_intersect_key($d,array_flip(['redes','avisos','anticipos','eleccionEnCita']));
unset($opciones['eleccionEnCita']['categoria'],$opciones['eleccionEnCita']['duracionInternaMin']);
$opciones['excepciones'] = (object)$agenda['excepciones'];
$datos[] = fila('configuracion_publica',['negocio_id'=>1,'especialista_id'=>1,
    'categoria_id'=>$categorias[$asesoria['categoria']], 'opciones'=>jsonPublico($opciones)]);
$datos[] = 'COMMIT;';
$partes[] = implode("\n",$datos);
$sql = implode("\n\n",$partes)."\n";
$destino = __DIR__.'/instalacion_inicial.sql';
if (in_array('--verificar',$argv,true)) {
    if (!is_file($destino) || file_get_contents($destino) !== $sql) {
        fwrite(STDERR,"Regenera instalacion_inicial.sql con php database/generar.php\n");
        exit(1);
    }
    echo "SQL actualizado.\n";
} else {
    if (file_put_contents($destino,$sql,LOCK_EX) !== strlen($sql)) exit(1);
    echo "SQL generado.\n";
}
