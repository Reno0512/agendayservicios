<?php
// Solo se ejecuta desde la terminal de XAMPP, nunca desde el navegador.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$esquema = file_get_contents(__DIR__.'/instalacion_inicial.sql');
if (!$esquema) throw new RuntimeException('Falta el SQL de instalación.');
$db = new PDO('mysql:unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;charset=utf8mb4',
    getenv('AGENDA_DB_USER') ?: 'root', getenv('AGENDA_DB_PASSWORD') ?: '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

// CREATE DATABASE falla si ya existe. No reemplazar una instalación anterior.
$db->exec('CREATE DATABASE agenda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$db->exec('USE agenda');
$db->exec($esquema);
echo "Base agenda instalada con la estructura y los datos iniciales.\n";
