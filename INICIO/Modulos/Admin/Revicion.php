<?php
session_start();
require_once(__DIR__ . "/../../Config/Conexion_de_todo.php");
require_once(__DIR__ . "/../../Config/Enviar_corr.php");

// 1. Lógica para actualizar estados (Confirmar/Cancelar)
if (isset($_GET['accion']) && isset($_GET['id'])) {
    $id_cita = intval($_GET['id']);
    $nuevo_estado = ($_GET['accion'] === 'confirmar') ? 'Confirmado' : 'Cancelado';

    $query_datos = $conexion->prepare("
        SELECT c.nombre_de_cliente, c.Servercios, c.fecha, c.HOra, u.correo 
        FROM citas c
        INNER JOIN usuarios u ON c.id_usuario = u.id
        WHERE c.id = ?
    ");
    $query_datos->bind_param("i", $id_cita);
    $query_datos->execute();
    $info_cita = $query_datos->get_result()->fetch_assoc();

    $stmt = $conexion->prepare("UPDATE citas SET estado = ? WHERE id = ?");
    $stmt->bind_param("si", $nuevo_estado, $id_cita);
    
    if ($stmt->execute()) {

        if ($info_cita) {
            enviarConfirma(
                $info_cita['correo'],
                $info_cita['nombre_de_cliente'],
                $info_cita['Servercios'],
                $nuevo_estado, // Esto le dirá a la función si es Confirmado o Cancelado
                $info_cita['fecha'],
                $info_cita['HOra']
            );
        }

        // Redirigir para limpiar la URL y evitar actualizaciones accidentales
        header("Location: Revicion.php");
        exit();
    }
}

$terminos_busqueda = isset($_GET["buscar"]) ? trim($_GET["buscar"]) : "";
if ($terminos_busqueda !== "") {
    $sql = " SELECT id, fecha, HOra, nombre_de_cliente, Servercios, barberia, estado
    FROM citas 
    WHERE nombre_de_cliente like ?
        or Servercios like ?
        or estado like ?
    ORDER BY fecha DESC, HOra DESC";

    $stmt_buscar = $conexion->prepare($sql);
    $param_comodin = "%" . $terminos_busqueda . "%";
    $stmt_buscar->bind_param("sss", $param_comodin, $param_comodin, $param_comodin);
    $stmt_buscar->execute();
    $resultado = $stmt_buscar->get_result();
} else {

// 2. Ejecutar la consulta (IMPORTANTE: Debe estar fuera de cualquier IF para que $resultado no sea null)
$sql = "SELECT id, fecha, HOra, nombre_de_cliente, Servercios, barberia, estado FROM citas ORDER BY fecha DESC, HOra DESC";
$resultado = $conexion->query($sql);
}

// Verificación de seguridad por si falla la base de datos
if (!$resultado) {
    die("Error en la consulta: " . $conexion->error);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Admin - Fashion Hair</title>
    <link rel="stylesheet" href="../../Assets/css/Estilo_de_Revicion.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Lato:wght@400;700&display=swap" rel="stylesheet">
</head>
<body>

<div class="admin-container">
    <h2>Gestión de Citas - Administrador</h2>

    <div class="contenedor-buscador">
        <form action="Revicion.php" method="GET" class="formulario-buscador">
            <input 
                type="text" 
                name="buscar" 
                class="input-busqueda" 
                placeholder="Buscar por cliente, servicio o estado..." 
                value="<?= htmlspecialchars($terminos_busqueda) ?>"
            >
            <button type="submit" class="btn-buscar">
                <i class="fas fa-magnifying-glass"></i> Buscar
            </button>
            <?php if ($terminos_busqueda !== ""): ?>
                <a href="Revicion.php" class="btn-limpiar" title="Limpiar búsqueda">
                    <i class="fas fa-rotate-left"></i>
                </a>
            <?php endif; ?>
        </form>
    </div>
    
    <table class="tabla-admin">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Hora</th>
                <th>Cliente</th>
                <th>Servicio</th>
                <th>Estado</th>
                <th style="text-align: center;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($resultado->num_rows > 0): ?>
                <?php while($cita = $resultado->fetch_assoc()): 
                    $est = $cita['estado'] ?: 'Revicion';
                    $clase_badge = strtolower(str_replace(' ', '', $est));
                ?>
                <tr>
                    <td><?= date("d M, Y", strtotime($cita['fecha'])) ?></td>
                    <td><?= htmlspecialchars($cita['HOra']) ?></td>
                    <td><strong><?= htmlspecialchars($cita['nombre_de_cliente']) ?></strong></td>
                    <td><?= htmlspecialchars($cita['Servercios']) ?></td>
                    <td><span class="badge <?= $clase_badge ?>"><?= $est ?></span></td>
                    <td style="text-align: center;">
                        <?php if ($est !== 'Confirmado'): ?>
                            <a href="Revicion.php?accion=confirmar&id=<?= $cita['id'] ?>" class="btn-accion btn-confirmar" title="Confirmar">
                                <i class="fas fa-circle-check"></i>
                            </a>
                        <?php endif; ?>

                        <?php if ($est !== 'Cancelado'): ?>
                            <a href="Revicion.php?accion=cancelar&id=<?= $cita['id'] ?>" class="btn-accion btn-cancelar" title="Cancelar" onclick="return confirm('¿Seguro que deseas cancelar esta cita?')">
                                <i class="fas fa-circle-xmark"></i>
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center;">No hay citas registradas en el sistema.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>