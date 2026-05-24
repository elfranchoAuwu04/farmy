<?php
/**
 * api/facturas/editar.php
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

csrfVerificar();

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['error' => 'JSON inválido']);
    exit;
}

$facturaId       = (int)($input['id'] ?? 0);
$cliente         = trim($input['cliente'] ?? '');
$celular         = trim($input['celular'] ?? '');
$direccion       = trim($input['direccion'] ?? '');
$descripcion     = trim($input['descripcion'] ?? '');
$metodoPago      = trim($input['metodo_pago'] ?? 'efectivo');
$descuentoGlobal = max(0, min(100, (float)($input['descuento_global'] ?? 0)));
$items           = $input['items'] ?? [];

if (!$facturaId) {
    echo json_encode(['error' => 'ID de factura inválido']);
    exit;
}
if (empty($items) || !is_array($items)) {
    echo json_encode(['error' => 'Se requiere al menos un ítem']);
    exit;
}
if (!in_array($metodoPago, ['efectivo', 'tarjeta', 'transferencia'], true)) {
    echo json_encode(['error' => 'Método de pago inválido']);
    exit;
}

try {
    $pdo = getDB();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // SOLUCIÓN PARA NEON: Forzar emulación de prepares
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);

    // ── Verificar que la factura exista (fuera de transacción) ──
    $stmtExiste = $pdo->prepare("SELECT id FROM facturas WHERE id = ?");
    $stmtExiste->execute([$facturaId]);
    if (!$stmtExiste->fetch()) {
        echo json_encode(['error' => 'Factura no encontrada']);
        exit;
    }

    // ── Pre-calcular ítems ANTES de abrir transacción ───────────
    $detalles      = [];
    $subtotalBruto = 0;

    // Se prepara una sola vez, fuera del bucle
    $stmtMed = $pdo->prepare("SELECT nombre, precio, stock FROM medicinas WHERE id = ?");

    foreach ($items as $item) {
        $mid       = (int)($item['medicina_id'] ?? 0);
        $cantidad  = (int)($item['cantidad'] ?? 0);
        $descItem  = max(0, min(100, (float)($item['descuento'] ?? 0)));
        $descHabil = isset($item['descuento_habilitado']) ? (bool)$item['descuento_habilitado'] : true;

        if (!$mid || $cantidad < 1) continue;

        $stmtMed->execute([$mid]);
        $row = $stmtMed->fetch(PDO::FETCH_ASSOC);
        if (!$row) continue;

        $descAplicado  = $descHabil ? $descItem : 0;
        $precioBase    = (float)$row['precio'];
        $subtotalItem  = round($precioBase * (1 - $descAplicado / 100) * $cantidad, 2);
        $subtotalBruto += round($precioBase * $cantidad, 2);

        $detalles[] = [
            'medicina_id'          => $mid,
            'nombre'               => $row['nombre'],
            'cantidad'             => $cantidad,
            'precio_unit'          => $precioBase,
            'descuento'            => $descAplicado,
            'descuento_habilitado' => $descHabil,
            'subtotal'             => $subtotalItem,
            'stock_disponible'     => (int)$row['stock'],
        ];
    }

    if (empty($detalles)) {
        echo json_encode(['error' => 'Se requiere al menos un ítem válido']);
        exit;
    }

    $sumaSubtotales = array_sum(array_column($detalles, 'subtotal'));
    $totalFinal     = round($sumaSubtotales * (1 - $descuentoGlobal / 100), 2);

    // ── TRANSACCIÓN ─────────────────────────────────────────────
    $pdo->beginTransaction();

    // 1. Recuperar ítems anteriores y restaurar su stock
    $stmtViejos = $pdo->prepare("SELECT medicina_id, cantidad FROM factura_detalle WHERE factura_id = ?");
    $stmtViejos->execute([$facturaId]);
    $itemsAnteriores = $stmtViejos->fetchAll(PDO::FETCH_ASSOC);

    $stmtRestaurarStock = $pdo->prepare("UPDATE medicinas SET stock = stock + ? WHERE id = ?");
    foreach ($itemsAnteriores as $ia) {
        if (!$ia['medicina_id']) continue;
        $stmtRestaurarStock->execute([$ia['cantidad'], $ia['medicina_id']]);
    }

    // 2. Borrar detalle anterior
    $pdo->prepare("DELETE FROM factura_detalle WHERE factura_id = ?")->execute([$facturaId]);

    // 3. Insertar nuevos ítems y descontar stock
    $stmtStock = $pdo->prepare("UPDATE medicinas SET stock = stock - ? WHERE id = ? AND stock >= ?");
    $stmtDetalle = $pdo->prepare("
        INSERT INTO factura_detalle
            (factura_id, medicina_id, cantidad, precio_unit, descuento, descuento_habilitado, subtotal)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($detalles as $d) {
        $stmtStock->execute([$d['cantidad'], $d['medicina_id'], $d['cantidad']]);

        if ($stmtStock->rowCount() === 0) {
            $pdo->rollBack();
            echo json_encode([
                'error' => "Stock insuficiente para «{$d['nombre']}». Disponible: {$d['stock_disponible']}, solicitado: {$d['cantidad']}."
            ]);
            exit;
        }

        $stmtDetalle->execute([
            $facturaId,
            $d['medicina_id'],
            $d['cantidad'],
            $d['precio_unit'],
            $d['descuento'],
            $d['descuento_habilitado'] ? '1' : '0',
            $d['subtotal'],
        ]);
    }

    // 4. Actualizar cabecera de la factura
    $pdo->prepare("
        UPDATE facturas SET
            cliente          = ?,
            celular          = ?,
            direccion        = ?,
            descripcion      = ?,
            metodo_pago      = ?,
            subtotal_antes   = ?,
            descuento_global = ?,
            total            = ?,
            actualizado_en   = NOW()
        WHERE id = ?
    ")->execute([
        $cliente ?: 'Cliente general',
        $celular,
        $direccion,
        $descripcion,
        $metodoPago,
        $sumaSubtotales,
        $descuentoGlobal,
        $totalFinal,
        $facturaId,
    ]);

    $pdo->commit();

    echo json_encode([
        'success'    => true,
        'factura_id' => $facturaId,
        'total'      => $totalFinal,
    ]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        try { $pdo->rollBack(); } catch (Throwable $ignored) {}
    }

    error_log(sprintf('Error editar factura [id=%d]: %s en %s:%d', $facturaId, $e->getMessage(), $e->getFile(), $e->getLine()));
    
    // Aquí nos aseguramos de que incluso si falla en el servidor, responda con JSON y no tire el JS al "catch"
    echo json_encode(['error' => 'Error al editar la factura: ' . $e->getMessage()]);
}