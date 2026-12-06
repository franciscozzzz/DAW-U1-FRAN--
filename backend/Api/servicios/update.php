<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/request.php';
require_once __DIR__ . '/../../helpers/auth.php';

requireRole(['ADMIN_SISTEMA', 'ADMIN_SERVICIOS']);

// Recibe POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['ok' => false, 'message' => 'Método no permitido']);
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    jsonResponse(400, ['ok' => false, 'message' => 'ID de servicio no válido']);
}

$data = readJson();
$nombre = trim((string)($data['nombre'] ?? ''));
$descripcion = trim((string)($data['descripcion'] ?? ''));
$precio = round((float)($data['precio'] ?? -1), 2);
$duracion = (int)($data['duracion_minutos'] ?? -1);
$activo = (int)($data['activo'] ?? 1);

$errors = [];
if ($nombre === '') $errors['nombre'] = 'El nombre es obligatorio';
if ($descripcion === '') $errors['descripcion'] = 'La descripción es obligatoria';
if ($precio < 0) $errors['precio'] = 'El precio no puede ser negativo';
if ($duracion <= 0) $errors['duracion_minutos'] = 'La duración debe ser mayor a cero';
if (!in_array($activo, [0, 1], true)) $errors['activo'] = 'Estado no válido';

if (!empty($errors)) {
    jsonResponse(422, ['ok' => false, 'message' => 'Existen datos incorrectos', 'errors' => $errors]);
}

try {
    $pdo = getPDO();
    $stmtExiste = $pdo->prepare('SELECT id FROM servicios WHERE nombre = :nombre AND id <> :id LIMIT 1');
    $stmtExiste->execute([':nombre' => $nombre, ':id' => $id]);
    if ($stmtExiste->fetch()) {
        jsonResponse(409, ['ok' => false, 'message' => 'Ya existe otro servicio con ese nombre']);
    }

    $stmt = $pdo->prepare('UPDATE servicios SET nombre = :nombre, descripcion = :descripcion, precio = :precio, duracion_minutos = :duracion, activo = :activo WHERE id = :id');
    $stmt->execute([
        ':nombre' => $nombre, ':descripcion' => $descripcion, ':precio' => $precio, 
        ':duracion' => $duracion, ':activo' => $activo, ':id' => $id
    ]);

    $stmtRes = $pdo->prepare('SELECT * FROM servicios WHERE id = :id LIMIT 1');
    $stmtRes->execute([':id' => $id]);
    jsonResponse(200, ['ok' => true, 'message' => 'Servicio actualizado', 'data' => $stmtRes->fetch()]);

} catch (PDOException $e) {
    jsonResponse(500, ['ok' => false, 'message' => 'Error al actualizar servicio']);
}