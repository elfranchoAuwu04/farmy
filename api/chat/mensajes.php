<?php
/**
 * api/chat/mensajes.php
 * GET ?con=<user_id>[&desde=<mensaje_id>]
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

$miId  = (int)$_SESSION['user_id'];
$conId = (int)($_GET['con']   ?? 0);
$desde = (int)($_GET['desde'] ?? 0);

if (!$conId || $conId === $miId) {
    echo json_encode(['error' => 'Parámetro inválido']); exit;
}

$a = min($miId, $conId);
$b = max($miId, $conId);

try {
    $pdo = getDB();

    // FIXED: prepared statements
    $stmtConv = $pdo->prepare(
        "SELECT id FROM conversaciones WHERE usuario_a = ? AND usuario_b = ?"
    );
    $stmtConv->execute([$a, $b]);
    $conv = $stmtConv->fetch(PDO::FETCH_ASSOC);

    if (!$conv) {
        $stmtNew = $pdo->prepare(
            "INSERT INTO conversaciones (usuario_a, usuario_b) VALUES (?, ?) RETURNING id"
        );
        $stmtNew->execute([$a, $b]);
        $convId = (int)$stmtNew->fetchColumn();
    } else {
        $convId = (int)$conv['id'];
    }

    // Marcar como leídos
    $stmtLeer = $pdo->prepare("
        UPDATE mensajes
        SET leido = TRUE
        WHERE conversacion_id = ? AND remitente_id = ? AND leido = FALSE
    ");
    $stmtLeer->execute([$convId, $conId]);

    // Traer mensajes (solo nuevos si ?desde= viene)
    if ($desde > 0) {
        $stmtMsgs = $pdo->prepare("
            SELECT id, remitente_id, contenido,
                   TO_CHAR(enviado_en AT TIME ZONE 'America/Bogota', 'HH12:MI AM') AS hora
            FROM   mensajes
            WHERE  conversacion_id = ? AND id > ?
            ORDER  BY enviado_en ASC
            LIMIT  200
        ");
        $stmtMsgs->execute([$convId, $desde]);
    } else {
        $stmtMsgs = $pdo->prepare("
            SELECT id, remitente_id, contenido,
                   TO_CHAR(enviado_en AT TIME ZONE 'America/Bogota', 'HH12:MI AM') AS hora
            FROM   mensajes
            WHERE  conversacion_id = ?
            ORDER  BY enviado_en ASC
            LIMIT  200
        ");
        $stmtMsgs->execute([$convId]);
    }
    $mensajes = $stmtMsgs->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'  => true,
        'conv_id'  => $convId,
        'mensajes' => $mensajes,
        'mi_id'    => $miId,
    ]);

} catch (Exception $e) {
    error_log('chat/mensajes: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al cargar mensajes']);
}
