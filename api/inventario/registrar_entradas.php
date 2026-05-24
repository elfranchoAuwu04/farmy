<?php
/**
 * api/inventario/registrar_entrada.php
 * POST FormData:
 *   medicina_id, tipo (compra|ajuste|devolucion),
 *   cajas (opcional), tabletas_caja (opcional), unidades_tab (opcional),
 *   unidades (requerido si no hay cajas o si es ajuste/devolucion),
 *   costo_caja (opcional), proveedor_id (opcional),
 *   num_factura_compra (opcional), lote_proveedor (opcional),
 *   fecha_vencimiento (opcional), notas (opcional)
 */
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json');
requiereAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

csrfVerificar();

// ── Campos ────────────────────────────────────────────────────
$medicina_id   = filter_var($_POST['medicina_id']  ?? null, FILTER_VALIDATE_INT);
$tipo          = trim($_POST['tipo']               ?? 'compra');
$cajas         = filter_var($_POST['cajas']        ?? null, FILTER_VALIDATE_INT);
$tabletas_caja = filter_var($_POST['tabletas_caja'] ?? null, FILTER_VALIDATE_INT);
$unidades_tab  = filter_var($_POST['unidades_tab'] ?? null, FILTER_VALIDATE_INT);
$unidades_man  = filter_var($_POST['unidades']     ?? null, FILTER_VALIDATE_INT);
$costo_caja    = filter_var($_POST['costo_caja']   ?? null, FILTER_VALIDATE_FLOAT);
$proveedor_id  = filter_var($_POST['proveedor_id'] ?? null, FILTER_VALIDATE_INT);
$num_fac       = trim($_POST['num_factura_compra'] ?? '');
$lote_prov     = trim($_POST['lote_proveedor']     ?? '');
$fecha_venc    = trim($_POST['fecha_vencimiento']   ?? '');
$notas         = trim($_POST['notas']              ?? '');

// ── Validaciones ──────────────────────────────────────────────
if (!$medicina_id) {
    echo json_encode(['error' => 'Debes seleccionar una medicina.']); exit;
}
$tiposValidos = ['compra', 'ajuste', 'devolucion'];
if (!in_array($tipo, $tiposValidos)) {
    echo json_encode(['error' => 'Tipo de entrada inválido.']); exit;
}
if ($fecha_venc && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_venc)) {
    echo json_encode(['error' => 'Fecha de vencimiento inválida.']); exit;
}

// Normalizar: cajas y tabletas/unidades solo si vienen > 0
$cajas         = ($cajas && $cajas > 0)               ? $cajas         : null;
$tabletas_caja = ($tabletas_caja && $tabletas_caja > 0) ? $tabletas_caja : null;
$unidades_tab  = ($unidades_tab  && $unidades_tab  > 0) ? $unidades_tab  : null;
$costo_caja    = ($costo_caja    && $costo_caja    > 0) ? $costo_caja    : null;

try {
    $pdo = getDB();

    // Verificar medicina
    $stmtMed = $pdo->prepare("
        SELECT id, stock, tabletas_por_caja, unidades_por_tableta, nombre
        FROM medicinas WHERE id = ?
    ");
    $stmtMed->execute([$medicina_id]);
    $med = $stmtMed->fetch(PDO::FETCH_ASSOC);
    if (!$med) {
        echo json_encode(['error' => 'Medicina no encontrada.']); exit;
    }

    // Usar estructura de la medicina si no se especificó en el request
    $tabCaja = $tabletas_caja ?? $med['tabletas_por_caja'];
    $unidTab = $unidades_tab  ?? $med['unidades_por_tableta'];

    // ── Calcular unidades totales ─────────────────────────────
    $unidades = 0;
    if ($cajas) {
        $unidPorCaja = ($tabCaja && $unidTab) ? $tabCaja * $unidTab
                     : ($tabCaja ? $tabCaja : null);
        if (!$unidPorCaja) {
            echo json_encode(['error' =>
                'Esta medicina no tiene estructura de caja definida. Define tabletas/caja o ingresa unidades directamente.'
            ]); exit;
        }
        $unidades = $cajas * $unidPorCaja;
    } elseif ($unidades_man && $unidades_man > 0) {
        $unidades = $unidades_man;
    } else {
        echo json_encode(['error' =>
            'Debes indicar la cantidad de cajas o el número de unidades a ingresar.'
        ]); exit;
    }

    if ($unidades <= 0) {
        echo json_encode(['error' => 'La cantidad ingresada debe ser mayor a 0.']); exit;
    }

    // Para devolución, el stock decrece
    $delta = $tipo === 'devolucion' ? -$unidades : $unidades;

    // Verificar que no quede stock negativo en devoluciones
    if ($tipo === 'devolucion' && ((int)$med['stock'] + $delta) < 0) {
        echo json_encode(['error' =>
            "No puedes devolver más unidades de las que hay en stock (stock actual: {$med['stock']})."
        ]); exit;
    }

    $costo_total = ($cajas && $costo_caja) ? $cajas * $costo_caja
                 : ((!$cajas && $costo_caja) ? $costo_caja : null);

    $pdo->beginTransaction();

    // Registrar entrada
    $stmtEnt = $pdo->prepare("
        INSERT INTO entradas_inventario
               (medicina_id, usuario_id, tipo,
                cajas, tabletas_caja, unidades_tab, unidades,
                costo_caja, costo_total,
                proveedor_id, num_factura_compra, lote_proveedor,
                fecha_vencimiento, notas, creado_en)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        RETURNING id
    ");
    $stmtEnt->execute([
        $medicina_id, (int)$_SESSION['user_id'], $tipo,
        $cajas, $tabCaja, $unidTab, $unidades,
        $costo_caja, $costo_total,
        $proveedor_id ?: null,
        $num_fac   ?: null,
        $lote_prov ?: null,
        $fecha_venc ?: null,
        $notas     ?: null,
    ]);
    $entradaId = $stmtEnt->fetchColumn();

    // Actualizar stock de la medicina
    $stmtUpd = $pdo->prepare("
        UPDATE medicinas SET stock = stock + ?
        " . ($fecha_venc ? ", fecha_vencimiento = ?" : "") . "
        WHERE id = ?
    ");
    $params = $fecha_venc
        ? [$delta, $fecha_venc, $medicina_id]
        : [$delta, $medicina_id];
    $stmtUpd->execute($params);

    $pdo->commit();

    // Leer stock actualizado
    $stockNuevo = (int)$pdo->query("SELECT stock FROM medicinas WHERE id = $medicina_id")->fetchColumn();

    echo json_encode([
        'success'    => true,
        'entrada_id' => $entradaId,
        'unidades'   => $unidades,
        'delta'      => $delta,
        'stock_nuevo'=> $stockNuevo,
        'medicina'   => $med['nombre'],
    ]);

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('registrar_entrada: ' . $e->getMessage());
    echo json_encode(['error' => 'Error al registrar la entrada.']);
}
