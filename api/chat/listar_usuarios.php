<?php
/**
 * api/chat/listar_usuarios.php
 * Devuelve la lista de usuarios con los que el usuario actual puede chatear,
 * junto con el conteo de mensajes no leídos de cada conversación.
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

$miId  = (int)$_SESSION['user_id'];
$miRol = $_SESSION['rol'] ?? 'operativo';

try {
    $pdo = getDB();

    // Traer todos los usuarios activos EXCEPTO yo mismo
    $stmt = $pdo->prepare("
        SELECT id, nombre, rol
        FROM   usuarios
        WHERE  activo = TRUE
          AND  id <> ?
        ORDER BY
          CASE rol WHEN 'admin' THEN 0 ELSE 1 END,
          nombre ASC
    ");
    $stmt->execute([$miId]);
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Para cada usuario, contar mensajes no leídos que me enviaron
    foreach ($usuarios as &$u) {
        $uid = (int)$u['id'];
        $a   = min($miId, $uid);
        $b   = max($miId, $uid);

        $nr = $pdo->query("
            SELECT COUNT(*) FROM mensajes m
            JOIN conversaciones c ON c.id = m.conversacion_id
            WHERE c.usuario_a = {$a} AND c.usuario_b = {$b}
              AND m.remitente_id = {$uid}
              AND m.leido = FALSE
        ")->fetchColumn();

        $u['no_leidos'] = (int)$nr;
    }
    unset($u);

    echo json_encode(['success' => true, 'usuarios' => $usuarios]);

} catch (Exception $e) {
    error_log('chat/listar_usuarios: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al listar usuarios']);
}