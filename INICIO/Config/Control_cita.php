<?php
// INICIO SESION 
if(session_status() === PHP_SESSION_NONE ) {
    session_start();
}

require_once(__DIR__ . "/Conexion_de_todo.php");
require_once(__DIR__ . "/Estado_barberia.php");
require_once(__DIR__ . "/Gestion_panel.php");

$id_logueado = $_SESSION["usuario_id"] ?? 0; 
$usuario = $_SESSION["nombre"] ?? "FH"; 

$pagina = basename($_SERVER["PHP_SELF"]);
$serviciosSeleccionado = $_GET["servicio"] ?? "";
$mensaje_exito = "";
$estadoBarberia = obtener_estado_barberia();

$confirmada = ($_SERVER["REQUEST_METHOD"] === "POST");

if ($confirmada && $estadoBarberia === "cerrado") {
    $confirmada = false;
    $mensaje_exito = "La barberia esta cerrada. No se pueden agendar citas por ahora.";
} elseif ($confirmada) {
    $nombre = $_POST["nombre"] ?? '';
    $servicio = $_POST['servicio'] ?? '';
    $barbero = $_POST['barbero'] ?? '';
    $fecha = $_POST['fecha'] ?? '';
    $hora = $_POST['hora'] ?? '';
    $notas = $_POST['notas'] ?? '';
    $estado_nuevo = "Revicion"; 
    $barberosEnTurno = array_map(function ($barberoItem) {
        return $barberoItem["nombre"];
    }, obtener_barberos_en_turno());

    if (!in_array($barbero, $barberosEnTurno, true)) {
        $mensaje_exito = "Selecciona un barbero que este en turno.";
    } elseif (!empty($nombre) && !empty($fecha) && !empty($hora) && $id_logueado != 0) {
        $stmt = $conexion->prepare("INSERT INTO citas (id_usuario, nombre_de_cliente, servercios, barberia, fecha, HOra, notas, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param("isssssss", $id_logueado, $nombre, $servicio, $barbero, $fecha, $hora, $notas, $estado_nuevo);

        if ($stmt->execute()) {
            $mensaje_exito = "¡Cita agendada correctamente para $nombre!";
        } else {
            $mensaje_exito = "Error en la base de datos: " . $conexion->error;
        }
        $stmt->close();
    } else {
        $mensaje_exito = ($id_logueado == 0) ? "Error: Sesión no válida." : "Por favor, rellena los campos obligatorios.";
    }
}
?>