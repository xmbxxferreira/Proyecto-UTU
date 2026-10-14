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

// Evita que los datos se interpreten como código HTML.
function escaparEdicion($valor)
{
    return htmlspecialchars($valor, ENT_QUOTES, "UTF-8");
}

// Prepara los datos del usuario seleccionado.
$errores = [];
$mensajeInformativo = "";
$usuarioEncontrado = false;
$cedulaUsuario = preg_replace("/\D/", "", $_GET["cedula"] ?? $_POST["cedula"] ?? "");
$objetoConexion = new ConexionBaseDatos();
$conexion = $objetoConexion->conectar();

$datosUsuario = [
    "cedula" => $cedulaUsuario,
    "nombre" => "",
    "apellido" => "",
    "correo" => "",
    "telefono" => "",
    "rol" => "cliente"
];

// Busca el usuario por su cédula.
if (preg_match("/^\d{7,8}$/", $cedulaUsuario)) {
    $consultaUsuario = "SELECT
        u.cedula,
        u.nombre,
        u.apellido,
        u.correo,
        t.telefono,
        e.permiso
    FROM usuario AS u
    LEFT JOIN usuario_telefono AS t
        ON t.cedula_usuario = u.cedula
    LEFT JOIN empleado AS e
        ON e.cedula_empleado = u.cedula
    WHERE u.cedula = ?
    ORDER BY t.telefono
    LIMIT 1";

    $sentenciaUsuario = $conexion->prepare($consultaUsuario);
    $sentenciaUsuario->bind_param("s", $cedulaUsuario);
    $sentenciaUsuario->execute();
    $filaUsuario = $sentenciaUsuario->get_result()->fetch_assoc();
    $sentenciaUsuario->close();

    if ($filaUsuario) {
        $usuarioEncontrado = true;
        $datosUsuario["cedula"] = $filaUsuario["cedula"];
        $datosUsuario["nombre"] = $filaUsuario["nombre"];
        $datosUsuario["apellido"] = $filaUsuario["apellido"];
        $datosUsuario["correo"] = $filaUsuario["correo"];
        $datosUsuario["telefono"] = $filaUsuario["telefono"] ?? "";

        if ($filaUsuario["permiso"] !== null && $filaUsuario["permiso"] !== "") {
            $datosUsuario["rol"] = $filaUsuario["permiso"];
        }
    } else {
        $errores[] = "No se encontró el usuario seleccionado.";
    }
} else {
    $errores[] = "La cédula del usuario no es válida.";
}

// Recibe y valida los cambios del formulario.
if ($_SERVER["REQUEST_METHOD"] === "POST" && $usuarioEncontrado) {
    $datosUsuario["nombre"] = trim($_POST["nombre"] ?? "");
    $datosUsuario["apellido"] = trim($_POST["apellido"] ?? "");
    $datosUsuario["correo"] = trim($_POST["correo"] ?? "");
    $datosUsuario["telefono"] = trim($_POST["telefono"] ?? "");
    $datosUsuario["rol"] = trim($_POST["rol"] ?? "");

    $camposObligatorios = [
        $datosUsuario["nombre"],
        $datosUsuario["apellido"],
        $datosUsuario["correo"],
        $datosUsuario["telefono"],
        $datosUsuario["rol"]
    ];

    if (in_array("", $camposObligatorios)) {
        $errores[] = "Todos los campos son obligatorios.";
    }

    if (!filter_var($datosUsuario["correo"], FILTER_VALIDATE_EMAIL)) {
        $errores[] = "Ingresá un correo electrónico válido.";
    }

    if (!preg_match("/^[0-9+() .-]{8,20}$/", $datosUsuario["telefono"])) {
        $errores[] = "Ingresá un número de teléfono válido.";
    }

    if (strlen($datosUsuario["nombre"]) > 50 || strlen($datosUsuario["apellido"]) > 50) {
        $errores[] = "El nombre y el apellido pueden tener hasta 50 caracteres.";
    }

    $rolesPermitidos = ["cliente", "recepcionista", "veterinario", "administrador"];

    if (!in_array($datosUsuario["rol"], $rolesPermitidos)) {
        $errores[] = "Seleccioná un rol válido.";
    }

    // Comprueba que el correo no esté usado por otra cuenta.
    if ($errores === []) {
        $consultaCorreo = "SELECT cedula
        FROM usuario
        WHERE correo = ?
            AND cedula <> ?";

        $sentenciaCorreo = $conexion->prepare($consultaCorreo);
        $sentenciaCorreo->bind_param("ss", $datosUsuario["correo"], $cedulaUsuario);
        $sentenciaCorreo->execute();

        if ($sentenciaCorreo->get_result()->num_rows > 0) {
            $errores[] = "El correo ya pertenece a otro usuario.";
        }

        $sentenciaCorreo->close();
    }

    // Guarda los datos personales y el teléfono.
    if ($errores === []) {
        $consultaActualizarUsuario = "UPDATE usuario
        SET nombre = ?,
            apellido = ?,
            correo = ?
        WHERE cedula = ?";

        $sentenciaActualizarUsuario = $conexion->prepare($consultaActualizarUsuario);
        $sentenciaActualizarUsuario->bind_param(
            "ssss",
            $datosUsuario["nombre"],
            $datosUsuario["apellido"],
            $datosUsuario["correo"],
            $cedulaUsuario
        );
        $sentenciaActualizarUsuario->execute();
        $sentenciaActualizarUsuario->close();

        $consultaEliminarTelefonos = "DELETE FROM usuario_telefono
        WHERE cedula_usuario = ?";

        $sentenciaEliminarTelefonos = $conexion->prepare($consultaEliminarTelefonos);
        $sentenciaEliminarTelefonos->bind_param("s", $cedulaUsuario);
        $sentenciaEliminarTelefonos->execute();
        $sentenciaEliminarTelefonos->close();

        $consultaGuardarTelefono = "INSERT INTO usuario_telefono
            (cedula_usuario, telefono)
        VALUES (?, ?)";

        $sentenciaTelefono = $conexion->prepare($consultaGuardarTelefono);
        $sentenciaTelefono->bind_param("ss", $cedulaUsuario, $datosUsuario["telefono"]);
        $sentenciaTelefono->execute();
        $sentenciaTelefono->close();

        // Comprueba si el usuario ya figura como empleado.
        $consultaEmpleado = "SELECT cedula_empleado
        FROM empleado
        WHERE cedula_empleado = ?";

        $sentenciaEmpleado = $conexion->prepare($consultaEmpleado);
        $sentenciaEmpleado->bind_param("s", $cedulaUsuario);
        $sentenciaEmpleado->execute();
        $empleadoExiste = $sentenciaEmpleado->get_result()->num_rows > 0;
        $sentenciaEmpleado->close();

        if ($datosUsuario["rol"] === "cliente") {
            // Quita el permiso de empleado y asegura que figure como cliente.
            if ($empleadoExiste) {
                $consultaEliminarEmpleado = "DELETE FROM empleado
                WHERE cedula_empleado = ?";

                $sentenciaEliminarEmpleado = $conexion->prepare($consultaEliminarEmpleado);
                $sentenciaEliminarEmpleado->bind_param("s", $cedulaUsuario);
                $sentenciaEliminarEmpleado->execute();
                $sentenciaEliminarEmpleado->close();
            }

            $consultaCliente = "SELECT cedula_cliente
            FROM cliente
            WHERE cedula_cliente = ?";

            $sentenciaCliente = $conexion->prepare($consultaCliente);
            $sentenciaCliente->bind_param("s", $cedulaUsuario);
            $sentenciaCliente->execute();
            $clienteExiste = $sentenciaCliente->get_result()->num_rows > 0;
            $sentenciaCliente->close();

            if (!$clienteExiste) {
                $consultaInsertarCliente = "INSERT INTO cliente (cedula_cliente)
                VALUES (?)";

                $sentenciaInsertarCliente = $conexion->prepare($consultaInsertarCliente);
                $sentenciaInsertarCliente->bind_param("s", $cedulaUsuario);
                $sentenciaInsertarCliente->execute();
                $sentenciaInsertarCliente->close();
            }
        } else {
            // Define el cargo y el permiso del empleado.
            $cargo = "Veterinario";

            if ($datosUsuario["rol"] === "recepcionista") {
                $cargo = "Recepcionista";
            }

            if ($empleadoExiste) {
                $consultaGuardarEmpleado = "UPDATE empleado
                SET cargo = ?,
                    permiso = ?
                WHERE cedula_empleado = ?";

                $sentenciaGuardarEmpleado = $conexion->prepare($consultaGuardarEmpleado);
                $sentenciaGuardarEmpleado->bind_param("sss", $cargo, $datosUsuario["rol"], $cedulaUsuario);
            } else {
                $horario = "A definir";
                $consultaGuardarEmpleado = "INSERT INTO empleado
                    (cedula_empleado, cargo, permiso, horario)
                VALUES (?, ?, ?, ?)";

                $sentenciaGuardarEmpleado = $conexion->prepare($consultaGuardarEmpleado);
                $sentenciaGuardarEmpleado->bind_param("ssss", $cedulaUsuario, $cargo, $datosUsuario["rol"], $horario);
            }

            $sentenciaGuardarEmpleado->execute();
            $sentenciaGuardarEmpleado->close();
        }

        // Actualiza la sesión si el administrador modificó su propia cuenta.
        if ($_SESSION["cedula_usuario"] === $cedulaUsuario) {
            $_SESSION["nombre"] = $datosUsuario["nombre"];
            $_SESSION["apellido"] = $datosUsuario["apellido"];
            $_SESSION["rol_usuario"] = $datosUsuario["rol"];
        }

        $mensajeInformativo = "El usuario se actualizó correctamente.";
    }
}

$conexion->close();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modificar usuario | Clínica Veterinaria Sienra</title>
    <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="pagina-interna">
    <header>
        <!-- Navegación de la página. -->
        <nav class="navbar navbar-dark fixed-top barra-navegacion-sienra barra-interna">
            <div class="container d-flex flex-wrap gap-3">
                <a class="navbar-brand marca-sienra" href="index.php">
                    <span class="logo-marca"><img src="assets/img/logo-sienra-provisional.png" alt="Logo de Veterinaria Sienra"></span>
                    <span class="texto-marca"><span>Clínica Veterinaria</span><strong>Sienra</strong></span>
                </a>
                <div class="d-flex flex-wrap gap-2 ms-auto">
                    <a class="btn boton-borde-sienra" href="panel_control.php">Volver al panel</a>
                    <a class="btn boton-sienra" href="cerrar_sesion.php">Cerrar sesión</a>
                </div>
            </div>
        </nav>
    </header>

    <main class="contenido-interno">
        <div class="container contenedor-angosto">
            <div class="encabezado-interno">
                <span class="subtitulo-seccion">Administración</span>
                <h1>Modificar usuario</h1>
                <p>El veterinario administrador puede corregir datos y asignar permisos.</p>
            </div>

            <!-- Mensajes del formulario. -->
            <?php if ($errores !== []): ?>
                <div id="mensaje-error-edicion" class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach (array_unique($errores) as $error): ?>
                            <li><?= escaparEdicion($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($mensajeInformativo !== ""): ?>
                <div id="mensaje-exito-edicion" class="alert alert-success"><?= escaparEdicion($mensajeInformativo) ?></div>
            <?php endif; ?>

            <!-- Formulario para modificar al usuario. -->
            <?php if ($usuarioEncontrado): ?>
                <section id="seccion-edicion-usuario" class="tarjeta-interna">
                    <div class="titulo-tarjeta-interna">
                        <div>
                            <h2>Datos del usuario</h2>
                            <p>La cédula identifica el registro y no se modifica.</p>
                        </div>
                    </div>

                    <form id="formulario-editar-usuario" action="editar_usuario.php" method="post" class="formulario-acceso">
                        <div class="mb-3">
                            <label for="campo-cedula" class="form-label">Cédula</label>
                            <input type="text" id="campo-cedula" name="cedula" class="form-control" value="<?= escaparEdicion($datosUsuario["cedula"]) ?>" readonly>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="campo-nombre" class="form-label">Nombre</label>
                                <input type="text" id="campo-nombre" name="nombre" class="form-control" value="<?= escaparEdicion($datosUsuario["nombre"]) ?>" maxlength="50" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="campo-apellido" class="form-label">Apellido</label>
                                <input type="text" id="campo-apellido" name="apellido" class="form-control" value="<?= escaparEdicion($datosUsuario["apellido"]) ?>" maxlength="50" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-7 mb-3">
                                <label for="campo-correo" class="form-label">Correo electrónico</label>
                                <input type="email" id="campo-correo" name="correo" class="form-control" value="<?= escaparEdicion($datosUsuario["correo"]) ?>" maxlength="150" required>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label for="campo-telefono" class="form-label">Teléfono</label>
                                <input type="tel" id="campo-telefono" name="telefono" class="form-control" value="<?= escaparEdicion($datosUsuario["telefono"]) ?>" maxlength="20" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="selector-rol" class="form-label">Rol</label>
                            <select id="selector-rol" name="rol" class="form-select" required>
                                <option value="cliente" <?= $datosUsuario["rol"] === "cliente" ? "selected" : "" ?>>Cliente</option>
                                <option value="recepcionista" <?= $datosUsuario["rol"] === "recepcionista" ? "selected" : "" ?>>Recepcionista</option>
                                <option value="veterinario" <?= $datosUsuario["rol"] === "veterinario" ? "selected" : "" ?>>Veterinario</option>
                                <option value="administrador" <?= $datosUsuario["rol"] === "administrador" ? "selected" : "" ?>>Administrador (veterinario autorizado)</option>
                            </select>
                        </div>

                        <div class="d-flex flex-column flex-sm-row gap-3 justify-content-end">
                            <a class="btn boton-borde-sienra" href="panel_control.php">Cancelar</a>
                            <button id="boton-guardar-modificacion" type="submit" class="btn boton-sienra">Guardar modificación</button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <footer class="pie-pagina">
        <div class="container text-center"><small>&copy; Clínica Veterinaria Sienra.</small></div>
    </footer>
</body>
</html>
