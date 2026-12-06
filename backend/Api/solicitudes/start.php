<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/request.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/solicitudes.php';

requireMethod('PATCH');
$user = requireRole(['ADMIN_SISTEMA', 'ADMIN_SERVICIOS']);
$id = obtenerIdSolicitud();

try {
    $pdo = getPDO();
    $pdo->beginTransaction();

    $solicitud = obtenerSolicitudBloqueada($pdo, $id);
    if (!$solicitud) {
        rollbackJson($pdo, 404, 'Solicitud no encontrada');
    }
    if ($solicitud['estado'] !== 'PROGRAMADA') {
        rollbackJson($pdo, 409, 'Solo se puede iniciar una solicitud programada');
    }

    $stmt = $pdo->prepare(
        "UPDATE solicitudes_servicio
         SET estado = 'EN_PROCESO', fecha_inicio = :fecha,
             administrador_id = :admin
         WHERE id = :id"
    );
    $stmt->execute([
        ':fecha' => date('Y-m-d H:i:s'),
        ':admin' => $user['id'],
        ':id' => $id
    ]);

    registrarHistorial($pdo, $id, (int)$user['id'], 'PROGRAMADA', 'EN_PROCESO', 'Atención iniciada');

    $pdo->commit();
    jsonResponse(200, ['ok' => true, 'message' => 'Atención iniciada']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(500, ['ok' => false, 'message' => 'No fue posible iniciar la atención']);
}