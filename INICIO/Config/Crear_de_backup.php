<?php
    session_start();
    if (($_SESSION["rol"] ?? "")!== "admin") {
        exit("Acceso denegado");
    }

    $host = "localhost";
    $user = "root";
    $pass = "";
    $db = "fashion_hair";

    //nombre y fecha, hora
    $fecha = date("Y-m-d_H-i-s");
    $nombre_archivo = "backup_fashion_hair{$fecha}.sql";

    $dump_path = "C:\\xampp\\mysql\\bin\\mysqldump.exe";
    $comando = "\"$dump_path\" --opt -h $host -u $user $db > \"$nombre_archivo\"";

    system($comando, $output);

    if (file_exists($nombre_archivo)) {
    header("Content-Description: File transfer");
    header("Content-Type: application/octet-stream");
    header('Content-Disposition: attachment; filename="' . basename($nombre_archivo) . '"');
    header('Expires: 0');
    header('Cache-control: must-revalidate');
    header('pragma: public');
    header('Content-Length: ' . filesize($nombre_archivo));

    ob_clean();
    flush();

    readfile($nombre_archivo);

    //Eliminar el archivo del servidor despues de descargarlo para no ocupar espacio 
    unlink($nombre_archivo);
    exit;
    } else {
        echo'Error al momento de generar el backup';
    }
    ?>
