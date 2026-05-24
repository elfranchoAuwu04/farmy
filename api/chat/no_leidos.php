<?php
/**
 * api/chat/no_leidos.php
 * Devuelve el total global de mensajes no leídos para el usuario actual.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

// Validar que exista sesión activa
if (empty($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'total' => 0, 'error' => 'Sesión no válida']);
    exit;
}

$miId = (int)$_SESSION['user_id'];

try {
    $pdo = getDB();

    // Contar todos los mensajes no leídos en conversaciones donde participe el usuario
    // y donde el remitente NO sea el propio usuario.
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM mensajes m
        JOIN conversaciones c ON c.id = m.conversacion_id
        WHERE (c.usuario_a = ? OR c.usuario_b = ?)
          AND m.remitente_id <> ?
          AND m.leido = FALSE
    ");
    
    $stmt->execute([$miId, $miId, $miId]);
    $totalUnread = (int)$stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'total'   => $totalUnread
    ]);

} catch (Exception $e) {
    error_log('chat/no_leidos: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'total'   => 0,
        'error'   => 'Error al obtener mensajes pendientes'
    ]);
}