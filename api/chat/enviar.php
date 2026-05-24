<?php
/**
 * api/chat/enviar.php
 * POST JSON { csrf_token, destinatario_id, contenido }
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Método no permitido']); exit;
}

// FIXED: CSRF
csrfVerificar();

$input = json_decode(file_get_contents('php://input'), true);

$miId      = (int)$_SESSION['user_id'];
$destId    = (int)($input['destinatario_id'] ?? 0);
$contenido = trim($input['contenido'] ?? '');

if (!$destId || !$contenido || $destId === $miId) {
    echo json_encode(['error' => 'Datos inválidos']); exit;
}
if (mb_strlen($contenido) > 1000) {
    echo json_encode(['error' => 'Mensaje demasiado largo (máx 1000 caracteres)']); exit;
}

$a = min($miId, $destId);
$b = max($miId, $destId);

try {
    $pdo = getDB();

    // FIXED: prepared statements en lugar de interpolación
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

    $stmtMsg = $pdo->prepare(
        "INSERT INTO mensajes (conversacion_id, remitente_id, contenido)
         VALUES (?, ?, ?) RETURNING id"
    );
    $stmtMsg->execute([$convId, $miId, $contenido]);
    $msgId = (int)$stmtMsg->fetchColumn();

    echo json_encode(['success' => true, 'mensaje_id' => $msgId]);

} catch (Exception $e) {
    error_log('chat/enviar: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al enviar mensaje']);
}
