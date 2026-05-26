<?php
session_start();
// Control de seguridad por si deseas activarlo luego
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
}

// Importamos tus configuraciones oficiales usando MySQLi
require_once(__DIR__ . "/../../Config/Conexion_de_todo.php");
require_once(__DIR__ . "/../../Config/Gestion_panel.php");

$mensaje = '';
$tipo_mensaje = '';

$fecha_seleccionada = $_POST['fecha'] ?? ($_GET['fecha'] ?? '');

// Si el formulario fue enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aplicar_bloqueo'])) {
    $barbero = trim($_POST['barberia'] ?? '');
    $fecha = trim($_POST['fecha'] ?? '');
    $hora_inicio = trim($_POST['hora_inicio'] ?? '');
    $hora_fin = trim($_POST['hora_fin'] ?? '');
    $motivo = trim($_POST['motivo'] ?? 'No disponible');

    // Adaptamos el formato de hora de PHP (HH:MM) al de tu base de datos (HH:MM:SS) si es necesario
    if (!empty($hora_inicio) && strlen($hora_inicio) === 5) $hora_inicio .= ":00";
    if (!empty($hora_fin) && strlen($hora_fin) === 5) $hora_fin .= ":00";

    // Validaciones básicas
    if (empty($fecha) || empty($hora_inicio) || empty($hora_fin) || empty($barbero)) {
        $mensaje = 'Todos los campos son obligatorios.';
        $tipo_mensaje = 'error';
    } elseif (strtotime($hora_inicio) >= strtotime($hora_fin)) {
        $mensaje = 'La hora de inicio debe ser anterior a la hora de fin.';
        $tipo_mensaje = 'error';
    } else {
        // Insertar usando la conexión de tu proyecto ($conexion)
        $sql = "INSERT INTO bloqueos_manuales (barberia, fecha, hora_inicio, hora_fin, motivo) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("sssss", $barbero, $fecha, $hora_inicio, $hora_fin, $motivo);
        
        if ($stmt->execute()) {
            $mensaje = '¡Horario bloqueado correctamente!';
            $tipo_mensaje = 'success';
            $fecha_seleccionada = ''; // Limpiamos tras el éxito
        } else {
            $mensaje = 'Error al guardar en la base de datos.';
            $tipo_mensaje = 'error';
        }
    }
}

// Cargamos tus barberos reales de forma dinámica
$barberosActuales = obtener_barberos();

// Determinamos los límites comerciales del bucle según el día seleccionado
$hora_apertura = 10; 
$hora_cierre = 20;   

if (!empty($fecha_seleccionada)) {
    $dia_semana = date('w', strtotime($fecha_seleccionada));
    if ($dia_semana == 0) {
        $hora_cierre = 15; 
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Bloqueo de Horarios - Fashion Hair</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root { --primary-color: #1d2b80; --bg-color: #f8f9fa; --text-color: #333; }
        body { font-family: sans-serif; background-color: var(--bg-color); padding: 20px; }
        .container { background: white; max-width: 550px; margin: 30px auto; padding: 30px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        
        /* Contenedor flexible del título */
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
        }
        h2 { margin: 0; color: var(--primary-color); font-size: 1.5rem; }
        
        /* Botón Regresar con estilo oficial */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: var(--primary-color);
            color: #ffffff;
            text-decoration: none;
            padding: 9px 15px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
            transition: background-color 0.3s, transform 0.2s;
            border: none;
            cursor: pointer;
        }
        .btn-back:hover {
            background-color: #152063;
            color: #ffffff;
            text-decoration: none;
        }
        .btn-back:active {
            transform: scale(0.98);
        }

        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #555; }
        input, select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; }
        button.btn-submit { width: 100%; padding: 12px; background-color: var(--primary-color); color: white; border: none; border-radius: 6px; font-size: 1em; cursor: pointer; font-weight: bold; }
        button.btn-submit:hover { background-color: #152063; }
        .alerta { padding: 12px; margin-bottom: 20px; border-radius: 6px; text-align: center; font-weight: bold; }
        .alerta.success { background-color: #d4edda; color: #155724; }
        .alerta.error { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>

<div class="container">
    
    <div class="header-container">
        <h2>Bloquear Horario</h2>
        <a href="../../Paginas/sistema.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Regresar 
        </a>
    </div>
    
    <?php if (!empty($mensaje)): ?>
        <div class="alerta <?php echo $tipo_mensaje; ?>">
            <?php echo $mensaje; ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="form-bloqueo">
        <div class="form-group">
            <label for="barberia">¿A quién deseas bloquear?</label>
            <select id="barberia" name="barberia" required>
                <option value="Todos"> Seleccionar a todos los barberos  </option>
                <?php foreach ($barberosActuales as $b): ?>
                    <option value="<?php echo htmlspecialchars($b['nombre']); ?>"><?php echo htmlspecialchars($b['nombre']); ?></option>
                <?php endforeach; ?> 
            </select>
        </div>

        <div class="form-group">
            <label for="fecha">Fecha a bloquear:</label>
            <input type="date" id="fecha" name="fecha" min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($fecha_seleccionada); ?>" required>
        </div>
        
        <div class="form-group" style="display: flex; gap: 15px;">
            <div style="flex: 1;">
                <label for="hora_inicio">Desde:</label>
                <select id="hora_inicio" name="hora_inicio" required>
                    <option value="">-- Inicio --</option>
                    <?php
                    // Bucle dinámico para hora_inicio
                    for ($h = $hora_apertura; $h < $hora_cierre; $h++) {
                        $hora24 = str_pad($h, 2, '0', STR_PAD_LEFT) . ":00";
                        $h12 = ($h % 12 == 0) ? 12 : $h % 12;
                        $ampm = ($h < 12) ? 'AM' : 'PM';
                        
                        // Detalle estético para el límite del Sábado (7:30 PM)
                        $texto_vista = "{$h12}:00 {$ampm}";
                        if (isset($dia_semana) && $dia_semana != 0 && $h == 19) {
                            $texto_vista = "7:00 PM";
                        }
                        
                        echo "<option value=\"{$hora24}\">{$texto_vista}</option>";
                    }
                    ?>
                </select>
            </div>
            
            <div style="flex: 1;">
                <label for="hora_fin">Hasta:</label>
                <select id="hora_fin" name="hora_fin" required>
                    <option value="">-- Fin --</option>
                    <?php
                    // Bucle dinámico para hora_fin
                    for ($h = ($hora_apertura + 1); $h <= $hora_cierre; $h++) {
                        $hora24 = str_pad($h, 2, '0', STR_PAD_LEFT) . ":00";
                        $h12 = ($h % 12 == 0) ? 12 : $h % 12;
                        $ampm = ($h < 12 || $h == 24) ? 'AM' : 'PM';
                        
                        $texto_vista = "{$h12}:00 {$ampm}";
                        // Ajuste para el límite exacto de cierre del sábado
                        if (isset($dia_semana) && $dia_semana != 0 && $h == 20) {
                            $hora24 = "19:30";
                            $texto_vista = "7:30 PM";
                        }
                        
                        echo "<option value=\"{$hora24}\">{$texto_vista}</option>";
                    }
                    ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="motivo">Motivo:</label>
            <input type="text" id="motivo" name="motivo" placeholder="Ej: Hora de comida o Curso">
        </div>

        <button type="submit" name="aplicar_bloqueo" class="btn-submit">Aplicar Restricción</button>
    </form>
</div>

<script>
document.getElementById('fecha').addEventListener('change', function() {
    const fecha = this.value;
    if(fecha) {
        window.location.href = `?fecha=${fecha}`;
    }
});
</script>

</body>
</html>