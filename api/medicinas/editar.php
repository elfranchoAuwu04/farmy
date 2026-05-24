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

// FIXED: CSRF
csrfVerificar();

$id           = filter_var($_POST['id']           ?? null, FILTER_VALIDATE_INT);
$nombre       = trim($_POST['nombre']              ?? '');
$descripcion  = trim($_POST['descripcion']         ?? '');
$precio       = filter_var($_POST['precio']        ?? 0, FILTER_VALIDATE_FLOAT);
$stock        = filter_var($_POST['stock']         ?? 0, FILTER_VALIDATE_INT);
$stock_minimo = filter_var($_POST['stock_minimo']  ?? 0, FILTER_VALIDATE_INT);
$categoria_id = filter_var($_POST['categoria_id']  ?? null, FILTER_VALIDATE_INT);
$proveedor_id = filter_var($_POST['proveedor_id']  ?? null, FILTER_VALIDATE_INT);
$fecha_venc   = $_POST['fecha_vencimiento']        ?? null;

if (!$id || empty($nombre) || $precio === false || $precio < 0) {
    echo json_encode(['success' => false, 'error' => 'Datos inválidos']);
    exit;
}

if ($fecha_venc && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_venc)) {
    echo json_encode(['success' => false, 'error' => 'Fecha de vencimiento inválida']);
    exit;
}

try {
    $pdo = getDB();

    $check = $pdo->prepare("SELECT imagen FROM medicinas WHERE id = ?");
    $check->execute([$id]);
    $med = $check->fetch(PDO::FETCH_ASSOC);

    if (!$med) {
        echo json_encode(['success' => false, 'error' => 'Medicina no encontrada']);
        exit;
    }

    $imagen = $med['imagen'];

    if (!empty($_FILES['imagen']['name']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        // FIXED: validar MIME real
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeReal = $finfo->file($_FILES['imagen']['tmp_name']);

        if (!in_array($mimeReal, ALLOWED_IMAGE_MIMES, true)) {
            echo json_encode(['success' => false, 'error' => 'Tipo de archivo no permitido.']);
            exit;
        }
        if ($_FILES['imagen']['size'] > MAX_IMAGE_SIZE_BYTES) {
            echo json_encode(['success' => false, 'error' => 'La imagen supera 2 MB.']);
            exit;
        }

        $dir = __DIR__ . '/../../uploads/medicinas/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $ext           = pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION);
        $nombreArchivo = bin2hex(random_bytes(8)) . '_' . time() . '.' . strtolower($ext);
        $ruta          = $dir . $nombreArchivo;

        if (move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta)) {
            $imagen = $nombreArchivo;
        }

    } elseif (!empty($_POST['imagen_url'])) {
        $url = trim($_POST['imagen_url']);
        if (filter_var($url, FILTER_VALIDATE_URL) && preg_match('/^https?:\/\//i', $url)) {
            $imagen = $url;
        }
    }

    $sql  = "UPDATE medicinas SET
                nombre = ?, descripcion = ?, precio = ?, stock = ?, stock_minimo = ?,
                categoria_id = ?, proveedor_id = ?, fecha_vencimiento = ?, imagen = ?
             WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $ok   = $stmt->execute([
        $nombre, $descripcion, $precio, $stock, $stock_minimo,
        $categoria_id ?: null, $proveedor_id ?: null,
        $fecha_venc ?: null, $imagen, $id,
    ]);

    if ($ok) {
        echo json_encode(['success' => true, 'message' => 'Medicina actualizada correctamente']);
    } else {
        echo json_encode(['success' => false, 'error' => 'No se pudo actualizar']);
    }

} catch (PDOException $e) {
    error_log("Error en editar medicina: " . $e->getMessage());
    // FIXED: sin 'detalle' en producción
    echo json_encode(['success' => false, 'error' => 'Error en base de datos']);
}
