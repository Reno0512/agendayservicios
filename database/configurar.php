<?php
// Importación local de una sola vez. No sustituye valores existentes.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$d = json_decode(file_get_contents(__DIR__.'/../laguaperia.json'), true, 512, JSON_THROW_ON_ERROR);
$db = new PDO('mysql:unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;dbname=agenda;charset=utf8mb4',
    getenv('AGENDA_DB_USER') ?: 'root', getenv('AGENDA_DB_PASSWORD') ?: '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__.'/configuracion.sql'));
$opciones = array_intersect_key($d, array_flip(['redes','avisos','anticipos','eleccionEnCita']));
unset($opciones['eleccionEnCita']['categoria'], $opciones['eleccionEnCita']['duracionInternaMin']);
$opciones['excepciones'] = (object) $d['agenda']['excepciones'];
$stmt = $db->prepare("INSERT INTO configuracion_publica (negocio_id, especialista_id, categoria_id, opciones)
 SELECT n.id, e.id, c.id, ? FROM negocios n
 JOIN especialistas e ON e.negocio_id=n.id
 JOIN categorias c ON c.negocio_id=n.id
 WHERE n.slug=? AND e.nombre=? AND c.nombre=?
 AND NOT EXISTS (SELECT 1 FROM configuracion_publica WHERE negocio_id=n.id)");
$stmt->execute([json_encode($opciones, JSON_THROW_ON_ERROR), $d['slug'], $d['especialistas'][0]['nombre'], $d['eleccionEnCita']['categoria']]);
echo 'Configuraciones agregadas: '.$stmt->rowCount().PHP_EOL;
