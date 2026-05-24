<?php
/**
 * api/facturas/crear.php
 * POST JSON:
 * {
 *   csrf_token,
 *   cliente, celular, direccion, descripcion, metodo_pago,
 *   descuento_global,
 *   items: [{ medicina_id, cantidad, descuento, descuento_habilitado }]
 * }
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// FIXED: Verificar token CSRF
csrfVerificar();

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['items']) || !is_array($input['items'])) {
    echo json_encode(['error' => 'Datos inválidos: se requiere al menos un ítem']);
    exit;
}

// ── Campos del cliente ──────────────────────────────────────
$cliente         = trim($input['cliente']     ?? 'Cliente general');
$celular         = trim($input['celular']     ?? '');
$direccion       = trim($input['direccion']   ?? '');
$descripcion     = trim($input['descripcion'] ?? '');
$metodoPago      = trim($input['metodo_pago'] ?? 'efectivo');
$descuentoGlobal = max(0, min(100, (float)($input['descuento_global'] ?? 0)));
$items           = $input['items'];

$metodosValidos = ['efectivo', 'tarjeta', 'transferencia'];
if (!in_array($metodoPago, $metodosValidos, true)) {
    echo json_encode(['error' => 'Método de pago inválido']);
    exit;
}

foreach ($items as $item) {
    if (empty($item['medicina_id']) || empty($item['cantidad']) || (int)$item['cantidad'] < 1) {
        echo json_encode(['error' => 'Ítem inválido']);
        exit;
    }
    $desc = (float)($item['descuento'] ?? 0);
    if ($desc < 0 || $desc > 100) {
        echo json_encode(['error' => 'Descuento por ítem fuera de rango']);
        exit;
    }
}

try {
    $pdo = getDB();

    // ── Paso 1: validar stock y calcular ───────────────────
    $detalles      = [];
    $subtotalBruto = 0;

    foreach ($items as $item) {
        $mid       = (int)$item['medicina_id'];
        $cantidad  = (int)$item['cantidad'];
        $descItem  = max(0, min(100, (float)($item['descuento'] ?? 0)));
        $descHabil = isset($item['descuento_habilitado'])
                     ? (bool)$item['descuento_habilitado']
                     : true;

        // FIXED: prepared statement en lugar de interpolación directa
        $stmtMed = $pdo->prepare(
            "SELECT id, nombre, precio, stock FROM medicinas WHERE id = ?"
        );
        $stmtMed->execute([$mid]);
        $row = $stmtMed->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            echo json_encode(['error' => "Medicina ID {$mid} no encontrada"]);
            exit;
        }
        if ((int)$row['stock'] < $cantidad) {
            $nombre = htmlspecialchars($row['nombre']);
            echo json_encode(['error' => "Stock insuficiente para \"{$nombre}\" (disponible: {$row['stock']})"]);
            exit;
        }

        $descAplicado  = $descHabil ? $descItem : 0;
        $precioBase    = (float)$row['precio'];
        $precioConDesc = round($precioBase * (1 - $descAplicado / 100), 2);
        $subtotalItem  = round($precioConDesc * $cantidad, 2);
        $subtotalBruto += round($precioBase * $cantidad, 2);

        $detalles[] = [
            'medicina_id'          => $mid,
            'nombre'               => $row['nombre'],
            'cantidad'             => $cantidad,
            'precio_unit'          => $precioBase,
            'descuento'            => $descAplicado,
            'descuento_habilitado' => $descHabil,
            'subtotal'             => $subtotalItem,
        ];
    }

    $sumaSubtotales = array_sum(array_column($detalles, 'subtotal'));
    $totalFinal     = round($sumaSubtotales * (1 - $descuentoGlobal / 100), 2);

    // ── Paso 2: transacción ─────────────────────────────────
    $pdo->beginTransaction();

    // FIXED: INSERT con prepared statement completo
    $stmtFactura = $pdo->prepare("
        INSERT INTO facturas
               (cliente, celular, direccion, descripcion, metodo_pago,
                usuario_id, subtotal_antes, descuento_global, total, creado_en)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        RETURNING id
    ");
    $stmtFactura->execute([
        $cliente, $celular, $direccion, $descripcion, $metodoPago,
        (int)$_SESSION['user_id'], $sumaSubtotales, $descuentoGlobal, $totalFinal,
    ]);
    $facturaId = (int)$stmtFactura->fetchColumn();

    if (!$facturaId) throw new Exception('No se pudo crear la factura');

    $stmtDetalle = $pdo->prepare("
        INSERT INTO factura_detalle
               (factura_id, medicina_id, cantidad, precio_unit, descuento, descuento_habilitado, subtotal)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmtStock = $pdo->prepare("
        UPDATE medicinas
        SET    stock = stock - ?
        WHERE  id = ? AND stock >= ?
    ");

    foreach ($detalles as $d) {
        $stmtDetalle->execute([
            $facturaId, $d['medicina_id'], $d['cantidad'],
            $d['precio_unit'], $d['descuento'],
            $d['descuento_habilitado'] ? 1 : 0,
            $d['subtotal'],
        ]);

        $stmtStock->execute([$d['cantidad'], $d['medicina_id'], $d['cantidad']]);
        if ($stmtStock->rowCount() === 0) {
            throw new Exception("Stock insuficiente para \"{$d['nombre']}\" al confirmar");
        }
    }

    $pdo->commit();

    echo json_encode([
        'success'          => true,
        'factura_id'       => $facturaId,
        'subtotal_antes'   => $sumaSubtotales,
        'descuento_global' => $descuentoGlobal,
        'total'            => $totalFinal,
        'cliente'          => $cliente,
        'celular'          => $celular,
        'direccion'        => $direccion,
        'descripcion'      => $descripcion,
        'metodo_pago'      => $metodoPago,
        'detalles'         => $detalles,
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Error crear factura: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al procesar la factura: ' . $e->getMessage()]);
}
