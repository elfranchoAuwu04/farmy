<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['error' => 'ID inválido']); exit; }

try {
    $pdo = getDB();

    $stmtF = $pdo->prepare("
        SELECT
          f.id,
          f.cliente,
          COALESCE(f.celular,    '')        AS celular,
          COALESCE(f.direccion,  '')        AS direccion,
          COALESCE(f.descripcion,'')        AS descripcion,
          COALESCE(f.metodo_pago,'efectivo') AS metodo_pago,
          f.total,
          COALESCE(f.subtotal_antes, f.total)  AS subtotal_antes,
          COALESCE(f.descuento_global, 0)      AS descuento_global,
          f.creado_en,
          f.actualizado_en,
          u.nombre AS cajero
        FROM facturas f
        LEFT JOIN usuarios u ON u.id = f.usuario_id
        WHERE f.id = ?
    ");
    $stmtF->execute([$id]);
    $factura = $stmtF->fetch(PDO::FETCH_ASSOC);

    if (!$factura) { echo json_encode(['error' => 'Factura no encontrada']); exit; }

    $stmtD = $pdo->prepare("
        SELECT
          fd.id AS detalle_id,
          fd.medicina_id,
          fd.cantidad,
          fd.precio_unit,
          fd.subtotal,
          COALESCE(fd.descuento, 0)              AS descuento,
          COALESCE(fd.descuento_habilitado, TRUE) AS descuento_habilitado,
          COALESCE(m.nombre, 'Producto eliminado') AS nombre,
          COALESCE(m.stock, 0) AS stock_actual
        FROM factura_detalle fd
        LEFT JOIN medicinas m ON m.id = fd.medicina_id
        WHERE fd.factura_id = ?
        ORDER BY fd.id ASC
    ");
    $stmtD->execute([$id]);
    $detalle = $stmtD->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'factura' => $factura,
        'detalle' => $detalle,
    ]);

} catch (PDOException $e) {
    error_log('Error detalle factura: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al obtener el detalle']);
}