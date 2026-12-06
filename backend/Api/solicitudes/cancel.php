<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/request.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/solicitudes.php';

requireMethod('PATCH');
$user = requireRole(['CLIENTE', 'ADMIN_SISTEMA', 'ADMIN_SERVICIOS']);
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

    if ($user['rol'] === 'CLIENTE') {
        $estadosPermitidos = ['SOLICITADA', 'AUTORIZADA'];
    } else {
        $estadosPermitidos = ['SOLICITADA', 'AUTORIZADA', 'PROGRAMADA'];
    }

    if ($user['rol'] === 'CLIENTE' && (int)$solicitud['usuario_id'] !== (int)$user['id']) {
        rollbackJson($pdo, 403, 'No puede cancelar esta solicitud');
    }

    if (!in_array($solicitud['estado'], $estadosPermitidos, true)) {
        rollbackJson($pdo, 409, 'La solicitud ya no puede cancelarse');
    }

    $estadoAnterior = (string)$solicitud['estado'];

    if ($user['rol'] === 'CLIENTE') {
        $stmt = $pdo->prepare(
            "UPDATE solicitudes_servicio SET estado = 'CANCELADA' WHERE id = :id"
        );
        $stmt->execute([':id' => $id]);
    } else {
        $stmt = $pdo->prepare(
            "UPDATE solicitudes_servicio
             SET estado = 'CANCELADA', administrador_id = :admin,
                 observaciones_admin = COALESCE(:comentario, observaciones_admin)
             WHERE id = :id"
        );
        $stmt->execute([':admin' => $user['id'], ':comentario' => $comentario, ':id' => $id]);
    }

    registrarHistorial(
        $pdo, $id, (int)$user['id'], $estadoAnterior, 'CANCELADA',
        $comentario ?? 'Solicitud cancelada'
    );

    $pdo->commit();
    jsonResponse(200, ['ok' => true, 'message' => 'Solicitud cancelada']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(500, ['ok' => false, 'message' => 'No fue posible cancelar la solicitud']);
}