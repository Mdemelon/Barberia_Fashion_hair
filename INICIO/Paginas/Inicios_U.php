<?php
session_start();
require_once(__DIR__ . "/../Config/Conexion_de_todo.php");
require_once(__DIR__ . "/../Config/Estado_barberia.php");
require_once(__DIR__ . "/../Config/Gestion_panel.php");

// 1. Validación de sesión estricta
if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../Modulos/Usuarios/Inicio.php");
    exit();
}

$id_logueado = $_SESSION["usuario_id"];
$usuario = $_SESSION["nombre"] ?? "Usuario"; 
$estadoBarberia = obtener_estado_barberia();
$barberosEnTurno = obtener_barberos_en_turno();

// 2. Consultar total de citas del usuario
$sql_total = "SELECT COUNT(*) AS TOTAL FROM citas WHERE id_usuario = ?";
$stmt_tot = $conexion->prepare($sql_total);
$stmt_tot->bind_param("i", $id_logueado);
$stmt_tot->execute();
$res_total = $stmt_tot->get_result()->fetch_assoc();
$Nume_citas_count = $res_total["TOTAL"] ?? 0;

// 3. Consulta de cancelaciones
$sql_cancelacion = "SELECT COUNT(*) AS TOTAL_CANCEL FROM citas WHERE id_usuario = ? AND estado = 'Cancelado'";
$stmt_can = $conexion->prepare($sql_cancelacion);
$stmt_can->bind_param("i", $id_logueado);
$stmt_can->execute();
$res_cancelacion = $stmt_can->get_result()->fetch_assoc();
$mis_cancelaciones_count = $res_cancelacion["TOTAL_CANCEL"] ?? 0;

// 4. Consulta para la tabla
$sql_tabla = "SELECT id, fecha, HOra, nombre_de_cliente, Servercios, barberia, estado FROM citas WHERE id_usuario = ? ORDER BY fecha DESC";
$stmt_tab = $conexion->prepare($sql_tabla);
$stmt_tab->bind_param("i", $id_logueado);
$stmt_tab->execute();
$resultado_citas = $stmt_tab->get_result();

$pagina = basename($_SERVER['PHP_SELF']);

// =========================================================================
// CORRECCIÓN: Consultas de Reseñas adaptadas a MySQLi usando $conexion
// =========================================================================

// Contar reseñas Positivas (4 y 5 estrellas)
$sqlPositivas = "SELECT COUNT(*) AS total FROM reseñas WHERE tipo = 'Positiva' OR calificacion >= 4";
$resPositivas = $conexion->query($sqlPositivas);
$filaPos = $resPositivas->fetch_assoc();
$totalPositivas = $filaPos['total'] ?? 0;

// Contar reseñas Negativas (1, 2 y 3 estrellas)
$sqlNegativas = "SELECT COUNT(*) AS total FROM reseñas WHERE tipo = 'Negativa' OR calificacion <= 3";
$resNegativas = $conexion->query($sqlNegativas);
$filaNeg = $resNegativas->fetch_assoc();
$totalNegativas = $filaNeg['total'] ?? 0;

// Total general de reseñas
$sqlTotalRes = "SELECT COUNT(*) AS total FROM reseñas";
$resTotalRes = $conexion->query($sqlTotalRes);
$filaTotalRes = $resTotalRes->fetch_assoc();
$totalGeneralReseñas = $filaTotalRes['total'] ?? 0;

?>

<!DOCTYPE html>
<html lang="es">
<head> 
    <meta charset="UTF-8">
    <title>Dashboard Cliente - Fashion Hair</title>
    <link rel="stylesheet" href="../Assets/css/Estilo_de_Inicio_U.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    
    <style>
        .contenedor-redes {
            background-color: #EBF0F5 !important;
            border: 1.5px solid #D1D5DB !important;
            border-radius: 12px !important;
            padding: 15px !important;
            margin: 15px auto !important;
            width: 85% !important;
            box-sizing: border-box !important;
            display: block !important;
        }

        .titulo-redes {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            font-weight: bold !important;
            font-size: 13px !important;
            color: #111827 !important;
            margin-bottom: 12px !important;
            text-transform: uppercase !important;
        }

        .botones-redes {
            display: flex !important;
            flex-direction: column !important;
            gap: 10px !important;
        }

        .btn-red {
            display: flex !important;
            align-items: center !important;
            justify-content: flex-start !important;
            gap: 12px !important;
            background-color: #FFFFFF !important;
            color: #1F2937 !important;
            text-decoration: none !important;
            font-size: 14px !important;
            font-weight: 600 !important;
            padding: 8px 12px !important;
            border-radius: 8px !important;
            box-shadow: 0px 1px 3px rgba(0, 0, 0, 0.05) !important;
        }

        .btn-red img {
            width: 18px !important;
            height: 18px !important;
        }
        
        /* Estilos optimizados para el Modal */
        .modal-overlay {
            display: none; 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: rgba(0,0,0,0.5); 
            z-index: 9999; 
            align-items: center; 
            justify-content: center;
        }
    </style>
</head>
<body>

<div class="dashboard">

    <div class="sidebar">
        <div class="logo">
            <img src="../Assets/img/imagen_logo.png" alt="Logo Fashion Hair">
            <h2>Fashion hair</h2>
        </div>

        <ul>
            <h3 class="menu-title">Menú Principal</h3>
            <li class="<?= ($pagina == 'Inicios_U.php') ? 'activo' : ''; ?>">
                <a href="Inicios_U.php"><i class="fas fa-house"></i> Inicio</a>
            </li>
            <li class="<?= ($pagina == 'galeria.php') ? 'activo' : ''; ?>">
                <a href="galeria.php"><i class="fas fa-images"></i> Galería</a>
            </li>
            <li class="<?= ($pagina == 'servicios.php') ? 'activo' : ''; ?>">
                <a href="servicios.php"><i class="fas fa-store"></i> Servicio</a>
            </li>
            <li class="<?= ($pagina == 'agendarcita.php') ? 'activo' : ''; ?>">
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

        <div class="estado <?= $estadoBarberia; ?>">
            <span>Estado de Barbería</span>
            <h3><?= texto_estado_barberia($estadoBarberia); ?></h3>
        </div>
    </div>

    <div class="contenido">
        <div class="header">
            <h2>BIENVENIDO</h2>
            <div class="user">
                <i class="fas fa-user"></i> <?= htmlspecialchars($usuario, ENT_QUOTES, "UTF-8"); ?>
            </div>
        </div>

        <div class="cards">
            <div class="card"><p>TUS CITAS TOTALES</p><h1><?= $Nume_citas_count; ?></h1></div>
            <div class="card"><p>ESTADO</p><h1>Activo</h1></div>
            <div class="card"><p>TUS CANCELACIONES</p><h1><?= $mis_cancelaciones_count; ?></h1></div>
        </div>

        <div class="tabla">
            <h3>Tus Citas</h3>
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th><th>Hora</th><th>Cliente</th><th>Servicio</th><th>Barbero</th><th>Estado</th><th>Acción</th> 
                    </tr>
                </thead>
                <tbody>
                <?php if ($resultado_citas->num_rows > 0): ?>
                    <?php while ($cita = $resultado_citas->fetch_assoc()):
                        $estado_actual = $cita["estado"] ?: 'Revision';
                        $clase_css = strtolower(str_replace(' ', '', $estado_actual));
                    ?>
                    <tr>
                        <td><?= date("d M", strtotime($cita['fecha'])); ?></td>
                        <td><?= htmlspecialchars($cita['HOra']); ?></td>
                        <td><?= htmlspecialchars($cita['nombre_de_cliente']); ?></td>
                        <td><?= htmlspecialchars($cita['Servercios']); ?></td>
                        <td><?= htmlspecialchars($cita['barberia']); ?></td>
                        <td><span class="badge-estado <?= $clase_css; ?>"><?= $estado_actual; ?></span></td>
                        <td style="text-align: center;">
                            <?php if ($estado_actual === 'Revision' || $estado_actual === 'Revicion'): ?>
                                <a href="../Config/Edit.php?id=<?= $cita['id']; ?>" title="Editar Cita" class="btn-editar">
                                    <i class="fas fa-pen-to-square"></i>
                                </a>
                            <?php else: ?>
                                <i class="fas fa-lock icon-bloqueado" title="Confirmada - No se puede editar"></i>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center;">Aún no tienes citas agendadas</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="right">
        <div class="barberos">
            <h3>Barberos en turno</h3>
            <?php if (empty($barberosEnTurno)): ?>
                <p>No hay barberos disponibles.</p>
            <?php else: ?>
                <?php foreach ($barberosEnTurno as $barbero): ?>
                    <div class="barbero">
                        <img src="../Assets/img/barber.png" alt="<?= htmlspecialchars($barbero["nombre"], ENT_QUOTES, "UTF-8"); ?>">
                        <p><?= htmlspecialchars($barbero["nombre"], ENT_QUOTES, "UTF-8"); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="resenas">
            <div class="reviews-sidebar-box" style="font-family: 'Lato', sans-serif;">
                <h3 style="font-family: 'Playfair Display', serif; font-size: 1.1rem; color: #1a1a1a; margin-bottom: 5px;">Reseñas</h3>
                <p style="font-size: 0.9rem; color: #555; margin: 0 0 10px 0;">
                    Positivas: <strong style="color: #2e7d32;"><?= $totalPositivas; ?></strong>/<?= $totalGeneralReseñas; ?> <br>
                    Negativas: <strong style="color: #e63946;"><?= $totalNegativas; ?></strong>/<?= $totalGeneralReseñas; ?>
                </p>
                
                <div style="margin-bottom: 12px;">
                    <div style="background: #eee; height: 5px; border-radius: 3px; margin-bottom: 4px; overflow: hidden;">
                        <?php $pctPos = ($totalGeneralReseñas > 0) ? ($totalPositivas / $totalGeneralReseñas) * 100 : 0; ?>
                        <div style="background: #2e7d32; width: <?= $pctPos; ?>%; height: 100%;"></div>
                    </div>
                    <div style="background: #eee; height: 5px; border-radius: 3px; overflow: hidden;">
                        <?php $pctNeg = ($totalGeneralReseñas > 0) ? ($totalNegativas / $totalGeneralReseñas) * 100 : 0; ?>
                        <div style="background: #e63946; width: <?= $pctNeg; ?>%; height: 100%;"></div>
                    </div>
                </div>

                <button class="btn-review" onclick="openReviewModal()" style="background-color: #1a1a1a; color: white; border: none; padding: 7px 12px; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 0.85rem; width: 100%;">
                    <i class="fas fa-star" style="color: #f1c40f; margin-right: 4px;"></i> Dejar tu reseña
                </button>
            </div>
        </div>

        <div class="contenedor-redes">
            <div class="titulo-redes">
                <i class="fas fa-mobile-alt"></i> 
                <span>REDES SOCIALES</span>
            </div>
            <div class="botones-redes">
                <a href="https://www.instagram.com/barberia_fashionhair/" target="_blank" class="btn-red button-instagram">
                    <img src="https://cdn-icons-png.flaticon.com/512/174/174855.png" alt="Instagram">
                    <span>Instagram</span>
                </a>
                <a href="https://www.facebook.com/juan.hair.58/" target="_blank" class="btn-red button-facebook">
                    <img src="https://cdn-icons-png.flaticon.com/512/733/733547.png" alt="Facebook">
                    <span>Facebook</span>
                </a>
                <a href="https://saloon.com.mx/peluqueria/barberia-fashionhair/" target="_blank" class="btn-red button-peluquerias">
                    <img src="https://cdn-icons-png.flaticon.com/512/3722/3722917.png" alt="Peluquerías">
                    <span>Peluquerías</span>
                </a>
            </div>
        </div>
        <div class="resenas">
            <p>,</p>
                <h3>Salir </h3>
                <a href="../Paginas/Bienvenida.php" style="text-decoration:none;"><button type="button">Cerrar sesion</button></a>
        </div>
    </div>
</div>



<div id="reviewModal" class="modal-overlay">
    <div class="modal-card" style="background: #fff; padding: 25px; border-radius: 8px; width: 100%; max-width: 400px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); font-family: 'Lato', sans-serif;">
        <div class="modal-header" style="margin-bottom: 12px;">
            <h3 style="font-family: 'Playfair Display', serif; margin: 0 0 5px 0; font-size: 1.3rem;">Califica tu Experiencia</h3>
            <p style="margin: 0; color: #666; font-size: 0.85rem;">Cuéntanos qué tal te pareció el servicio.</p>
        </div>
        <form id="reviewForm" action="../Config/Reseñas.php" method="POST">
            <div style="margin-bottom: 12px;">
                <label style="font-weight: bold; font-size: 0.85rem; display: block; margin-bottom: 4px; color: #333;">TU NOMBRE:</label>
                <input type="text" name="nombre_cliente" value="<?= htmlspecialchars($_SESSION['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box;">
            </div>
            
            <div style="margin-bottom: 12px;">
                <label style="font-weight: bold; font-size: 0.85rem; display: block; margin-bottom: 4px; color: #333;">CALIFICACIÓN:</label>
                <select name="calificacion" required style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; background: #fff;">
                    <option value="5">⭐⭐⭐⭐⭐ (Excelente)</option>
                    <option value="4">⭐⭐⭐⭐ (Buena)</option>
                    <option value="3">⭐⭐⭐ (Regular)</option>
                    <option value="2">⭐⭐ (Mala)</option>
                    <option value="1">⭐ (Pésima)</option>
                </select>
            </div>

            <div style="margin-bottom: 15px;">
                <label style="font-weight: bold; font-size: 0.85rem; display: block; margin-bottom: 4px; color: #333;">COMENTARIO (OPCIONAL):</label>
                <textarea name="comentario" rows="3" placeholder="Escribe aquí tu opinión..." style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; resize: none; box-sizing: border-box;"></textarea>
            </div>

            <div style="display: flex; gap: 8px; justify-content: flex-end;">
                <button type="button" onclick="closeReviewModal()" style="background: #eee; border: none; padding: 8px 14px; border-radius: 4px; cursor: pointer; font-weight: bold; color: #555;">Cancelar</button>
                <button type="submit" style="background: #1a1a1a; color: white; border: none; padding: 8px 14px; border-radius: 4px; cursor: pointer; font-weight: bold;">Enviar Reseña</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openReviewModal() { 
        document.getElementById('reviewModal').style.display = 'flex'; 
    }
    function closeReviewModal() { 
        document.getElementById('reviewModal').style.display = 'none'; 
    }
    
    // Cerrar de forma interactiva haciendo clic fuera de la tarjeta blanca
    window.addEventListener('click', function(e) {
        var modal = document.getElementById('reviewModal');
        if (e.target === modal) {
            closeReviewModal();
        }
    });
</script>

</body>
</html>