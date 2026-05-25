<?php
    // INICIO SESION 
    ob_start(); // prevencion de errores 
    session_start();
    require_once(__DIR__ . "/Conexion_de_todo.php");
    // Verificar los datos
    if ($_SERVER["REQUEST_METHOD"] == "POST") { 
        $correo = $_POST["correo"]?? '';
        $password = $_POST['password']??'';
        
        if (empty($correo) || empty($password)) {
            header("Location: ../Modulos/Usuarios/Inicio.php?mensaje= Para Iniciar tiene que llenar todos los campos");
            exit();
        }

        //Buscar el usuario por su correo
        $stmt = $conexion->prepare("SELECT ID, nombre, password, rol from usuarios where correo = ?");
        $stmt->bind_Param("s", $correo, ) ;
        $stmt->execute() ;
        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {
            $usuario = $resultado->fetch_assoc();

             // veficar la contraseña encriptada
            if(password_verify($password, $usuario["password"])) {
                session_regenerate_id(true);
                $_SESSION["usuario_id"] = $usuario["ID"];
                $_SESSION["nombre"] = $usuario["nombre"];
                //rol del usuario
                $_SESSION["rol"] = $usuario["rol"];

            if ($usuario["rol"] === "admin") {
                header("Location: ../Paginas/sistema.php");
            } else {
                header("Location: ../Paginas/Inicios_U.php");
            }
            exit();

            } else {
                header("Location: ../Modulos/Usuarios/Inicio.php?mensaje=La contraseña es incorrectar");
                exit();
            } 

            } else {
                header("Location: ../Modulos/Usuarios/Inicio.php?mensaje=El correo no esta registrado");
                exit();
                }

            } else {
                header("Location: ../Modulos/Usuarios/Inicio.php");
                exit();
            }

            $conexion->close() ;
            ob_end_flush();
?>
