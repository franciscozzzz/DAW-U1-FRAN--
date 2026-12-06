<?php
declare(strict_types=1);

function obtenerSolicitudBloqueada(PDO $pdo, int $id): array|false
{
    $stmt = $pdo->prepare(
        'SELECT * FROM solicitudes_servicio WHERE id = :id LIMIT 1 FOR UPDATE'
    );
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

function registrarHistorial(
    PDO $pdo,
    int $solicitudId,
    int $usuarioId,
    ?string $estadoAnterior,
    string $estadoNuevo,
    ?string $comentario = null
): void {
    $stmt = $pdo->prepare(
        'INSERT INTO historial_solicitud
         (solicitud_id, usuario_id, estado_anterior, estado_nuevo, comentario)
         VALUES (:solicitud, :usuario, :anterior, :nuevo, :comentario)'
    );
    $stmt->execute([
        ':solicitud' => $solicitudId,
        ':usuario' => $usuarioId,
        ':anterior' => $estadoAnterior,
        ':nuevo' => $estadoNuevo,
        ':comentario' => $comentario
    ]);
}

function rollbackJson(PDO $pdo, int $status, string $message): never
{
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse($status, ['ok' => false, 'message' => $message]);
}

/* Solo permite el método HTTP indicado */
function requireMethod(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        jsonResponse(405, ['ok' => false, 'message' => 'Método no permitido']);
    }
}

/* Toma el id de la solicitud desde ?id= y valida que sea positivo */
function obtenerIdSolicitud(): int
{
    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(422, ['ok' => false, 'message' => 'Identificador de solicitud no válido']);
    }
    return $id;
}

/* Lee el cuerpo JSON si existe; si viene vacío devuelve [] */
function leerJsonOpcional(): array
{
    $raw = trim((string)file_get_contents('php://input'));
    if ($raw === '') {
        return [];
    }
    return readJson();
}

/* Texto opcional: devuelve null si viene vacío */
function textoOpcional(array $data, string $clave): ?string
{
    $texto = trim((string)($data[$clave] ?? ''));
    return $texto === '' ? null : $texto;
}