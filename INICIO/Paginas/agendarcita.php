<?php
// 1. Importamos la lógica del controlador y configuración
if (session_status() == PHP_SESSION_NONE) session_start();

// Este archivo ya trae la función texto_estado_barberia() y la conexión
include("../Config/Control_cita.php");
require_once(__DIR__ . "/../Config/Gestion_panel.php");

// 2. Validación de sesión
if (!isset($_SESSION["usuario_id"])) { 
    echo '<script>window.location.href = "../Modulos/Usuarios/Inicio.php";</script>';
    exit();
}

$id_logueado = $_SESSION["usuario_id"];

$fecha_seleccionada = $_GET['fecha'] ?? date('Y-m-d');
$barbero_seleccionado = $_GET['barbero'] ?? '';
$cliente_nombre = $_GET['nombre'] ?? ($_SESSION["nombre"] ?? "Usuario");

// 3. Inicialización de variables para evitar "Undefined variable"
$confirmada = $confirmada ?? false;
$mensaje_exito = $mensaje_exito ?? "";
$nombre = $_SESSION["nombre"] ?? "Usuario";
$pagina = $pagina ?? basename($_SERVER['PHP_SELF']);
$servicioSeleccionado = $servicioSeleccionado ?? ($_GET["servicio"] ?? "");

// El estado viene de tu base de datos o controlador, aquí aseguramos un valor por defecto
$estadoBarberia = $estadoBarberia ?? "abierto"; 
$barberosEnTurno = obtener_barberos_en_turno();

// Parte de bloqueo de la hora y fecha.
$bloqueos = [];
if (!empty($fecha_seleccionada)) {
    $sql_bloqueos = "SELECT barberia, hora_inicio, hora_fin FROM bloqueos_manuales WHERE fecha = ?";
    $stmt_blq = $conexion->prepare($sql_bloqueos);
    $stmt_blq->bind_param("s", $fecha_seleccionada);
    $stmt_blq->execute();
    $res_bloqueos = $stmt_blq->get_result();
    while ($b = $res_bloqueos->fetch_assoc()) {
        $bloqueos[] = $b;
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar Cita - Fashion Hair</title>
    <link rel="stylesheet" href="../Assets/css/Panel_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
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
                <span>Estado de Barberia</span>
                <h3><?php echo texto_estado_barberia($estadoBarberia); ?></h3>
            </div>
        </aside>

        <main class="contenido">
            <div class="header">
                <div class="header-copy">
                    <h1>Agendar Cita</h1>
                    <p>La vista mantiene el mismo panel principal y solo cambia el contenido de trabajo.</p>
                </div>
                <div class="user">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($nombre, ENT_QUOTES, "UTF-8"); ?>
                </div>
            </div>

            <section class="surface-card">
                <?php if (!empty($mensaje_exito)): ?>
                    <div class="alert-success" style="padding:15px; background:#d4edda; color:#155724; border-radius:8px; margin-bottom:20px; border:1px solid #c3e6cb;">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($mensaje_exito, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <?php if ($estadoBarberia === "cerrado"): ?>
                    <div class="alert-danger" style="padding:15px; background:#f8d7da; color:#721c24; border-radius:8px; margin-bottom:20px; border:1px solid #f5c6cb;">
                        <i class="fas fa-store-slash"></i> La barbería está cerrada. Te recomendamos regresar mas tarde.
                    </div>
                <?php endif; ?>

                <div class="booking-layout">
                    <aside class="info-panel">
                        <h2 class="section-title">Resumen rápido</h2>
                        <p class="section-subtitle">Completa la información del cliente y asigna correctamente el servicio.</p>

                        <div class="info-list">
                            <div class="info-item">
                                <i class="fas fa-user"></i>
                                <div><strong>Cliente identificado</strong><span>Registra nombre completo y notas.</span></div>
                            </div>

                            <div class="info-item">
                                <i class="fas fa-scissors"></i>
                                <div><strong>Servicio asignado</strong><span>Selecciona según la solicitud.</span></div>
                            </div>

                            <div class="info-item">
                                <i class="fas fa-clock"></i>
                                <div><strong>Horario controlado</strong><span>Define fecha y hora exacta.</span></div>
                            </div>
                        </div>
                    </aside>

                    <div class="form-panel">
                        <h2 class="section-title">Formulario de cita</h2>
                        <p class="section-subtitle">Selecciona el servicio, asigna al barbero y confirma la reserva.</p>

                        <form method="POST" action="agendarcita.php">
                            <div class="form-grid">
                                <div class="form-group full">
                                    <label for="nombre">Nombre completo</label>
                                    <input type="text" id="nombre" name="nombre" placeholder="Ingresa el nombre del cliente" required value="<?php echo htmlspecialchars($cliente_nombre, ENT_QUOTES, "UTF-8"); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="servicio">Seleccionar servicio</label>
                                    <select id="servicio" name="servicio" required>
                                        <option value="">- Ninguno -</option>
                                        
                                        <optgroup label="Cortes y Afeitados">
                                            <option value="Corte clasico" <?php echo $servicioSeleccionado === "Corte clasico" ? "selected" : ""; ?>>Corte clásico</option>
                                            <option value="Corte de pelo" <?php echo $servicioSeleccionado === "Corte de pelo" ? "selected" : ""; ?>>Corte de pelo</option>
                                            <option value="Corte de barba" <?php echo $servicioSeleccionado === "Corte de barba" ? "selected" : ""; ?>>Corte de barba</option>
                                            <option value="Corte de Ninos" <?php echo $servicioSeleccionado === "Corte de Ninos" ? "selected" : ""; ?>>Corte de Niños</option>
                                            <option value="Afeitado Caracteristico" <?php echo $servicioSeleccionado === "Afeitado Caracteristico" ? "selected" : ""; ?>>Afeitado Característico</option>
                                        </optgroup>

                                        <optgroup label="Estilos y Colorimetría">
                                            <option value="Fade Alto" <?php echo $servicioSeleccionado === "Fade Alto" ? "selected" : ""; ?>>Fade Alto</option>
                                            <option value="MidFade" <?php echo $servicioSeleccionado === "MidFade" ? "selected" : ""; ?>>MidFade</option>
                                            <option value="Tinte" <?php echo $servicioSeleccionado === "Tinte" ? "selected" : ""; ?>>Tinte</option>
                                            <option value="Base" <?php echo $servicioSeleccionado === "Base" ? "selected" : ""; ?>>Base (Permanente)</option>
                                            <option value="Base con Low fade" <?php echo $servicioSeleccionado === "Base con Low fade" ? "selected" : ""; ?>>Base con Low fade</option>
                                            <option value="Highlights" <?php echo $servicioSeleccionado === "Highlights" ? "selected" : ""; ?>>Highlights (Luces)</option>
                                        </optgroup>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label for="barbero">Seleccionar barbero</label>
                                    <select id="barbero" name="barbero" required>
                                        <option value="">- Ninguno -</option>
                                        <?php foreach ($barberosEnTurno as $barbero): ?>
                                            <option value="<?php echo htmlspecialchars($barbero["nombre"], ENT_QUOTES, "UTF-8"); ?>" <?php echo ($barbero_seleccionado === $barbero["nombre"]) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($barbero["nombre"], ENT_QUOTES, "UTF-8"); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (empty($barberosEnTurno)): ?>
                                        <small class="field-help">No hay barberos en turno por ahora.</small>
                                    <?php endif; ?>
                                </div>

                                <div class="form-group">
                                    <label for="fecha">Fecha de la cita</label>
                                    <input type="date" id="fecha" name="fecha" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($fecha_seleccionada, ENT_QUOTES, "UTF-8"); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="hora">Hora de la cita</label>
                                    <select id="hora" name="hora" required style="padding: 13px 14px; border-radius: 14px; width: 100%; border: 1px solid #ccc; background-color: #fff;">
                                        <option value=""> Selecciona una hora </option>
                                        <?php
                                            $dia_semana = date('w', strtotime($fecha_seleccionada));

                                            if ($dia_semana == 0) {
                                                $hora_inicio_tienda = 10;
                                                $hora_fin_tienda = 14; 
                                            } else {
                                                $hora_inicio_tienda = 10;
                                                $hora_fin_tienda = 19;
                                            }

                                        for ($h = $hora_inicio_tienda; $h <= $hora_fin_tienda; $h++) {
                                            $horaInicio24 = str_pad($h, 2, '0', STR_PAD_LEFT) . ":00:00";
                                        
                                             $esta_bloqueado = false;
                                                foreach ($bloqueos as $blq) {
                                                 if ($blq['barberia'] === 'Todos' || $blq['barberia'] === $barbero_seleccionado) {
                                                if ($horaInicio24 >= $blq['hora_inicio'] && $horaInicio24 < $blq['hora_fin']) {
                                                $esta_bloqueado = true;
                                            break;
                                            }
                                        }
                                    }

                                    $h12 = ($h % 12 == 0) ? 12 : $h % 12;
                                    $ampm = ($h < 12) ? 'AM' : 'PM';
                                        
                                    $hSiguiente = $h + 1;
                                    $h12Siguiente = ($hSiguiente % 12 == 0) ? 12 : $hSiguiente % 12;
                                    $ampmSiguiente = ($hSiguiente < 12 || $hSiguiente == 24) ? 'AM' : 'PM';
                                        
                                    $texto_exhibicion = "{$h12}:00 {$ampm} - {$h12Siguiente}:00 {$ampmSiguiente}";
                                if ($dia_semana != 0 && $h == 19) {
                                        $texto_exhibicion = "7:00 PM - 7:30 PM (Cierre)";
                                    }

                                    if ($esta_bloqueado) {
                                        echo "<option value=\"\" disabled style=\"color: #ccc; background-color: #f2f2f2;\">{$texto_exhibicion} (No disponible)</option>";
                                    } else {
                                        $seleccionado = ($horaInicio24 === ($hora_seleccionada ?? '')) ? "selected" : "";
                                        echo "<option value=\"{$horaInicio24}\" {$seleccionado}>{$texto_exhibicion}</option>";
                                    }
                                }
                                ?>
                                    </select>
                                </div>

                                <div class="form-group full">
                                    <label for="notas">Notas adicionales</label>
                                    <textarea id="notas" name="notas" placeholder="Escribe observaciones..."></textarea>
                                </div>
                            </div>

                            <div class="actions">
                                <a href="servicios.php" class="button-secondary"><i class="fas fa-arrow-left"></i> Cancelar</a>
                                <button type="submit" class="button-primary" <?php echo $estadoBarberia === "cerrado" ? "disabled" : ""; ?>>
                                    <i class="fas fa-check"></i> Confirmar cita
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
        </main>

        <aside class="right-panel">
            <div class="barberos">
                <h3>Barberos en turno</h3>
                <?php if (empty($barberosEnTurno)): ?>
                    <p class="section-subtitle">No hay barberos disponibles.</p>
                <?php else: ?>
                    <?php foreach ($barberosEnTurno as $barbero): ?>
                        <div class="barbero">
                            <img src="../Assets/img/barber.png" alt="<?php echo htmlspecialchars($barbero["nombre"], ENT_QUOTES, "UTF-8"); ?>">
                            <p><?php echo htmlspecialchars($barbero["nombre"], ENT_QUOTES, "UTF-8"); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </aside>
    </div>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const fechaInput = document.getElementById("fecha");
        const barberoSelect = document.getElementById("barbero");
        const nombreInput = document.getElementById("nombre");

        function refrescarHorarios() {
            const fecha = fechaInput.value;
            const barbero = encodeURIComponent(barberoSelect.value);
            const nombre = encodeURIComponent(nombreInput.value);
            
            window.location.href = `agendarcita.php?fecha=${fecha}&barbero=${barbero}&nombre=${nombre}`;
        }

        fechaInput.addEventListener("change", refrescarHorarios);
        barberoSelect.addEventListener("change", refrescarHorarios);
    });
    </script>
</body>
</html>