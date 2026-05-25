<?php
require_once(__DIR__ . "/Conexion_de_todo.php");

$fecha = isset($_GET['fecha']) ? $_GET['fecha'] : '';
$barbero = isset($_GET['barberia']) ? $_GET['barberia'] : '';

$horasOcupadas = [];

if (!empty($fecha) && !empty($barbero)) {
    
    // FILTRO 1: Obtener horas ocupadas por citas de clientes ya agendadas
    $stmt = $conexion->prepare("SELECT HOra FROM citas WHERE fecha = ? AND barberia = ? AND estado IN ('Confirmado', 'Revision')");
    $stmt->bind_param("ss", $fecha, $barbero);
    $stmt->execute();
    $resultado = $stmt->get_result();

    while ($fila = $resultado->fetch_assoc()) {
        $horasOcupadas[] = date("H:i", strtotime($fila['HOra']));
    }

    // FILTRO 2: Obtener rangos de horas bloqueadas manualmente para este barbero o todo el salón
    $stmt2 = $conexion->prepare("SELECT hora_inicio, hora_fin FROM bloqueos_manuales WHERE fecha = ? AND (barberia = ? OR barberia = 'Todos')");
    $stmt2->bind_param("ss", $fecha, $barbero);
    $stmt2->execute();
    $resultado2 = $stmt2->get_result();

    while ($bloqueo = $resultado2->fetch_assoc()) {
        $inicio = strtotime($bloqueo['hora_inicio']);
        $fin = strtotime($bloqueo['hora_fin']);

        // Recorremos tu jornada comercial (de 7:00 AM a 8:00 PM) para ver cuáles horas caen en el bloqueo
        for ($h = 7; $h <= 20; $h++) {
            $horaEvaluarStr = str_pad($h, 2, '0', STR_PAD_LEFT) . ":00";
            $horaEvaluarTime = strtotime($horaEvaluarStr);

            // Si el bloque horario actual se encuentra dentro del rango de restricción, lo bloqueamos
            if ($horaEvaluarTime >= $inicio && $horaEvaluarTime < $fin) {
                if (!in_array($horaEvaluarStr, $horasOcupadas)) {
                    $horasOcupadas[] = $horaEvaluarStr;
                }
            }
        }
    }
}

// Enviamos todas las horas bloqueadas combinadas al JavaScript del calendario
header('Content-Type: application/json');
echo json_encode(array_values(array_unique($horasOcupadas)));
exit();