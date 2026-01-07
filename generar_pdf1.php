<?php
// generar_pdf.php - Genera PDF elegante con paginación mejorada
header('Content-Type: text/html; charset=utf-8');
// Evitar caché para que los datos de empresa se reflejen al instante
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
require_once __DIR__ . '/config.php';

$db = new Database();
$conn = $db->getConnection();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id == 0) {
    die("ID de cotización no válido");
}

// Obtener cotización
$sql = "SELECT * FROM cotizaciones WHERE id = $id";
$result = $conn->query($sql);
$cotizacion = $result->fetch_assoc();

if (!$cotizacion) {
    die("Cotización no encontrada");
}

// Obtener items
$sql_items = "SELECT * FROM cotizacion_items WHERE cotizacion_id = $id";
$result_items = $conn->query($sql_items);

$items = [];
while ($row = $result_items->fetch_assoc()) {
    $items[] = $row;
}

$total_items = count($items);
$total_general = 0;
foreach ($items as $item) {
    $total_general += floatval($item['total']);
}

// Modo de cálculo: 'con' (precios incluyen impuesto, desglosar) o 'sin' (sin desglose)
$modo = isset($_GET['modo']) && in_array($_GET['modo'], ['con','sin']) ? $_GET['modo'] : 'sin';

// Transformar items según modo para mostrar en tabla
$items_mostrar = [];
$subtotal_mostrar = 0.0;
foreach ($items as $it) {
    $cant = (int)$it['cantidad'];
    $desc = $it['descripcion'];
    $pu = (float)$it['precio_unitario'];
    $row = [
        'cantidad' => $cant,
        'descripcion' => $desc,
    ];
    if ($modo === 'con') {
        // Lista incluye impuesto: deducir impuesto del precio unitario para mostrar neto
        $pu_neto = (1 + (float)$tax_rate) > 0 ? $pu / (1 + (float)$tax_rate) : $pu;
        $total_neto = $pu_neto * $cant;
        $row['precio_unitario'] = $pu_neto;
        $row['total'] = $total_neto;
        $subtotal_mostrar += $total_neto;
    } else {
        // Sin impuesto: usar valores tal cual guardados
        $row['precio_unitario'] = $pu;
        $row['total'] = (float)$it['total'];
        $subtotal_mostrar += (float)$it['total'];
    }
    $items_mostrar[] = $row;
}

// Paginación: hasta 14 items por página (ajustado por densidad de estilos en pdf.css)
$items_por_pagina = 29;
$total_paginas = ceil(count($items_mostrar) / $items_por_pagina);
$usar_paginacion = $total_paginas > 1;

$paginas = [];
for ($i = 0; $i < $total_paginas; $i++) {
    $inicio = $i * $items_por_pagina;
    $paginas[$i] = array_slice($items_mostrar, $inicio, $items_por_pagina);
}

// Cargar settings desde BD (preferir company_info, fallback a settings K/V)
$settings = [];
function get_setting_val($arr, $key, $default) { return isset($arr[$key]) && $arr[$key] !== '' ? $arr[$key] : $default; }
try {
    // Intentar company_info
    $conn->query("CREATE TABLE IF NOT EXISTS company_info (id TINYINT UNSIGNED NOT NULL PRIMARY KEY, company_name VARCHAR(200), company_line1 VARCHAR(255), company_line2 VARCHAR(255), company_line3 VARCHAR(255), company_rtn VARCHAR(100), company_cai VARCHAR(200), currency_symbol VARCHAR(10), tax_rate DECIMAL(5,4), logo_path VARCHAR(255), favicon_path VARCHAR(255)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $resInfo = $conn->query("SELECT * FROM company_info WHERE id = 1");
    if ($resInfo && $resInfo->num_rows) {
        $settings = $resInfo->fetch_assoc();
    } else {
        // Fallback tabla settings
        $conn->query("CREATE TABLE IF NOT EXISTS settings (`key` VARCHAR(100) PRIMARY KEY, `value` TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $resSet = $conn->query("SELECT `key`, `value` FROM settings");
        while ($r = $resSet->fetch_assoc()) { $settings[$r['key']] = $r['value']; }
    }
} catch (Exception $e) {}

// Preferir valores configurados; permitir líneas en blanco (no forzar defaults cuando hay string vacío)
$currency_symbol = !empty($settings['currency_symbol']) ? $settings['currency_symbol'] : (defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : 'L.');
$logo_path = !empty($settings['logo_path']) ? $settings['logo_path'] : (defined('LOGO_PATH') ? LOGO_PATH : 'logo.png');
$favicon_path = !empty($settings['favicon_path']) ? $settings['favicon_path'] : (defined('FAVICON_PATH') ? FAVICON_PATH : 'favicon.png');
// Tasa de impuesto desde settings (por defecto 15%)
$tax_rate = isset($settings['tax_rate']) && $settings['tax_rate'] !== '' ? floatval($settings['tax_rate']) : (defined('TAX_RATE') ? TAX_RATE : 0.15);
// Datos de empresa: aceptar vacío si así se configuró
$company_name  = array_key_exists('company_name', $settings)  ? $settings['company_name']  : (defined('COMPANY_NAME')  ? COMPANY_NAME  : '');
$company_line1 = array_key_exists('company_line1', $settings) ? $settings['company_line1'] : (defined('COMPANY_LINE1') ? COMPANY_LINE1 : '');
$company_line2 = array_key_exists('company_line2', $settings) ? $settings['company_line2'] : (defined('COMPANY_LINE2') ? COMPANY_LINE2 : '');
$company_line3 = array_key_exists('company_line3', $settings) ? $settings['company_line3'] : (defined('COMPANY_LINE3') ? COMPANY_LINE3 : '');
$company_rtn   = array_key_exists('company_rtn', $settings)   ? $settings['company_rtn']   : (defined('COMPANY_RTN')   ? COMPANY_RTN   : '');
$company_cai   = array_key_exists('company_cai', $settings)   ? $settings['company_cai']   : (defined('COMPANY_CAI')   ? COMPANY_CAI   : '');
// Calcular totales (usar guardados si existen; si no, calcular)
$stored_subtotal = isset($cotizacion['subtotal']) ? floatval($cotizacion['subtotal']) : 0;
$stored_isv = isset($cotizacion['isv']) ? floatval($cotizacion['isv']) : 0;
$stored_total = isset($cotizacion['total']) ? floatval($cotizacion['total']) : 0;
// Totales base según modo (usamos el subtotal_mostrar recalculado)
$subtotal_calc = $subtotal_mostrar;

// Descuento opcional
$desc_type = isset($_GET['desc_type']) ? trim($_GET['desc_type']) : '';
$desc_value = isset($_GET['desc_value']) ? floatval($_GET['desc_value']) : 0.0;
$discount_amount = 0.0;
if ($desc_type === 'percent' && $desc_value > 0) {
    $discount_amount = round($subtotal_calc * ($desc_value / 100.0), 2);
} elseif ($desc_type === 'amount' && $desc_value > 0) {
    $discount_amount = round($desc_value, 2);
}
if ($discount_amount < 0) $discount_amount = 0.0;
if ($discount_amount > $subtotal_calc) $discount_amount = $subtotal_calc;

$base_after_discount = $subtotal_calc - $discount_amount;

if ($modo === 'con') {
    // Calcular impuesto informativo sobre la base (pos-descuento) pero NO sumarlo al total
    $isv_calc = round($base_after_discount * $tax_rate, 2);
    $total_con_impuesto = $base_after_discount; // no sumamos impuesto al total mostrado
} else {
    $isv_calc = 0.00;
    $total_con_impuesto = $base_after_discount;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <?php
        // Nombre del cliente seguro y truncado para el título
        $cliente_title = isset($cotizacion['cliente']) ? trim($cotizacion['cliente']) : '';
        $cliente_title = htmlspecialchars($cliente_title, ENT_QUOTES, 'UTF-8');
        if (strlen($cliente_title) > 40) $cliente_title = substr($cliente_title, 0, 37) . '...';
    ?>
        <title><?php echo $company_name ? $company_name . ' - ' : ''; ?>Cotización #<?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?><?php echo $cliente_title ? ' - ' . $cliente_title : ''; ?></title>
        <link rel="icon" href="<?php echo htmlspecialchars($favicon_path, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="icon" type="image/png" href="favicon.png">
    <link rel="shortcut icon" href="favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="pdf.css">
    <?php
    // Usar el color extraído del logo (PRIMARY_COLOR de config.php)
    $theme_color = defined('PRIMARY_COLOR') ? PRIMARY_COLOR : '#1e3a8a';
    ?>
    <style>
        :root {
            --primary: <?php echo $theme_color; ?>;
            --primary-light: <?php echo $theme_color; ?>;
            --primary-dark: <?php echo $theme_color; ?>;
        }
        .header { border-bottom: 3px solid <?php echo $theme_color; ?>; }
        .total-row, .total-row td { color: <?php echo $theme_color; ?>; }
        .total-final td { color: <?php echo $theme_color; ?>; }
        .logo { /* sin borde ni radio */ }
    </style>
</head>
<body>
    <?php if ($usar_paginacion): ?>
        <!-- PAGINACIÓN (MÁS DE 14 ITEMS) -->
        <?php for ($p = 0; $p < $total_paginas; $p++):
            $items_pagina = $paginas[$p];
            // Si por alguna razón la página no tiene items, saltarla
            if (empty($items_pagina)) continue;
            $subtotal_pagina = 0;
            foreach ($items_pagina as $item) {
                $subtotal_pagina += floatval($item['total']);
            }
            $is_last = ($p == $total_paginas - 1);
        ?>
        <div class="page<?php echo $is_last ? ' last-page' : ''; ?>">
            <div class="header">
        <div class="header-flex">
            <div class="header-left">
                <!-- Logo -->
                <img src="<?php echo htmlspecialchars($logo_path, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" class="logo">
                <?php if (trim($company_name) !== ''): ?>
                    <p class="company-name" style="margin: 4px 0 0 0; font-weight: bold; font-size: 1.1rem; text-align: center; color: var(--primary-dark);">
                        <?php echo htmlspecialchars($company_name, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                <?php endif; ?>
            </div>
            <div class="header-center">
                <h2>COTIZACIÓN</h2>
                <p class="fecha">Fecha: <?php echo date('d/m/Y', strtotime($cotizacion['fecha'])); ?></p>
                <p class="fecha">Cotización #<?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></p>
            </div>
            <div class="header-right">
                <div class="info-empresa">
                    <?php if (empy($logo_path) || $logo_path === 'logo.png') { ?>
                        <?php if (trim($company_name)  !== ''): ?><p class="pa"><?php echo $company_name; ?></p><?php endif; ?>
                    <?php } ?>
                    <?php if (trim($company_line1) !== ''): ?><p class="pa"><?php echo $company_line1; ?></p><?php endif; ?>
                    <?php if (trim($company_line2) !== ''): ?><p class="pa"><?php echo $company_line2; ?></p><?php endif; ?>
                    <?php if (trim($company_line3) !== ''): ?><p class="pa"><?php echo $company_line3; ?></p><?php endif; ?>
                    <?php if (trim($company_rtn)   !== ''): ?><p class="pa"><?php echo $company_rtn; ?></p><?php endif; ?>
                    <?php if (trim($company_cai)   !== ''): ?><p class="pa"><?php echo $company_cai; ?></p><?php endif; ?>
                </div>
            </div>t
        </div>
    </div>
            
            <div class="cliente-info">
                <div class="cliente-row">
                    <div class="cliente-col">
                        <span class="cliente-label">Fecha:</span> <?php echo date('d/m/Y', strtotime($cotizacion['fecha'])); ?>
                    </div>
                    <div class="cliente-col">
                        <span class="cliente-label">Cotización #<?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></span>
                    </div>
                </div>
                <div class="cliente-row" style="margin-top: 8px;">
                    <div class="cliente-col">
                        <span class="cliente-label">Cliente:</span> <?php echo htmlspecialchars($cotizacion['cliente']); ?>
                    </div>
                    <div class="cliente-col">
                        <span class="cliente-label">RTN:</span> <?php echo htmlspecialchars($cotizacion['rtn_cliente']); ?>
                    </div>
                </div>
            </div>
            
            <!-- Tabla de Items -->
            <table class="table-items">
                <thead>
                    <tr>
                        <th style="width: 8%;">Cant.</th>
                        <th style="width: 55%;">Descripción</th>
                        <th style="width: 17%;">P. Unit.</th>
                        <th style="width: 20%;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items_pagina as $item): ?>
                    <tr>
                        <td><?php echo $item['cantidad']; ?></td>
                        <td><?php echo htmlspecialchars($item['descripcion']); ?></td>
                        <td><?php echo $currency_symbol; ?> <?php echo number_format($item['precio_unitario'], 2, '.', ','); ?></td>
                        <td><?php echo $currency_symbol; ?> <?php echo number_format($item['total'], 2, '.', ','); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (($usar_paginacion && $p == $total_paginas - 1) || !$usar_paginacion): ?>
                        <tr class="total-row">
                            <td colspan="3" style="text-align: right;">Subtotal:</td>
                            <td style="font-weight: 700;"><?php echo $currency_symbol; ?> <?php echo number_format($subtotal_calc, 2, '.', ','); ?></td>
                        </tr>
                        <?php if ($discount_amount > 0): ?>
                        <tr class="total-row">
                            <td colspan="3" style="text-align: right;">Descuento<?php echo ($desc_type === 'percent') ? ' ('.number_format($desc_value, 2).'%)' : ''; ?>:</td>
                            <td style="font-weight: 700; color: #dc2626;">- <?php echo $currency_symbol; ?> <?php echo number_format($discount_amount, 2, '.', ','); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($modo === 'con'): ?>
                        <tr class="total-row">
                            <td colspan="3" style="text-align: right;">Impuesto (<?php echo number_format($tax_rate * 100, 0); ?>%):</td>
                            <td style="font-weight: 700; color: #1e3a8a;"><?php echo $currency_symbol; ?> <?php echo number_format($isv_calc, 2, '.', ','); ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr class="total-row total-final">
                            <td colspan="3" style="text-align: right;">Total:</td>
                            <td style="font-weight: 700; color: #059669;"><?php echo $currency_symbol; ?> <?php echo number_format($total_con_impuesto, 2, '.', ','); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <!-- Espaciador flexible -->
            <div class="spacer"></div>
            
            <!-- Footer de página -->
            <div class="page-footer">
                <p>Página <?php echo ($p + 1); ?> de <?php echo ($total_paginas + 1); ?></p>
            </div>
        </div>
        <?php endfor; ?>
        
    <!-- El resumen se mostrará en la última página de la cotización si hay espacio disponible -->
    <?php /* Eliminar página aparte de resumen. Si se requiere mostrar subtotales por página, incluirlos como filas al final de la última tabla de ítems. */ ?>
    <!-- Ya no se genera una tabla de resumen aparte. Los subtotales por página solo aparecen como filas en la última tabla de ítems. -->
    
    <?php else: ?>
    <!-- UNA SOLA PÁGINA (MÁXIMO 14 ITEMS) -->
    <div class="page last-page">
        <div class="header">
            <div class="header-left">
                <!-- Logo -->
                <?php if ($logo_path && file_exists(__DIR__ . '/' . $logo_path)): ?>
                    <img src="<?php echo htmlspecialchars($logo_path, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" class="logo">
                <?php else: ?>
                    <?php if ($company_name): ?>
                        <p class="company-name"><strong><?php echo htmlspecialchars($company_name, ENT_QUOTES, 'UTF-8'); ?></strong></p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="header-center">
                <h2>COTIZACIÓN</h2>
                        $logo_mostrado = !empty($logo_path) && $logo_path !== 'logo.png';
                        if (!$logo_mostrado && trim($company_name) !== '') {
                            echo '<p class="pa">' . $company_name . '</p>';
                        }
                        ?>
                        <?php if (trim($company_line1) !== ''): ?><p class="pa"><?php echo $company_line1; ?></p><?php endif; ?>
                        <?php if (trim($company_line2) !== ''): ?><p class="pa"><?php echo $company_line2; ?></p><?php endif; ?>
                        <?php if (trim($company_line3) !== ''): ?><p class="pa"><?php echo $company_line3; ?></p><?php endif; ?>
                        <?php if (trim($company_rtn)   !== ''): ?><p class="pa"><?php echo $company_rtn; ?></p><?php endif; ?>
                        <?php if (trim($company_cai)   !== ''): ?><p class="pa"><?php echo $company_cai; ?></p><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="cliente-info">
            <div class="cliente-row">
                <div class="cliente-col">
                    <span class="cliente-label">Fecha:</span> <?php echo date('d/m/Y', strtotime($cotizacion['fecha'])); ?>
                </div>
                <div class="cliente-col">
                    <span class="cliente-label">Cotización #<?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?></span>
                </div>
            </div>
            <div class="cliente-row" style="margin-top: 12px;">
                <div class="cliente-col">
                    <span class="cliente-label">Cliente:</span> <?php echo htmlspecialchars($cotizacion['cliente']); ?>
                </div>
                <div class="cliente-col">
                    <span class="cliente-label">RTN:</span> <?php echo htmlspecialchars($cotizacion['rtn_cliente']); ?>
                </div>
            </div>
        </div>

        <table class="table-items">
                <thead>
                    <tr>
                        <th style="width: 8%;">Cant.</th>
                        <th style="width: 55%;">Descripción</th>
                        <th style="width: 17%;">P. Unit.</th>
                        <th style="width: 20%;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items_mostrar as $item): ?>
                    <tr>
                        <td><?php echo $item['cantidad']; ?></td>
                        <td><?php echo htmlspecialchars($item['descripcion']); ?></td>
                            <td><?php echo $currency_symbol; ?> <?php echo number_format($item['precio_unitario'], 2, '.', ','); ?></td>
                            <td><?php echo $currency_symbol; ?> <?php echo number_format($item['total'], 2, '.', ','); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
        </table>

        <!-- Totales como filas dentro de la tabla principal, solo en la última página -->
        <?php if (($usar_paginacion && $p == $total_paginas - 1) || !$usar_paginacion): ?>
        <table class="table-items">
            <tbody>
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">Subtotal:</td>
                    <td style="font-weight: 700;"><?php echo $currency_symbol; ?> <?php echo number_format($subtotal_calc, 2, '.', ','); ?></td>
                </tr>
                <?php if ($discount_amount > 0): ?>
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">Descuento<?php echo ($desc_type === 'percent') ? ' ('.number_format($desc_value, 2).'%)' : ''; ?>:</td>
                    <td style="font-weight: 700; color: #dc2626;">- <?php echo $currency_symbol; ?> <?php echo number_format($discount_amount, 2, '.', ','); ?></td>
                </tr>
                <?php endif; ?>
                <?php if ($modo === 'con'): ?>
                <tr class="total-row">
                    <td colspan="3" style="text-align: right;">Impuesto (<?php echo number_format($tax_rate * 100, 0); ?>%):</td>
                    <td style="font-weight: 700; color: #1e3a8a;"><?php echo $currency_symbol; ?> <?php echo number_format($isv_calc, 2, '.', ','); ?></td>
                </tr>
                <?php endif; ?>
                <tr class="total-row total-final">
                    <td colspan="3" style="text-align: right;">Total:</td>
                    <td style="font-weight: 700; color: #059669;"><?php echo $currency_symbol; ?> <?php echo number_format($total_con_impuesto, 2, '.', ','); ?></td>
                </tr>
            </tbody>
        </table>
        <?php endif; ?>

        <!-- Espaciador flexible para empujar el pie de página al fondo -->
        <div class="spacer" style="flex-grow:1;"></div>
        <!-- Footer fijo al fondo -->
        <div class="footer" style="text-align:center; margin-top:0; margin-bottom:0; position:relative; bottom:0; left:0; width:100%;">
            <?php if (!empty($company_cai)): ?><p style="margin:0; font-weight:600;"><?php echo $company_cai; ?></p><?php endif; ?>
            <p style="margin:0;">Gracias por su preferencia</p>
        </div>
    </div>
    
    <?php endif; ?>
    
    <script>
        // Configurar para imprimir sin diálogo
        window.addEventListener('load', function() {
            // Forzar impresión
            window.print();
        });
    </script>
</body>
</html>