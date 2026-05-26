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

        header("Location: Revicion.php");
        exit();
    }
}

$terminos_busqueda = isset($_GET["buscar"]) ? trim($_GET["buscar"]) : "";

$citas_futuras = [];
$citas_hoy = [];
$citas_pasadas = [];

if ($terminos_busqueda !== "") {
    $sql = "SELECT id, fecha, HOra, nombre_de_cliente, Servercios, barberia, estado
            FROM citas 
            WHERE nombre_de_cliente LIKE ?
               OR Servercios LIKE ?
               OR estado LIKE ?
            ORDER BY fecha DESC, HOra DESC";

    $stmt_buscar = $conexion->prepare($sql);
    $param_comodin = "%" . $terminos_busqueda . "%";
    $stmt_buscar->bind_param("sss", $param_comodin, $param_comodin, $param_comodin);
    $stmt_buscar->execute();
    $resultado = $stmt_buscar->get_result();
    
    // Clasificar los resultados de la búsqueda en sus respectivas categorías
    $hoy = date('Y-m-d');
    while ($fila = $resultado->fetch_assoc()) {
        if ($fila['fecha'] > $hoy) {
            $citas_futuras[] = $fila;
        } elseif ($fila['fecha'] === $hoy) {
            $citas_hoy[] = $fila;
        } else {
            $citas_pasadas[] = $fila;
        }
    }
} else {
    
    
    $res_futuras = $conexion->query("SELECT id, fecha, HOra, nombre_de_cliente, Servercios, barberia, estado FROM citas WHERE fecha > CURDATE() ORDER BY fecha ASC, HOra ASC");
    if ($res_futuras) {
        while ($row = $res_futuras->fetch_assoc()) { $citas_futuras[] = $row; }
    }

    $res_hoy = $conexion->query("SELECT id, fecha, HOra, nombre_de_cliente, Servercios, barberia, estado FROM citas WHERE fecha = CURDATE() ORDER BY HOra ASC");
    if ($res_hoy) {
        while ($row = $res_hoy->fetch_assoc()) { $citas_hoy[] = $row; }
    }

    $res_pasadas = $conexion->query("SELECT id, fecha, HOra, nombre_de_cliente, Servercios, barberia, estado FROM citas WHERE fecha < CURDATE() ORDER BY fecha DESC, HOra DESC");
    if ($res_pasadas) {
        while ($row = $res_pasadas->fetch_assoc()) { $citas_pasadas[] = $row; }
    }
}

function renderizarFilasCitas($lista_citas) {
    if (empty($lista_citas)) {
        echo '<tr><td colspan="6" style="text-align:center; color:#888; font-style:italic;">No hay citas en esta categoría.</td></tr>';
        return;
    }
    
    foreach ($lista_citas as $cita) {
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
        <?php
    }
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
    <style>
        /* Estructura flexible para el Encabezado */
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
        }
        .header-title-block h2 {
            margin: 0;
        }
        /* Botón Regresar con azul de la plantilla */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: #1d2b80; /* Azul oficial de la plantilla */
            color: #ffffff;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
            transition: background-color 0.3s, transform 0.2s;
            border: none;
            cursor: pointer;
        }
        .btn-back:hover {
            background-color: #152063; /* Variante más oscura */
            color: #ffffff;
            text-decoration: none;
        }
        .btn-back:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body>

<div class="admin-container">
    
    <div class="header-container">
        <div class="header-title-block">
            <h2>Gestión de Citas - Administrador</h2>
        </div>
        <a href="../../Paginas/sistema.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Regresar
        </a>
    </div>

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

    <?php 
    // Si no hay resultados absolutos en ninguna de las listas
    if (empty($citas_futuras) && empty($citas_hoy) && empty($citas_pasadas)): 
    ?>
        <div style="text-align: center; margin-top: 40px; color: #7f8c8d;">
            <i class="fas fa-calendar-times" style="font-size: 3rem; mb: 10px;"></i>
            <p>No se encontraron citas que coincidan con la búsqueda o el sistema está vacío.</p>
        </div>
    <?php else: ?>

        <?php if ($terminos_busqueda === "" || !empty($citas_futuras)): ?>
            <h3 class="seccion-citas-titulo"><i class="fas fa-calendar-days color-futuro"></i> Citas Futuras</h3>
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
                    <?php renderizarFilasCitas($citas_futuras); ?>
                </tbody>
            </table>
        <?php endif; ?>


        <?php if ($terminos_busqueda === "" || !empty($citas_hoy)): ?>
            <h3 class="seccion-citas-titulo"><i class="fas fa-clock color-hoy"></i> Citas de Hoy</h3>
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
                    <?php renderizarFilasCitas($citas_hoy); ?>
                </tbody>
            </table>
        <?php endif; ?>


        <?php if ($terminos_busqueda === "" || !empty($citas_pasadas)): ?>
            <h3 class="seccion-citas-titulo"><i class="fas fa-history color-pasado"></i> Citas Pasadas</h3>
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
                    <?php renderizarFilasCitas($citas_pasadas); ?>
                </tbody>
            </table>
        <?php endif; ?>

    <?php endif; ?>
</div>

</body>
</html>