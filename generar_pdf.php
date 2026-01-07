<?php
// generar_pdf.php - Genera PDF de la cotización
header('Content-Type: text/html; charset=utf-8');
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

// Leer datos de empresa desde la base de datos (company_info), fallback a constantes
$settings = [];
try {
    $resInfo = $conn->query("SELECT * FROM company_info WHERE id = 1");
    if ($resInfo && $resInfo->num_rows) {
        $settings = $resInfo->fetch_assoc();
    }
} catch (Exception $e) {
}

$logo_path = !empty($settings['logo_path']) ? $settings['logo_path'] : (defined('LOGO_PATH') ? LOGO_PATH : 'logo.png');
$favicon_path = !empty($settings['favicon_path']) ? $settings['favicon_path'] : (defined('FAVICON_PATH') ? FAVICON_PATH : 'favicon.png');
$company_line1 = array_key_exists('company_line1', $settings) ? $settings['company_line1'] : (defined('COMPANY_LINE1') ? COMPANY_LINE1 : '');
$company_name = array_key_exists('company_name', $settings) ? $settings['company_name'] : (defined('COMPANY_NAME') ? COMPANY_LINE1 : '');
$company_line2 = array_key_exists('company_line2', $settings) ? $settings['company_line2'] : (defined('COMPANY_LINE2') ? COMPANY_LINE2 : '');
$company_line3 = array_key_exists('company_line3', $settings) ? $settings['company_line3'] : (defined('COMPANY_LINE3') ? COMPANY_LINE3 : '');
$company_rtn = array_key_exists('company_rtn', $settings) ? $settings['company_rtn'] : (defined('COMPANY_RTN') ? COMPANY_RTN : '');
$company_cai = array_key_exists('company_cai', $settings) ? $settings['company_cai'] : (defined('COMPANY_CAI') ? COMPANY_CAI : '');
$currency_symbol = array_key_exists('currency_symbol', $settings) ? $settings['currency_symbol'] : (defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : 'L.');
$tax_rate = isset($settings['tax_rate']) && $settings['tax_rate'] !== '' ? floatval($settings['tax_rate']) : (defined('TAX_RATE') ? TAX_RATE : 0.15);

// Obtener productos
$items = [];
while ($row = $result_items->fetch_assoc()) {
    $items[] = $row;
}

// Modo de cálculo
$modo = isset($_GET['modo']) && in_array($_GET['modo'], ['con', 'sin']) ? $_GET['modo'] : 'sin';

// Preparar items para mostrar según modo
$items_mostrar = [];
$subtotal_mostrar = 0.0;
foreach ($items as $it) {
    $cant = (int) $it['cantidad'];
    $desc = $it['descripcion'];
    $pu = (float) $it['precio_unitario'];
    if ($modo === 'con') {
        $pu_neto = (1 + (float) $tax_rate) > 0 ? $pu / (1 + (float) $tax_rate) : $pu;
        $total_neto = $pu_neto * $cant;
        $items_mostrar[] = ['cantidad' => $cant, 'descripcion' => $desc, 'precio_unitario' => $pu_neto, 'total' => $total_neto];
        $subtotal_mostrar += $total_neto;
    } else {
        $total = (float) $it['total'];
        $items_mostrar[] = ['cantidad' => $cant, 'descripcion' => $desc, 'precio_unitario' => $pu, 'total' => $total];
        $subtotal_mostrar += $total;
    }
}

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
if ($discount_amount < 0)
    $discount_amount = 0.0;
if ($discount_amount > $subtotal_calc)
    $discount_amount = $subtotal_calc;

$base_after_discount = $subtotal_calc - $discount_amount;

if ($modo === 'con') {
    $isv_calc = round($base_after_discount * $tax_rate, 2);
    $total_con_impuesto = $base_after_discount;
} else {
    $isv_calc = 0.00;
    $total_con_impuesto = $base_after_discount;
}

// Obtener color principal del logo desde parámetro GET o config
$theme_color = isset($_GET['color']) ? trim($_GET['color']) : (defined('PRIMARY_COLOR') ? PRIMARY_COLOR : '#1e3a8a');

// Paginación inteligente:
// < 21 items: 1 página con todos
// 21-23 items: 1 página con todos
// > 23 items: primera página 23, siguientes máximo 21
$total_items = count($items_mostrar);
$paginas = [];

if ($total_items <= 23) {
    // Todo en una página
    $paginas[] = $items_mostrar;
} else {
    // Primera página: 23 items
    $paginas[] = array_slice($items_mostrar, 0, 23);
    $items_restantes = array_slice($items_mostrar, 23);
    
    // Páginas siguientes: máximo 21 items cada una
    if (count($items_restantes) > 0) {
        $items_por_pagina_rest = 21;
        $total_paginas_rest = ceil(count($items_restantes) / $items_por_pagina_rest);
        
        for ($i = 0; $i < $total_paginas_rest; $i++) {
            $inicio = $i * $items_por_pagina_rest;
            $pagina = array_slice($items_restantes, $inicio, $items_por_pagina_rest);
            if (count($pagina) > 0) {
                $paginas[] = $pagina;
            }
        }
    }
}

$total_paginas = count($paginas);

$cliente_title = isset($cotizacion['cliente']) ? trim($cotizacion['cliente']) : '';
$cliente_title = htmlspecialchars($cliente_title, ENT_QUOTES, 'UTF-8');
if (strlen($cliente_title) > 40)
    $cliente_title = substr($cliente_title, 0, 37) . '...';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title><?php echo $company_name ?>-Cotización
        #<?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?><?php echo $cliente_title ? ' - ' . $cliente_title : ''; ?>
    </title>
    <link rel="icon" href="<?php echo htmlspecialchars($favicon_path, ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="stylesheet" href="pdf.css">
    <style>
        :root {
            --primary:
                <?php echo $theme_color; ?>
            ;
        }

        .header {
            border-bottom: 3px solid
                <?php echo $theme_color; ?>
            ;
        }

        thead {
            background:
                <?php echo $theme_color; ?>
            ;
        }

        .total-row td {
            color:
                <?php echo $theme_color; ?>
            ;
        }
    </style>
</head>

<body>
    <?php foreach ($paginas as $pagina_idx => $items_pagina): ?>
        <div class="pdf-page">
            <!-- Header -->
            <div class="header">
                <div class="header-flex">
                    <div class="header-left">
                        <img src="<?php echo htmlspecialchars($logo_path, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" class="logo">
                    </div>
                    <div class="header-center">
                        <?php if (array_key_exists('company_name', $settings) && trim($settings['company_name']) !== ''): ?>
                            <p class="company-name"
                                style="margin: 0 0 6px 0; font-weight: bold; font-size: 1.15rem; text-align: center;">
                                <?php echo htmlspecialchars($settings['company_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        <?php endif; ?>
                        <div style="text-align:center;">
                            <h2 style="margin:0; font-weight: 700; color: #000;">COTIZACIÓN</h2>
                            <p class="fecha" style="margin:0; font-weight: 700; color: #000;">Fecha:
                                <?php echo date('d/m/Y', strtotime($cotizacion['fecha'])); ?></p>
                            <p class="fecha" style="margin:0; font-weight: 700; color: #000;">Cotización #<?php echo str_pad($id, 6, '0', STR_PAD_LEFT); ?>
                            </p>
                        </div>
                    </div>
                    <div class="header-right">
                        <div class="info-empresa">
                            <?php if (trim($company_line1) !== ''): ?>
                                <p><?php echo $company_line1; ?></p><?php endif; ?>
                            <?php if (trim($company_line2) !== ''): ?>
                                <p><?php echo $company_line2; ?></p><?php endif; ?>
                            <?php if (trim($company_line3) !== ''): ?>
                                <p><?php echo $company_line3; ?></p><?php endif; ?>
                            <?php if (trim($company_rtn) !== ''): ?>
                                <p><?php echo $company_rtn; ?></p><?php endif; ?>
                            <?php if (trim($company_cai) !== ''): ?>
                                <p><?php echo $company_cai; ?></p><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Cliente Info -->
            <div class="cliente-info">
                <div class="cliente-row">
                    <div class="cliente-col">
                        <span class="cliente-label" style="font-weight: 700; color: #000;">Cliente:</span> <span style="font-weight: 700; color: #000;"><?php echo htmlspecialchars($cotizacion['cliente']); ?></span>
                    </div>
                    <div class="cliente-col">
                        <span class="cliente-label" style="font-weight: 700; color: #000;">RTN:</span> <span style="font-weight: 700; color: #000;"><?php echo htmlspecialchars($cotizacion['rtn_cliente']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Tabla de Items -->
            <table class="table-items">
                <thead>
                    <tr>
                        <th style="width: 10%;">Cant.</th>
                        <th style="width: 50%;">Descripción</th>
                        <th style="width: 20%;">P. Unit.</th>
                        <th style="width: 20%;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items_pagina as $item): ?>
                        <tr>
                            <td><?php echo $item['cantidad']; ?></td>
                            <td><?php echo htmlspecialchars($item['descripcion']); ?></td>
                            <td><?php echo $currency_symbol; ?>         <?php echo number_format($item['precio_unitario'], 2); ?></td>
                            <td><?php echo $currency_symbol; ?>         <?php echo number_format($item['total'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if ($pagina_idx == $total_paginas - 1): // Totales solo en la última página ?>
                        <tr class="total-row">
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td style="text-align: right; font-weight: 700;">Subtotal:</td>
                            <td style="font-weight: 700;"><?php echo $currency_symbol; ?>
                                <?php echo number_format($subtotal_calc, 2); ?></td>
                        </tr>
                        <?php if ($discount_amount > 0): ?>
                            <tr class="total-row">
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td style="text-align: right; font-weight: 700;">
                                    Descuento<?php echo ($desc_type === 'percent') ? ' (' . number_format($desc_value, 2) . '%)' : ''; ?>:
                                </td>
                                <td style="font-weight: 700; color: #dc2626;">- <?php echo $currency_symbol; ?>
                                    <?php echo number_format($discount_amount, 2); ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php if ($modo === 'con'): ?>
                            <tr class="total-row">
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td style="text-align: right; font-weight: 700;">Impuesto
                                    (<?php echo number_format($tax_rate * 100, 0); ?>%):</td>
                                <td style="font-weight: 700;"><?php echo $currency_symbol; ?>
                                    <?php echo number_format($isv_calc, 2); ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr class="total-row total-final">
                            <td>&nbsp;</td>
                            <td>&nbsp;</td>
                            <td style="text-align: right; font-weight: 700; font-size: 13px;">Total:</td>
                            <td style="font-weight: 700; font-size: 13px;"><?php echo $currency_symbol; ?>
                                <?php echo number_format($total_con_impuesto, 2); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Footer -->
            <div class="footer" style="text-align:center; margin-top:18px;">
                <?php if (trim($company_cai) !== ''): ?>
                    <p style="margin:0; font-weight:700; color: #000;"><?php echo $company_cai; ?></p><?php endif; ?>
                <p style="margin:0; font-weight: 700; color: #000;">Gracias por su preferencia</p>
                <?php if ($total_paginas > 1): ?>
                    <p style="margin:0; font-size:10px; font-weight: 700; color:#000;">Página <?php echo ($pagina_idx + 1); ?> de
                        <?php echo $total_paginas; ?></p><?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>

</html>