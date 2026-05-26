<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once("../Config/conexion_de_todo.php");
require_once("../Config/Estado_barberia.php");

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$usuario = $_SESSION["nombre"] ?? 'Administrador';
$pagina = basename($_SERVER["PHP_SELF"]);
$estadoBarberia = obtener_estado_barberia();

$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-01-01');
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-12-31');
$barbero_filtro = isset($_GET['barbero']) ? $_GET['barbero'] : 'todos';
$estado_filtro = isset($_GET['estado']) ? $_GET['estado'] : 'todos';

$costo_min = isset($_GET['costo_min']) && $_GET['costo_min'] !== '' ? floatval($_GET['costo_min']) : null;
$costo_max = isset($_GET['costo_max']) && $_GET['costo_max'] !== '' ? floatval($_GET['costo_max']) : null;

$precios_servicios = [
    'Corte de pelo' => 150,
    'Corte de Pelo' => 150,
    'Afeitado' => 140,
    'Afeitado estándar' => 140,
    'Afeitado Estándar' => 140,
    'Corte de barba' => 150,
    'Corte de Barba' => 150,
    'Corte de ninos' => 100,
    'Corte de Ninos' => 100,
    'Afeitado caracteristico' => 180,
    'Afeitado Caracteristico' => 180,
    'Tinte' => 200,
    'Base' => 500,
    'Corte clasico' => 150,
    'Corte Clasico' => 150,
    'Fade Alto' => 160,
    'Fade alto' => 160,
    'Base con Low fade' => 550,
    'Base con low fade' => 550,
    'MidFade' => 160,
    'Midfade' => 160,
    'Highlights' => 250,
    'highlights' => 250
];

$query_barberos = "SELECT DISTINCT barberia FROM citas WHERE barberia IS NOT NULL AND barberia != '' AND barberia != '- Ninguno -' ORDER BY barberia";
$resultado_barberos = mysqli_query($conexion, $query_barberos);
$barberos = [];
while ($row = mysqli_fetch_assoc($resultado_barberos)) {
    $barberos[] = $row['barberia'];
}

$query_reportes = "SELECT 
    c.id,
    c.fecha,
    c.HOra as hora,
    c.nombre_de_cliente,
    c.Servercios as servicio,
    c.barberia as barbero,
    c.estado,
    c.notas
FROM citas c 
WHERE c.fecha BETWEEN '$fecha_inicio' AND '$fecha_fin'";

if ($barbero_filtro !== 'todos') {
    $query_reportes .= " AND c.barberia = '" . mysqli_real_escape_string($conexion, $barbero_filtro) . "'";
}

if ($estado_filtro !== 'todos') {
    if ($estado_filtro === 'pendiente' || $estado_filtro === 'revision') {
        $query_reportes .= " AND (c.estado = '' OR c.estado IS NULL OR LOWER(c.estado) = 'revision' OR LOWER(c.estado) = 'revicion' OR LOWER(c.estado) = 'pendiente')";
    } else {
        $query_reportes .= " AND LOWER(c.estado) = '" . mysqli_real_escape_string($conexion, strtolower($estado_filtro)) . "'";
    }
}

$query_reportes .= " ORDER BY c.fecha DESC, c.HOra DESC";
$resultado_reportes = mysqli_query($conexion, $query_reportes);

$reportes_temp = [];
if ($resultado_reportes) {
    while ($row = mysqli_fetch_assoc($resultado_reportes)) {
        $reportes_temp[] = $row;
    }
}

// FILTRADO Y PROCESAMIENTO DE REPORTES
$reportes = [];
foreach ($reportes_temp as $reporte) {
    $precio = $precios_servicios[$reporte['servicio']] ?? 150;
    
    if ($costo_min !== null && $precio < $costo_min) {
        continue;
    }
    if ($costo_max !== null && $precio > $costo_max) {
        continue;
    }
    
    $reportes[] = $reporte;
}

$total_servicios = count($reportes);
$total_ingresos = 0;
$servicios_completados = 0;
$servicios_cancelados = 0;
$servicios_pendientes = 0;

foreach ($reportes as $reporte) {
    $precio = $precios_servicios[$reporte['servicio']] ?? 150;
    $estado_raw = $reporte['estado'] ?? "";
    $estado_limpio = ($estado_raw === "") ? 'pendiente' : strtolower($estado_raw);

    if ($estado_limpio === 'confirmado' || $estado_limpio === 'completado') {
        $total_ingresos += $precio;
        $servicios_completados++;
    } elseif ($estado_limpio === 'cancelado') {
        $servicios_cancelados++;
    } else {
        $servicios_pendientes++;
    }
}

$stats_barbero = [];
foreach ($barberos as $barbero) {
    $stats_barbero[$barbero] = ['total' => 0, 'ingresos' => 0];
}

foreach ($reportes as $reporte) {
    $barbero = $reporte['barbero'];
    if (isset($stats_barbero[$barbero])) {
        $estado_barbero = strtolower($reporte['estado'] ?? '');
        if ($estado_barbero === 'confirmado' || $estado_barbero === 'completado') {
            $servicio_nombre_actual = $reporte['servicio'] ?? "";
            $precio = $precios_servicios[$servicio_nombre_actual] ?? 150;
            $stats_barbero[$barbero]['total']++;
            $stats_barbero[$barbero]['ingresos'] += $precio;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Fashion Hair</title>
    <link rel="stylesheet" href="../Assets/css/Panel_dashboard.css">
    <link rel="stylesheet" href="../Assets/css/reportes.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        .filtro-grupo input[type="number"] {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Lato', sans-serif;
            transition: all 0.3s ease;
            background: #fff;
            width: 100%;
        }
        .filtro-grupo input[type="number"]:focus {
            outline: none;
            border-color: #1a2a6c;
            box-shadow: 0 0 0 3px rgba(26, 42, 108, 0.1);
        }
        .filtros-activos {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e0e0e0;
        }
        .filtro-tag {
            background: linear-gradient(135deg, #1a2a6c, #2a3a7c);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .filtro-tag i {
            font-size: 10px;
        }
        .stat-card.pendientes {
            border-left-color: #ffc107;
        }
        .pendientes .stat-icon {
            background: linear-gradient(135deg, #ffc107, #ffca2c);
        }
        .costo-rango {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .costo-rango span {
            color: #666;
            font-size: 14px;
        }
        .costo-rango input {
            width: 100px !important;
        }
        
        .estado-badge.pendiente, .estado-badge.revision {
            background-color: #fff3cd !important;
            color: #856404 !important;
            border: 1px solid #ffeeba;
        }
        @media print {

        @page {
        size: letter landscape; /* Fuerza tamaño Carta en horizontal */
        margin: 10mm 10mm 10mm 10mm; /* Márgenes delgados para aprovechar la hoja */
        }
    
            html, body {
            font-size: 11px !important; /* Reduce el tamaño de letra de todo el documento */
            background: #fff !important;
            color: #000 !important;
            }
            .sidebar {
                display: none !important;
            }
            .filtros-card {
                display: none !important;
            }
            .estadisticas-grid {
                display: none !important;
            }
            .panel-lateral {
                display: none !important;
            }
            .tabla-acciones {
                display: none !important;
            }
            .contenido, .dashboard, .reportes-contenido {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                display: block !important;
            }
            .tabla-card {
                box-shadow: none !important;
                border: none !important;
                width: 100% !important;
            }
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
            <h3 class="menu-title">Menu Principal</h3>
            <li class="<?php echo ($pagina == 'Inicios_U.php') ? 'activo' : ''; ?>">
                <a href="Inicios_U.php"><i class="fas fa-house"></i> Inicio</a>
            </li>
            <li class="<?php echo ($pagina == 'galeria.php') ? 'activo' : ''; ?>">
                <a href="galeria.php"><i class="fas fa-images"></i> Galeria</a>
            </li>
            <li class="<?php echo ($pagina == 'servicios.php') ? 'activo' : ''; ?>">
                <a href="servicios.php"><i class="fas fa-store"></i> Servicio</a>
            </li>
            <li class="<?php echo ($pagina == 'agendarcita.php') ? 'activo' : ''; ?>">
                <a href="agendarcita.php"><i class="fas fa-calendar-check"></i> Agendar Cita</a>
            </li>
            <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin') : ?>
            <li class="<?= ($pagina == 'sistema.php') ? 'activo' : ''; ?>">
                <a href="sistema.php"><i class="fas fa-sliders"></i> Sistema</a>
            </li>
            <li class="<?= ($pagina == 'reportes.php') ? 'activo' : ''; ?>">
                <a href="reportes.php"><i class="fas fa-file-pdf"></i> Reportes</a>
            </li>
            <li class="<?= ($pagina == 'sistema_de_reportes.php') ? 'activo' : ''; ?>">
                <a href="sistema_de_reportes.php"><i class="fas fa-chart-line"></i> Analisis de Datos</a>
            </li>
            <li class="<?= ($pagina == 'Reporte_de_Servicios.php') ? 'activo' : ''; ?>">
                <a href="Reporte_de_Servicios.php"><i class="fas fa-clipboard-list"></i> Reportes de Servicios</a>
            </li>
            <?php endif; ?>
        </ul>

        <div class="info">
            <p><i class="fas fa-phone"></i> 6340909168</p>
            <p><i class="fas fa-map-marker-alt"></i> Calle 6 Ave. 3 y 4</p>
        </div>

        <div class="estado <?php echo $estadoBarberia; ?>">
            <span>Estado de Barberia</span>
            <h3><?php echo texto_estado_barberia($estadoBarberia); ?></h3>
        </div>
    </aside>

    <main class="contenido">
        <div class="header">
            <div class="header-copy">
                <h1><i class="fas fa-chart-line"></i> REPORTES</h1>
                <p>Genera reportes detallados de servicios e ingresos por fecha, barbero, estado y costo</p>
            </div>
            <div class="user">
                <i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($usuario, ENT_QUOTES, "UTF-8"); ?>
            </div>
        </div>

        <section class="surface-card filtros-card">
            <h2 class="section-title"><i class="fas fa-filter"></i> Filtros de Busqueda</h2>
            <form method="GET" action="reportes.php" class="filtros-form">
                <div class="filtros-grid">
                    <div class="filtro-grupo">
                        <label for="fecha_inicio"><i class="fas fa-calendar"></i> Fecha Inicio</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                    </div>
                    
                    <div class="filtro-grupo">
                        <label for="fecha_fin"><i class="fas fa-calendar"></i> Fecha Fin</label>
                        <input type="date" id="fecha_fin" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                    </div>
                    
                    <div class="filtro-grupo">
                        <label for="barbero"><i class="fas fa-user-tie"></i> Barbero</label>
                        <select id="barbero" name="barbero">
                            <option value="todos" <?php echo $barbero_filtro === 'todos' ? 'selected' : ''; ?>>Todos los barberos</option>
                            <?php foreach ($barberos as $barbero): ?>
                            <option value="<?php echo htmlspecialchars($barbero); ?>" <?php echo $barbero_filtro === $barbero ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($barbero); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filtro-grupo">
                        <label for="estado"><i class="fas fa-info-circle"></i> Estado de Cita</label>
                        <select id="estado" name="estado">
                            <option value="todos" <?php echo $estado_filtro === 'todos' ? 'selected' : ''; ?>>Todos los estados</option>
                            <option value="confirmado" <?php echo $estado_filtro === 'confirmado' ? 'selected' : ''; ?>>Confirmado</option>
                            <option value="cancelado" <?php echo $estado_filtro === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                            <option value="pendiente" <?php echo ($estado_filtro === 'pendiente' || $estado_filtro === 'Revision') ? 'selected' : ''; ?>>Revisión</option>
                        </select>
                    </div>
                    
                    <div class="filtro-grupo">
                        <label for="costo_min"><i class="fas fa-dollar-sign"></i> Costo Minimo</label>
                        <input type="number" id="costo_min" name="costo_min" placeholder="Ej: 100" min="0" step="0.01" value="<?php echo $costo_min !== null ? $costo_min : ''; ?>">
                    </div>
                    
                    <div class="filtro-grupo">
                        <label for="costo_max"><i class="fas fa-dollar-sign"></i> Costo Maximo</label>
                        <input type="number" id="costo_max" name="costo_max" placeholder="Ej: 500" min="0" step="0.01" value="<?php echo $costo_max !== null ? $costo_max : ''; ?>">
                    </div>
                    
                    <div class="filtro-botones">
                        <button type="submit" class="btn-filtrar"><i class="fas fa-search"></i> Filtrar</button>
                        <a href="reportes.php" class="btn-limpiar"><i class="fas fa-redo"></i> Limpiar</a>
                    </div>
                </div>
                
                <?php 
                $hay_filtros = ($barbero_filtro !== 'todos' || $estado_filtro !== 'todos' || $costo_min !== null || $costo_max !== null);
                if ($hay_filtros): 
                ?>
                <div class="filtros-activos">
                    <span style="color: #666; font-size: 13px; margin-right: 5px;">Filtros activos:</span>
                    <?php if ($barbero_filtro !== 'todos'): ?>
                    <span class="filtro-tag"><i class="fas fa-user"></i> <?php echo htmlspecialchars($barbero_filtro); ?></span>
                    <?php endif; ?>
                    <?php if ($estado_filtro !== 'todos'): ?>
                    <span class="filtro-tag"><i class="fas fa-info-circle"></i> <?php echo ($estado_filtro === 'pendiente') ? 'Revisión' : ucfirst($estado_filtro); ?></span>
                    <?php endif; ?>
                    <?php if ($costo_min !== null): ?>
                    <span class="filtro-tag"><i class="fas fa-dollar-sign"></i> Min: $<?php echo number_format($costo_min, 2); ?></span>
                    <?php endif; ?>
                    <?php if ($costo_max !== null): ?>
                    <span class="filtro-tag"><i class="fas fa-dollar-sign"></i> Max: $<?php echo number_format($costo_max, 2); ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </form>
        </section>

        <section class="estadisticas-grid">
            <div class="stat-card total-servicios">
                <div class="stat-icon"><i class="fas fa-clipboard-list"></i></div>
                <div class="stat-info">
                    <h4>Total Servicios</h4>
                    <span class="stat-numero"><?php echo $total_servicios; ?></span>
                </div>
            </div>
            
            <div class="stat-card total-ingresos">
                <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                <div class="stat-info">
                    <h4>Total Ingresos</h4>
                    <span class="stat-numero">$<?php echo number_format($total_ingresos, 2); ?></span>
                </div>
            </div>
            
            <div class="stat-card completados">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <h4>Confirmados</h4>
                    <span class="stat-numero"><?php echo $servicios_completados; ?></span>
                </div>
            </div>
            
            <div class="stat-card pendientes">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-info">
                    <h4>Pendientes</h4>
                    <span class="stat-numero"><?php echo $servicios_pendientes; ?></span>
                </div>
            </div>
            
            <div class="stat-card cancelados">
                <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
                <div class="stat-info">
                    <h4>Cancelados</h4>
                    <span class="stat-numero"><?php echo $servicios_cancelados; ?></span>
                </div>
            </div>
        </section>

        <div class="reportes-contenido">
            <section class="surface-card tabla-card">
                <div class="tabla-header">
                    <h2 class="section-title"><i class="fas fa-table"></i> Detalle de Servicios</h2>
                    <div class="tabla-acciones">
                        <span class="resultados-count"><?php echo count($reportes); ?> resultados</span>
                        <button class="btn-exportar" onclick="exportarExcel()"><i class="fas fa-file-excel"></i> Excel</button>
                        <button class="btn-exportar" onclick="window.print()"><i class="fas fa-print"></i> Imprimir</button>
                    </div>
                </div>
                <div class="tabla-container">
                    <table class="tabla-reportes">
                        <thead>
                            <tr>
                                <th><i class="fas fa-hashtag"></i> ID</th>
                                <th><i class="fas fa-calendar-day"></i> Fecha</th>
                                <th><i class="fas fa-clock"></i> Hora</th>
                                <th><i class="fas fa-user"></i> Cliente</th>
                                <th><i class="fas fa-cut"></i> Servicio</th>
                                <th><i class="fas fa-user-tie"></i> Barbero</th>
                                <th><i class="fas fa-dollar-sign"></i> Precio</th>
                                <th><i class="fas fa-info-circle"></i> Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($reportes)): ?>
                            <tr>
                                <td colspan="8" class="sin-datos">
                                    <i class="fas fa-inbox"></i>
                                    <p>No hay datos para mostrar con los filtros seleccionados</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($reportes as $reporte): ?>
                            <?php $precio = $precios_servicios[$reporte['servicio']] ?? 150; ?>
                            <tr>
                                <td><?php echo $reporte['id']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($reporte['fecha'])); ?></td>
                                <td><?php echo date('h:i A', strtotime($reporte['hora'])); ?></td>
                                <td><?php echo htmlspecialchars($reporte['nombre_de_cliente']); ?></td>
                                <td><?php echo htmlspecialchars($reporte['servicio']); ?></td>
                                <td>
                                    <div class="barbero-cell">
                                        <div class="barbero-avatar">
                                            <?php echo strtoupper(substr($reporte['barbero'] ?? 'B', 0, 1)); ?>
                                        </div>
                                        <?php echo htmlspecialchars($reporte['barbero'] ?? 'Ninguno'); ?>
                                    </div>
                                </td>
                                <td class="precio">$<?php echo number_format($precio, 2); ?></td>
                                <td>
                                    <?php 
                                    $estado_valor = $reporte['estado'] ?? "";
                                    if ($estado_valor === "" || strtolower($estado_valor) === 'revision' || strtolower($estado_valor) === 'revicion' || strtolower($estado_valor) === 'pendiente') {
                                        $estado_imprimir = 'Revisión';
                                        $estado_class = 'pendiente';
                                    } else {
                                        $estado_imprimir = htmlspecialchars($estado_valor);
                                        $estado_class = strtolower($estado_valor);
                                        if ($estado_class === 'confirmado') $estado_class = 'completado';
                                    }
                                    ?>
                                    <span class="estado-badge <?php echo $estado_class; ?>">
                                        <?php echo $estado_imprimir; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <aside class="panel-lateral">
                <div class="surface-card barbero-stats-card">
                    <h3><i class="fas fa-users"></i> Rendimiento por Barbero</h3>
                    <?php if (empty($barberos)): ?>
                    <p class="sin-barberos">No hay barberos registrados</p>
                    <?php else: ?>
                    <?php foreach ($barberos as $barbero): ?>
                    <div class="barbero-stat-item">
                        <div class="barbero-info">
                            <div class="barbero-avatar-grande">
                                <?php echo strtoupper(substr($barbero, 0, 1)); ?>
                            </div>
                            <div>
                                <h4><?php echo htmlspecialchars($barbero); ?></h4>
                                <span class="barbero-cargo">Barbero</span>
                            </div>
                        </div>
                        <div class="barbero-stats">
                            <div class="stat-mini">
                                <span class="stat-label">Servicios</span>
                                <span class="stat-value"><?php echo $stats_barbero[$barbero]['total'] ?? 0; ?></span>
                            </div>
                            <div class="stat-mini">
                                <span class="stat-label">Ingresos</span>
                                <span class="stat-value">$<?php echo number_format($stats_barbero[$barbero]['ingresos'] ?? 0, 2); ?></span>
                            </div>
                        </div>
                        <div class="barra-progreso">
                            <?php 
                            $porcentaje = $total_ingresos > 0 ? (($stats_barbero[$barbero]['ingresos'] ?? 0) / $total_ingresos) * 100 : 0;
                            ?>
                            <div class="progreso" style="width: <?php echo $porcentaje; ?>%"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div class="surface-card resumen-card">
                    <h3><i class="fas fa-chart-pie"></i> Resumen del Periodo</h3>
                    <div class="resumen-item">
                        <span>Periodo:</span>
                        <strong><?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> - <?php echo date('d/m/Y', strtotime($fecha_fin)); ?></strong>
                    </div>
                    <div class="resumen-item">
                        <span>Promedio por servicio:</span>
                        <strong>$<?php echo $servicios_completados > 0 ? number_format($total_ingresos / $servicios_completados, 2) : '0.00'; ?></strong>
                    </div>
                    <div class="resumen-item">
                        <span>Tasa de confirmacion:</span>
                        <strong><?php echo $total_servicios > 0 ? round(($servicios_completados / $total_servicios) * 100) : 0; ?>%</strong>
                    </div>
                    <div class="resumen-item">
                        <span>Tasa de cancelacion:</span>
                        <strong><?php echo $total_servicios > 0 ? round(($servicios_cancelados / $total_servicios) * 100) : 0; ?>%</strong>
                    </div>
                </div>
            </aside>
        </div>
    </main>
</div>

<script>
    function exportarExcel() {
        let csv = 'ID,Fecha,Hora,Cliente,Servicio,Barbero,Precio,Estado\n';
        <?php foreach ($reportes as $reporte): ?>
        <?php $precio = $precios_servicios[$reporte['servicio']] ?? 150; 
              $est_csv = $reporte["estado"];
              if($est_csv === "" || strtolower($est_csv) === 'revision' || strtolower($est_csv) === 'pendiente') { $est_csv = "Pendiente de Revision"; }
        ?>
        csv += '<?php echo $reporte["id"]; ?>,<?php echo date("d/m/Y", strtotime($reporte["fecha"])); ?>,<?php echo date("h:i A", strtotime($reporte["hora"])); ?>,"<?php echo addslashes($reporte["nombre_de_cliente"]); ?>","<?php echo addslashes($reporte["servicio"]); ?>","<?php echo addslashes($reporte["barbero"] ?? "Ninguno"); ?>",$<?php echo number_format($precio, 2); ?>,"<?php echo $est_csv; ?>"\n';
        <?php endforeach; ?>
        
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'reporte_fashion_hair_<?php echo date("Y-m-d"); ?>.csv';
        link.click();
    }

    document.getElementById('fecha_inicio').addEventListener('change', function() {
        var fechaFin = document.getElementById('fecha_fin');
        if (this.value > fechaFin.value) {
            fechaFin.value = this.value;
        }
    });

    document.getElementById('fecha_fin').addEventListener('change', function() {
        var fechaInicio = document.getElementById('fecha_inicio');
        if (this.value < fechaInicio.value) {
            fechaInicio.value = this.value;
        }
    });

    document.getElementById('costo_min').addEventListener('change', function() {
        var costoMax = document.getElementById('costo_max');
        if (costoMax.value !== '' && parseFloat(this.value) > parseFloat(costoMax.value)) {
            costoMax.value = this.value;
        }
    });

    document.getElementById('costo_max').addEventListener('change', function() {
        var costoMin = document.getElementById('costo_min');
        if (costoMin.value !== '' && parseFloat(this.value) < parseFloat(costoMin.value)) {
            costoMin.value = this.value;
        }
    });
</script>

</body>
</html>