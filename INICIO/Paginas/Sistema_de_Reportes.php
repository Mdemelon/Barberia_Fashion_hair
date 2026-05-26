<?php
session_start();

// Verificación de sesión y rol
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: Inicios_U.php?mensaje=Acceso%20denegado");
    exit();
}

// Requerimos el archivo de estado para el componente inferior de la barra lateral
require_once(__DIR__ . "/../Config/Estado_barberia.php");

$usuario = $_SESSION["nombre"];

$pagina = 'sistema_de_reportes.php';
$estadoBarberia = obtener_estado_barberia();

$host = 'localhost';
$db   = 'fashion_hair';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// ====================== LÓGICA DE BÚSQUEDA POR RANGO DE FECHAS ======================
$fecha_inicio = $_GET['fecha_inicio'] ?? null;
$fecha_fin = $_GET['fecha_fin'] ?? null;
$resultadosBusqueda = [];

if ($fecha_inicio && $fecha_fin) {
    $stmtBusqueda = $pdo->prepare("
        SELECT * FROM citas 
        WHERE fecha BETWEEN :inicio AND :fin 
        AND (estado = 'Confirmado' OR estado = '' OR estado IS NULL) 
        ORDER BY fecha DESC, HOra ASC
    ");
    $stmtBusqueda->execute(['inicio' => $fecha_inicio, 'fin' => $fecha_fin]);
    $resultadosBusqueda = $stmtBusqueda->fetchAll(PDO::FETCH_ASSOC);
}

// ====================== CONSULTAS FIJAS PARA EL TABLERO ======================

// Pagos del Día
$stmtHoy = $pdo->query("SELECT * FROM citas 
                        WHERE fecha = CURDATE() 
                        AND (estado = 'Confirmado' OR estado = '' OR estado IS NULL) 
                        ORDER BY HOra ASC");
$citasHoy = $stmtHoy->fetchAll(PDO::FETCH_ASSOC);

// Pagos de la Semana
$stmtSemana = $pdo->query("SELECT * FROM citas 
                           WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
                           AND (estado = 'Confirmado' OR estado = '' OR estado IS NULL) 
                           ORDER BY fecha ASC");
$citasSemana = $stmtSemana->fetchAll(PDO::FETCH_ASSOC);

// Pagos Antiguos
$stmtAntiguos = $pdo->query("SELECT * FROM citas WHERE fecha < DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND estado = 'Confirmado' ORDER BY fecha DESC, HOra ASC LIMIT 50");
$citasAntiguos = $stmtAntiguos->fetchAll(PDO::FETCH_ASSOC);

// Citas agendadas para los próximos días
$stmtProximas = $pdo->query("SELECT * FROM citas 
                             WHERE fecha > CURDATE() 
                             AND (estado = 'Confirmado' OR estado = 'Revision') 
                             ORDER BY fecha ASC");
$citasProximas = $stmtProximas->fetchAll(PDO::FETCH_ASSOC);

function calcularMonto($servicio) {
    if (empty($servicio)) return 150;

    $precios = [
        'corte de pelo' => 150,
        'afeitado' => 140,
        'afeitado estándar' => 140,
        'afeitado estandar' => 140,
        'corte de barba' => 150,
        'corte de ninos' => 100,
        'afeitado caracteristico' => 180,
        'tinte' => 200,
        'base' => 500,
        'corte clasico' => 150,
        'fade alto' => 160,
        'base con low fade' => 550,
        'midfade' => 160,
        'highlights' => 250
    ];

    // Forzar la separación sin importar si el separador tiene espacios extras o no
    if (strpos($servicio, ',') !== false) {
        $listaServicios = explode(',', $servicio);
        $montoTotal = 0;
        
        foreach ($listaServicios as $s) {
            // trim() quita los espacios molestos antes y después del nombre del servicio
            $sLimpio = mb_strtolower(trim($s), 'UTF-8'); 
            $montoTotal += $precios[$sLimpio] ?? 150; 
        }
        return $montoTotal;
    }

    $servicioLimpio = mb_strtolower(trim($servicio), 'UTF-8');
    return $precios[$servicioLimpio] ?? 150;
}

function generarTabla($citas, $titulo) {
    if (empty($citas)) {
        return "<p style='padding:20px; color:#666; text-align:center;'>No hay registros para: $titulo</p>";
    }

    $html = '
    <div style="margin-top: 30px; margin-bottom: 15px; font-weight: 900; color: #1a1a1a; font-size: 1.2rem; font-family: \'Lato\', sans-serif;">
        <i class="fas fa-calendar-alt" style="margin-right: 8px;"></i> ' . htmlspecialchars($titulo) . '
    </div>
    <div class="table-card" style="margin-bottom: 25px; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background-color: #f8f9fa; font-weight: bold; color: #333; text-transform: uppercase; font-size: 13px; letter-spacing: 0.5px;">
                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #eee;">FECHA</th>
                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #eee;">HORA</th>
                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #eee;">CLIENTE</th>
                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #eee;">SERVICIO</th>
                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #eee;">MONTO</th>
                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #eee;">ESTADO</th>
                    <th style="padding: 15px; text-align: left; border-bottom: 1px solid #eee;">ACCIONES</th>
                </tr>
            </thead>
            <tbody>';

    $totalPeriodo = 0;
    foreach ($citas as $c) {
        $nombreServicio = $c['Servercios'] ?? 'Sin servicio';        
        $monto = calcularMonto($nombreServicio);
        $totalPeriodo += $monto;
        
        $estadoLabel = ($c['estado'] == null || $c['estado'] == '') ? 'Pendiente' : $c['estado'];
        $claseEstado = ($estadoLabel == 'Confirmado') ? 'badge' : 'badge zero'; 
        $estiloBadge = ($estadoLabel == 'Confirmado') ? '' : 'style="background: #fef3c7; color: #92400e;"';

        // Variables formateadas y limpias para pasar directo a JavaScript de forma segura
        $jsCliente = addslashes(htmlspecialchars($c['nombre_de_cliente']));
        $jsHora = substr($c['HOra'], 0, 5);
        $jsServicio = addslashes(htmlspecialchars($nombreServicio));
        $jsFechaStr = date('d/m/Y', strtotime($c['fecha']));

        $html .= "
                <tr class='data-row' style='border-bottom: 1px solid #eee;'>
                    <td style='padding: 15px;'>{$jsFechaStr}</td>
                    <td class='cell-time' style='padding: 15px;'>{$jsHora}</td>
                    <td style='padding: 15px;'>" . htmlspecialchars($c['nombre_de_cliente']) . "</td>
                    <td class='cell-extras' style='padding: 15px; color: #555;'>" . htmlspecialchars($nombreServicio) . "</td>
                    <td class='monto-celda' style='padding: 15px; font-weight: 900; color: #1a1a1a;'>$" . number_format($monto, 2) . "</td>
                    <td style='padding: 15px;'><span class='{$claseEstado}' {$estiloBadge}>" . htmlspecialchars($estadoLabel) . "</span></td>
                    <td style='padding: 15px; display: flex; gap: 6px; align-items: center;'>
                        <button class='btn-action-pago' style='font-size: 13px; padding: 6px 12px; background-color: #1a1a1a; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;' onclick=\"openModal('{$jsCliente}', '{$jsHora}', '{$jsServicio}', {$monto})\">
                            <i class='fas fa-plus' style='margin-right: 4px;'></i> Pago
                        </button>
                        <button class='btn-action-receipt' style='font-size: 13px; padding: 6px 12px; background-color: #0288d1; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; display: inline-flex; align-items: center; gap: 4px;' onclick=\"imprimirReciboFila('{$jsCliente}', '{$jsHora}', '{$jsServicio}', {$monto}, '{$jsFechaStr}')\">
                            <i class='fas fa-print'></i> Recibo
                        </button>
                    </td>
                </tr>";
    }

    $html .= "
                <tr style='background: #f8fafc; font-weight: bold;'>
                    <td colspan='4' style='padding: 15px; border-bottom: none;'><strong>Total estimado</strong></td>
                    <td class='total-periodo-celda' style='padding: 15px; font-weight: 900; color: #1a1a1a; font-size: 1.1rem; border-bottom: none;'>$" . number_format($totalPeriodo, 2) . "</td>
                    <td colspan='2' style='padding: 15px; border-bottom: none;'></td>
                </tr>
            </tbody>
        </table>
    </div>";

    return $html;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sistema de Reportes | Fashion Hair</title>
    <link rel="stylesheet" href="../Assets/css/Panel_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Lato:wght@300;400;700;900&display=swap" rel="stylesheet">
    
    <style>
        .report-summary { display: flex; gap: 20px; margin-bottom: 30px; }
        .summary-card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); flex: 1; max-width: 300px; border-left: 4px solid #1a1a1a; }
        .summary-card.highlight { border-left-color: #2e7d32; }
        .summary-card h4 { margin: 0 0 10px 0; color: #666; font-size: 14px; text-transform: uppercase; }
        .summary-card .value { font-size: 28px; font-weight: bold; color: #1a1a1a; }
        .badge { background: #e3f2fd; color: #1565c0; padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; display: inline-block; }
        .badge.zero { background: #f5f5f5; color: #9e9e9e; }
        .btn-print { background-color: #1a1a1a; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-size: 16px; margin-bottom: 20px; display: inline-flex; align-items: center; gap: 8px; transition: background 0.3s; }
        .btn-print:hover { background-color: #333; }
        .search-card { background: #ffffff; border-radius: 8px; padding: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .filter-group { display: flex; flex-direction: column; gap: 6px; }
        .filter-group label { font-weight: 700; font-size: 0.85rem; color: #666; text-transform: uppercase;}
        .filter-input { padding: 10px 14px; border-radius: 6px; border: 1px solid #ccc; font-family: inherit; outline: none; }
        .search-wrapper { display: flex; align-items: center; background: #f8f9fa; padding: 12px 20px; border-radius: 6px; margin-top: 20px; border: 1px solid #eee;}
        .search-wrapper i { color: #666; margin-right: 15px; }
        .search-wrapper input { border: none; background: transparent; outline: none; width: 100%; font-size: 0.95rem; }

        /* Estilos del Modal */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center; }
        .modal-card { background: #fff; padding: 25px; border-radius: 8px; width: 100%; max-width: 450px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); font-family: 'Lato', sans-serif; }
        .modal-header h3 { margin: 0; font-family: 'Playfair Display', serif; font-size: 1.5rem; }
        .modal-header p { margin: 5px 0 15px; color: #666; font-size: 0.9rem; }
        .total-display { font-size: 1.4rem; font-weight: bold; margin: 15px 0; color: #2e7d32; }
        .custom-select { padding: 10px; width: 100%; border-radius: 6px; border: 1px solid #ccc; margin-bottom: 10px; }
        .btn-add-service { background: #1a1a1a; color: #fff; border: none; padding: 10px; width: 100%; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .selected-item { display: flex; justify-content: space-between; background: #f8f9fa; padding: 8px 12px; border-radius: 6px; margin-bottom: 5px; font-size: 0.9rem; border: 1px solid #eef0f2; }
        .remove-item { background: none; border: none; color: #e63946; cursor: pointer; font-weight: bold; }
        
        .modal-footer { display: flex; gap: 8px; margin-top: 20px; justify-content: flex-end; }
        .btn-cancel { background: #eee; color: #333; border: none; padding: 10px 15px; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .btn-save-pay { background: #2e7d32; color: #fff; border: none; padding: 10px 15px; border-radius: 6px; cursor: pointer; font-weight: bold; }

        @media print {
            .sidebar, .btn-print, .header .user, .search-card, .modal-overlay, .btn-action-pago, .btn-action-receipt { display: none !important; }
            .dashboard { display: block; }
            .contenido { margin: 0; padding: 0; width: 100%; }
        }
    </style>
</head>
<body>

<div class="dashboard">
    <aside class="sidebar">
        <div class="logo">
            <img src="../Assets/img/Imagen_logo.png" alt="Logo Fashion Hair">
            <h2>Fashion hair</h2>
        </div>

        <ul>
            <h3 class="menu-title">Menú Principal</h3>
            <li class="<?php echo ($pagina == 'Inicios_U.php') ? 'activo' : ''; ?>"><a href="Inicios_U.php"><i class="fas fa-house"></i> Inicio</a></li>
            <li class="<?php echo ($pagina == 'galeria.php') ? 'activo' : ''; ?>"><a href="galeria.php"><i class="fas fa-images"></i> Galería</a></li>
            <li class="<?php echo ($pagina == 'servicios.php') ? 'activo' : ''; ?>"><a href="servicios.php"><i class="fas fa-store"></i> Servicio</a></li>
            <li class="<?php echo ($pagina == 'agendarcita.php') ? 'activo' : ''; ?>"><a href="agendarcita.php"><i class="fas fa-calendar-check"></i> Agendar Cita</a></li>
            
            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin') : ?>
            <li class="<?= ($pagina == 'sistema.php') ? 'activo' : ''; ?>"><a href="sistema.php"><i class="fas fa-sliders"></i> Sistema</a></li>
            <li class="<?= ($pagina == 'reportes.php' ) ? 'activo' : ''; ?>"><a href="reportes.php"><i class="fas fa-file-pdf"></i> Reportes</a></li>
            <li class="<?= ($pagina == 'sistema_de_reportes.php') ? 'activo' : ''; ?>"><a href="sistema_de_reportes.php"><i class="fas fa-chart-line"></i> Análisis de Datos</a></li>
            <li class="<?= ($pagina == 'Reporte_de_Servicios.php') ? 'activo' : ''; ?>"><a href="Reporte_de_Servicios.php"><i class="fas fa-clipboard-list"></i> Reportes de Servicios</a></li>
            <?php endif; ?>
        </ul>

        <div class="info">
            <p>6340909168</p>
            <p>Calle 6 Ave. 3 y 4</p>
        </div>

        <div class="estado <?php echo $estadoBarberia; ?>">
            <span>Estado de Barbería</span>
            <h3><?php echo texto_estado_barberia($estadoBarberia); ?></h3>
        </div>
    </aside>

    <main class="contenido">
        <div class="header">
            <div class="header-copy">
                <h1>Sistema de Reportes - Pagos</h1>
                <p>Gestión integral de ingresos de caja, transacciones y servicios de citas solicitados.</p>
            </div>
            <div class="user">
                <i class="fas fa-user"></i> <?php echo htmlspecialchars($usuario, ENT_QUOTES, "UTF-8"); ?>
            </div>
        </div>

        <section class="surface-card">
            <section class="search-card">
                <form method="GET" action="" style="display: flex; gap: 20px; align-items: flex-end; flex-wrap: wrap;">
                    <div class="filter-group">
                        <label>Fecha Inicio:</label>
                        <input type="date" name="fecha_inicio" value="<?= htmlspecialchars($fecha_inicio ?? '') ?>" required class="filter-input">
                    </div>
                    <div class="filter-group">
                        <label>Fecha Fin:</label>
                        <input type="date" name="fecha_fin" value="<?= htmlspecialchars($fecha_fin ?? '') ?>" required class="filter-input">
                    </div>
                    <button type="submit" class="btn-print" style="margin-bottom: 0; font-size: 14px; padding: 11px 20px;">
                        <i class="fas fa-filter"></i> Filtrar Base de Datos
                    </button>
                    <?php if($fecha_inicio): ?>
                        <a href="sistema_de_reportes.php" style="text-decoration: none; color: #e63946; font-size: 0.9rem; font-weight: 700; padding-bottom: 10px; font-family: 'Lato', sans-serif;">Limpiar Filtros</a>
                    <?php endif; ?>
                </form>

                <div class="search-wrapper">
                    <i class="fas fa-search"></i>
                    <input type="text" id="buscador" onkeyup="filtrarTabla()" placeholder="Filtrar resultados visibles abajo (cliente, servicio, etc)...">
                </div>
            </section>

            <?php if ($fecha_inicio && $fecha_fin): ?>
                <div style="border: 2px dashed #1525b3; border-radius: 8px; padding: 10px; margin-bottom: 20px;">
                    <?= generarTabla($resultadosBusqueda, "Resultados del $fecha_inicio al $fecha_fin") ?>
                </div>
            <?php endif; ?>
            
            <?= generarTabla($citasProximas, 'Citas Próximas (Futuras)') ?>
            <?= generarTabla($citasHoy, 'Pagos del Día') ?>
            <?= generarTabla($citasSemana, 'Pagos de la Semana') ?>
            <?= generarTabla($citasAntiguos, 'Pagos Antiguos') ?>
        </section>
    </main>
</div>

<div id="paymentModal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Registrar Pago</h3>
            <p id="modalDateTimeHeader">--:-- — <span id="modalClientName">Nombre del cliente</span></p>
        </div>
        <div class="modal-body">
            <div id="selectedServicesList"></div>
            <div class="total-display">Total: <span id="totalAmount">$0.00</span></div>
            <div class="selection-area">
                <select id="serviceSelect" class="custom-select">
                    <option value="150">Corte de pelo — $150.00</option>
                    <option value="150">Corte clásico — $150.00</option>
                    <option value="140">Afeitado estándar — $140.00</option>
                    <option value="180">Afeitado característico — $180.00</option>
                    <option value="150">Corte de barba — $150.00</option>
                    <option value="100">Corte de niños — $100.00</option>
                    <option value="160">Fade Alto — $160.00</option>
                    <option value="160">MidFade — $160.00</option>
                    <option value="200">Tinte — $200.00</option>
                    <option value="250">Highlights — $250.00</option>
                    <option value="500">Base — $500.00</option>
                    <option value="550">Base con Low fade — $550.00</option>
                </select>
                <button class="btn-add-service" onclick="addServiceToList()">Agregar</button>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeModal()">Cancelar</button>
            <button class="btn-save-pay" onclick="confirmPayment()">Guardar Pago</button>
        </div>
    </div>
</div>

<script>
    function filtrarTabla() {
        const input = document.getElementById('buscador');
        const filter = input.value.toLowerCase();
        const tables = document.querySelectorAll('table');

        tables.forEach(table => {
            const trs = table.querySelectorAll('tbody tr.data-row');
            let currentTotal = 0;

            trs.forEach(tr => {
                const textContent = tr.textContent.toLowerCase();
                if (textContent.includes(filter)) {
                    tr.style.display = '';
                    const amountCell = tr.querySelector('.monto-celda');
                    if(amountCell) {
                        const amount = parseFloat(amountCell.innerText.replace('$', '').trim());
                        if(!isNaN(amount)) currentTotal += amount;
                    }
                } else {
                    tr.style.display = 'none';
                }
            });

            const totalCell = table.querySelector('.total-periodo-celda');
            if(totalCell) totalCell.innerText = '$' + currentTotal.toFixed(2);
        });
    }

    let total = 0;
    
    function openModal(name, hora, servicioOriginal, montoOriginal) {
        document.getElementById('modalClientName').innerText = name;
        const header = document.getElementById('modalDateTimeHeader');
        header.innerHTML = `<span id="modalHora">${hora}</span> — <span id="modalClientName">${name}</span>`;
        
        document.getElementById('paymentModal').style.display = 'flex';
        
        const container = document.getElementById('selectedServicesList');
        container.innerHTML = '';
        
        const preciosMapa = {
            'corte de pelo': 150,
            'afeitado': 140,
            'afeitado estándar': 140,
            'afeitado estandar': 140,
            'corte de barba': 150,
            'corte de ninos': 100,
            'afeitado caracteristico': 180,
            'tinte': 200,
            'base': 500,
            'corte clasico': 150,
            'fade alto': 160,
            'base con low fade': 550,
            'midfade': 160,
            'highlights': 250
        };

        let serviciosArray = servicioOriginal.split(',');

        serviciosArray.forEach(serv => {
            let servLimpio = serv.trim();
            if(servLimpio === "" || servLimpio === 'Sin servicio') return;

            let precioIndividual = preciosMapa[servLimpio.toLowerCase()] || 150;

            const item = document.createElement('div');
            item.className = 'selected-item';
            item.setAttribute('data-price', precioIndividual);
            item.innerHTML = `<span>${servLimpio} — $${parseFloat(precioIndividual).toFixed(2)}</span><button class="remove-item" onclick="this.parentElement.remove(); recalculateTotal();">✕</button>`;
            container.appendChild(item);
        });

        recalculateTotal();
    }

    function closeModal() { document.getElementById('paymentModal').style.display = 'none'; }

    function addServiceToList() {
    const select = document.getElementById('serviceSelect');
    const price = parseFloat(select.value); 
    const text = select.options[select.selectedIndex].text.split('—')[0].trim(); // Extrae solo el nombre
    const container = document.getElementById('selectedServicesList');
    
    const item = document.createElement('div');
    item.className = 'selected-item';
    // CORRECCIÓN: Agregamos explícitamente el atributo que lee recalculateTotal()
    item.setAttribute('data-price', price); 
    
    item.innerHTML = `<span>${text} — $${price.toFixed(2)}</span><button class="remove-item" onclick="this.parentElement.remove(); recalculateTotal();">✕</button>`;
    container.appendChild(item);
    recalculateTotal();
    }

    function recalculateTotal() {
        let newTotal = 0;
        document.querySelectorAll('.selected-item').forEach(item => {
            const priceValue = parseFloat(item.getAttribute('data-price'));
            if (!isNaN(priceValue)) {
                newTotal += priceValue;
            }
        });
        total = newTotal;
        updateTotal();
    }

    function updateTotal() { 
        document.getElementById('totalAmount').innerText = '$' + total.toFixed(2); 
    }
    
    function confirmPayment() {

    if (total === 0) {

        alert("No hay servicios seleccionados.");
        return;
    }

    let serviciosAgregados = [];

    document.querySelectorAll('.selected-item span').forEach(span => {

        let nombreServicio = span.innerText
            .split('—')[0]
            .trim();

        serviciosAgregados.push(nombreServicio);
    });

   
    let cadenaServicios = serviciosAgregados.join(', ');

    
    let cliente = document.getElementById('modalClientName').innerText;

    let hora = document.getElementById('modalHora')
        .innerText
        .trim();

   
    console.log("Cliente:", cliente);
    console.log("Hora:", hora);
    console.log("Servicios:", cadenaServicios);


    fetch('../Config/Procesar_de_pagos.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body:
            `cliente=${encodeURIComponent(cliente)}`
            + `&hora=${encodeURIComponent(hora)}`
            + `&servicios=${encodeURIComponent(cadenaServicios)}`
    })

    .then(response => response.text())

    .then(data => {

        console.log("Respuesta PHP:", data);

        if (data.includes("Success")) {

            alert("Pago registrado correctamente.");

            closeModal();

            location.reload();

        } else {

            alert("Error: " + data);
        }
    })

    .catch(error => {

        console.error('Error:', error);

        alert("Hubo un error al guardar.");
    });
}

    function imprimirReciboFila(cliente, hora, servicio, monto, fechaCita) {
        const fechaEmision = new Date().toLocaleDateString('es-MX', { year: 'numeric', month: '2-digit', day: '2-digit' });

        let htmlTicket = `
        <html>
        <head>
            <title>Recibo - ${cliente}</title>
            <style>
                body { font-family: 'Courier New', Courier, monospace; width: 280px; margin: 0 auto; padding: 10px; color: #000; font-size: 14px; line-height: 1.3; }
                .text-center { text-align: center; }
                .text-right { text-align: right; }
                .linea-division { border-top: 1px dashed #000; margin: 10px 0; }
                .titulo { font-size: 18px; font-weight: bold; text-transform: uppercase; margin: 5px 0; }
                .detalle-item { display: flex; justify-content: space-between; margin-bottom: 5px; }
                .total { font-size: 16px; font-weight: bold; }
                @media print { body { width: 100%; } }
            </style>
        </head>
        <body>
            <div class="text-center">
                <div class="titulo">FASHION HAIR</div>
                <p style="margin: 3px 0;">Calle 6 Ave. 3 y 4</p>
                <p style="margin: 3px 0;">Tel: 6340909168</p>
                <p style="margin: 3px 0;">Atendido por: Admin</p>
            </div>
            <div class="linea-division"></div>
            <div>
                <p style="margin: 4px 0;"><strong>Fecha Turno:</strong> ${fechaCita}</p>
                <p style="margin: 4px 0;"><strong>Hora Turno:</strong> ${hora} hrs</p>
                <p style="margin: 4px 0;"><strong>Cliente:</strong> ${cliente}</p>
                <p style="margin: 4px 0;"><strong>Impreso el:</strong> ${fechaEmision}</p>
            </div>
            <div class="linea-division"></div>
            <div class="text-center" style="font-weight: bold; margin-bottom: 10px;">DETALLE DEL SERVICIO</div>
            
            <div class="detalle-item">
                <span>1x ${servicio}</span>
                <span>$${parseFloat(monto).toFixed(2)}</span>
            </div>

            <div class="linea-division"></div>
            <div class="detalle-item total">
                <span>TOTAL PAGADO:</span>
                <span>$${parseFloat(monto).toFixed(2)}</span>
            </div>
            <div class="linea-division"></div>
            <div class="text-center" style="margin-top: 15px; font-size: 12px;">
                <p style="margin: 2px 0;">¡Gracias por tu preferencia!</p>
                <p style="margin: 2px 0;">Corte e Imagen Profesional</p>
            </div>
        </body>
        </html>
        `;

        const ventanaImpresion = window.open('', '_blank', 'width=400,height=600');
        ventanaImpresion.document.write(htmlTicket);
        ventanaImpresion.document.close();
        ventanaImpresion.focus();
        
        setTimeout(() => {
            ventanaImpresion.print();
            ventanaImpresion.close();
        }, 300);
    }

    window.onclick = function(event) {
        if (event.target === document.getElementById('paymentModal')) closeModal();
    }
</script>
</body>
</html>