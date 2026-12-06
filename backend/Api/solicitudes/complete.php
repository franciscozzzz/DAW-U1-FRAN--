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
$data = leerJsonOpcional();
$comentario = textoOpcional($data, 'observaciones');

try {
    $pdo = getPDO();
    $pdo->beginTransaction();

    $solicitud = obtenerSolicitudBloqueada($pdo, $id);
    if (!$solicitud) {
        rollbackJson($pdo, 404, 'Solicitud no encontrada');
    }
    if ($solicitud['estado'] !== 'EN_PROCESO') {
        rollbackJson($pdo, 409, 'Solo se puede completar una solicitud en proceso');
    }

    $stmt = $pdo->prepare(
        "UPDATE solicitudes_servicio
         SET estado = 'COMPLETADA', fecha_fin = :fecha,
             administrador_id = :admin,
             observaciones_admin = COALESCE(:comentario, observaciones_admin)
         WHERE id = :id"
    );
    $stmt->execute([
        ':fecha' => date('Y-m-d H:i:s'),
        ':admin' => $user['id'],
        ':comentario' => $comentario,
        ':id' => $id
    ]);

    registrarHistorial(
        $pdo, $id, (int)$user['id'], 'EN_PROCESO', 'COMPLETADA',
        $comentario ?? 'Servicio completado'
    );

    $pdo->commit();
    jsonResponse(200, ['ok' => true, 'message' => 'Servicio completado']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(500, ['ok' => false, 'message' => 'No fue posible completar la solicitud']);
}