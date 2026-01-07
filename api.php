<?php
// api.php - API para manejar operaciones de cotizaciones
header('Content-Type: application/json');
// Evitar cacheo de respuestas para settings y datos dinámicos
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/config.php';

$db = new Database();
$conn = $db->getConnection();

// Obtener la acción desde POST o GET
$action = '';
$data = null;

// Intentar obtener de JSON
$json = file_get_contents('php://input');
if ($json) {
    $data = json_decode($json, true);
    if ($data && isset($data['action'])) {
        $action = $data['action'];
    }
}

// Si no hay acción en JSON, buscar en POST
if (!$action && isset($_POST['action'])) {
    $action = $_POST['action'];
}

// Si no hay acción en POST, buscar en GET
if (!$action && isset($_GET['action'])) {
    $action = $_GET['action'];
}

switch($action) {
    case 'guardar_cotizacion':
        guardarCotizacion($conn, $data);
        break;
    
    case 'listar_cotizaciones':
        listarCotizaciones($conn);
        break;
    
    case 'obtener_cotizacion':
        obtenerCotizacion($conn);
        break;
    case 'debug_config':
        // Acción de debug para verificar que config.php fue cargado en el servidor
        if (defined('APP_DEBUG') && APP_DEBUG) {
            $db_ok = false;
            $db_error = null;
            try {
                $testConn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
                if ($testConn && !$testConn->connect_error) {
                    $db_ok = true;
                    $testConn->close();
                } else {
                    $db_error = $testConn ? $testConn->connect_error : 'no connection object';
                }
            } catch (Exception $e) {
                $db_error = $e->getMessage();
            }

            echo json_encode([
                'success' => true,
                'debug' => [
                    'php_version' => PHP_VERSION,
                    'script' => isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : php_sapi_name(),
                    'company_name' => defined('COMPANY_NAME') ? COMPANY_NAME : null,
                    'company_line1' => defined('COMPANY_LINE1') ? COMPANY_LINE1 : null,
                    'db_host' => defined('DB_HOST') ? DB_HOST : null,
                    'db_user' => defined('DB_USER') ? DB_USER : null,
                    'db_connected' => $db_ok,
                    'db_error' => $db_error
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Debug disabled']);
        }
        break;
    
    case 'actualizar_cotizacion':
        actualizarCotizacion($conn, $data);
        break;
    
    case 'eliminar_cotizacion':
        eliminarCotizacion($conn);
        break;
    case 'get_settings':
        getSettings($conn);
        break;
    case 'update_settings':
        updateSettings($conn, $data);
        break;
    case 'upload_logo':
        uploadAsset($conn, 'logo');
        break;
    case 'upload_favicon':
        uploadAsset($conn, 'favicon');
        break;
    
    default:
        echo json_encode(['success' => false, 'message' => 'Acción no válida: ' . $action, 'debug' => ['post' => $_POST, 'get' => $_GET, 'json' => $json]]);
}

function ensureSettingsTable($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS settings (\n        `key` VARCHAR(100) PRIMARY KEY,\n        `value` TEXT NOT NULL\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function ensureCompanyInfoTable($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS company_info (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        company_name VARCHAR(200) DEFAULT '',
        company_line1 VARCHAR(255) DEFAULT '',
        company_line2 VARCHAR(255) DEFAULT '',
        company_line3 VARCHAR(255) DEFAULT '',
        company_rtn VARCHAR(100) DEFAULT '',
        company_cai VARCHAR(200) DEFAULT '',
        currency_symbol VARCHAR(10) DEFAULT 'L.',
        tax_rate DECIMAL(5,4) DEFAULT 0.1500,
        logo_path VARCHAR(255) DEFAULT 'logo.png',
        favicon_path VARCHAR(255) DEFAULT 'favicon.png',
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Asegurar fila única id=1
    $defaults = getDefaultSettings();
    $stmt = $conn->prepare("INSERT IGNORE INTO company_info (id, company_name, company_line1, company_line2, company_line3, company_rtn, company_cai, currency_symbol, tax_rate, logo_path, favicon_path) VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
        'ssssssssss',
        $defaults['company_name'],
        $defaults['company_line1'],
        $defaults['company_line2'],
        $defaults['company_line3'],
        $defaults['company_rtn'],
        $defaults['company_cai'],
        $defaults['currency_symbol'],
        $defaults['tax_rate'],
        $defaults['logo_path'],
        $defaults['favicon_path']
    );
    @$stmt->execute();
    @$stmt->close();
}

function getDefaultSettings() {
    return [
        'company_name' => COMPANY_NAME,
        'company_line1' => COMPANY_LINE1,
        'company_line2' => COMPANY_LINE2,
        'company_line3' => COMPANY_LINE3,
        'company_rtn' => COMPANY_RTN,
        'company_cai' => defined('COMPANY_CAI') ? COMPANY_CAI : '',
        'currency_symbol' => defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : 'L.',
        'tax_rate' => defined('TAX_RATE') ? TAX_RATE : 0.15,
        'logo_path' => defined('LOGO_PATH') ? LOGO_PATH : 'logo.png',
        'favicon_path' => defined('FAVICON_PATH') ? FAVICON_PATH : 'favicon.png'
    ];
}

function getSettings($conn) {
    // Preferir company_info de una sola fila; fallback a settings K/V
    ensureCompanyInfoTable($conn);
    $settings = [];
    $source = 'defaults';
    $res = $conn->query("SELECT * FROM company_info WHERE id = 1");
    if ($res && $res->num_rows) {
        $row = $res->fetch_assoc();
        $settings = [
            'company_name' => $row['company_name'],
            'company_line1' => $row['company_line1'],
            'company_line2' => $row['company_line2'],
            'company_line3' => $row['company_line3'],
            'company_rtn' => $row['company_rtn'],
            'company_cai' => $row['company_cai'],
            'currency_symbol' => $row['currency_symbol'],
            'tax_rate' => $row['tax_rate'],
            'logo_path' => $row['logo_path'],
            'favicon_path' => $row['favicon_path']
        ];
        $source = 'company_info';
    } else {
        ensureSettingsTable($conn);
        $res2 = $conn->query("SELECT `key`, `value` FROM settings");
        while ($res2 && $r = $res2->fetch_assoc()) { $settings[$r['key']] = $r['value']; }
        if (!empty($settings)) { $source = 'kv_settings'; }
    }
    $defaults = getDefaultSettings();
    $merged = array_merge($defaults, $settings);
    echo json_encode(['success' => true, 'settings' => $merged, 'source' => $source]);
}

function updateSettings($conn, $data) {
    try {
        if (!isset($data['settings']) || !is_array($data['settings'])) {
            throw new Exception('Datos de settings inválidos');
        }
        ensureCompanyInfoTable($conn);
        // Actualizar fila única id=1 en company_info
        $s = $data['settings'];
        $fields = [
            'company_name','company_line1','company_line2','company_line3','company_rtn','company_cai',
            'currency_symbol','tax_rate','logo_path','favicon_path'
        ];
        // Obtener valores actuales para merge
        $row = [
            'company_name' => '', 'company_line1' => '', 'company_line2' => '', 'company_line3' => '',
            'company_rtn' => '', 'company_cai' => '', 'currency_symbol' => 'L.', 'tax_rate' => 0.15,
            'logo_path' => 'logo.png', 'favicon_path' => 'favicon.png'
        ];
        $res = $conn->query("SELECT * FROM company_info WHERE id = 1");
        if ($res && $res->num_rows) { $row = array_merge($row, $res->fetch_assoc()); }
        foreach ($fields as $f) {
            if (isset($s[$f])) {
                $row[$f] = is_scalar($s[$f]) ? strval($s[$f]) : json_encode($s[$f]);
            }
        }
        $stmt = $conn->prepare("REPLACE INTO company_info (id, company_name, company_line1, company_line2, company_line3, company_rtn, company_cai, currency_symbol, tax_rate, logo_path, favicon_path) VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssssssss', $row['company_name'], $row['company_line1'], $row['company_line2'], $row['company_line3'], $row['company_rtn'], $row['company_cai'], $row['currency_symbol'], $row['tax_rate'], $row['logo_path'], $row['favicon_path']);
        $stmt->execute();
        $stmt->close();

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function uploadAsset($conn, $type) {
    try {
        ensureCompanyInfoTable($conn);
        if (!isset($_FILES['file'])) {
            throw new Exception('Archivo no enviado');
        }
        $file = $_FILES['file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Error al subir archivo');
        }
        $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!isset($allowed[$mime])) {
            throw new Exception('Tipo de archivo no permitido: ' . $mime);
        }
        $ext = $allowed[$mime];
        $basename = $type === 'favicon' ? 'favicon' : 'logo';
        $target = __DIR__ . DIRECTORY_SEPARATOR . $basename . '.' . $ext;
        // Mover archivo
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new Exception('No se pudo mover el archivo subido');
        }
        // Actualizar en company_info (fila id=1)
        $relative = $basename . '.' . $ext;
        if ($type === 'logo') {
            // Si sube logo, usar el mismo archivo como favicon también
            $stmt = $conn->prepare("UPDATE company_info SET logo_path = ?, favicon_path = ? WHERE id = 1");
            $stmt->bind_param('ss', $relative, $relative);
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $conn->prepare("UPDATE company_info SET favicon_path = ? WHERE id = 1");
            $stmt->bind_param('s', $relative);
            $stmt->execute();
            $stmt->close();
        }
        echo json_encode(['success' => true, 'path' => $relative]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function guardarCotizacion($conn, $data) {
    try {
        $cliente = $conn->real_escape_string($data['cliente']);
        $rtn_cliente = $conn->real_escape_string($data['rtn_cliente']);
        // Si se envía fecha, usar esa; si no, usar la fecha de hoy
        // Validar que la fecha viene en formato YYYY-MM-DD
        $fecha = isset($data['fecha']) && !empty($data['fecha']) ? $data['fecha'] : date('Y-m-d');
        // Asegurarse de que la fecha está en formato válido YYYY-MM-DD
        $fecha = preg_replace('/[^0-9\-]/', '', $fecha); // Elimina caracteres no válidos
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $fecha = date('Y-m-d');
        }
        $subtotal = floatval($data['subtotal']);
        $isv = floatval($data['isv']);
        $total = floatval($data['total']);
        
        // Establecer timeout más largo
        $conn->query("SET innodb_lock_wait_timeout = 50");
        
        // Iniciar transacción
        $conn->begin_transaction();
        
        try {
            // Insertar cotización
            $sql = "INSERT INTO cotizaciones (cliente, rtn_cliente, fecha, subtotal, isv, total) 
                    VALUES ('$cliente', '$rtn_cliente', '$fecha', $subtotal, $isv, $total)";
            
            if (!$conn->query($sql)) {
                throw new Exception("Error al guardar cotización: " . $conn->error);
            }
            
            $cotizacion_id = $conn->insert_id;
            
            // Insertar items
            foreach ($data['items'] as $item) {
                $cantidad = intval($item['cantidad']);
                $descripcion = $conn->real_escape_string($item['descripcion']);
                $tipo_calculo = $conn->real_escape_string($item['tipo_calculo']);
                $ancho = isset($item['ancho']) && $item['ancho'] ? floatval($item['ancho']) : null;
                $alto = isset($item['alto']) && $item['alto'] ? floatval($item['alto']) : null;
                $area_m2 = isset($item['area_m2']) && $item['area_m2'] ? floatval($item['area_m2']) : null;
                $precio_m2 = isset($item['precio_m2']) && $item['precio_m2'] ? floatval($item['precio_m2']) : null;
                $precio_unitario = floatval($item['precio_unitario']);
                $total_item = floatval($item['total']);
                
                $sql_item = "INSERT INTO cotizacion_items 
                    (cotizacion_id, cantidad, descripcion, tipo_calculo, ancho, alto, area_m2, precio_m2, precio_unitario, total) 
                    VALUES ($cotizacion_id, $cantidad, '$descripcion', '$tipo_calculo', " . 
                    ($ancho ? $ancho : "NULL") . ", " . 
                    ($alto ? $alto : "NULL") . ", " . 
                    ($area_m2 ? $area_m2 : "NULL") . ", " . 
                    ($precio_m2 ? $precio_m2 : "NULL") . ", " . 
                    "$precio_unitario, $total_item)";
                
                if (!$conn->query($sql_item)) {
                    throw new Exception("Error al guardar item: " . $conn->error);
                }
            }
            
            $conn->commit();
            echo json_encode(['success' => true, 'cotizacion_id' => $cotizacion_id, 'message' => 'Cotización guardada exitosamente']);
        } catch (Exception $e) {
            $conn->rollback();
            throw $e;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function listarCotizaciones($conn) {
    $sql = "SELECT * FROM cotizaciones ORDER BY fecha DESC, id DESC";
    $result = $conn->query($sql);
    
    $cotizaciones = [];
    while ($row = $result->fetch_assoc()) {
        // No hacer conversión, enviar fecha tal cual está en la BD
        $cotizaciones[] = $row;
    }
    
    echo json_encode(['success' => true, 'cotizaciones' => $cotizaciones]);
}

function obtenerCotizacion($conn) {
    $id = intval($_GET['id']);
    
    // Obtener cotización
    $sql = "SELECT * FROM cotizaciones WHERE id = $id";
    $result = $conn->query($sql);
    $cotizacion = $result->fetch_assoc();
    
    if (!$cotizacion) {
        echo json_encode(['success' => false, 'message' => 'Cotización no encontrada']);
        return;
    }
    
    // Obtener items
    $sql_items = "SELECT * FROM cotizacion_items WHERE cotizacion_id = $id";
    $result_items = $conn->query($sql_items);
    
    $items = [];
    while ($row = $result_items->fetch_assoc()) {
        $items[] = $row;
    }
    
    $cotizacion['items'] = $items;
    
    echo json_encode(['success' => true, 'cotizacion' => $cotizacion]);
}

function actualizarCotizacion($conn, $data) {
    try {
        $id = intval($data['id']);
        $cliente = $conn->real_escape_string($data['cliente']);
        $rtn_cliente = $conn->real_escape_string($data['rtn_cliente']);
        // Si se envía fecha, usar esa; si no, mantener la fecha actual
        $fecha = isset($data['fecha']) && !empty($data['fecha']) ? $data['fecha'] : date('Y-m-d');
        // Asegurarse de que la fecha está en formato válido YYYY-MM-DD
        $fecha = preg_replace('/[^0-9\-]/', '', $fecha); // Elimina caracteres no válidos
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            $fecha = date('Y-m-d');
        }
        $subtotal = floatval($data['subtotal']);
        $isv = floatval($data['isv']);
        $total = floatval($data['total']);
        
        // Establecer timeout más largo
        $conn->query("SET innodb_lock_wait_timeout = 50");
        
        // Iniciar transacción
        $conn->begin_transaction();
        
        try {
            // Actualizar cotización
            $sql = "UPDATE cotizaciones SET 
                    cliente = '$cliente',
                    rtn_cliente = '$rtn_cliente',
                    fecha = '$fecha',
                    subtotal = $subtotal,
                    isv = $isv,
                    total = $total
                    WHERE id = $id";
            
            if (!$conn->query($sql)) {
                throw new Exception("Error al actualizar cotización: " . $conn->error);
            }
            
            // Eliminar items antiguos
            if (!$conn->query("DELETE FROM cotizacion_items WHERE cotizacion_id = $id")) {
                throw new Exception("Error al eliminar items antiguos: " . $conn->error);
            }
            
            // Insertar nuevos items
            foreach ($data['items'] as $item) {
                $cantidad = intval($item['cantidad']);
                $descripcion = $conn->real_escape_string($item['descripcion']);
                $tipo_calculo = $conn->real_escape_string($item['tipo_calculo']);
                $ancho = isset($item['ancho']) && $item['ancho'] ? floatval($item['ancho']) : null;
                $alto = isset($item['alto']) && $item['alto'] ? floatval($item['alto']) : null;
                $area_m2 = isset($item['area_m2']) && $item['area_m2'] ? floatval($item['area_m2']) : null;
                $precio_m2 = isset($item['precio_m2']) && $item['precio_m2'] ? floatval($item['precio_m2']) : null;
                $precio_unitario = floatval($item['precio_unitario']);
                $total_item = floatval($item['total']);
                
                $sql_item = "INSERT INTO cotizacion_items 
                    (cotizacion_id, cantidad, descripcion, tipo_calculo, ancho, alto, area_m2, precio_m2, precio_unitario, total) 
                    VALUES ($id, $cantidad, '$descripcion', '$tipo_calculo', " . 
                    ($ancho ? $ancho : "NULL") . ", " . 
                    ($alto ? $alto : "NULL") . ", " . 
                    ($area_m2 ? $area_m2 : "NULL") . ", " . 
                    ($precio_m2 ? $precio_m2 : "NULL") . ", " . 
                    "$precio_unitario, $total_item)";
                
                if (!$conn->query($sql_item)) {
                    throw new Exception("Error al insertar item: " . $conn->error);
                }
            }
            
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Cotización actualizada exitosamente']);
        } catch (Exception $e) {
            $conn->rollback();
            throw $e;
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}

function eliminarCotizacion($conn) {
    $id = intval($_POST['id']);
    
    $sql = "DELETE FROM cotizaciones WHERE id = $id";
    
    if ($conn->query($sql)) {
        echo json_encode(['success' => true, 'message' => 'Cotización eliminada']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar: ' . $conn->error]);
    }
}
?>