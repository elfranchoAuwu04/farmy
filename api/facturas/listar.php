<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

try {
    $pdo  = getDB();
    $stmt = $pdo->query("
        SELECT
          f.id,
          f.cliente,
          COALESCE(f.celular,    '')         AS celular,
          COALESCE(f.metodo_pago,'efectivo') AS metodo_pago,
          f.total,
          COALESCE(f.subtotal_antes, f.total) AS subtotal_antes,
          COALESCE(f.descuento_global, 0)     AS descuento_global,
          f.creado_en,
          f.actualizado_en,
          u.nombre AS cajero,
          (SELECT COUNT(*) FROM factura_detalle fd WHERE fd.factura_id = f.id) AS items
        FROM facturas f
        LEFT JOIN usuarios u ON u.id = f.usuario_id
        ORDER BY f.creado_en DESC
    ");

    echo json_encode([
        'success'  => true,
        'facturas' => $stmt->fetchAll(PDO::FETCH_ASSOC),
    ]);

} catch (PDOException $e) {
    error_log('Error listar facturas: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error al obtener facturas']);
}