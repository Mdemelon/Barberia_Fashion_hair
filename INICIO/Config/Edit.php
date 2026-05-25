<?php
session_start();
require_once(__DIR__ . "/../Config/Conexion_de_todo.php");
require_once(__DIR__ . "/../Config/Gestion_panel.php");

if (!isset($_SESSION["usuario_id"]) || !isset($_GET['id'])) {
    header("Location: Inicio_U.php");
    exit();
}

$id_cita = $_GET["id"];
$id_usuario = $_SESSION["usuario_id"];

$stmt = $conexion->prepare("SELECT * FROM citas WHERE id = ? AND id_usuario = ?");
$stmt->bind_param("ii", $id_cita, $id_usuario);
$stmt->execute();
$cita = $stmt->get_result()->fetch_assoc();

if(!$cita) {
    echo"Cita no encontrada o no tienes permiteso";
    exit();
}

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $n_fecha = $_POST["fecha"];
    $n_hora = $_POST["hora"];
    $n_servicio = $_POST["servicio"];
    $n_barbero= $_POST["barberia"];

    $update = $conexion->prepare("UPDATE citas set fecha = ?, HOra = ?, Servercios = ?, barberia = ? where id = ? AND id_usuario = ?");
    $update->bind_param("ssssii", $n_fecha, $n_hora, $n_servicio,$n_barbero , $id_cita, $id_usuario);

    if($update->execute()) {
        header("Location: ../Paginas/Inicios_U.php?msj=Actualizado");

    }
}

$barberosActuales = obtener_barberos();

if($_SERVER["REQUEST_METHOD"] == "POST") {
    $n_fecha = $_POST["fecha"];
    $n_hora = $_POST["hora"];
    $n_servicio = $_POST["servicio"]; 
    $n_barbero = $_POST["barberia"];   

    $update = $conexion->prepare("UPDATE citas SET fecha = ?, HOra = ?, Servercios = ?, barberia = ? WHERE id = ? AND id_usuario = ?");
    $update->bind_param("ssssii", $n_fecha, $n_hora, $n_servicio, $n_barbero, $id_cita, $id_usuario);

    if($update->execute()) {
        $reset_recordatorios = $conexion->prepare("UPDATE citas SET recordatorio_24h_enviado = 0, recordatorio_1h_enviado = 0 WHERE id = ?");
        $reset_recordatorios->bind_param("i", $id_cita);
        $reset_recordatorios->execute();

        header("Location: ../Paginas/Inicios_U.php?msj=Actualizado");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Cita - Fashion Hair</title>
    <link rel="stylesheet" href="../Assets/css/Estilo_de_Inicio_U.css">
    <style>
        /* Estilos para que los select coincidan con tu diseño */
        .form-group select, .form-group input {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 8px;
            border: 1px solid #ccc;
            background-color: #fff;
        }
        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
            color: #1a237e;
        }
    </style>
</head>
<body>
    <div style="max-width: 450px; margin: 50px auto; padding: 30px; background: #e1e1e1; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
        <h2 style="color: #1a237e; text-align: center; margin-bottom: 25px;">Editar Cita</h2>
        
        <form method="POST">
            <div class="form-group">
                <label for="servicio">Seleccionar servicio</label>
                <select id="servicio" name="servicio" required>
                    <option value="">- Ninguno -</option>
                    <option value="Corte clasico" <?php echo ($cita['Servercios'] === "Corte clasico") ? "selected" : ""; ?>>Corte clasico</option>
                    <option value="Corte de pelo" <?php echo ($cita['Servercios'] === "Corte de pelo") ? "selected" : ""; ?>>Corte de pelo</option>
                    <option value="Corte de barba" <?php echo ($cita['Servercios'] === "Corte de barba") ? "selected" : ""; ?>>Corte de barba</option>
                    <option value="Afeitado" <?php echo ($cita['Servercios'] === "Afeitado") ? "selected" : ""; ?>>Afeitado</option>
                    <option value="Tinte" <?php echo ($cita['Servercios'] === "Tinte") ? "selected" : ""; ?>>Tinte</option>
                </select>
            </div>

            <div class="form-group">
                <label for="barbero">Barbero</label>
            <select id="barbero" name="barberia" required>
            <option value="">-- Seleccione un barbero --</option>
            <?php
            foreach ($barberosActuales as $b) {
            $nombreBarbero = $b['nombre'];
            
            $selected = ($cita['barberia'] === $nombreBarbero) ? "selected" : "";
            
            echo "<option value=\"" . htmlspecialchars($nombreBarbero) . "\" {$selected}>" . htmlspecialchars($nombreBarbero) . "</option>";
        }
        ?>
    </select>
</div>

            <div class="form-group">
                <label for="fecha">Fecha de la cita</label>
                <input type="date" id="fecha" name="fecha" value="<?php echo $cita['fecha']; ?>" required min="<?php echo date('Y-m-d'); ?>">
            </div>

            <div class="form-group">
                <label for="hora">Hora de la cita</label>
                <select id="hora" name="hora" required>
                    <option value="">-- Seleccione horario --</option>
                    <?php
                    for ($h = 7; $h <= 20; $h++) {
                        $horaInicio24 = str_pad($h, 2, '0', STR_PAD_LEFT) . ":00:00"; 
                        $horaValorSimple = str_pad($h, 2, '0', STR_PAD_LEFT) . ":00";   
                        
                        $h12 = ($h % 12 == 0) ? 12 : $h % 12;
                        $ampm = ($h < 12) ? 'AM' : 'PM';
                        
                        $hSiguiente = $h + 1;
                        $h12Siguiente = ($hSiguiente % 12 == 0) ? 12 : $hSiguiente % 12;
                        $ampmSiguiente = ($hSiguiente < 12 || $hSiguiente == 24) ? 'AM' : 'PM';
                        
                        // Detectar si esta es la hora que ya tiene la cita
                        $selected = ($cita['HOra'] == $horaInicio24 || $cita['HOra'] == $horaValorSimple) ? "selected" : "";
                        
                        echo "<option value=\"{$horaValorSimple}\" {$selected}>{$h12}:00 {$ampm} - {$h12Siguiente}:00 {$ampmSiguiente}</option>";
                    }
                    ?>
                </select>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" style="flex: 2; background: #1a237e; color: white; border: none; padding: 12px; cursor: pointer; border-radius: 8px; font-weight: bold;">
                    Guardar Cambios
                </button>
                <a href="../Paginas/Inicios_U.php" style="flex: 1; text-align: center; text-decoration: none; color: #666; padding: 12px; border: 1px solid #ccc; border-radius: 8px; background: white;">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
</body>
</html>