<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/roles.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/constantes.php';

header('Content-Type: application/json');
requiereAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

csrfVerificar();

// ── Datos básicos ─────────────────────────────────────────────
$nombre       = trim($_POST['nombre']       ?? '');
$descripcion  = trim($_POST['descripcion']  ?? '');
$categoria_id = filter_var($_POST['categoria_id'] ?? null, FILTER_VALIDATE_INT);
$proveedor_id = filter_var($_POST['proveedor_id'] ?? null, FILTER_VALIDATE_INT);
$fecha_venc   = trim($_POST['fecha_vencimiento'] ?? '');
$stock        = filter_var($_POST['stock']        ?? 0, FILTER_VALIDATE_INT);
$stock_minimo = filter_var($_POST['stock_minimo'] ?? 5, FILTER_VALIDATE_INT);

// ── Precios ───────────────────────────────────────────────────
$precio       = filter_var($_POST['precio']      ?? null, FILTER_VALIDATE_FLOAT); // por unidad
$precio_caja  = filter_var($_POST['precio_caja'] ?? null, FILTER_VALIDATE_FLOAT); // por caja

// ── Estructura de lote ────────────────────────────────────────
$tabletas_por_caja    = filter_var($_POST['tabletas_por_caja']    ?? null, FILTER_VALIDATE_INT);
$unidades_por_tableta = filter_var($_POST['unidades_por_tableta'] ?? null, FILTER_VALIDATE_INT);

// ── Validaciones básicas ──────────────────────────────────────
if (empty($nombre)) {
    echo json_encode(['success' => false, 'error' => 'El nombre es obligatorio.']);
    exit;
}
if ($precio === false || $precio === null || $precio < 0) {
    echo json_encode(['success' => false, 'error' => 'El precio por unidad es obligatorio y debe ser mayor o igual a 0.']);
    exit;
}
if ($fecha_venc && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_venc)) {
    echo json_encode(['success' => false, 'error' => 'Fecha de vencimiento inválida.']);
    exit;
}
if ($tabletas_por_caja !== false && $tabletas_por_caja !== null && $tabletas_por_caja < 1) {
    echo json_encode(['success' => false, 'error' => 'Tabletas por caja debe ser mayor a 0.']);
    exit;
}
if ($unidades_por_tableta !== false && $unidades_por_tableta !== null && $unidades_por_tableta < 1) {
    echo json_encode(['success' => false, 'error' => 'Unidades por tableta debe ser mayor a 0.']);
    exit;
}

// Normalizar: si no se ingresó estructura de lote, guardar NULL
$tabletas_por_caja    = ($tabletas_por_caja    && $tabletas_por_caja    > 0) ? $tabletas_por_caja    : null;
$unidades_por_tableta = ($unidades_por_tableta && $unidades_por_tableta > 0) ? $unidades_por_tableta : null;
$precio_caja          = ($precio_caja          && $precio_caja          > 0) ? $precio_caja          : null;

try {
    $pdo = getDB();

    // Verificar referencias si se proporcionaron
    if ($categoria_id) {
        $chk = $pdo->prepare("SELECT id FROM categorias WHERE id = ?");
        $chk->execute([$categoria_id]);
        if (!$chk->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Categoría no existe.']);
            exit;
        }
    }
    if ($proveedor_id) {
        $chk = $pdo->prepare("SELECT id FROM proveedores WHERE id = ?");
        $chk->execute([$proveedor_id]);
        if (!$chk->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Proveedor no existe.']);
            exit;
        }
    }

    // ── Imagen ────────────────────────────────────────────────
    $imagen = null;
    if (!empty($_FILES['imagen']['name']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo->file($_FILES['imagen']['tmp_name']);
        if (!in_array($mimeReal, ALLOWED_IMAGE_MIMES, true)) {
            echo json_encode(['success' => false, 'error' => 'Tipo de archivo no permitido. Solo JPG, PNG, WEBP, GIF.']);
            exit;
        }
        if ($_FILES['imagen']['size'] > MAX_IMAGE_SIZE_BYTES) {
            echo json_encode(['success' => false, 'error' => 'La imagen supera 2 MB.']);
            exit;
        }
        $dir = __DIR__ . '/../../uploads/medicinas/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $ext           = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
        $nombreArchivo = bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['imagen']['tmp_name'], $dir . $nombreArchivo)) {
            $imagen = $nombreArchivo;
        }
    } elseif (!empty($_POST['imagen_url'])) {
        $url = trim($_POST['imagen_url']);
        if (filter_var($url, FILTER_VALIDATE_URL) && preg_match('/^https?:\/\//i', $url)) {
            $imagen = $url;
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO medicinas
               (nombre, descripcion, precio, precio_caja,
                tabletas_por_caja, unidades_por_tableta,
                stock, stock_minimo,
                categoria_id, proveedor_id, fecha_vencimiento, imagen, creado_en)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        RETURNING id
    ");
    $stmt->execute([
        $nombre, $descripcion, $precio, $precio_caja,
        $tabletas_por_caja, $unidades_por_tableta,
        $stock ?? 0, $stock_minimo ?? 5,
        $categoria_id ?: null, $proveedor_id ?: null,
        $fecha_venc ?: null, $imagen,
    ]);
    $id = $stmt->fetchColumn();

    // ── Registrar entrada inicial si hay stock ────────────────
    if ($id && ($stock ?? 0) > 0) {
        $cajas_ingreso = filter_var($_POST['cajas_ingreso'] ?? null, FILTER_VALIDATE_INT);
        $cajas_ingreso = ($cajas_ingreso && $cajas_ingreso > 0) ? $cajas_ingreso : null;

        $stmtEntrada = $pdo->prepare("
            INSERT INTO entradas_inventario
                   (medicina_id, usuario_id, tipo,
                    cajas, tabletas_caja, unidades_tab, unidades,
                    costo_caja, costo_total,
                    proveedor_id, fecha_vencimiento, notas, creado_en)
            VALUES (?, ?, 'compra', ?, ?, ?, ?, ?, ?, ?, ?, 'Stock inicial al registrar la medicina', NOW())
        ");
        $costo_caja  = $precio_caja;
        $costo_total = ($cajas_ingreso && $precio_caja) ? $cajas_ingreso * $precio_caja : null;

        $stmtEntrada->execute([
            $id,
            (int)$_SESSION['user_id'],
            $cajas_ingreso,
            $tabletas_por_caja,
            $unidades_por_tableta,
            $stock,
            $costo_caja,
            $costo_total,
            $proveedor_id ?: null,
            $fecha_venc ?: null,
        ]);
    }

    echo json_encode(['success' => true, 'id' => $id]);

} catch (PDOException $e) {
    error_log('agregar medicina: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Error al guardar en la base de datos.']);
}