<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

try {
    $pdo = getPDO();

    // Función auxiliar para no repetir código
    function crearOActualizarUsuario($pdo, $usuario, $nombre, $password, $rol) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        $consulta = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = :usuario LIMIT 1');
        $consulta->execute([':usuario' => $usuario]);
        $existente = $consulta->fetch();

        if ($existente) {
            $sql = $pdo->prepare('UPDATE usuarios SET nombre = :nombre, password_hash = :password_hash, rol = :rol, activo = 1 WHERE usuario = :usuario');
        } else {
            $sql = $pdo->prepare('INSERT INTO usuarios(usuario, nombre, password_hash, rol, activo) VALUES(:usuario, :nombre, :password_hash, :rol, 1)');
        }
        
        $sql->execute([
            ':usuario' => $usuario,
            ':nombre' => $nombre,
            ':password_hash' => $passwordHash,
            ':rol' => $rol
        ]);
    }

    // 1. Usuario Administrador
    crearOActualizarUsuario($pdo, 'admin', 'Administrador Demo', '123456', 'Administrador');
    
    // 2. Usuario Alumno (Actividad 27 del PDF)
    crearOActualizarUsuario($pdo, 'alumno', 'Alumno de prueba', 'alumno2026', 'Usuario');

    echo "Usuarios creados/actualizados correctamente.\n";
} catch (Throwable $e) {
    echo "Error al crear el usuario: " . $e->getMessage() . "\n";
}