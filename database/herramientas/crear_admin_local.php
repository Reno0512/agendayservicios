<?php
// Crea o actualiza el acceso de Yare desde una terminal interactiva.
if (PHP_SAPI !== 'cli' || !defined('STDIN') || !function_exists('shell_exec')) {
    http_response_code(404);
    exit;
}

fwrite(STDOUT, 'Usuario administrativo: ');
$usuario = trim((string) fgets(STDIN));
if ($usuario === '' || strlen($usuario) > 100) {
    throw new RuntimeException('Escribe un usuario de hasta 100 caracteres.');
}

$leerSecreto = static function (string $mensaje): string {
    fwrite(STDOUT, $mensaje);
    shell_exec('stty -echo');
    try {
        $valor = trim((string) fgets(STDIN));
    } finally {
        shell_exec('stty echo');
        fwrite(STDOUT, PHP_EOL);
    }
    return $valor;
};
$contrasena = $leerSecreto('Contraseña nueva (12 caracteres mínimo): ');
$confirmacion = $leerSecreto('Confirma la contraseña: ');
if (strlen($contrasena) < 12 || !hash_equals($contrasena, $confirmacion)) {
    throw new RuntimeException('La contraseña debe tener 12 caracteres y ambas entradas deben coincidir.');
}

$pdo = new PDO(
    'mysql:unix_socket=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock;dbname=agenda;charset=utf8mb4',
    getenv('AGENDA_ADMIN_USER') ?: 'root',
    getenv('AGENDA_ADMIN_PASSWORD') ?: '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$negocio = $pdo->query("SELECT id FROM negocios WHERE slug='yare'")->fetchColumn();
if (!$negocio) {
    throw new RuntimeException('No se encontró el negocio con slug yare.');
}

$hash = password_hash($contrasena, PASSWORD_DEFAULT);
$pdo->beginTransaction();
try {
    $consulta = $pdo->prepare('SELECT id FROM usuarios WHERE negocio_id=? AND usuario=?');
    $consulta->execute([$negocio, $usuario]);
    $id = $consulta->fetchColumn();
    if ($id) {
        $actualizar = $pdo->prepare('UPDATE usuarios SET password=?, rol=? WHERE id=? AND negocio_id=?');
        $actualizar->execute([$hash, 'administrador', $id, $negocio]);
    } else {
        $agregar = $pdo->prepare('INSERT INTO usuarios (negocio_id,usuario,password,rol) VALUES (?,?,?,?)');
        $agregar->execute([$negocio, $usuario, $hash, 'administrador']);
        $id = $pdo->lastInsertId();
    }
    $enlazar = $pdo->prepare('UPDATE especialistas SET usuario_id=? WHERE negocio_id=? AND nombre=?');
    $enlazar->execute([$id, $negocio, 'Yare Cas']);
    $pdo->commit();
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}
unset($contrasena, $confirmacion);
echo "Acceso administrativo guardado. La contraseña se almacenó como hash.\n";
