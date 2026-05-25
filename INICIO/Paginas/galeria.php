<?php
session_start();
require_once(__DIR__ . "/../Config/Estado_barberia.php");
require_once(__DIR__ . "/../Config/Gestion_panel.php");

if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../Modulos/Usuarios/Inicio.php");
    exit();
}

$usuario = $_SESSION["nombre"];
$pagina = basename($_SERVER["PHP_SELF"]);
$estadoBarberia = obtener_estado_barberia();
$cortes = obtener_galeria_cortes();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Galeria de Cortes</title>
    <link rel="stylesheet" href="../Assets/css/Panel_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
            <li class="<?= ($pagina == 'reportes.php') ? 'activo' : ''; ?>">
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
                <h1>Galeria</h1>
                <p>Explora los estilos y selecciona el servicio que mejor va contigo.</p>
            </div>
            <div class="user">
                <i class="fas fa-user"></i> <?php echo htmlspecialchars($usuario, ENT_QUOTES, "UTF-8"); ?>
            </div>
        </div>

        <section class="surface-card">
            <h2 class="section-title">Estilos Disponibles</h2>
            <p class="section-subtitle">Cada corte mantiene el mismo lenguaje visual del panel principal para que la experiencia se sienta continua.</p>

            <div class="gallery-grid">
                <?php foreach ($cortes as $corte): ?>
                    <article class="gallery-card">
                        <img src="<?php echo $corte["img"]; ?>" alt="<?php echo htmlspecialchars($corte["nombre"], ENT_QUOTES, "UTF-8"); ?>">
                        <div class="card-body">
                            <span class="tag">Fashion Hair</span>
                            <h3><?php echo htmlspecialchars($corte["nombre"], ENT_QUOTES, "UTF-8"); ?></h3>
                            <p>Selecciona este estilo para enviarlo directamente al formulario de cita.</p>
                            <a class="button-primary button-block" href="agendarcita.php?servicio=<?php echo urlencode($corte["nombre"]); ?>">
                                <i class="fas fa-calendar-check"></i> Seleccionar
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</div>

</body>
</html>
