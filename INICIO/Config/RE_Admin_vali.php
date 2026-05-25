<?php
    // INICIO SESION 
    ob_start(); // prevencion de errores 
    session_start();
    require_once(__DIR__ . "/Conexion_de_todo.php");
    // Verificar los datos

    if (isset($_SESSION["rol"]) && $_SESSION["rol"] !== 'admin') { 
        header("Location: ../Modulos/Usuarios/Inicio.php?mensaje=Acceso denegado");
        exit(); 
    }

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $nombre = $_POST["Nombre"];
        $correo = $_POST["correo"];
        $password = $_POST["password"];
    //INcritar la contra
    $pass_hash = password_hash($password, PASSWORD_DEFAULT);
    // rol de admin 
    $rol = "admin"; 

    //Verificar si el correo ya esta 
    $checkEmail = $conexion->prepare("SELECT correo FROM usuarios WHERE correo = ?");
    $checkEmail ->bind_param("s", $correo);
    $checkEmail -> execute();
    $res = $checkEmail -> get_result();

    if($res->num_rows > 0) {
        header("Location: ../Paginas/sistema.php?mensaje=El correo ya esta registrado");
    } else {
        $stmt = $conexion -> prepare("INSERT INTO usuarios (nombre, correo, password, rol) VALUES (?, ?, ?, ?)");
        $stmt ->bind_param("ssss", $nombre, $correo, $pass_hash, $rol);

        if ($stmt -> execute()) {
            header("Location: ../Paginas/sistema.php?mensaje=Nuevo administrador resgistrador con exito");
        } else {
            echo"Error al registro: " . $conexion -> error;
        }
    }
}
?>