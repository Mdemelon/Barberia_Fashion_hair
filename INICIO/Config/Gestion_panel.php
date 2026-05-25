<?php
function ruta_config_barberos()
{
    return __DIR__ . "/barberos.json";
}

function ruta_config_galeria()
{
    return __DIR__ . "/galeria_cortes.json";
}

function barberos_predeterminados()
{
    return [
        ["nombre" => "Juan", "en_turno" => true],
        ["nombre" => "Pedro", "en_turno" => true],
        ["nombre" => "Mateo", "en_turno" => true],
        ["nombre" => "Luis", "en_turno" => true],
    ];
}

function galeria_predeterminada()
{
    return [
        ["nombre" => "Corte clasico", "img" => "../Assets/img/clasico.jpg"],
        ["nombre" => "Fade Alto", "img" => "../Assets/img/HighFadde.jpg"],
        ["nombre" => "Base con Low fade", "img" => "../Assets/img/base.jpg"],
        ["nombre" => "MidFade", "img" => "../Assets/img/midfade.jpg"],
        ["nombre" => "Tinte", "img" => "../Assets/img/tinte.jpg"],
        ["nombre" => "Highlights", "img" => "../Assets/img/highlights.jpg"],
    ];
}

function leer_json_config($ruta, $predeterminado)
{
    if (!file_exists($ruta)) {
        guardar_json_config($ruta, $predeterminado);
        return $predeterminado;
    }

    $contenido = file_get_contents($ruta);
    $datos = json_decode($contenido, true);

    return is_array($datos) ? $datos : $predeterminado;
}

function registrar_auditoria($conexion, $usuario_admin, $tabla, $operacion, $descripcion) {
    $sql = "INSERT INTO Auditoria (usuario_admin, tabla_afectada, operacion, Descripcion, fecha_movimientos) 
            VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("ssss", $usuario_admin, $tabla, $operacion, $descripcion);
    $stmt->execute();
    $stmt->close();
}


function guardar_json_config($ruta, $datos)
{
    return file_put_contents($ruta, json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== false;
}

function obtener_barberos()
{
    return leer_json_config(ruta_config_barberos(), barberos_predeterminados());
}

function guardar_barberos($barberos)
{
    return guardar_json_config(ruta_config_barberos(), array_values($barberos));
}

function obtener_barberos_en_turno()
{
    return array_values(array_filter(obtener_barberos(), function ($barbero) {
        return !empty($barbero["en_turno"]);
    }));
}

function obtener_galeria_cortes()
{
    return leer_json_config(ruta_config_galeria(), galeria_predeterminada());
}

function guardar_galeria_cortes($cortes)
{
    return guardar_json_config(ruta_config_galeria(), array_values($cortes));
}

function agregar_nuevo_barbero($nombre) {
    $barberos = obtener_barberos();
    $nuevo = [ 
            "nombre" => $nombre,
            "en_turno" => false 
    ];
$barberos[] = $nuevo;
return guardar_barberos($barberos);
}

?>
