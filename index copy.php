<?php
// index.php - Página principal del sistema de cotización
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <link rel="icon" type="image/png" href="favicon.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Cotización - Ventanas y Puertas</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            padding: 30px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .card {
                padding: 20px;
                margin-bottom: 15px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 8px;
            }

            .card {
                padding: 15px;
                margin-bottom: 12px;
                border-radius: 8px;
            }
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #667eea;
            padding-bottom: 20px;
        }

        .header-logo {
            flex: 0 0 auto;
            margin-right: 20px;
        }

        .header-logo img {
            max-width: 300px;
            max-height: 100px;
            height: auto;
        }

        .header-left {
            flex: 1;
        }

        .header-left h1 {
            color: #667eea;
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .header-left .fecha {
            color: #666;
            font-size: 0.9em;
        }

        .header-right {
            text-align: right;
            font-size: 0.85em;
            color: #666;
            line-height: 1.6;
        }

        .header-right p:first-child {
            font-weight: bold;
            color: #333;
        }

        @media (max-width: 1024px) {
            .header {
                flex-direction: column;
                text-align: center;
                align-items: center;
            }

            .header-logo {
                margin-right: 0;
                margin-bottom: 15px;
            }

            .header-left h1 {
                font-size: 2em;
            }

            .header-right {
                text-align: center;
                margin-top: 15px;
                font-size: 0.75em;
            }
        }

        @media (max-width: 480px) {
            .header-left h1 {
                font-size: 1.5em;
                margin-bottom: 5px;
            }

            .header-left .fecha {
                font-size: 0.8em;
            }

            .header-right {
                font-size: 0.7em;
                line-height: 1.4;
            }

            .header-logo img {
                max-width: 200px;
                max-height: 70px;
            }
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #e0e0e0;
        }

        .tab {
            padding: 12px 24px;
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            color: #666;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }

        .tab:hover {
            color: #667eea;
        }

        .tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }

        @media (max-width: 768px) {
            .tabs {
                gap: 5px;
            }

            .tab {
                padding: 10px 16px;
                font-size: 0.9em;
            }
        }

        @media (max-width: 480px) {
            .tabs {
                gap: 3px;
            }

            .tab {
                padding: 8px 12px;
                font-size: 0.85em;
            }
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 0.9em;
        }

        input[type="text"],
        input[type="number"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 0.95em;
            transition: all 0.3s;
        }

        input[type="text"]:focus,
        input[type="number"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        @media (max-width: 480px) {
            label {
                font-size: 0.85em;
                margin-bottom: 6px;
            }

            input[type="text"],
            input[type="number"] {
                padding: 10px;
                font-size: 16px; /* Previene zoom en iOS */
                border-radius: 4px;
            }
        }

        .section-title {
            color: #667eea;
            font-size: 1.5em;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .tipo-calculo {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }

        .btn-tipo {
            flex: 1;
            padding: 15px;
            border: 2px solid #e0e0e0;
            background: #f5f5f5;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.95em;
            font-weight: 600;
            color: #666;
        }

        .btn-tipo:hover {
            background: #e8e8e8;
        }

        .btn-tipo.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        @media (max-width: 768px) {
            .tipo-calculo {
                gap: 10px;
                flex-direction: column;
            }

            .btn-tipo {
                padding: 12px;
                font-size: 0.9em;
            }
        }

        @media (max-width: 480px) {
            .tipo-calculo {
                gap: 8px;
            }

            .btn-tipo {
                padding: 10px;
                font-size: 0.85em;
            }
        }

        .area-section {
            background: #f0f4ff;
            border: 2px solid #667eea;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            display: none;
        }

        .area-section.active {
            display: block;
        }

        .area-section h3 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 1.1em;
        }

        .area-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .area-result {
            background: white;
            padding: 15px;
            border-radius: 6px;
            border: 2px solid #667eea;
            margin-top: 15px;
            display: none;
        }

        .area-result p {
            color: #666;
            font-size: 0.9em;
            margin-bottom: 5px;
        }

        .area-result strong {
            color: #667eea;
            font-size: 1.1em;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-success {
            background: #10b981;
            color: white;
        }

        .btn-success:hover {
            background: #059669;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .btn-secondary:hover {
            background: #4b5563;
        }

        .btn-full {
            width: 100%;
            padding: 15px;
        }

        @media (max-width: 768px) {
            .btn {
                padding: 10px 16px;
                font-size: 0.95em;
            }

            .btn-full {
                padding: 12px;
            }
        }

        @media (max-width: 480px) {
            .btn {
                padding: 10px 12px;
                font-size: 0.9em;
            }

            .btn-full {
                padding: 12px 8px;
                width: 100%;
            }
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        thead {
            background: #667eea;
            color: white;
        }

        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 0.9em;
        }

        th:nth-child(3),
        th:nth-child(4),
        th:nth-child(5) {
            text-align: right;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #e0e0e0;
        }

        td:nth-child(3),
        td:nth-child(4),
        td:nth-child(5) {
            text-align: right;
        }

        tbody tr:hover {
            background: #f9f9f9;
        }

        @media (max-width: 768px) {
            table {
                font-size: 0.9em;
                margin-bottom: 20px;
            }

            th, td {
                padding: 10px;
            }

            th {
                font-size: 0.85em;
            }
        }

        @media (max-width: 480px) {
            table {
                font-size: 0.8em;
                margin-bottom: 15px;
            }

            th, td {
                padding: 8px 5px;
            }

            th {
                font-size: 0.75em;
            }

            td {
                word-break: break-word;
            }

            .btn-danger {
                padding: 6px 8px;
                font-size: 0.75em;
            }
        }

        .totales {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .totales-box {
            width: 300px;
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            border: 2px solid #667eea;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            color: #666;
        }

        .total-row strong {
            color: #333;
        }

        .total-final {
            border-top: 2px solid #667eea;
            margin-top: 10px;
            padding-top: 10px;
            font-size: 1.3em;
            color: #667eea;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .totales {
                justify-content: center;
            }

            .totales-box {
                width: 100%;
                max-width: 300px;
            }
        }

        @media (max-width: 480px) {
            .totales {
                margin-top: 15px;
            }

            .totales-box {
                width: 100%;
                padding: 15px;
            }

            .total-row {
                padding: 6px 0;
                font-size: 0.9em;
            }

            .total-final {
                font-size: 1.1em;
            }
        }

        .btn-group {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        @media (max-width: 768px) {
            .btn-group {
                flex-direction: column;
                gap: 8px;
            }

            .btn-group .btn {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .btn-group {
                gap: 5px;
            }

            .btn-group .btn {
                font-size: 0.85em;
                padding: 8px 10px;
            }
        }

        .lista-cotizaciones {
            margin-top: 20px;
        }

        .cotizacion-item {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .cotizacion-info h3 {
            color: #333;
            margin-bottom: 8px;
        }

        .cotizacion-info p {
            color: #666;
            font-size: 0.9em;
            margin-bottom: 4px;
        }

        .cotizacion-actions {
            display: flex;
            gap: 10px;
        }

        @media (max-width: 768px) {
            .cotizacion-item {
                flex-direction: column;
                align-items: flex-start;
            }

            .cotizacion-actions {
                width: 100%;
                margin-top: 15px;
                flex-wrap: wrap;
            }

            .cotizacion-actions .btn {
                flex: 1;
                min-width: 100px;
                font-size: 0.9em;
                padding: 10px 12px;
            }
        }

        @media (max-width: 480px) {
            .cotizacion-item {
                padding: 15px;
            }

            .cotizacion-info h3 {
                font-size: 0.95em;
            }

            .cotizacion-info p {
                font-size: 0.85em;
            }

            .cotizacion-actions {
                flex-direction: column;
            }

            .cotizacion-actions .btn {
                width: 100%;
            }
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #ef4444;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 10px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
        }

        .modal-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
        }

        .modal-header h2 {
            color: #667eea;
        }

        .modal-footer {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="card">
            <div class="header">
                <div class="header-logo">
                    <img src="logo.png" alt="Logo de la empresa">
                </div>
                <div class="header-left">
                    <h1>SISTEMA DE COTIZACION</h1>
                    <p class="fecha" id="fechaActual"></p>
                </div>
                <div class="header-right">
                    <p><?php echo COMPANY_LINE1; ?></p>
                    <p><?php echo COMPANY_LINE2; ?></p>
                    <p><?php echo COMPANY_LINE3; ?></p>
                    <p><?php echo COMPANY_RTN; ?></p>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="cambiarTab('nueva')">Nueva Cotización</button>
                <button class="tab" onclick="cambiarTab('lista')">Cotizaciones Guardadas</button>
            </div>
        </div>

        <!-- Tab: Nueva Cotización -->
        <div id="tab-nueva" class="tab-content active">
            <!-- Datos del Cliente -->
            <div class="card">
                <h2 class="section-title">Datos del Cliente</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label>Cliente:</label>
                        <input type="text" id="cliente" placeholder="Nombre del cliente">
                    </div>
                    <div class="form-group">
                        <label>RTN Cliente:</label>
                        <input type="text" id="rtn_cliente" placeholder="RTN del cliente">
                    </div>
                </div>
            </div>

            <!-- Formulario de Productos -->
            <div class="card">
                <h2 class="section-title">Agregar Producto/Servicio</h2>
                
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

                <!-- Precio Directo -->
                <div id="precio-directo-section" class="form-group">
                    <label>Precio Unitario (L.):</label>
                    <input type="number" id="precio_unitario" step="0.01" placeholder="0.00">
                </div>

                <!-- Cálculo por Área -->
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
                            <label>Precio por m² (L.):</label>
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

            <!-- Tabla de Items -->
            <div class="card">
                <h2 class="section-title">Productos y Servicios</h2>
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

        <!-- Tab: Lista de Cotizaciones -->
        <div id="tab-lista" class="tab-content">
            <div class="card">
                <h2 class="section-title">Cotizaciones Guardadas</h2>
                <div id="lista-cotizaciones" class="lista-cotizaciones">
                    <div class="empty-state">
                        <p>Cargando cotizaciones...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Confirmación -->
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

    <script>
        let items = [];
        let tipoCalculoActual = 'directo';
        let cotizacionEditando = null;
        let idEliminar = null;

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('fechaActual').textContent = 'Fecha: ' + new Date().toLocaleDateString('es-HN');
            cargarCotizaciones();
        });

        function cambiarTab(tab) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            
            if (tab === 'nueva') {
                document.querySelector('.tab:nth-child(1)').classList.add('active');
                document.getElementById('tab-nueva').classList.add('active');
            } else {
                document.querySelector('.tab:nth-child(2)').classList.add('active');
                document.getElementById('tab-lista').classList.add('active');
                cargarCotizaciones();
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
                const precioUnitario = areaM2 * precioM2;

                document.getElementById('area-calculada').textContent = areaM2.toFixed(4) + ' m²';
                document.getElementById('precio-calculado').textContent = 'L. ' + formatearMoneda(precioUnitario);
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
                const precioUnitario = parseFloat(document.getElementById('precio_unitario').value) || 0;
                if (precioUnitario === 0) {
                    mostrarAlerta('Por favor ingrese el precio unitario', 'error');
                    return;
                }
                item.precio_unitario = precioUnitario;
                item.total = cantidad * precioUnitario;
            } else {
                const ancho = parseFloat(document.getElementById('ancho').value) || 0;
                const alto = parseFloat(document.getElementById('alto').value) || 0;
                const precioM2 = parseFloat(document.getElementById('precio_m2').value) || 0;

                if (ancho === 0 || alto === 0 || precioM2 === 0) {
                    mostrarAlerta('Por favor complete todos los campos para el cálculo por área', 'error');
                    return;
                }

                const areaM2 = (ancho * alto) / 10000;
                const precioUnitario = areaM2 * precioM2;

                item.ancho = ancho;
                item.alto = alto;
                item.area_m2 = areaM2;
                item.precio_m2 = precioM2;
                item.precio_unitario = precioUnitario;
                item.total = cantidad * precioUnitario;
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

            let html = '<table><thead><tr>' +
                '<th>Cant.</th>' +
                '<th>Descripción</th>' +
                '<th>P. Unit.</th>' +
                '<th>Total</th>' +
                '<th>Acción</th>' +
                '</tr></thead><tbody>';

            items.forEach(item => {
                html += `<tr>
                    <td>${item.cantidad}</td>
                    <td>${item.descripcion}</td>
                    <td>L. ${formatearMoneda(item.precio_unitario)}</td>
                    <td>L. ${formatearMoneda(item.total)}</td>
                    <td><button class="btn btn-danger" onclick="eliminarItem(${item.id})">Eliminar</button></td>
                </tr>`;
            });

            html += '</tbody></table>';
            container.innerHTML = html;

            actualizarTotales();
            document.getElementById('totales-section').style.display = 'block';
        }

        function actualizarTotales() {
            const total = items.reduce((sum, item) => sum + item.total, 0);
            document.getElementById('total-display').textContent = 'L. ' + formatearMoneda(total);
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

            const datos = {
                action: action,
                cliente: cliente,
                rtn_cliente: rtnCliente,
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
                    console.log('Detalles:', result);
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

                if (result.success && result.cotizaciones.length > 0) {
                    let html = '';
                    result.cotizaciones.forEach(cot => {
                        html += `
                            <div class="cotizacion-item">
                                <div class="cotizacion-info">
                                    <h3>Cotización #${String(cot.id).padStart(6, '0')}</h3>
                                    <p><strong>Cliente:</strong> ${cot.cliente}</p>
                                    <p><strong>Fecha:</strong> ${new Date(cot.fecha).toLocaleDateString('es-HN')}</p>
                                    <p><strong>Total:</strong> L. ${formatearMoneda(parseFloat(cot.total))}</p>
                                </div>
                                <div class="cotizacion-actions">
                                    <button class="btn btn-primary" onclick="editarCotizacion(${cot.id})">Editar</button>
                                    <button class="btn btn-success" onclick="descargarPDF(${cot.id})">PDF</button>
                                    <button class="btn btn-danger" onclick="eliminarCotizacion(${cot.id})">Eliminar</button>
                                </div>
                            </div>
                        `;
                    });
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<div class="empty-state"><p>No hay cotizaciones guardadas</p></div>';
                }
            } catch (error) {
                document.getElementById('lista-cotizaciones').innerHTML = '<div class="empty-state"><p>Error al cargar cotizaciones</p></div>';
                console.error(error);
            }
        }

        async function editarCotizacion(id) {
            try {
                const response = await fetch(`api.php?action=obtener_cotizacion&id=${id}`);
                const result = await response.json();

                if (result.success) {
                    const cot = result.cotizacion;
                    
                    document.getElementById('cliente').value = cot.cliente;
                    document.getElementById('rtn_cliente').value = cot.rtn_cliente;
                    
                    items = cot.items.map(item => ({
                        id: Date.now() + Math.random(),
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
            window.open(`generar_pdf.php?id=${id}`, '_blank');
        }
    </script>
</body>
</html>