<?php
header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Cotización - <?php echo defined('COMPANY_NAME') ? COMPANY_NAME : 'Empresa'; ?></title>
    <link id="favicon16" rel="icon" type="image/png"
        href="<?php echo defined('LOGO_PATH') ? LOGO_PATH : 'logo.png'; ?>">
    <link id="favicon32" rel="shortcut icon" href="<?php echo defined('LOGO_PATH') ? LOGO_PATH : 'logo.png'; ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="main.css">
</head>

<body>
    <a href="pdf-converter.html"><button class="btn btn-success" >Convertidor de PDF a imagen</button></a>
    <div class="container">
        <div class="card">
            <div class="header">
                <div class="header-logo">
                    <img id="logo-img" src="<?php echo defined('LOGO_PATH') ? LOGO_PATH : 'logo.png'; ?>"
                        alt="<?php echo defined('COMPANY_NAME') ? COMPANY_NAME : 'Empresa'; ?>">
                    <script>
                        // Extraer color principal del logo y actualizar CSS y PDF
                        function getDominantColor(imgEl, callback) {
                            const canvas = document.createElement('canvas');
                            const ctx = canvas.getContext('2d');
                            imgEl.crossOrigin = 'Anonymous';
                            imgEl.onload = function () {
                                canvas.width = imgEl.naturalWidth;
                                canvas.height = imgEl.naturalHeight;
                                ctx.drawImage(imgEl, 0, 0);
                                const data = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
                                let r = 0, g = 0, b = 0, count = 0;
                                for (let i = 0; i < data.length; i += 4) {
                                    const alpha = data[i + 3];
                                    if (alpha >= 128) { // Solo píxeles opacos
                                        r += data[i]; g += data[i + 1]; b += data[i + 2]; count++;
                                    }
                                }
                                if (count > 0) {
                                    r = Math.round(r / count); g = Math.round(g / count); b = Math.round(b / count);
                                    callback(`rgb(${r},${g},${b})`);
                                } else {
                                    callback('rgb(127,127,127)'); // fallback gris si todo es transparente
                                }
                            };
                            if (imgEl.complete) imgEl.onload();
                        }
                        function applyThemeColor(color) {
                            document.documentElement.style.setProperty('--primary', color);
                            document.documentElement.style.setProperty('--primary-light', color);
                            document.documentElement.style.setProperty('--primary-dark', color);
                            // Calcular color RGBA con opacidad 15% para fondo
                            let rgba = color;
                            if (color.startsWith('rgb(')) {
                                rgba = color.replace('rgb(', 'rgba(').replace(')', ',0.15)');
                            } else if (/^#[0-9a-fA-F]{6}$/.test(color)) {
                                // Convertir hex a rgba
                                const r = parseInt(color.substr(1, 2), 16);
                                const g = parseInt(color.substr(3, 2), 16);
                                const b = parseInt(color.substr(5, 2), 16);
                                rgba = `rgba(${r},${g},${b},0.15)`;
                            }
                            document.documentElement.style.setProperty('--primary-bg', rgba);
                            localStorage.setItem('themeColor', color);
                            // Actualizar PDF: guardar color en un input oculto
                            let pdfColor = document.getElementById('pdf-theme-color');
                            if (!pdfColor) {
                                pdfColor = document.createElement('input');
                                pdfColor.type = 'hidden';
                                pdfColor.id = 'pdf-theme-color';
                                document.body.appendChild(pdfColor);
                            }
                            pdfColor.value = color;
                        }
                        document.addEventListener('DOMContentLoaded', function () {
                            const logo = document.getElementById('logo-img');
                            let color = localStorage.getItem('themeColor');
                            if (color) applyThemeColor(color);
                            if (logo) {
                                getDominantColor(logo, function (newColor) {
                                    applyThemeColor(newColor);
                                });
                            }
                        });
                    </script>
                </div>
                <div class="header-center">
                    <h1>COTIZACIÓN</h1>
                    <p class="fecha" id="fechaActual"></p>
                    <div class="company-info-center">
                        <p id="company-name-center">
                            <strong><?php echo defined('COMPANY_NAME') ? COMPANY_NAME : 'Empresa'; ?></strong>
                        </p>
                        <p id="company-line1-center"><?php echo COMPANY_LINE1; ?></p>
                        <p id="company-line2-center"><?php echo COMPANY_LINE2; ?></p>
                        <p id="company-line3-center"><?php echo COMPANY_LINE3; ?></p>
                        <p id="company-rtn-center"><?php echo COMPANY_RTN; ?></p>
                        <?php if (defined('COMPANY_CAI') && COMPANY_CAI): ?>
                            <p id="company-cai-center"><?php echo COMPANY_CAI; ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="header-right"></div>
            </div>

            <div class="tabs">
                <button class="tab active" onclick="cambiarTab('nueva')">Nueva Cotización</button>
                <button class="tab" onclick="cambiarTab('lista')">Cotizaciones Guardadas</button>
                <button class="tab" onclick="cambiarTab('config')">Configuración</button>
            </div>
        </div>

        <div id="tab-nueva" class="tab-content active">
            <div class="card">
                <h2 class="section-title">📋 Datos del Cliente</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label>Cliente:</label>
                        <input type="text" id="cliente" placeholder="Nombre del cliente">
                    </div>
                    <div class="form-group">
                        <label>RTN Cliente:</label>
                        <input type="text" id="rtn_cliente" placeholder="RTN del cliente">
                    </div>
                    <div class="form-group">
                        <label>Fecha de Cotización:</label>
                        <input type="date" id="fecha_cotizacion">
                    </div>
                </div>
            </div>

            <div class="card">
                <h2 class="section-title">📦 Agregar Producto/Servicio</h2>

                <div class="form-row">
                    <div class="form-group">
                        <label>Cantidad:</label>
                        <input type="number" id="cantidad" value="1" min="1">
                    </div>
                    <div class="form-group">
                        <label>Descripción:</label>
                        <input type="text" id="descripcion" placeholder="Ej: Ventana PVC vidrio azul">
                    </div>
                </div>

                <div class="form-group">
                    <label>Tipo de Precio:</label>
                    <div class="tipo-calculo">
                        <button class="btn-tipo active" onclick="cambiarTipoCalculo('directo')">Precio Directo</button>
                        <button class="btn-tipo" onclick="cambiarTipoCalculo('area')">Calcular por Área</button>
                    </div>
                </div>

                <div id="precio-directo-section" class="form-group">
                    <label>Precio Unitario (<span id="label-currency-1">L.</span>):</label>
                    <input type="number" id="precio_unitario" step="0.01" placeholder="0.00">
                    <small id="impuesto-nota" style="display:block;color:#666">Se deducirá el impuesto automáticamente
                        del precio ingresado.</small>
                </div>

                <div id="area-section" class="area-section">
                    <h3>Cálculo por Área (cm → m²)</h3>
                    <div class="area-grid">
                        <div class="form-group">
                            <label>Ancho (cm):</label>
                            <input type="number" id="ancho" step="0.1" placeholder="103" oninput="calcularArea()">
                        </div>
                        <div class="form-group">
                            <label>Alto (cm):</label>
                            <input type="number" id="alto" step="0.1" placeholder="112.3" oninput="calcularArea()">
                        </div>
                        <div class="form-group">
                            <label>Precio por m² (<span id="label-currency-2">L.</span>):</label>
                            <input type="number" id="precio_m2" step="0.01" placeholder="0.00" oninput="calcularArea()">
                        </div>
                    </div>
                    <div id="area-result" class="area-result">
                        <p>Área calculada: <strong id="area-calculada">0.0000 m²</strong></p>
                        <p>Precio unitario: <strong id="precio-calculado">L. 0.00</strong></p>
                    </div>
                </div>

                <button class="btn btn-primary btn-full" onclick="agregarItem()">Agregar a la Cotización</button>
            </div>

            <div class="card">
                <h2 class="section-title">📊 Productos y Servicios</h2>
                <div id="alerta-container"></div>

                <div id="tabla-items">
                    <div class="empty-state">
                        <p>No hay productos agregados</p>
                    </div>
                </div>

                <div id="totales-section" style="display: none;">
                    <div class="totales">
                        <div class="totales-box">
                            <div class="total-row total-final">
                                <span>Total:</span>
                                <strong id="total-display">L. 0.00</strong>
                            </div>
                        </div>
                    </div>

                    <div class="btn-group">
                        <button class="btn btn-secondary" onclick="limpiarCotizacion()">Limpiar Todo</button>
                        <button class="btn btn-success" onclick="guardarCotizacion()">Guardar Cotización</button>
                    </div>
                </div>
            </div>
        </div>

        <div id="tab-lista" class="tab-content">
            <div class="card">
                <h2 class="section-title">📁 Cotizaciones Guardadas</h2>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <input type="text" id="buscar-cotizacion" placeholder="Buscar por nombre del cliente, fecha (DD/MM/YYYY) o número de cotización..." style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
                </div>
                
                <div id="lista-cotizaciones" class="lista-cotizaciones">
                    <div class="empty-state">
                        <p>Cargando cotizaciones...</p>
                    </div>
                </div>
            </div>
        </div>

        <div id="tab-config" class="tab-content">
            <div class="card">
                <h2 class="section-title">⚙️ Configuración</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label>Moneda (símbolo):</label>
                        <input type="text" id="cfg_currency_symbol" placeholder="L.">
                    </div>
                    <div class="form-group">
                        <label>Impuesto (%):</label>
                        <input type="number" id="cfg_tax_rate" step="0.01" placeholder="15">
                    </div>
                </div>
                <h3 class="section-title">🏢 Datos de la empresa</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Nombre de la empresa:</label>
                        <input type="text" id="cfg_company_name" placeholder="Nombre">
                    </div>
                    <div class="form-group">
                        <label>RTN:</label>
                        <input type="text" id="cfg_company_rtn" placeholder="RTN">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Línea 1 (dirección):</label>
                        <input type="text" id="cfg_company_line1" placeholder="Dirección">
                    </div>
                    <div class="form-group">
                        <label>Línea 2 (teléfono):</label>
                        <input type="text" id="cfg_company_line2" placeholder="Teléfono">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Línea 3 (extra):</label>
                        <input type="text" id="cfg_company_line3" placeholder="Extra">
                    </div>
                    <div class="form-group">
                        <label>CAI:</label>
                        <input type="text" id="cfg_company_cai" placeholder="CAI">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Logo (también se usará como favicon):</label>
                        <input type="file" id="cfg_logo_file"
                            accept="image/png,image/jpeg,image/x-icon,image/vnd.microsoft.icon">
                        <button class="btn btn-secondary" onclick="subirLogo()">Subir Logo</button>
                    </div>
                </div>
                <div class="btn-group">
                    <button class="btn btn-success" onclick="guardarConfiguracion()">Guardar Configuración</button>
                </div>
                <div id="config-alerta"></div>
            </div>
        </div>
    </div>

    <div id="modal-confirmar" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Confirmar Eliminación</h2>
            </div>
            <p>¿Está seguro que desea eliminar esta cotización?</p>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
                <button class="btn btn-danger" onclick="confirmarEliminar()">Eliminar</button>
            </div>
        </div>
    </div>

    <!-- Modal Descuento -->
    <div id="modal-descuento" class="modal" aria-hidden="true">
        <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="modal-descuento-titulo">
            <div class="modal-header">
                <h2 id="modal-descuento-titulo">Descuento opcional</h2>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="desc-valor">Valor de descuento</label>
                    <input type="text" id="desc-valor" placeholder="Ej: 10 o 10% o 250" inputmode="decimal">
                    <small class="modal-help">Déjalo en blanco o 0 para no aplicar descuento.</small>
                </div>
                <div class="form-group">
                    <label>Tipo de descuento</label>
                    <div class="radio-group">
                        <label><input type="radio" name="descType" value="percent" checked> Porcentaje (%)</label>
                        <label><input type="radio" name="descType" value="amount"> Monto fijo</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button id="btn-desc-cancelar" class="btn btn-secondary" type="button">Cancelar</button>
                <button id="btn-desc-generar" class="btn btn-success" type="button">Generar PDF</button>
            </div>
        </div>
    </div>

    <script src="drag-drop.js"></script>
    <script>
        let items = [];
        let tipoCalculoActual = 'directo';
        let cotizacionEditando = null;
        let idEliminar = null;
        let cotizacionesGuardadas = []; // Variable para almacenar todas las cotizaciones
        // Settings
        let currencySymbol = 'L.';
        let taxRate = 0.15; // 15% por defecto
        let logoPath = '<?php echo defined('LOGO_PATH') ? LOGO_PATH : 'logo.png'; ?>';
        let faviconPath = '<?php echo defined('FAVICON_PATH') ? FAVICON_PATH : 'favicon.png'; ?>';
        let companyName = '<?php echo defined('COMPANY_NAME') ? COMPANY_NAME : 'Empresa'; ?>';
        let companyLine1 = '<?php echo COMPANY_LINE1; ?>';
        let companyLine2 = '<?php echo COMPANY_LINE2; ?>';
        let companyLine3 = '<?php echo COMPANY_LINE3; ?>';
        let companyRTN = '<?php echo COMPANY_RTN; ?>';
        let companyCAI = '<?php echo defined('COMPANY_CAI') ? COMPANY_CAI : ''; ?>';

        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('fechaActual').textContent = 'Fecha: ' + new Date().toLocaleDateString('es-HN');
            
            // Inicializar fecha de cotización con la fecha de hoy
            const hoy = new Date().toISOString().split('T')[0];
            document.getElementById('fecha_cotizacion').value = hoy;
            
            // Agregar event listener para el buscador de cotizaciones
            const buscador = document.getElementById('buscar-cotizacion');
            if (buscador) {
                buscador.addEventListener('input', function(e) {
                    filtrarCotizaciones(e.target.value);
                });
            }
            
            cargarSettings();
        });

        async function cargarSettings() {
            try {
                const res = await fetch('api.php?action=get_settings&_=' + Date.now());
                const data = await res.json();
                if (data.success && data.settings) {
                    if ('currency_symbol' in data.settings) currencySymbol = data.settings.currency_symbol;
                    if ('tax_rate' in data.settings) taxRate = parseFloat(data.settings.tax_rate);
                    if ('logo_path' in data.settings) logoPath = data.settings.logo_path;
                    if ('favicon_path' in data.settings) faviconPath = data.settings.favicon_path || data.settings.logo_path || faviconPath;
                    if ('company_name' in data.settings) companyName = data.settings.company_name;
                    if ('company_line1' in data.settings) companyLine1 = data.settings.company_line1;
                    if ('company_line2' in data.settings) companyLine2 = data.settings.company_line2;
                    if ('company_line3' in data.settings) companyLine3 = data.settings.company_line3;
                    if ('company_rtn' in data.settings) companyRTN = data.settings.company_rtn;
                    if ('company_cai' in data.settings) companyCAI = data.settings.company_cai;
                    // Aplicar en UI
                    document.getElementById('label-currency-1').textContent = currencySymbol;
                    document.getElementById('label-currency-2').textContent = currencySymbol;
                    actualizarFavicon(faviconPath);
                    const logoImg = document.getElementById('logo-img');
                    if (logoImg) logoImg.src = logoPath;
                    if (logoImg) logoImg.alt = companyName;
                    // Header empresa
                    const l1 = document.getElementById('company-line1'); if (l1) l1.textContent = companyLine1;
                    const l2 = document.getElementById('company-line2'); if (l2) l2.textContent = companyLine2;
                    const l3 = document.getElementById('company-line3'); if (l3) l3.textContent = companyLine3;
                    const rtn = document.getElementById('company-rtn'); if (rtn) rtn.textContent = companyRTN;
                    const cai = document.getElementById('company-cai'); if (cai) { cai.textContent = companyCAI; cai.style.display = companyCAI ? 'block' : 'none'; }
                    // Header empresa (centro)
                    const setTextOrHide = (id, val) => { const el = document.getElementById(id); if (!el) return; const t = (val || '').trim(); el.textContent = t; el.style.display = t ? 'block' : 'none'; };
                    setTextOrHide('company-name-center', companyName);
                    setTextOrHide('company-line1-center', companyLine1);
                    setTextOrHide('company-line2-center', companyLine2);
                    setTextOrHide('company-line3-center', companyLine3);
                    setTextOrHide('company-rtn-center', companyRTN);
                    setTextOrHide('company-cai-center', companyCAI);
                    // Title
                    document.title = 'Sistema de Cotización - ' + companyName;
                    // Prefill config inputs
                    const ccs = document.getElementById('cfg_currency_symbol');
                    const ctr = document.getElementById('cfg_tax_rate');
                    if (ccs) ccs.value = currencySymbol;
                    if (ctr) ctr.value = (taxRate * 100).toFixed(2).replace(/\.00$/, '');
                    const cn = document.getElementById('cfg_company_name'); if (cn) cn.value = companyName;
                    const cl1 = document.getElementById('cfg_company_line1'); if (cl1) cl1.value = companyLine1;
                    const cl2 = document.getElementById('cfg_company_line2'); if (cl2) cl2.value = companyLine2;
                    const cl3 = document.getElementById('cfg_company_line3'); if (cl3) cl3.value = companyLine3;
                    const cr = document.getElementById('cfg_company_rtn'); if (cr) cr.value = companyRTN;
                    const ccai = document.getElementById('cfg_company_cai'); if (ccai) ccai.value = companyCAI;
                    actualizarTabla(); // refrescar símbolos si ya hay items
                }
            } catch (e) {
                console.error('No se pudieron cargar las configuraciones', e);
            }
        }

        function actualizarFavicon(path) {
            const f16 = document.getElementById('favicon16');
            const f32 = document.getElementById('favicon32');
            if (f16) f16.href = path;
            if (f32) f32.href = path;
        }

        function cambiarTab(tab) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));

            if (tab === 'nueva') {
                document.querySelector('.tab:nth-child(1)').classList.add('active');
                document.getElementById('tab-nueva').classList.add('active');
            } else if (tab === 'lista') {
                document.querySelector('.tab:nth-child(2)').classList.add('active');
                document.getElementById('tab-lista').classList.add('active');
                cargarCotizaciones();
            } else if (tab === 'config') {
                document.querySelector('.tab:nth-child(3)').classList.add('active');
                document.getElementById('tab-config').classList.add('active');
            }
        }

        function cambiarTipoCalculo(tipo) {
            tipoCalculoActual = tipo;
            document.querySelectorAll('.btn-tipo').forEach(btn => btn.classList.remove('active'));

            if (tipo === 'directo') {
                document.querySelectorAll('.btn-tipo')[0].classList.add('active');
                document.getElementById('precio-directo-section').style.display = 'block';
                document.getElementById('area-section').classList.remove('active');
            } else {
                document.querySelectorAll('.btn-tipo')[1].classList.add('active');
                document.getElementById('precio-directo-section').style.display = 'none';
                document.getElementById('area-section').classList.add('active');
            }
        }

        function calcularArea() {
            const ancho = parseFloat(document.getElementById('ancho').value) || 0;
            const alto = parseFloat(document.getElementById('alto').value) || 0;
            const precioM2 = parseFloat(document.getElementById('precio_m2').value) || 0;

            if (ancho > 0 && alto > 0) {
                const areaM2 = (ancho * alto) / 10000;
                const precioUnitarioBruto = areaM2 * precioM2;

                document.getElementById('area-calculada').textContent = areaM2.toFixed(4) + ' m²';
                document.getElementById('precio-calculado').textContent = currencySymbol + ' ' + formatearMoneda(precioUnitarioBruto);
                document.getElementById('area-result').style.display = 'block';
            } else {
                document.getElementById('area-result').style.display = 'none';
            }
        }

        function agregarItem() {
            const cantidad = parseInt(document.getElementById('cantidad').value) || 1;
            const descripcion = document.getElementById('descripcion').value.trim();

            if (!descripcion) {
                mostrarAlerta('Por favor ingrese una descripción', 'error');
                return;
            }

            let item = {
                id: Date.now(),
                cantidad: cantidad,
                descripcion: descripcion,
                tipo_calculo: tipoCalculoActual
            };

            if (tipoCalculoActual === 'directo') {
                const precioUnitarioBruto = parseFloat(document.getElementById('precio_unitario').value) || 0;
                if (precioUnitarioBruto === 0) {
                    mostrarAlerta('Por favor ingrese el precio unitario', 'error');
                    return;
                }
                item.precio_unitario = precioUnitarioBruto;
                item.total = cantidad * precioUnitarioBruto;
            } else {
                const ancho = parseFloat(document.getElementById('ancho').value) || 0;
                const alto = parseFloat(document.getElementById('alto').value) || 0;
                const precioM2 = parseFloat(document.getElementById('precio_m2').value) || 0;

                if (ancho === 0 || alto === 0 || precioM2 === 0) {
                    mostrarAlerta('Por favor complete todos los campos para el cálculo por área', 'error');
                    return;
                }

                const areaM2 = (ancho * alto) / 10000;
                const precioUnitarioBruto = areaM2 * precioM2;

                item.ancho = ancho;
                item.alto = alto;
                item.area_m2 = areaM2;
                item.precio_m2 = precioM2;
                item.precio_unitario = precioUnitarioBruto;
                item.total = cantidad * precioUnitarioBruto;
                item.descripcion = `${descripcion} (${ancho} x ${alto} cm - ${areaM2.toFixed(2)} m²)`;
            }

            items.push(item);
            actualizarTabla();
            limpiarFormulario();
            mostrarAlerta('Producto agregado exitosamente', 'success');
        }

        function eliminarItem(id) {
            items = items.filter(item => item.id !== id);
            actualizarTabla();
        }

        function actualizarTabla() {
            const container = document.getElementById('tabla-items');

            if (items.length === 0) {
                container.innerHTML = '<div class="empty-state"><p>No hay productos agregados</p></div>';
                document.getElementById('totales-section').style.display = 'none';
                return;
            }

            let html = '<table><thead><tr><th style="width:40px"></th><th style="width:90px">Cant.</th><th style="width:220px">Descripción</th><th style="width:120px">P. Unit.</th><th style="width:90px">Total</th><th style="width:80px">Acción</th></tr></thead><tbody id="items-tbody">';

            items.forEach((item, idx) => {
                html += `<tr data-item-id="${item.id}" data-idx="${idx}" class="draggable-row">
                        <td style="width:40px;cursor:move;text-align:center;" class="drag-handle" title="Arrastrar para reordenar">⋮⋮</td>
                        <td><input type="number" min="1" value="${item.cantidad}" style="width:100%;min-width:60px;box-sizing:border-box;" onchange="editarItemCampo(${item.id}, 'cantidad', this.value)"></td>
                        <td style="position:relative;">
                            <textarea class="desc-edit" data-idx="${idx}" style="width:100%;min-width:120px;box-sizing:border-box;resize:vertical;overflow:auto;line-height:1.3;font-family:inherit;font-size:inherit;color:inherit;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:6px;padding:6px 10px;" onchange="editarItemCampo(${item.id}, 'descripcion', this.value)" rows="1">${item.descripcion}</textarea>
                        </td>
                        <td>
                            <input type="number" step="0.01" min="0" value="${item.precio_unitario}" style="width:100%;min-width:80px;box-sizing:border-box;${item.tipo_calculo === 'area' ? 'background:#eee;color:#888;' : ''}" ${item.tipo_calculo === 'area' ? 'readonly disabled' : ''}>
                            <div style="font-size:0.85em;color:var(--gray-600);margin-top:2px;">
                                ${currencySymbol + ' ' + formatearMoneda(item.precio_unitario)}
                            </div>
                        </td>
                        <td style="width:90px">${currencySymbol} ${formatearMoneda(item.total)}</td>
                        <td style="width:80px"><button type="button" class="btn btn-danger" onclick="eliminarItem(${item.id})">Eliminar</button></td>
                    </tr>`;
            });
            // Permite editar los campos de un item directamente en la tabla
            function editarItemCampo(id, campo, valor) {
                const idx = items.findIndex(it => it.id === id);
                if (idx === -1) return;
                if (campo === 'cantidad') {
                    items[idx].cantidad = Math.max(1, parseInt(valor) || 1);
                } else if (campo === 'descripcion') {
                    items[idx].descripcion = valor.trim();
                } else if (campo === 'precio_unitario') {
                    // Solo permitir editar si no es tipo area
                    if (items[idx].tipo_calculo !== 'area') {
                        items[idx].precio_unitario = Math.max(0, parseFloat(valor) || 0);
                    }
                }
                // Recalcular total
                items[idx].total = items[idx].cantidad * items[idx].precio_unitario;
                actualizarTabla();
            }

            html += '</tbody></table>';
            container.innerHTML = html;

            // Expande y setea el valor de cada textarea de descripción
            setTimeout(() => {
                const textareas = container.querySelectorAll('textarea.desc-edit');
                textareas.forEach(ta => {
                    const idx = parseInt(ta.getAttribute('data-idx'));
                    if (!isNaN(idx) && items[idx]) {
                        ta.value = items[idx].descripcion || '';
                        ta.style.height = 'auto';
                        ta.style.height = (ta.scrollHeight) + 'px';
                        ta.addEventListener('input', function () {
                            this.style.height = 'auto';
                            this.style.height = (this.scrollHeight) + 'px';
                        });
                    }
                });
            }, 0);

            // Configurar drag and drop
            configurarDragAndDrop();

            actualizarTotales();
            document.getElementById('totales-section').style.display = 'block';
        }

        function actualizarTotales() {
            const total = items.reduce((sum, item) => sum + item.total, 0);
            document.getElementById('total-display').textContent = currencySymbol + ' ' + formatearMoneda(total);
        }

        function formatearMoneda(valor) {
            return valor.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }

        function limpiarFormulario() {
            document.getElementById('cantidad').value = 1;
            document.getElementById('descripcion').value = '';
            document.getElementById('precio_unitario').value = '';
            document.getElementById('ancho').value = '';
            document.getElementById('alto').value = '';
            document.getElementById('precio_m2').value = '';
            document.getElementById('area-result').style.display = 'none';
        }

        function limpiarCotizacion() {
            if (confirm('¿Está seguro que desea limpiar toda la cotización?')) {
                items = [];
                document.getElementById('cliente').value = '';
                document.getElementById('rtn_cliente').value = '';
                cotizacionEditando = null;
                actualizarTabla();
                limpiarFormulario();
            }
        }

        function mostrarAlerta(mensaje, tipo) {
            const container = document.getElementById('alerta-container');
            const clase = tipo === 'success' ? 'alert-success' : 'alert-error';
            container.innerHTML = `<div class="alert ${clase}">${mensaje}</div>`;

            setTimeout(() => {
                container.innerHTML = '';
            }, 3000);
        }

        async function guardarCotizacion() {
            const cliente = document.getElementById('cliente').value.trim();
            const rtnCliente = document.getElementById('rtn_cliente').value.trim();

            // Sincronizar los valores editados en la tabla con el arreglo 'items'
            const container = document.getElementById('tabla-items');
            if (container) {
                const filas = container.querySelectorAll('tbody tr');
                filas.forEach((fila, idx) => {
                    const cantidadInput = fila.querySelector('input[type="number"]');
                    const descTextarea = fila.querySelector('textarea.desc-edit');
                    const precioInput = fila.querySelectorAll('input[type="number"]')[1];
                    if (items[idx]) {
                        if (cantidadInput) items[idx].cantidad = Math.max(1, parseInt(cantidadInput.value) || 1);
                        if (descTextarea) items[idx].descripcion = descTextarea.value.trim();
                        if (precioInput) items[idx].precio_unitario = Math.max(0, parseFloat(precioInput.value) || 0);
                        items[idx].total = items[idx].cantidad * items[idx].precio_unitario;
                    }
                });
            }

            if (!cliente) {
                mostrarAlerta('Por favor ingrese el nombre del cliente', 'error');
                return;
            }

            if (items.length === 0) {
                mostrarAlerta('Debe agregar al menos un producto', 'error');
                return;
            }

            const total = items.reduce((sum, item) => sum + item.total, 0);
            const action = cotizacionEditando ? 'actualizar_cotizacion' : 'guardar_cotizacion';

            const fechaInput = document.getElementById('fecha_cotizacion').value;
            const datos = {
                action: action,
                cliente: cliente,
                rtn_cliente: rtnCliente,
                fecha: fechaInput || new Date().toISOString().split('T')[0],
                subtotal: total,
                isv: 0,
                total: total,
                items: items
            };

            if (cotizacionEditando) {
                datos.id = cotizacionEditando;
            }

            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(datos)
                });

                const result = await response.json();

                if (result.success) {
                    mostrarAlerta(cotizacionEditando ? 'Cotización actualizada exitosamente' : 'Cotización guardada exitosamente', 'success');
                    setTimeout(() => {
                        limpiarCotizacion();
                        cambiarTab('lista');
                    }, 1000);
                } else {
                    mostrarAlerta('Error: ' + result.message, 'error');
                }
            } catch (error) {
                mostrarAlerta('Error de conexión', 'error');
                console.error(error);
            }
        }

        async function cargarCotizaciones() {
            try {
                const response = await fetch('api.php?action=listar_cotizaciones');
                const result = await response.json();
                const container = document.getElementById('lista-cotizaciones');

                if (result.success && result.cotizaciones && result.cotizaciones.length > 0) {
                    cotizacionesGuardadas = result.cotizaciones; // Almacenar todas las cotizaciones
                    renderizarCotizaciones(result.cotizaciones);
                } else {
                    cotizacionesGuardadas = [];
                    container.innerHTML = '<div class="empty-state"><p>No hay cotizaciones guardadas</p></div>';
                }
            } catch (error) {
                console.error('Error al cargar cotizaciones:', error);
                document.getElementById('lista-cotizaciones').innerHTML = '<div class="empty-state"><p>Error al cargar cotizaciones</p></div>';
            }
        }

        function renderizarCotizaciones(cotizaciones) {
            const container = document.getElementById('lista-cotizaciones');
            
            if (!cotizaciones || cotizaciones.length === 0) {
                container.innerHTML = '<div class="empty-state"><p>No hay cotizaciones que coincidan con la búsqueda</p></div>';
                return;
            }

            let html = '';
            cotizaciones.forEach(cot => {
                const fechaFormato = new Date(cot.fecha).toLocaleDateString('es-HN');
                const totalFormato = parseFloat(cot.total).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");

                html += `
                    <div class="cotizacion-item">
                        <div class="cotizacion-info">
                            <h3>Cotización #${String(cot.id).padStart(6, '0')}</h3>
                            <p><strong>Cliente:</strong> ${cot.cliente}</p>
                            <p><strong>RTN:</strong> ${cot.rtn_cliente}</p>
                            <p><strong>Fecha:</strong> ${fechaFormato}</p>
                            <p><strong>Total:</strong> ${currencySymbol} ${totalFormato}</p>
                        </div>
                        <div class="cotizacion-actions">
                            <button class="btn btn-primary" onclick="editarCotizacion(${cot.id})">Editar</button>
                            <div class="pdf-dropdown">
                                <button class="btn btn-success" onclick="descargarPDF(${cot.id}); event.stopPropagation();">PDF ▾</button>
                                <div class="pdf-menu" id="pdf-menu-${cot.id}">
                                    <button class="pdf-option" onclick="descargarPDFModo(${cot.id}, 'con'); event.stopPropagation();">Con impuesto</button>
                                    <button class="pdf-option" onclick="descargarPDFModo(${cot.id}, 'sin'); event.stopPropagation();">Sin impuesto</button>
                                </div>
                            </div>
                            <button class="btn btn-danger" onclick="eliminarCotizacion(${cot.id})">Eliminar</button>
                        </div>
                    </div>
                `;
            });
            container.innerHTML = html;
        }

        function filtrarCotizaciones(termino) {
            if (!termino.trim()) {
                renderizarCotizaciones(cotizacionesGuardadas);
                return;
            }

            const terminoLower = termino.toLowerCase();
            const cotizacionesFiltradas = cotizacionesGuardadas.filter(cot => {
                const numCotizacion = String(cot.id).padStart(6, '0');
                const cliente = cot.cliente.toLowerCase();
                const fechaFormato = new Date(cot.fecha).toLocaleDateString('es-HN');
                
                return cliente.includes(terminoLower) || 
                       numCotizacion.includes(terminoLower) || 
                       fechaFormato.includes(terminoLower);
            });

            renderizarCotizaciones(cotizacionesFiltradas);
        }

        async function editarCotizacion(id) {
            try {
                const response = await fetch(`api.php?action=obtener_cotizacion&id=${id}`);
                const result = await response.json();

                if (result.success) {
                    const cot = result.cotizacion;

                    document.getElementById('cliente').value = cot.cliente;
                    document.getElementById('rtn_cliente').value = cot.rtn_cliente;
                    // Asignar fecha directamente sin procesamiento
                    document.getElementById('fecha_cotizacion').value = cot.fecha;
                    // Asignar un id único temporal si el id del item no es único
                    const now = Date.now();
                    items = cot.items.map((item, idx) => ({
                        id: item.id ? (parseInt(item.id) + now + idx) : (now + idx),
                        cantidad: parseInt(item.cantidad),
                        descripcion: item.descripcion,
                        tipo_calculo: item.tipo_calculo,
                        ancho: item.ancho ? parseFloat(item.ancho) : null,
                        alto: item.alto ? parseFloat(item.alto) : null,
                        area_m2: item.area_m2 ? parseFloat(item.area_m2) : null,
                        precio_m2: item.precio_m2 ? parseFloat(item.precio_m2) : null,
                        precio_unitario: parseFloat(item.precio_unitario),
                        total: parseFloat(item.total)
                    }));

                    cotizacionEditando = id;
                    actualizarTabla();
                    cambiarTab('nueva');
                    mostrarAlerta('Cotización cargada para editar', 'success');
                } else {
                    mostrarAlerta('Error al cargar la cotización', 'error');
                }
            } catch (error) {
                mostrarAlerta('Error al cargar la cotización', 'error');
                console.error(error);
            }
        }

        function eliminarCotizacion(id) {
            idEliminar = id;
            document.getElementById('modal-confirmar').classList.add('active');
        }

        async function confirmarEliminar() {
            try {
                const formData = new FormData();
                formData.append('action', 'eliminar_cotizacion');
                formData.append('id', idEliminar);

                const response = await fetch('api.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    mostrarAlerta('Cotización eliminada exitosamente', 'success');
                    cargarCotizaciones();
                } else {
                    mostrarAlerta('Error al eliminar la cotización', 'error');
                }
            } catch (error) {
                mostrarAlerta('Error al eliminar la cotización', 'error');
                console.error(error);
            }

            cerrarModal();
        }

        function cerrarModal() {
            document.getElementById('modal-confirmar').classList.remove('active');
            idEliminar = null;
        }

        function descargarPDF(id) {
            // Toggle dropdown for this id, close others
            document.querySelectorAll('.pdf-menu').forEach(m => {
                if (m.id !== `pdf-menu-${id}`) m.classList.remove('active');
            });
            const menu = document.getElementById(`pdf-menu-${id}`);
            if (menu) menu.classList.toggle('active');
        }

        // Estado temporal para la generación de PDF con descuento
        let pdfPendiente = { id: null, modo: null };

        function descargarPDFModo(id, modo) {
            pdfPendiente.id = id;
            pdfPendiente.modo = modo;
            const modal = document.getElementById('modal-descuento');
            const input = document.getElementById('desc-valor');
            if (input) {
                input.value = '';
                setTimeout(() => input.focus(), 50);
            }
            if (modal) modal.classList.add('active');
        }

        function cerrarModalDescuento() {
            const modal = document.getElementById('modal-descuento');
            if (modal) modal.classList.remove('active');
            // Cerrar cualquier menú PDF abierto
            document.querySelectorAll('.pdf-menu').forEach(m => m.classList.remove('active'));
            pdfPendiente = { id: null, modo: null };
        }

        function generarPDFDesdeModal() {
            if (!pdfPendiente.id || !pdfPendiente.modo) {
                cerrarModalDescuento();
                return;
            }
            const id = pdfPendiente.id;
            const modo = pdfPendiente.modo;
            // Obtener el color principal actual
            let color = localStorage.getItem('themeColor') || '#1e3a8a';
            let url = `generar_pdf.php?id=${id}&modo=${modo}&color=${encodeURIComponent(color)}`;

            const input = document.getElementById('desc-valor');
            const radios = document.querySelectorAll('input[name="descType"]');
            let tipo = 'percent';
            radios.forEach(r => { if (r.checked) tipo = r.value; });

            let valRaw = (input && input.value ? input.value : '').trim();
            if (valRaw) {
                if (/\%\s*$/.test(valRaw)) {
                    tipo = 'percent';
                    valRaw = valRaw.replace('%', '');
                }
                valRaw = valRaw.replace(',', '.');
                const num = parseFloat(valRaw.replace(/[^0-9.\-]/g, ''));
                if (!isNaN(num) && num > 0) {
                    url += `&desc_type=${encodeURIComponent(tipo)}&desc_value=${encodeURIComponent(num)}`;
                }
            }

            url += `&_=${Date.now()}`;
            window.open(url, '_blank');
            cerrarModalDescuento();
        }

        // Cerrar menús al hacer click fuera o Escape
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.pdf-dropdown')) {
                document.querySelectorAll('.pdf-menu').forEach(m => m.classList.remove('active'));
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.pdf-menu').forEach(m => m.classList.remove('active'));
                cerrarModalDescuento();
            }
        });

        // Eventos del modal descuento
        document.addEventListener('DOMContentLoaded', () => {
            const btnGen = document.getElementById('btn-desc-generar');
            const btnCan = document.getElementById('btn-desc-cancelar');
            const modal = document.getElementById('modal-descuento');
            if (btnGen) btnGen.addEventListener('click', generarPDFDesdeModal);
            if (btnCan) btnCan.addEventListener('click', cerrarModalDescuento);
            if (modal) {
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) cerrarModalDescuento();
                });
            }
            const inp = document.getElementById('desc-valor');
            if (inp) {
                inp.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        generarPDFDesdeModal();
                    }
                });
            }
        });

        // ---- Configuración UI ----
        async function guardarConfiguracion() {
            try {
                const newCurrency = (document.getElementById('cfg_currency_symbol').value || '').trim() || currencySymbol;
                const taxPercent = parseFloat(document.getElementById('cfg_tax_rate').value);
                const newTaxRate = isNaN(taxPercent) ? taxRate : (taxPercent / 100);

                const resp = await fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'update_settings',
                        settings: {
                            currency_symbol: newCurrency,
                            tax_rate: newTaxRate,
                            company_name: (document.getElementById('cfg_company_name').value || '').trim(),
                            company_line1: (document.getElementById('cfg_company_line1').value || '').trim(),
                            company_line2: (document.getElementById('cfg_company_line2').value || '').trim(),
                            company_line3: (document.getElementById('cfg_company_line3').value || '').trim(),
                            company_rtn: (document.getElementById('cfg_company_rtn').value || '').trim(),
                            company_cai: (document.getElementById('cfg_company_cai').value || '').trim()
                        }
                    })
                });
                const out = await resp.json();
                if (out.success) {
                    currencySymbol = newCurrency;
                    taxRate = newTaxRate;
                    // Refrescar settings para aplicar cabezales rápidamente
                    await cargarSettings();
                    document.getElementById('label-currency-1').textContent = currencySymbol;
                    document.getElementById('label-currency-2').textContent = currencySymbol;
                    actualizarTabla();
                    mostrarConfigAlerta('Configuración guardada', 'success');
                } else {
                    mostrarConfigAlerta('Error: ' + out.message, 'error');
                }
            } catch (e) {
                mostrarConfigAlerta('Error al guardar configuración', 'error');
                console.error(e);
            }
        }

        function mostrarConfigAlerta(msg, tipo) {
            const el = document.getElementById('config-alerta');
            const clase = tipo === 'success' ? 'alert-success' : 'alert-error';
            el.innerHTML = `<div class="alert ${clase}">${msg}</div>`;
            setTimeout(() => el.innerHTML = '', 3000);
        }

        async function subirLogo() {
            const file = document.getElementById('cfg_logo_file').files[0];
            if (!file) return mostrarConfigAlerta('Seleccione un archivo de logo', 'error');
            const fd = new FormData();
            fd.append('action', 'upload_logo');
            fd.append('file', file);
            try {
                const r = await fetch('api.php', { method: 'POST', body: fd });
                const j = await r.json();
                if (j.success) {
                    logoPath = j.path;
                    // Actualizar logo en la interfaz
                    const logoImg = document.getElementById('logo-img');
                    if (logoImg) logoImg.src = logoPath + '?_=' + Date.now();
                    // Actualizar favicon
                    actualizarFavicon(logoPath);
                    // Forzar recarga de settings para que el PDF y la interfaz usen el nuevo logo
                    await cargarSettings();
                    mostrarConfigAlerta('Logo actualizado', 'success');
                } else {
                    mostrarConfigAlerta('Error: ' + j.message, 'error');
                }
            } catch (e) {
                mostrarConfigAlerta('Error al subir logo', 'error');
                console.error(e);
            }
        }

        // Nota: Ya no se sube favicon por separado; el logo se usa como favicon también.
    </script>
</body>

</html>