<?php

require_once __DIR__ . "/config/sesion.php";
require_once __DIR__ . "/config/conexion.php";

// Inicia la sesión y permite entrar solamente al administrador.
iniciarSesionSegura();

if (!isset($_SESSION["cedula_usuario"])) {
    header("Location: login.php");
    exit;
}

if (($_SESSION["rol_usuario"] ?? "") !== "administrador") {
    header("Location: index.php");
    exit;
}

// Evita que los datos de la base se interpreten como código HTML.
function escaparPanel($valor)
{
    return htmlspecialchars($valor, ENT_QUOTES, "UTF-8");
}

// Recibe los valores de los filtros.
$textoBusqueda = trim($_GET["busqueda"] ?? "");
$rolSeleccionado = trim($_GET["rol"] ?? "");
$rolesPermitidos = ["", "cliente", "recepcionista", "veterinario", "administrador"];

if (!in_array($rolSeleccionado, $rolesPermitidos)) {
    $rolSeleccionado = "";
}

// Obtiene todos los usuarios registrados.
$objetoConexion = new ConexionBaseDatos();
$conexion = $objetoConexion->conectar();
$consultaUsuarios = "SELECT
    u.cedula,
    u.nombre,
    u.apellido,
    u.correo,
    l.nombre_usuario,
    e.permiso
FROM usuario AS u
INNER JOIN login AS l
    ON l.cedula_usuario = u.cedula
LEFT JOIN empleado AS e
    ON e.cedula_empleado = u.cedula
ORDER BY u.apellido, u.nombre";

$resultadoUsuarios = $conexion->query($consultaUsuarios);
$listaUsuarios = [];

while ($filaUsuario = $resultadoUsuarios->fetch_assoc()) {
    $rolUsuario = $filaUsuario["permiso"];

    if ($rolUsuario === null || $rolUsuario === "") {
        $rolUsuario = "cliente";
    }

    $listaUsuarios[] = [
        "cedula" => $filaUsuario["cedula"],
        "nombre_completo" => $filaUsuario["nombre"] . " " . $filaUsuario["apellido"],
        "nombre_usuario" => $filaUsuario["nombre_usuario"],
        "correo" => $filaUsuario["correo"],
        "rol" => $rolUsuario
    ];
}

$conexion->close();

// Aplica la búsqueda y el filtro de rol.
$listaUsuariosFiltrados = [];

foreach ($listaUsuarios as $usuario) {
    $datosUsuario = strtolower(
        $usuario["cedula"] . " " .
        $usuario["nombre_completo"] . " " .
        $usuario["nombre_usuario"] . " " .
        $usuario["correo"]
    );

    $coincideBusqueda = $textoBusqueda === ""
        || strpos($datosUsuario, strtolower($textoBusqueda)) !== false;
    $coincideRol = $rolSeleccionado === ""
        || $usuario["rol"] === $rolSeleccionado;

    if ($coincideBusqueda && $coincideRol) {
        $listaUsuariosFiltrados[] = $usuario;
    }
}

$hayFiltros = $textoBusqueda !== "" || $rolSeleccionado !== "";
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel de control | Clínica Veterinaria Sienra</title>
    <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="pagina-panel">
    <!-- Encabezado del panel. -->
    <header class="encabezado-panel">
        <div class="contenedor-encabezado-panel">
            <a class="marca-sienra" href="index.php">
                <span class="logo-marca"><img src="assets/img/logo-sienra-provisional.png" alt="Logo de Veterinaria Sienra"></span>
                <span class="texto-marca"><span>Clínica Veterinaria</span><strong>Sienra</strong></span>
            </a>

            <div class="acciones-encabezado-panel">
                <a class="btn boton-borde-sienra" href="index.php">Ir al sitio</a>
                <a class="btn boton-borde-sienra" href="perfil.php">Mi perfil</a>
                <a class="btn boton-sienra" href="cerrar_sesion.php">Cerrar sesión</a>
            </div>
        </div>
    </header>

    <div class="estructura-panel">
        <!-- Menú lateral. -->
        <aside class="barra-lateral-panel">
            <div class="encabezado-lateral-panel">
                <span>Panel de control</span>
                <strong>Administración</strong>
            </div>

            <nav class="menu-lateral-panel">
                <a id="enlace-listar-usuarios" class="enlace-menu-panel activo" href="#seccion-listado-usuarios">
                    Listar usuarios
                </a>
            </nav>
        </aside>

        <!-- Listado de usuarios. -->
        <main class="contenido-panel">
            <div class="encabezado-contenido-panel">
                <span class="subtitulo-seccion">Usuarios</span>
                <h1>Listado de usuarios</h1>
                <p>El veterinario administrador puede consultar y modificar las cuentas registradas.</p>
            </div>

            <section id="seccion-listado-usuarios" class="tarjeta-interna">
                <div class="titulo-tarjeta-interna">
                    <div>
                        <h2>Usuarios registrados</h2>
                        <p>Buscá por cédula, nombre, usuario o correo y filtrá los resultados por rol.</p>
                    </div>
                </div>

                <!-- Filtros del listado. -->
                <form id="formulario-filtros-usuarios" class="row g-3 align-items-end formulario-filtros mb-4" action="panel_control.php" method="get">
                    <div class="col-12 col-lg-5">
                        <label class="form-label" for="campo-busqueda-usuarios">Buscar usuario</label>
                        <input id="campo-busqueda-usuarios" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Cédula, nombre, usuario o correo">
                    </div>

                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label" for="selector-rol-usuarios">Filtrar por rol</label>
                        <select id="selector-rol-usuarios" class="form-select" name="rol">
                            <option value="">Todos los roles</option>
                            <option value="cliente" <?= $rolSeleccionado === "cliente" ? "selected" : "" ?>>Cliente</option>
                            <option value="recepcionista" <?= $rolSeleccionado === "recepcionista" ? "selected" : "" ?>>Recepcionista</option>
                            <option value="veterinario" <?= $rolSeleccionado === "veterinario" ? "selected" : "" ?>>Veterinario</option>
                            <option value="administrador" <?= $rolSeleccionado === "administrador" ? "selected" : "" ?>>Administrador</option>
                        </select>
                    </div>

                    <div class="col-12 col-sm-3 col-lg-2 d-grid">
                        <button id="boton-aplicar-filtros" class="btn boton-sienra" type="submit">Filtrar</button>
                    </div>

                    <div class="col-12 col-sm-3 col-lg-2 d-grid">
                        <a id="enlace-limpiar-filtros" class="btn boton-borde-sienra" href="panel_control.php">Limpiar</a>
                    </div>
                </form>

                <!-- Tabla con los resultados. -->
                <div class="table-responsive">
                    <table id="tabla-usuarios" class="table tabla-usuarios align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Cédula</th>
                                <th>Nombre completo</th>
                                <th>Usuario</th>
                                <th>Correo</th>
                                <th>Rol</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($listaUsuariosFiltrados === []): ?>
                                <tr>
                                    <td colspan="6">
                                        <div class="estado-vacio">
                                            <?php if ($hayFiltros): ?>
                                                <strong>No se encontraron usuarios</strong>
                                                <span>Probá con otra búsqueda o cambiá el rol seleccionado.</span>
                                            <?php else: ?>
                                                <strong>No hay usuarios registrados</strong>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($listaUsuariosFiltrados as $usuario): ?>
                                    <tr>
                                        <td><?= escaparPanel($usuario["cedula"]) ?></td>
                                        <td><?= escaparPanel($usuario["nombre_completo"]) ?></td>
                                        <td><?= escaparPanel($usuario["nombre_usuario"]) ?></td>
                                        <td><?= escaparPanel($usuario["correo"]) ?></td>
                                        <td><span class="insignia-rol"><?= escaparPanel(ucfirst($usuario["rol"])) ?></span></td>
                                        <td><a class="btn btn-sm boton-borde-sienra" href="editar_usuario.php?cedula=<?= urlencode($usuario["cedula"]) ?>">Modificar</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
