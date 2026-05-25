<?php
session_start();
// Asegúrate de que solo los administradores accedan si es necesario
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    // header("Location: Inicios_U.php"); // Descomenta para proteger la ruta
}

require_once(__DIR__ . "/../Config/Gestion_panel.php");
include(__DIR__ . "/../Config/Conexion_de_todo.php");

$mensaje = ""; // Inicializar variable de mensaje

// Manejar el envío del formulario
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['nombre_barbero'])) {
    $nombre = trim($_POST['nombre_barbero']);
    if (!empty($nombre)) {
        // Llamada a la función corregida en Gestion_panel.php
        if (agregar_nuevo_barbero($nombre)) {
            $mensaje = "Barbero '$nombre' agregado con éxito.";
        } else {
            $mensaje = "Error al guardar en el archivo de configuración.";
        }
    }
}

$barberosActuales = obtener_barberos();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Personal - Fashion Hair</title>
    <link rel="stylesheet" href="../Assets/css/Estilo_de_Agregar.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar (Opcional: Reutiliza el de sistema.php) -->
        
        <main class="contenido">
            <div class="header">
                <h1>Gestión de Personal</h1>
                <p>Administra la lista oficial de barberos que aparecen en el sistema.</p>
            </div>
            
            <?php if ($mensaje !== ""): ?>
                <div class="alert-success" style="padding: 15px; background: #d4edda; color: #155724; border-radius: 8px; margin-bottom: 20px;">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php endif; ?>

            <section class="surface-card" style="max-width: 600px; padding: 25px;">
                <h3 style="margin-bottom: 15px;"><i class="fas fa-user-plus"></i> Registrar Nuevo Barbero</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Nombre del Colaborador</label>
                        <input type="text" name="nombre_barbero" placeholder="Ej. Carlos Martínez" required 
                               style="width: 100%; padding: 10px; margin-top: 5px; border: 1px solid #ddd; border-radius: 5px;">
                    </div>
                    <button type="submit" class="button-primary" style="margin-top: 15px; width: 100%;">
                        Añadir a la plantilla
                    </button>
                </form>
            </section>

            <section class="surface-card" style="margin-top: 30px; padding: 25px;">
                <h3 style="margin-bottom: 15px;"><i class="fas fa-users"></i> Plantilla Actual</h3>
                <table style="width: 100%; border-collapse: collapse; background: white;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 2px solid #f0f0f0;">
                            <th style="padding: 12px;">Nombre</th>
                            <th style="padding: 12px;">Estado en Sistema</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($barberosActuales as $b): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 12px; font-weight: 500;">
                                <?php echo htmlspecialchars($b['nombre']); ?>
                            </td>
                            <td style="padding: 12px;">
                                <span class="role-badge" style="background: #eef2ff; color: #4f46e5; padding: 4px 10px; border-radius: 20px; font-size: 0.85em;">
                                    Activo
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>
</body>
</html>