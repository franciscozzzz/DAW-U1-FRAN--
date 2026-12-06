<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/request.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/solicitudes.php';

requireMethod('GET');
$user = requireRole(['CLIENTE', 'ADMIN_SISTEMA', 'ADMIN_SERVICIOS']);
$id = obtenerIdSolicitud();

try {
    $pdo = getPDO();

    $stmt = $pdo->prepare('SELECT usuario_id FROM solicitudes_servicio WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $solicitud = $stmt->fetch();

    if (!$solicitud) {
        jsonResponse(404, ['ok' => false, 'message' => 'Solicitud no encontrada']);
    }

    if ($user['rol'] === 'CLIENTE' && (int)$solicitud['usuario_id'] !== (int)$user['id']) {
        jsonResponse(403, ['ok' => false, 'message' => 'No puede consultar esta solicitud']);
    }

    $stmt = $pdo->prepare(
        'SELECT h.id, h.estado_anterior, h.estado_nuevo,
                h.comentario, h.fecha, u.nombre AS usuario
         FROM historial_solicitud h
         INNER JOIN usuarios u ON u.id = h.usuario_id
         WHERE h.solicitud_id = :id
         ORDER BY h.id ASC'
    );
    $stmt->execute([':id' => $id]);
    jsonResponse(200, ['ok' => true, 'data' => $stmt->fetchAll()]);
} catch (Throwable $e) {
    jsonResponse(500, ['ok' => false, 'message' => 'No fue posible consultar el historial']);
}