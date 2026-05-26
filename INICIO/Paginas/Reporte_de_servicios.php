<?php
session_start();
require_once(__DIR__ . "/../Config/Estado_barberia.php");

// Validación de sesión segura
if (empty($_SESSION["nombre"])) {
    header("Location: ../Modulos/Usuarios/Inicio.php");
    exit();
}

$usuario = $_SESSION["nombre"];
$pagina = basename($_SERVER["PHP_SELF"]);
$estadoBarberia = obtener_estado_barberia();

// 

$host = "localhost";
$usuario_db = "root"; 
$password_db = "";    
$nombre_db = "fashion_hair";

$conn = new mysqli($host, $usuario_db, $password_db, $nombre_db);
if ($conn->connect_error) {
    die("Error de conexión a la base de datos: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Buscamos cuántas veces se ha agendado cada servicio en la tabla 'citas'
$estadisticas_db = [];
$totalCitasAgendadas = 0;

$sql = "SELECT Servercios, COUNT(id) as total_veces FROM citas GROUP BY Servercios";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Guardamos el resultado en un arreglo usando el nombre del servicio en minúsculas como llave
        $llave = strtolower(trim($row['Servercios']));
        $estadisticas_db[$llave] = $row['total_veces'];
        $totalCitasAgendadas += $row['total_veces'];
    }
}
$conn->close();

// --- 3. CATÁLOGO DE SERVICIOS (Enriquecido para coincidir con la DB) ---
$servicios = [
    [
        "nombre" => "Corte Clásico", 
        "descripcion" => "Corte tradicional a tijera o máquina, manteniendo proporciones clásicas. Ideal para un look formal, atemporal y fácil de peinar en el día a día.", 
        "param" => "Corte clasico"
    ],
    [
        "nombre" => "Corte de Pelo", 
        "descripcion" => "Asesoría de imagen personalizada y corte moderno ejecutado con precisión. Incluye perfilado de contornos y estilizado final para resaltar tus facciones.", 
        "param" => "Corte de pelo"
    ],
    [
        "nombre" => "Afeitado Estándar", 
        "descripcion" => "Experiencia clásica de relajación. Preparamos tu piel con toalla caliente, aplicamos espuma y realizamos un afeitado a navaja libre.", 
        "param" => "Afeitado"
    ],
    [
        "nombre" => "Corte de Barba", 
        "descripcion" => "Estructuración y diseño de barba acorde a la morfología de tu rostro. Incluye perfilado milimétrico y aplicación de aceites esenciales.", 
        "param" => "Corte de barba"
    ],
    [
        "nombre" => "Corte de Niños", 
        "descripcion" => "Servicio especializado para los más pequeños. Garantizamos paciencia y seguridad para realizar cortes en un ambiente totalmente amigable.", 
        "param" => "Corte de ninos"
    ],
    [
        "nombre" => "Afeitado Característico", 
        "descripcion" => "Nuestro ritual insignia y premium. Involucra aromaterapia, toallas calientes, masaje facial relajante y afeitado minucioso a dos pasadas.", 
        "param" => "Afeitado caracteristico"
    ],
    [
        "nombre" => "Tinte", 
        "descripcion" => "Servicio de coloración capilar profesional. Ideal para cobertura de canas o cambios de look, protegiendo la fibra capilar.", 
        "param" => "Tinte"
    ],
    [
        "nombre" => "Base", 
        "descripcion" => "Tratamiento de texturización permanente para lograr rizos definidos u ondas con movimiento natural. Incluye evaluación capilar.", 
        "param" => "Base"
    ],
    [
        "nombre" => "Fade Alto", 
        "descripcion" => "Desvanecido alto que inicia desde las sienes y la zona posterior alta, dejando los laterales muy cortos para un contraste marcado y moderno.", 
        "param" => "Fade alto"
    ],
    [
        "nombre" => "MidFade", 
        "descripcion" => "Desvanecido medio balanceado. El degradado comienza justo arriba de las orejas, logrando una transición suave y versátil.", 
        "param" => "Midfade"
    ],
    [
        "nombre" => "Highlights", 
        "descripcion" => "Efectos de iluminación o mechas distribuidas estratégicamente para aportar brillo, volumen visual y movimiento al cabello.", 
        "param" => "Highlights"
    ],
    [
        "nombre" => "Base con Low fade", 
        "descripcion" => "Tratamiento de permanente combinado con un desvanecido bajo en los contornos para un estilo impecable, texturizado y vanguardista.", 
        "param" => "Base con low fade"
    ]
];

$totalServicios = count($servicios);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Servicios | Fashion Hair</title>
    <link rel="stylesheet" href="../Assets/css/Panel_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    
    <style>
        .report-summary {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
        }
        .summary-card {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            flex: 1;
            max-width: 300px;
            border-left: 4px solid #1a1a1a;
        }
        .summary-card.highlight {
            border-left-color: #2e7d32; /* Verde sutil para diferenciar las estadísticas de la DB */
        }
        .summary-card h4 {
            margin: 0 0 10px 0;
            color: #666;
            font-size: 14px;
            text-transform: uppercase;
        }
        .summary-card .value {
            font-size: 28px;
            font-weight: bold;
            color: #1a1a1a;
        }
        .report-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .report-table th, .report-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }
        .report-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #333;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
        }
        .report-table tr:hover {
            background-color: #f9f9f9;
        }
        .report-table td.desc-col {
            width: 45%;
            line-height: 1.5;
            color: #555;
        }
        .badge {
            background: #e3f2fd;
            color: #1565c0;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
        }
        .badge.zero {
            background: #f5f5f5;
            color: #9e9e9e;
        }
        .btn-print {
            background-color: #1a1a1a;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-bottom: 20px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background 0.3s;
        }
        .btn-print:hover {
            background-color: #333;
        }

        @media print {
            @page {
                size: letter portrait; 
                margin: 12mm; 
            }

            .sidebar, .btn-print, .header .user, .report-summary {
                display: none !important;
            }

            html, body {
                font-size: 11px !important;
                background: #fff !important;
                color: #000 !important;
                font-family: 'Lato', sans-serif;
            }

            .dashboard, .contenido {
                display: block !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .surface-card {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            
            .report-table {
                box-shadow: none !important;
                width: 100% !important;
                border: 1px solid #ddd !important;
            }

            .report-table th, .report-table td {
                padding: 6px 8px !important; 
                font-size: 11px !important;
                border-bottom: 1px solid #ddd !important;
                border-right: 1px solid #f0f0f0 !important; 
            }

            .report-table th {
                background-color: #f2f2f2 !important; 
                color: #000 !important;
            }

            .report-table td.desc-col {
                font-size: 10.5px !important;
                line-height: 1.4 !important;
                color: #333 !important;
            }

            .badge {
                padding: 2px 6px !important;
                font-size: 10px !important;
                border-radius: 4px !important;
                border: 1px solid #ccc !important; 
            }

            .header h1 {
                font-size: 18px !important;
                margin-bottom: 4px !important;
            }

            .header p {
                font-size: 11px !important;
                margin-bottom: 15px !important;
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
            <h3 class="menu-title">Menú Principal</h3>

            <li class="<?php echo ($pagina == 'Inicios_U.php') ? 'activo' : ''; ?>">
                <a href="Inicios_U.php"><i class="fas fa-house"></i> Inicio</a>
            </li>
            <li class="<?php echo ($pagina == 'galeria.php') ? 'activo' : ''; ?>">
                <a href="galeria.php"><i class="fas fa-images"></i> Galería</a>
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
            <li class="<?= ($pagina == 'reportes.php' || $pagina == 'reporte_servicios.php') ? 'activo' : ''; ?>">
                <a href="reportes.php"><i class="fas fa-file-pdf"></i> Reportes</a>
            </li>
            <li class="<?= ($pagina == 'sistema_de_reportes.php') ? 'activo' : ''; ?>">
                <a href="sistema_de_reportes.php"><i class="fas fa-chart-line"></i> Análisis de Datos</a>
            </li>
            <li class="<?= ($pagina == 'Reporte_de_Servicios.php') ? 'activo' : ''; ?>">
                <a href="Reporte_de_Servicios.php"><i class="fas fa-clipboard-list"></i> Reportes de Servicios</a>
            </li>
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
                <h1>Reporte Descriptivo y Demanda</h1>
                <p>Análisis de los servicios del catálogo y su nivel de demanda actual en el sistema de citas.</p>
            </div>
            <div class="user">
                <i class="fas fa-user"></i> <?php echo htmlspecialchars($usuario, ENT_QUOTES, "UTF-8"); ?>
            </div>
        </div>

        <section class="surface-card">
            
            <button class="btn-print" onclick="window.print()">
                <i class="fas fa-print"></i> Imprimir / Guardar PDF
            </button>

            <div class="report-summary">
                <div class="summary-card">
                    <h4>Total de Servicios en Catálogo</h4>
                    <div class="value"><?php echo $totalServicios; ?></div>
                </div>
                <div class="summary-card highlight">
                    <h4>Citas Totales</h4>
                    <div class="value"><?php echo $totalCitasAgendadas; ?></div>
                </div>
            </div>

            <table class="report-table">
                <thead>
                    <tr>
                        <th width="5%">#</th>
                        <th width="20%">Nombre del Servicio</th>
                        <th width="45%">Descripción</th>
                        <th width="15%">Sistema</th>
                        <th width="15%">Demanda</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $contador = 1;
                    foreach ($servicios as $servicio): 
                        // Verificamos si el servicio tiene citas en la base de datos
                        $param_busqueda = strtolower(trim($servicio["param"]));
                        $veces_solicitado = isset($estadisticas_db[$param_busqueda]) ? $estadisticas_db[$param_busqueda] : 0;
                        
                        // Estilos visuales para los badges dependiendo si tienen citas o no
                        $clase_badge = ($veces_solicitado > 0) ? 'badge' : 'badge zero';
                    ?>
                        <tr>
                            <td><?php echo $contador++; ?></td>
                            <td><strong><?php echo htmlspecialchars($servicio["nombre"], ENT_QUOTES, "UTF-8"); ?></strong></td>
                            <td class="desc-col"><?php echo htmlspecialchars($servicio["descripcion"], ENT_QUOTES, "UTF-8"); ?></td>
                            <td><code><?php echo htmlspecialchars($servicio["param"], ENT_QUOTES, "UTF-8"); ?></code></td>
                            <td>
                                <span class="<?php echo $clase_badge; ?>">
                                    <?php echo $veces_solicitado; ?> citas
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        </section>
    </main>
</div>

</body>
</html>
