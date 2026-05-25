<?php
function estado_barberia_archivo()
{
    return __DIR__ . "/estado_barberia.json";
}

function normalizar_estado_barberia($estado)
{
    return strtolower(trim($estado)) === "cerrado" ? "cerrado" : "abierto";
}

function obtener_estado_barberia()
{
    $archivo = estado_barberia_archivo();

    if (!is_file($archivo)) {
        return "abierto";
    }

    $contenido = @file_get_contents($archivo);

    if ($contenido === false) {
        return "abierto";
    }

    $datos = json_decode($contenido, true);
    return normalizar_estado_barberia($datos["estado"] ?? "abierto");
}

function guardar_estado_barberia($estado)
{
    $estado = normalizar_estado_barberia($estado);
    $datos = json_encode(["estado" => $estado], JSON_PRETTY_PRINT);

    return file_put_contents(estado_barberia_archivo(), $datos, LOCK_EX) !== false;
}

function texto_estado_barberia($estado = null)
{
    return strtoupper($estado ?? obtener_estado_barberia());
}
?>
