# Ejecutar el proyecto en local

## Requisitos

- PHP instalado
- MySQL o MariaDB para las partes que usan base de datos

## Opcion 1: servidor embebido de PHP

Desde la raiz del proyecto ejecuta:

```powershell
php -S localhost:8000 -t .
```

Luego abre:

```text
http://localhost:8000/
```

La raiz redirige a:

```text
http://localhost:8000/Paginas/Bienvenida.php
```

## Base de datos esperada

El proyecto intenta conectarse con esta configuracion en `Config/Conexion_de_todo.php`:

- Host: `localhost`
- Usuario: `root`
- Contrasena: vacia
- Base de datos: `barberia_r`

Si tu MySQL usa otra configuracion, cambia esos valores en ese archivo.

## Nota importante

No se encontro un archivo `validar.php` en el repositorio. Por eso las pantallas de inicio de sesion y registro pueden abrir, pero el envio del formulario no funcionara hasta que exista esa logica.
