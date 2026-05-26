<?php
session_start();
require_once(__DIR__ . "/../Config/Estado_barberia.php");
require_once(__DIR__ . "/../Config/Gestion_panel.php");

if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../Modulos/Usuarios/Inicio.php?mensaje=Debes iniciar sesion");
    exit();
}

if (($_SESSION["rol"] ?? "") !== "admin") {
    header("Location: Inicios_U.php?mensaje=Acceso denegado");
    exit();
}

$mensaje = $_GET["mensaje"] ?? "";

$estadoBarberia = obtener_estado_barberia();
$usuario = $_SESSION["nombre"];
$pagina = basename($_SERVER["PHP_SELF"]);

include(__DIR__ . "/../Config/Conexion_de_todo.php");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "estado_barberia") {
        $nuevoEstado = normalizar_estado_barberia($_POST["estado_barberia"] ?? "abierto");

        if (guardar_estado_barberia($nuevoEstado)) {
            $mensaje = "Estado de barberia actualizado a " . texto_estado_barberia($nuevoEstado);
        } else {
            $mensaje = "No se pudo guardar el estado de la barberia";
        }
    }

    if ($accion === "barberos_turno") {
        $barberos = obtener_barberos();
        $enTurno = $_POST["barberos_turno"] ?? [];

        foreach ($barberos as $indice => $barbero) {
            $barberos[$indice]["en_turno"] = in_array((string) $indice, $enTurno, true);
        }

        $mensaje = guardar_barberos($barberos)
            ? "Turnos de barberos actualizados correctamente"
            : "No se pudieron guardar los turnos de barberos";
    }

    if ($accion === "crear_admin") {
        $nombreAdmin = trim($_POST["nombre_admin"] ?? "");
        $correoAdmin = trim($_POST["correo_admin"] ?? "");
        $passwordAdmin = trim($_POST["password_admin"] ?? "");

        if ($nombreAdmin === "" || $correoAdmin === "" || $passwordAdmin === "") {
            $mensaje = "Completa todos los datos del nuevo administrador";
        } else {
            $checkEmail = $conexion->prepare("SELECT correo FROM usuarios WHERE correo = ?");
            $checkEmail->bind_param("s", $correoAdmin);
            $checkEmail->execute();
            $resEmail = $checkEmail->get_result();

            if ($resEmail->num_rows > 0) {
                $mensaje = "El correo ya esta registrado";
            } else {
                $passHash = password_hash($passwordAdmin, PASSWORD_DEFAULT);
                $rolAdmin = "admin";
                $stmtAdmin = $conexion->prepare("INSERT INTO usuarios (nombre, correo, password, rol) VALUES (?, ?, ?, ?)");
                $stmtAdmin->bind_param("ssss", $nombreAdmin, $correoAdmin, $passHash, $rolAdmin);
                $mensaje = $stmtAdmin->execute()
                    ? "Nuevo administrador registrado con exito"
                    : "Error al registrar administrador: " . $conexion->error;
                $stmtAdmin->close();
            }

            $checkEmail->close();
        }
    }

    if ($accion === "galeria_imagen") {
        $indiceCorte = (int) ($_POST["indice_corte"] ?? -1);
        $cortes = obtener_galeria_cortes();

        if (!isset($cortes[$indiceCorte])) {
            $mensaje = "No se encontro el corte seleccionado";
        } elseif (!isset($_FILES["imagen_corte"]) || $_FILES["imagen_corte"]["error"] !== UPLOAD_ERR_OK) {
            $mensaje = "Selecciona una imagen valida para la galeria";
        } else {
            $extension = strtolower(pathinfo($_FILES["imagen_corte"]["name"], PATHINFO_EXTENSION));
            $extensionesPermitidas = ["jpg", "jpeg", "png", "webp"];

            if (!in_array($extension, $extensionesPermitidas, true)) {
                $mensaje = "La imagen debe ser JPG, PNG o WEBP";
            } else {
                $directorioDestino = __DIR__ . "/../Assets/img/galeria";
                if (!is_dir($directorioDestino)) {
                    mkdir($directorioDestino, 0775, true);
                }

                $nombreArchivo = "corte_" . $indiceCorte . "_" . time() . "." . $extension;
                $rutaDestino = $directorioDestino . "/" . $nombreArchivo;

                if (move_uploaded_file($_FILES["imagen_corte"]["tmp_name"], $rutaDestino)) {
                    $cortes[$indiceCorte]["img"] = "../Assets/img/galeria/" . $nombreArchivo;
                    $mensaje = guardar_galeria_cortes($cortes)
                        ? "Imagen de galeria actualizada correctamente"
                        : "La imagen subio, pero no se pudo guardar la configuracion";
                } else {
                    $mensaje = "No se pudo subir la imagen";
                }
            }
        }
    }
}

if (isset($_GET["eliminar_id"])) {
    $id_eliminar = mysqli_real_escape_string($conexion, $_GET["eliminar_id"]);
    $query_del = "DELETE FROM usuarios where ID =  '$id_eliminar'";
    if (mysqli_query($conexion, $query_del)) {
        header("Location: sistema.php?mensaje=Usuario eliminado correctamente");
    exit();
    } else {
        $mensaje = "Error al eliminar" . mysqli_error($conexion);
    }
}

$query_usuarios = "SELECT ID, nombre, rol FROM usuarios";
$res_usuarios = mysqli_query($conexion, $query_usuarios);
$estadoBarberia = obtener_estado_barberia();
$barberosSistema = obtener_barberos();
$cortesGaleria = obtener_galeria_cortes();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Web - Fashion Hair</title>
    <link rel="stylesheet" href="../Assets/css/Panel_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
</head>
<body>
    <style>
        /*despiege*/
        .dropdown-card { background: #fff; border: 1px solid #eef0f2; border-radius: 12px; margin-bottom: 15px; overflow: hidden; }
        .dropdown-card summary { padding: 20px; cursor: pointer; display: flex; justify-content: space-between; align-items: center; font-weight: 700; list-style: none; }
        .dropdown-card summary::-webkit-details-marker { display: none; }
        .dropdown-card[open] summary { border-bottom: 1px solid #eef0f2; background: #fafbfc; }
        .dropdown-content { padding: 20px; }
        .check-row { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
        .gallery-admin-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; }
        .gallery-admin-item img { width: 100%; border-radius: 8px; height: 100px; object-fit: cover; }
    </style>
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
                <h1>Sistema Web</h1>
                <p>Gestiona configuraciones, respaldos y cambios internos sin salir del mismo panel principal.</p>
            </div>
            <div class="user">
                <i class="fas fa-user"></i> <?php echo htmlspecialchars($usuario, ENT_QUOTES, "UTF-8"); ?>
            </div>
        </div>

        <section class="surface-card">
            <?php if ($mensaje !== ""): ?>
                <div class="alert-success">
                    <i class="fas fa-circle-info"></i>
                    <?php echo htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8"); ?>
                </div>
            <?php endif; ?>

            <div class="system-layout">
                <aside class="info-panel">
                    <h2 class="section-title">Administracion rapida</h2>
                    <p class="section-subtitle">Desde aqui puedes revisar acciones frecuentes y mantener organizada la operacion interna.</p>

                    <div class="info-list">
                        <div class="info-item">
                            <i class="fas fa-database"></i>
                            <div>
                                <strong>Backups disponibles</strong>
                                <span>Centraliza respaldos y restauraciones en un solo lugar.</span>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-users-cog"></i>
                            <div>
                                <strong>Control de roles</strong>
                                <span>Administra permisos y cuentas activas del sistema.</span>
                            </div>
                        </div>
                        <div class="info-item">
                            <i class="fas fa-folder-open"></i>
                            <div>
                                <strong>Rutas internas</strong>
                                <span>Define directorios de guardado y rutas de trabajo del sitio.</span>
                            </div>
                        </div>
                    </div>
                </aside>

                <div class="form-panel">
                    <h2 class="section-title">Configuraciones</h2>
                    <p class="section-subtitle">Todo se muestra con la misma caja principal y el mismo ritmo visual de las otras pantallas.</p>

                    <div class="cards-grid" style="margin-bottom: 18px;">
                        <div class="quick-card" id="crear-admin">
                            <h3>Estado de barberia</h3>
                            <p>Controla si los clientes pueden agendar citas desde el sistema.</p>
                            <form method="POST" action="sistema.php" style="margin-top: 14px;">
                                <input type="hidden" name="accion" value="estado_barberia">
                                <div class="form-group">
                                    <label for="estado_barberia">Estado actual</label>
                                    <select id="estado_barberia" name="estado_barberia">
                                        <option value="abierto" <?php echo $estadoBarberia === "abierto" ? "selected" : ""; ?>>Abierta</option>
                                        <option value="cerrado" <?php echo $estadoBarberia === "cerrado" ? "selected" : ""; ?>>Cerrada</option>
                                    </select>
                                </div>
                                <button type="submit" class="button-primary button-block" style="margin-top: 12px;">
                                    <i class="fas fa-store"></i> Guardar estado
                                </button>
                            </form>
                        </div>

                        <div class="quick-card">
                            <h3>Restauración</h3>
                                <p>Selecciona un archivo de respaldo (.sql) desde tu equipo para restaurar la base de datos.</p>
                                    <form action="../Config/Restauracion.php" method="POST" enctype="multipart/form-data" onsubmit="return confirm('¿Estás seguro de que deseas restaurar la base de datos? Esto reemplazará los datos actuales.');" style="margin-top: 14px;">
                                <div class="form-group" style="margin-bottom: 12px;">
                                    <input type="file" name="archivo_sql" accept=".sql" required style="font-size: 13px; width: 100%; border: 1px solid #eef0f2; padding: 6px; border-radius: 6px; background: #fafbfc;">
                                </div>
        
                                <button type="submit" name="confirmar_restaurar" class="button-secondary button-block" style="text-align: center; justify-content: center; width: 100%;">
                                    <i class="fas fa-upload"></i> Subir y Restaurar
                                </button>
                                </form>
                        </div>
                    </div>

                    <div class="form-panel">

                    <details class="dropdown-card">
                        <summary>
                            <span><i class="fas fa-user-clock"></i> Barberos en Turno</span>
                            <i class="fas fa-chevron-down arrow"></i>
                        </summary>
                        <div class="dropdown-content">
                            <form method="POST" action="sistema.php">
                                <input type="hidden" name="accion" value="barberos_turno">
                                <?php foreach ($barberosSistema as $indice => $barbero): ?>
                                    <label class="check-row">
                                        <input type="checkbox" name="barberos_turno[]" value="<?php echo $indice; ?>" <?php echo !empty($barbero["en_turno"]) ? "checked" : ""; ?>>
                                        <span><?php echo htmlspecialchars($barbero["nombre"]); ?></span>
                                    </label>
                                <?php endforeach; ?>
                                <button type="submit" class="button-primary button-block" style="margin-top:10px;">Guardar Turnos</button>
                            </form>
                        </div>
                    </details>

                    <details class="dropdown-card">
                        <summary>
                            <span><i class="fas fa-user-shield"></i> Nuevo Administrador</span>
                            <i class="fas fa-chevron-down arrow"></i>
                        </summary>
                        <div class="dropdown-content">
                            <form method="POST" action="sistema.php">
                                <input type="hidden" name="accion" value="crear_admin">
                                <div class="form-group"><label>Nombre</label><input type="text" name="nombre_admin" required></div>
                                <div class="form-group"><label>Correo</label><input type="email" name="correo_admin" required></div>
                                <div class="form-group"><label>Contraseña</label><input type="password" name="password_admin" required></div>
                                <button type="submit" class="button-primary button-block">Registrar Administrador</button>
                            </form>
                        </div>
                    </details>

                    <details class="dropdown-card">
                        <summary>
                            <span><i class="fas fa-images"></i> Gestión de Galería</span>
                            <i class="fas fa-chevron-down arrow"></i>
                        </summary>
                        <div class="dropdown-content">
                            <div class="gallery-admin-grid">
                                <?php foreach ($cortesGaleria as $indice => $corte): ?>
                                    <form class="gallery-admin-item" method="POST" action="sistema.php" enctype="multipart/form-data">
                                        <input type="hidden" name="accion" value="galeria_imagen">
                                        <input type="hidden" name="indice_corte" value="<?php echo $indice; ?>">
                                        <img src="<?php echo htmlspecialchars($corte["img"]); ?>">
                                        <input type="file" name="imagen_corte" accept="image/*" style="font-size: 11px;" required>
                                        <button type="submit" class="button-secondary button-block" style="padding: 5px; margin-top:5px;">Subir</button>
                                    </form>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </details>

                    <details class="dropdown-card">
                        <summary>
                            <span><i class="fas fa-users-viewfinder"></i> Cuentas del Sistema</span>
                            <i class="fas fa-chevron-down arrow"></i>
                        </summary>
                        <div class="dropdown-content table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Estado</th>
                                        <th>Nombre</th>
                                        <th>Rol</th>
                                        <th>Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php mysqli_data_seek($res_usuarios, 0); ?>
                                    <?php while($user = mysqli_fetch_assoc($res_usuarios)): ?>
                                    <tr>
                                        <td><i class="fas fa-circle" style="color: #2ecc71; font-size: 10px;"></i></td>
                                        <td><?php echo htmlspecialchars($user['nombre']); ?></td>
                                        <td><span class="role-badge"><?php echo $user['rol']; ?></span></td>
                                        <td>
                                            <a href="sistema.php?eliminar_id=<?php echo $user['ID']; ?>" 
                                               style="color: #d91f4e;" onclick="return confirm('¿Eliminar usuario?');">
                                               <i class="fas fa-trash-can"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>

                </div>
            </div>
        </section>
    </main>

    <aside class="right-panel">
        <div class="quick-links">
            <h3>Acciones rapidas</h3>
            <a class="button-primary button-block" href="../Config/Crear_de_backup.php"><i class="fas fa-cloud-download-alt"></i> Crear backup</a>
            <a class="button-secondary button-block" href="../Paginas/Agregar_Barbero.php"><i class="fas fa-user-shield"></i> Nuevo Barbero</a>
            <a class="button-primary button-block" href="../Paginas/Auditorias.php"><i class="fas fa-clipboard-list"></i> Bitacora </a>
            <a class="button-secondary button-block" href="../Modulos/Admin/Revicion.php"><i class="fas fa-check-double"></i> Confirmar </a>
            <a class="button-primary button-block" href="../Modulos/Admin/Hora.php"><i class="fas fa-calendar-days"></i> Configuracion fechas </a>


        </div>

        <div class="resenas">
            <h3>Estado interno</h3>
            <div class="quick-card">
                <h3>Panel sincronizado</h3>
                <p>La vista de sistema ahora comparte estructura, colores, jerarquia y componentes con el resto del panel.</p>
            </div>
        </div>
    </aside>
</div>
</body>
</html>