<?php
session_start();
require_once(__DIR__ . "/../Config/Estado_barberia.php");
if (isset($_SESSION[""])) {header("Location: ../Modulos/Usuarios/Inicio.php");
exit();
}

$usuario = $_SESSION["nombre"];
$pagina = basename($_SERVER["PHP_SELF"]);
$estadoBarberia = obtener_estado_barberia();

$servicios = [
    ["nombre" => "Corte de Pelo", "precio" => "$150", "descripcion" => "Un corte moderno y personalizado, adaptado a tu estilo.", "param" => "Corte de pelo"],
    ["nombre" => "Afeitado", "precio" => "$140", "descripcion" => "Afeitado clasico con navaja, toalla caliente y productos de calidad.", "param" => "Afeitado"],
    ["nombre" => "Corte de Barba", "precio" => "$150", "descripcion" => "Diseno y perfilado de barba para un look impecable.", "param" => "Corte de barba"],
    ["nombre" => "Corte de Ninos", "precio" => "$100", "descripcion" => "Corte rapido, seguro y divertido para los pequenos.", "param" => "Corte de ninos"],
    ["nombre" => "Afeitado Caracteristico", "precio" => "$180", "descripcion" => "Afeitado tradicional con navaja y acabado profesional.", "param" => "Afeitado caracteristico"],
    ["nombre" => "Tinte", "precio" => "$200", "descripcion" => "Aplicacion de tinte a su preferencia.", "param" => "Tinte"],
    ["nombre" => "Base", "precio" => "$500", "descripcion" => "Aplicacion de base permanente de pelo chino o ondulado.", "param" => "Base"]
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Servicios</title>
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
                <h1>Servicios</h1>
                <p>Consulta precios y manda cualquier servicio directo al flujo de agendado.</p>
            </div>
            <div class="user">
                <i class="fas fa-user"></i> <?php echo htmlspecialchars($usuario, ENT_QUOTES, "UTF-8"); ?>
            </div>
        </div>

        <section class="surface-card">
            <h2 class="section-title">Catalogo Principal</h2>
            <p class="section-subtitle">El mismo panel, la misma atmosfera y la misma estructura visual en cada vista.</p>

            <div class="cards-grid">
                <?php foreach ($servicios as $servicio): ?>
                    <article class="service-card">
                        <i class="fas fa-scissors"></i>
                        <div class="card-body">
                            <span class="tag">Servicio</span>
                            <h3><?php echo htmlspecialchars($servicio["nombre"], ENT_QUOTES, "UTF-8"); ?></h3>
                            <div class="price"><?php echo $servicio["precio"]; ?></div>
                            <p><?php echo htmlspecialchars($servicio["descripcion"], ENT_QUOTES, "UTF-8"); ?></p>
                            <a class="button-primary button-block" href="agendarcita.php?servicio=<?php echo urlencode($servicio["param"]); ?>">
                                <i class="fas fa-calendar-check"></i> Agendar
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
