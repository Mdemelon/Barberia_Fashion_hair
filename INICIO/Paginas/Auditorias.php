<?php
session_start();
// Seguridad: Solo administradores pueden ver la auditoría
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: Inicios_U.php");
    exit();
}

require_once(__DIR__ . "/../Config/Gestion_panel.php");
include(__DIR__ . "/../Config/Conexion_de_todo.php");

// 1. Capturar el término de búsqueda y limpiar espacios
$buscar = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// 2. Normalizar variaciones de escritura del usuario
$operacion_filtrada = '';
if (!empty($buscar)) {
    $busqueda_limpia = strtolower($buscar);
    
    if (strpos($busqueda_limpia, 'eliminar') !== false || strpos($busqueda_limpia, 'delete') !== false) {
        $operacion_filtrada = 'DELETE';
    } elseif (
        strpos($busqueda_limpia, 'actualizar') !== false || 
        strpos($busqueda_limpia, 'aptualizr') !== false || 
        strpos($busqueda_limpia, 'update') !== false
    ) {
        $operacion_filtrada = 'UPDATE';
    } elseif (strpos($busqueda_limpia, 'insertar') !== false || strpos($busqueda_limpia, 'insert') !== false) {
        $operacion_filtrada = 'INSERT';
    }
}

// 3. Construir la consulta SQL dinámica basada en el filtro
if (!empty($operacion_filtrada)) {
    // Si coincide con una operación exacta (INSERT, UPDATE, DELETE)
    $sql = "SELECT id_log, usuario_admin, tabla_afectada, operacion, Descripcion, fecha_movimientos 
            FROM Auditoria 
            WHERE operacion = ? 
            ORDER BY fecha_movimientos DESC";
    $stmt = mysqli_prepare($conexion, $sql);
    mysqli_stmt_bind_param($stmt, "s", $operacion_filtrada);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
} elseif (!empty($buscar)) {
    // Si escribió otra cosa, buscamos coincidencia parcial en la descripción o tabla
    $sql = "SELECT id_log, usuario_admin, tabla_afectada, operacion, Descripcion, fecha_movimientos 
            FROM Auditoria 
            WHERE Descripcion LIKE ? OR tabla_afectada LIKE ? OR operacion LIKE ?
            ORDER BY fecha_movimientos DESC";
    $stmt = mysqli_prepare($conexion, $sql);
    $term = "%" . $buscar . "%";
    mysqli_stmt_bind_param($stmt, "sss", $term, $term, $term);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
} else {
    // Consulta por defecto sin filtros
    $sql = "SELECT id_log, usuario_admin, tabla_afectada, operacion, Descripcion, fecha_movimientos 
            FROM Auditoria 
            ORDER BY fecha_movimientos DESC";
    $resultado = mysqli_query($conexion, $sql);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Auditoría de Sistema - Fashion Hair</title>
    <link rel="stylesheet" href="../Assets/css/Estilo_de_auditorias.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .badge-op { padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; color: white; text-transform: uppercase; }
        .bg-insert { background-color: #28a745; }
        .bg-update { background-color: #ffc107; color: #212529; }
        .bg-delete { background-color: #dc3545; }
        
        .log-desc { font-size: 0.9rem; color: #484848; max-width: 400px; }
        .timestamp { font-family: 'Courier New', monospace; color: #64748b; font-weight: bold; }
        .surface-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }

        /* Contenedor del Buscador */
        .search-container {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .search-input {
            padding: 10px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.9rem;
            width: 100%;
            max-width: 350px;
            outline: none;
            transition: border-color 0.2s;
        }
        .search-input:focus {
            border-color: #1a237e;
        }
        .btn-search {
            background-color: #1a237e;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-search:hover {
            background-color: #0d1b60;
        }
        .btn-clear {
            color: #64748b;
            text-decoration: none;
            font-size: 0.9rem;
            padding: 10px;
        }
        .btn-clear:hover {
            color: #334155;
        }

        /* Estilos optimizados para el botón de regresar */
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background-color: #1d2b80; /* Azul oficial de tu plantilla */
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
            background-color: #152063; /* Variante oscura estética */
            color: #ffffff;
        }
        .btn-back:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <main class="contenido">
            
            <div class="header-container">
                <div class="header-copy">
                    <h1 style="margin: 0;"><i class="fas fa-history"></i> Bitácora </h1>
                    <p style="margin: 5px 0 0 0; color: #64748b;">Historial de acciones realizadas por los administradores en <strong>Fashion Hair</strong>.</p>
                </div>
                <a href="sistema.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> Regresar
                </a>
            </div>

            <form method="GET" action="" class="search-container">
                <input 
                    type="text" 
                    name="buscar" 
                    class="search-input" 
                    placeholder="Buscar por operación (eliminar, actualizar...)" 
                    value="<?php echo htmlspecialchars($buscar); ?>"
                >
                <button type="submit" class="btn-search">
                    <i class="fas fa-search"></i> Filtrar
                </button>
                <?php if (!empty($buscar)): ?>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn-clear">
                        <i class="fas fa-times"></i> Limpiar Filtro
                    </a>
                <?php endif; ?>
            </form>

            <section class="surface-card">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 2px solid #f1f5f9; color: #94a3b8; font-size: 0.85rem;">
                            <th style="padding: 15px;">FECHA Y HORA</th>
                            <th style="padding: 15px;">ADMIN (DB)</th>
                            <th style="padding: 15px;">TABLA</th>
                            <th style="padding: 15px;">OPERACIÓN</th>
                            <th style="padding: 15px;">DETALLE DEL MOVIMIENTO</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultado && mysqli_num_rows($resultado) > 0): ?>
                            <?php while($row = mysqli_fetch_assoc($resultado)): ?>
                                <tr style="border-bottom: 1px solid #f8fafc;">
                                    <td class="timestamp" style="padding: 15px;">
                                        <?php echo date('d/m/Y H:i:s', strtotime($row['fecha_movimientos'])); ?>
                                    </td>
                                    <td style="padding: 15px;">
                                        <i class="fas fa-user-shield" style="color: #1a237e;"></i> 
                                        <?php echo htmlspecialchars($row['usuario_admin']); ?>
                                    </td>
                                    <td style="padding: 15px; color: #64748b;">
                                        <code><?php echo htmlspecialchars($row['tabla_afectada']); ?></code>
                                    </td>
                                    <td style="padding: 15px;">
                                        <?php 
                                            $op = strtolower($row['operacion']);
                                            $clase = (isset($op) && $op != '') ? 'bg-' . $op : '';
                                            echo "<span class='badge-op $clase'>" . htmlspecialchars($row['operacion']) . "</span>";
                                        ?>
                                    </td>
                                    <td class="log-desc" style="padding: 15px;">
                                        <?php echo htmlspecialchars($row['Descripcion']); ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="padding: 40px; text-align: center; color: #94a3b8;">
                                    <i class="fas fa-inbox fa-3x" style="display: block; margin-bottom: 10px;"></i>
                                    No se encontraron movimientos con el criterio de búsqueda.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>
</body>
</html>