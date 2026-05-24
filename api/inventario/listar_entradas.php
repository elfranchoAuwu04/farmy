<?php
/**
 * api/inventario/listar_entradas.php
 * GET ?medicina_id=X   → entradas de una medicina
 * GET ?page=1&limit=50 → todas las entradas paginadas
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');
requiereAdmin();

$medicina_id = filter_var($_GET['medicina_id'] ?? null, FILTER_VALIDATE_INT);
$page        = max(1, (int)($_GET['page']  ?? 1));
$limit       = min(100, max(10, (int)($_GET['limit'] ?? 50)));
$offset      = ($page - 1) * $limit;

try {
    $pdo = getDB();

    $where  = $medicina_id ? "WHERE e.medicina_id = $medicina_id" : '';

    $total = (int)$pdo->query("
        SELECT COUNT(*) FROM entradas_inventario e $where
    ")->fetchColumn();

    $stmt = $pdo->query("
        SELECT
            e.id, e.tipo, e.cajas, e.tabletas_caja, e.unidades_tab,
            e.unidades, e.costo_caja, e.costo_total,
            e.num_factura_compra, e.lote_proveedor,
            e.fecha_vencimiento, e.notas,
            e.creado_en,
            m.id   AS medicina_id,
            m.nombre AS medicina,
            m.tabletas_por_caja, m.unidades_por_tableta,
            u.nombre AS usuario,
            p.nombre AS proveedor
        FROM entradas_inventario e
        LEFT JOIN medicinas   m ON e.medicina_id  = m.id
        LEFT JOIN usuarios    u ON e.usuario_id   = u.id
        LEFT JOIN proveedores p ON e.proveedor_id = p.id
        $where
        ORDER BY e.creado_en DESC
        LIMIT $limit OFFSET $offset
    ");
    $entradas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'  => true,
        'entradas' => $entradas,
        'total'    => $total,
        'page'     => $page,
        'limit'    => $limit,
        'pages'    => (int)ceil($total / $limit),
    ]);

} catch (PDOException $e) {
    error_log('listar_entradas: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al obtener el historial de entradas.']);
}
