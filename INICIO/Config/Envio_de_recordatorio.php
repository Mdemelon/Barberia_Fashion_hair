<?php


require_once(__DIR__ . "/Conexion_de_todo.php");
require_once(__DIR__ . "/Enviar_corr.php");

// Configurar zona horaria obligatoria
date_default_timezone_set('America/Hermosillo');


if ($conexion->connect_error) {
    error_log("Error de conexión en Recordatorios: " . $conexion->connect_error);
    die("Error crítico de base de datos.");
}

// Ejecutar procesos secuenciales de verificación de tiempos
procesarFiltro24h($conexion);
procesarFiltro1h($conexion);


function procesarFiltro24h($conexion) {
    $sql = "SELECT c.id, c.nombre_de_cliente, c.fecha, c.HOra, u.correo 
            FROM citas c
            INNER JOIN usuarios u ON c.id_usuario = u.id
            WHERE STR_TO_DATE(CONCAT(c.fecha, ' ', c.HOra), '%Y-%m-%d %H:%i:%s') 
                  BETWEEN (NOW() + INTERVAL 23 HOUR) AND (NOW() + INTERVAL 24 HOUR)
              AND c.recordatorio_24h_enviado = 0 
              AND c.estado = 'Confirmado'";

    $resultado = $conexion->query($sql);

    if ($resultado) {
        while ($cita = $resultado->fetch_assoc()) {
            // Llamamos a la función PHPMailer que añadimos en el Paso 1
            $enviado = enviarRecordatorio24h($cita['correo'], $cita['nombre_de_cliente'], $cita['fecha'], $cita['HOra']);
            
            if ($enviado) {
                $stmtUpdate = $conexion->prepare("UPDATE citas SET recordatorio_24h_enviado = 1 WHERE id = ?");
                $stmtUpdate->bind_param("i", $cita['id']);
                $stmtUpdate->execute();

                $lineaLog = "[" . date('Y-m-d H:i:s') . "] PHPMailer 24h exitoso para: " . $cita['correo'] . "\n";
                file_put_contents(__DIR__ . '/log_recordatorios.txt', $lineaLog, FILE_APPEND);
            }
        }
    }
}


function procesarFiltro1h($conexion) {
    $sql = "SELECT c.id, c.nombre_de_cliente, c.fecha, c.HOra, u.correo 
            FROM citas c
            INNER JOIN usuarios u ON c.id_usuario = u.id
            WHERE STR_TO_DATE(CONCAT(c.fecha, ' ', c.HOra), '%Y-%m-%d %H:%i:%s') 
                  BETWEEN NOW() AND (NOW() + INTERVAL 1 HOUR)
              AND c.recordatorio_1h_enviado = 0
              AND c.estado = 'Confirmado'";

    $resultado = $conexion->query($sql);

    if ($resultado) {
        while ($cita = $resultado->fetch_assoc()) {
            // Llamamos a la función PHPMailer que añadimos en el Paso 1
            $enviado = enviarRecordatorio1h($cita['correo'], $cita['nombre_de_cliente'], $cita['fecha'], $cita['HOra']);
            
            if ($enviado) {
                $stmtUpdate = $conexion->prepare("UPDATE citas SET recordatorio_1h_enviado = 1 WHERE id = ?");
                $stmtUpdate->bind_param("i", $cita['id']);
                $stmtUpdate->execute();

                $lineaLog = "[" . date('Y-m-d H:i:s') . "] PHPMailer 1h exitoso para: " . $cita['correo'] . "\n";
                file_put_contents(__DIR__ . '/log_recordatorios.txt', $lineaLog, FILE_APPEND);
            }
        }
    }
}
?>