<?php

require_once __DIR__ . "/config/sesion.php";
require_once __DIR__ . "/config/conexion.php";

// Inicia la sesión y comprueba que el usuario haya ingresado.
iniciarSesionSegura();

if (!isset($_SESSION["cedula_usuario"])) {
    header("Location: login.php");
    exit;
}

// Evita que los datos se interpreten como código HTML.
function escaparPerfil($valor)
{
    return htmlspecialchars($valor, ENT_QUOTES, "UTF-8");
}

// Prepara los datos que se mostrarán en el formulario.
$errores = [];
$mensajeInformativo = "";
$cedulaSesion = $_SESSION["cedula_usuario"];
$rolSesion = $_SESSION["rol_usuario"] ?? "cliente";
$objetoConexion = new ConexionBaseDatos();
$conexion = $objetoConexion->conectar();

$datosPerfil = [
    "cedula" => $cedulaSesion,
    "nombre_usuario" => "",
    "nombre" => "",
    "apellido" => "",
    "correo" => "",
    "telefono" => "",
    "domicilio" => "",
    "barrio" => "",
    "genero" => ""
];

// Busca los datos actuales del usuario.
$consultaPerfil = "SELECT
    u.cedula,
    u.nombre,
    u.apellido,
    u.correo,
    u.domicilio,
    u.barrio,
    u.genero,
    l.nombre_usuario,
    t.telefono
FROM usuario AS u
INNER JOIN login AS l
    ON l.cedula_usuario = u.cedula
LEFT JOIN usuario_telefono AS t
    ON t.cedula_usuario = u.cedula
WHERE u.cedula = ?
ORDER BY t.telefono
LIMIT 1";

$sentenciaPerfil = $conexion->prepare($consultaPerfil);
$sentenciaPerfil->bind_param("s", $cedulaSesion);
$sentenciaPerfil->execute();
$filaPerfil = $sentenciaPerfil->get_result()->fetch_assoc();
$sentenciaPerfil->close();

if ($filaPerfil) {
    $datosPerfil = $filaPerfil;
    $datosPerfil["telefono"] = $filaPerfil["telefono"] ?? "";
} else {
    $errores[] = "No se encontraron los datos de la cuenta.";
}
$telefonoOriginal = $datosPerfil["telefono"];
if (!isset($_SESSION["token_perfil"])) {
    $_SESSION["token_perfil"] = bin2hex(random_bytes(32));
}

// Recibe y valida los cambios del formulario.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tokenRecibido = $_POST["token_perfil"] ?? "";
    if (!is_string($tokenRecibido) || !hash_equals($_SESSION["token_perfil"], $tokenRecibido)) {
        $errores[] = "El formulario venció. Volvé a abrirlo.";
    }
    $datosPerfil["nombre_usuario"] = trim($_POST["nombre_usuario"] ?? "");
    $datosPerfil["nombre"] = trim($_POST["nombre"] ?? "");
    $datosPerfil["apellido"] = trim($_POST["apellido"] ?? "");
    $datosPerfil["correo"] = trim($_POST["correo"] ?? "");
    $datosPerfil["telefono"] = trim($_POST["telefono"] ?? "");
    $datosPerfil["domicilio"] = trim($_POST["domicilio"] ?? "");
    $datosPerfil["barrio"] = trim($_POST["barrio"] ?? "");
    $datosPerfil["genero"] = trim($_POST["genero"] ?? "");

    $contrasenaActual = $_POST["contrasena_actual"] ?? "";
    $contrasenaNueva = $_POST["contrasena_nueva"] ?? "";
    $confirmarContrasena = $_POST["confirmar_contrasena"] ?? "";
    $quiereCambiarContrasena = $contrasenaActual !== ""
    || $contrasenaNueva !== ""
    || $confirmarContrasena !== "";

    $camposObligatorios = [
        $datosPerfil["nombre_usuario"],
        $datosPerfil["nombre"],
        $datosPerfil["apellido"],
        $datosPerfil["correo"],
        $datosPerfil["telefono"],
        $datosPerfil["domicilio"],
        $datosPerfil["barrio"],
        $datosPerfil["genero"]
    ];

    if (in_array("", $camposObligatorios)) {
        $errores[] = "Todos los campos personales son obligatorios.";
    }

    if (!preg_match("/^[A-Za-z0-9._]{4,30}$/", $datosPerfil["nombre_usuario"])) {
        $errores[] = "El usuario debe tener entre 4 y 30 caracteres y usar letras, números, punto o guion bajo.";
    }

    if (!filter_var($datosPerfil["correo"], FILTER_VALIDATE_EMAIL)) {
        $errores[] = "Ingresá un correo electrónico válido.";
    }

    if (!preg_match("/^[0-9+() .-]{8,20}$/", $datosPerfil["telefono"])) {
        $errores[] = "Ingresá un número de teléfono válido.";
    }

    if (strlen($datosPerfil["nombre"]) > 50 || strlen($datosPerfil["apellido"]) > 50) {
        $errores[] = "El nombre y el apellido pueden tener hasta 50 caracteres.";
    }

    if (strlen($datosPerfil["domicilio"]) > 120 || strlen($datosPerfil["barrio"]) > 60) {
        $errores[] = "El domicilio o el barrio son demasiado largos.";
    }

    $generosPermitidos = ["femenino", "masculino", "otro", "no_especifica"];

    if (!in_array($datosPerfil["genero"], $generosPermitidos)) {
        $errores[] = "Seleccioná una opción de género válida.";
    }

    // Valida la contraseña solamente cuando se desea cambiarla.
    if ($quiereCambiarContrasena) {
        if ($contrasenaActual === "" || $contrasenaNueva === "" || $confirmarContrasena === "") {
            $errores[] = "Completá los tres campos de contraseña.";
        } elseif ($contrasenaNueva !== $confirmarContrasena) {
            $errores[] = "Las contraseñas nuevas no coinciden.";
        } elseif (strlen($contrasenaNueva) < 8) {
            $errores[] = "La contraseña nueva debe tener al menos 8 caracteres.";
        }
    }

    // Comprueba que el correo no esté usado por otra cuenta.
    if ($errores === []) {
        $consultaCorreo = "SELECT cedula
        FROM usuario
        WHERE correo = ?
            AND cedula <> ?";

        $sentenciaCorreo = $conexion->prepare($consultaCorreo);
        $sentenciaCorreo->bind_param("ss", $datosPerfil["correo"], $cedulaSesion);
        $sentenciaCorreo->execute();

        if ($sentenciaCorreo->get_result()->num_rows > 0) {
            $errores[] = "El correo ya pertenece a otro usuario.";
        }

        $sentenciaCorreo->close();
    }

    // Comprueba que el nombre de usuario no esté repetido.
    if ($errores === []) {
        $consultaNombreUsuario = "SELECT cedula_usuario
        FROM login
        WHERE nombre_usuario = ?
            AND cedula_usuario <> ?";

        $sentenciaNombreUsuario = $conexion->prepare($consultaNombreUsuario);
        $sentenciaNombreUsuario->bind_param("ss", $datosPerfil["nombre_usuario"], $cedulaSesion);
        $sentenciaNombreUsuario->execute();

        if ($sentenciaNombreUsuario->get_result()->num_rows > 0) {
            $errores[] = "El nombre de usuario ya está registrado.";
        }

        $sentenciaNombreUsuario->close();
    }

    // Verifica la contraseña actual antes de cambiarla.
    if ($errores === [] && $quiereCambiarContrasena) {
        $consultaContrasena = "SELECT contrasena_hash
        FROM login
        WHERE cedula_usuario = ?";

        $sentenciaContrasena = $conexion->prepare($consultaContrasena);
        $sentenciaContrasena->bind_param("s", $cedulaSesion);
        $sentenciaContrasena->execute();
        $filaContrasena = $sentenciaContrasena->get_result()->fetch_assoc();
        $sentenciaContrasena->close();

        if (!$filaContrasena || !password_verify($contrasenaActual, $filaContrasena["contrasena_hash"])) {
            $errores[] = "La contraseña actual no es correcta.";
        }
    }

    // Guarda los datos personales.
    if ($errores === []) {
        $conexion->begin_transaction();
        try {
            $consultaActualizarUsuario = "UPDATE usuario
        SET nombre = ?,
            apellido = ?,
            correo = ?,
            domicilio = ?,
            barrio = ?,
            genero = ?
        WHERE cedula = ?";

            $sentenciaUsuario = $conexion->prepare($consultaActualizarUsuario);
            $sentenciaUsuario->bind_param(
                "sssssss",
                $datosPerfil["nombre"],
                $datosPerfil["apellido"],
                $datosPerfil["correo"],
                $datosPerfil["domicilio"],
                $datosPerfil["barrio"],
                $datosPerfil["genero"],
                $cedulaSesion
            );
            $sentenciaUsuario->execute();
            $sentenciaUsuario->close();

            $consultaActualizarLogin = "UPDATE login
        SET nombre_usuario = ?
        WHERE cedula_usuario = ?";

            $sentenciaLogin = $conexion->prepare($consultaActualizarLogin);
            $sentenciaLogin->bind_param("ss", $datosPerfil["nombre_usuario"], $cedulaSesion);
            $sentenciaLogin->execute();
            $sentenciaLogin->close();

            // Reemplaza el teléfono mostrado y conserva los demás teléfonos de la cuenta.
            $consultaEliminarTelefonos = "DELETE FROM usuario_telefono
        WHERE cedula_usuario = ? AND telefono = ?";

            $sentenciaEliminarTelefonos = $conexion->prepare($consultaEliminarTelefonos);
            $sentenciaEliminarTelefonos->bind_param("ss", $cedulaSesion, $telefonoOriginal);
            $sentenciaEliminarTelefonos->execute();
            $sentenciaEliminarTelefonos->close();

            $consultaGuardarTelefono = "INSERT INTO usuario_telefono
            (cedula_usuario, telefono)
        VALUES (?, ?)";

            $sentenciaTelefono = $conexion->prepare($consultaGuardarTelefono);
            $sentenciaTelefono->bind_param("ss", $cedulaSesion, $datosPerfil["telefono"]);
            $sentenciaTelefono->execute();
            $sentenciaTelefono->close();

            // Guarda la contraseña nueva convertida en hash.
            if ($quiereCambiarContrasena) {
                $contrasenaHash = password_hash($contrasenaNueva, PASSWORD_DEFAULT);
                $consultaActualizarContrasena = "UPDATE login
            SET contrasena_hash = ?
            WHERE cedula_usuario = ?";

                $sentenciaActualizarContrasena = $conexion->prepare($consultaActualizarContrasena);
                $sentenciaActualizarContrasena->bind_param("ss", $contrasenaHash, $cedulaSesion);
                $sentenciaActualizarContrasena->execute();
                $sentenciaActualizarContrasena->close();
            }

            $conexion->commit();

            // Actualiza los datos guardados en la sesión.
            $_SESSION["nombre"] = $datosPerfil["nombre"];
            $_SESSION["apellido"] = $datosPerfil["apellido"];
            $_SESSION["nombre_usuario"] = $datosPerfil["nombre_usuario"];
            $_SESSION["correo"] = $datosPerfil["correo"];
            $_SESSION["telefono"] = $datosPerfil["telefono"];
            $_SESSION["domicilio"] = $datosPerfil["domicilio"];
            $_SESSION["barrio"] = $datosPerfil["barrio"];
            $_SESSION["genero"] = $datosPerfil["genero"];

            $mensajeInformativo = "Los datos se actualizaron correctamente.";
        } catch (mysqli_sql_exception $error) {
            $conexion->rollback();
            $errores[] = "No se guardaron los cambios. Revisá el usuario, el correo y el teléfono para evitar datos repetidos.";
        }
    }
}

$conexion->close();
?>
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>
            Mi perfil | Clínica Veterinaria Sienra
        </title>
        <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="assets/css/styles.css">
    </head>
    <body class="pagina-interna">
        <header>
            <!-- Navegación del perfil. -->
            <nav class="navbar navbar-dark fixed-top barra-navegacion-sienra barra-interna">
                <div class="container d-flex flex-wrap gap-3">
                    <a class="navbar-brand marca-sienra" href="index.php">
                        <span class="logo-marca">
                            <img src="assets/img/logo-sienra-provisional.png" alt="Logo de Veterinaria Sienra">
                        </span>
                        <span class="texto-marca">
                            <span>
                                Clínica Veterinaria
                            </span>
                            <strong>
                                Sienra
                            </strong>
                        </span>
                    </a>
                    <div class="d-flex flex-wrap gap-2 ms-auto">
                        <a class="btn boton-borde-sienra" href="index.php">
                            Inicio
                        </a>
                        <?php if ($rolSesion === "administrador"): ?>
                            <a class="btn boton-borde-sienra" href="inicio_panel.php">
                                Panel de control
                            </a>
                        <?php endif; ?>
                        <a class="btn boton-sienra" href="cerrar_sesion.php">
                            Cerrar sesión
                        </a>
                    </div>
                </div>
            </nav>
        </header>
        <main class="contenido-interno">
            <div class="container">
                <div class="encabezado-interno">
                    <span class="subtitulo-seccion">
                        Cuenta personal
                    </span>
                    <h1>
                        Mi perfil
                    </h1>
                    <p>
                        Desde aquí podrás mantener actualizados tus datos personales.
                    </p>
                </div>
                <!-- Mensajes del formulario. -->
                <?php if ($errores !== []): ?>
                    <div id="mensaje-error-perfil" class="alert alert-danger">
                        <strong>
                            Revisá la información:
                        </strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach (array_unique($errores) as $error): ?>
                                <li>
                                    <?= escaparPerfil($error) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

            <?php if ($mensajeInformativo !== ""): ?>
                    <div id="mensaje-exito-perfil" class="alert alert-success">
                        <?= escaparPerfil($mensajeInformativo) ?>
                    </div>
                <?php endif; ?>
                <!-- Formulario del perfil. -->
                <section id="seccion-datos-personales" class="tarjeta-interna">
                    <div class="titulo-tarjeta-interna">
                        <div>
                            <h2>
                                Datos personales
                            </h2>
                            <p>
                                La cédula identifica la cuenta y no puede modificarse.
                            </p>
                        </div>
                        <span class="insignia-rol">
                            <?= escaparPerfil(ucfirst($rolSesion)) ?>
                        </span>
                    </div>
                    <form id="formulario-perfil" action="perfil.php" method="post" class="formulario-acceso">
                        <input type="hidden" name="token_perfil" value="<?= escaparPerfil($_SESSION['token_perfil']) ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="campo-cedula" class="form-label">
                                    Cédula
                                </label>
                                <input type="text" id="campo-cedula" class="form-control" value="<?= escaparPerfil($datosPerfil["cedula"]) ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="campo-nombre-usuario" class="form-label">
                                    Nombre de usuario
                                </label>
                                <input type="text" id="campo-nombre-usuario" name="nombre_usuario" class="form-control" value="<?= escaparPerfil($datosPerfil["nombre_usuario"]) ?>" maxlength="30" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="campo-nombre" class="form-label">
                                    Nombre
                                </label>
                                <input type="text" id="campo-nombre" name="nombre" class="form-control" value="<?= escaparPerfil($datosPerfil["nombre"]) ?>" maxlength="50" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="campo-apellido" class="form-label">
                                    Apellido
                                </label>
                                <input type="text" id="campo-apellido" name="apellido" class="form-control" value="<?= escaparPerfil($datosPerfil["apellido"]) ?>" maxlength="50" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-7 mb-3">
                                <label for="campo-correo" class="form-label">
                                    Correo electrónico
                                </label>
                                <input type="email" id="campo-correo" name="correo" class="form-control" value="<?= escaparPerfil($datosPerfil["correo"]) ?>" maxlength="150" required>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label for="campo-telefono" class="form-label">
                                    Teléfono
                                </label>
                                <input type="tel" id="campo-telefono" name="telefono" class="form-control" value="<?= escaparPerfil($datosPerfil["telefono"]) ?>" maxlength="20" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-7 mb-3">
                                <label for="campo-domicilio" class="form-label">
                                    Domicilio
                                </label>
                                <input type="text" id="campo-domicilio" name="domicilio" class="form-control" value="<?= escaparPerfil($datosPerfil["domicilio"]) ?>" maxlength="120" required>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label for="campo-barrio" class="form-label">
                                    Barrio
                                </label>
                                <input type="text" id="campo-barrio" name="barrio" class="form-control" value="<?= escaparPerfil($datosPerfil["barrio"]) ?>" maxlength="60" required>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="selector-genero" class="form-label">
                                Género
                            </label>
                            <select id="selector-genero" name="genero" class="form-select" required>
                                <option value="">
                                    Seleccionar
                                </option>
                                <option value="femenino" <?= $datosPerfil["genero"] === "femenino" ? "selected" : "" ?>>
                                    Femenino
                                </option>
                                <option value="masculino" <?= $datosPerfil["genero"] === "masculino" ? "selected" : "" ?>>
                                    Masculino
                                </option>
                                <option value="otro" <?= $datosPerfil["genero"] === "otro" ? "selected" : "" ?>>
                                    Otro
                                </option>
                                <option value="no_especifica" <?= $datosPerfil["genero"] === "no_especifica" ? "selected" : "" ?>>
                                    Prefiero no especificarlo
                                </option>
                            </select>
                        </div>
                        <!-- Cambio opcional de contraseña. -->
                        <div class="separador-formulario">
                            <h3>
                                Modificar contraseña
                            </h3>
                            <p>
                                Dejá estos campos vacíos para conservar la contraseña actual.
                            </p>
                        </div>
                        <div class="mb-3">
                            <label for="campo-contrasena-actual" class="form-label">
                                Contraseña actual
                            </label>
                            <input type="password" id="campo-contrasena-actual" name="contrasena_actual" class="form-control">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="campo-contrasena-nueva" class="form-label">
                                    Contraseña nueva
                                </label>
                                <input type="password" id="campo-contrasena-nueva" name="contrasena_nueva" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="campo-confirmar-contrasena" class="form-label">
                                    Confirmar contraseña nueva
                                </label>
                                <input type="password" id="campo-confirmar-contrasena" name="confirmar_contrasena" class="form-control">
                            </div>
                        </div>
                        <div class="d-flex flex-column flex-sm-row gap-3 justify-content-end">
                            <a class="btn boton-borde-sienra" href="index.php">
                                Cancelar
                            </a>
                            <button id="boton-guardar-cambios" type="submit" class="btn boton-sienra">
                                Guardar cambios
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </main>
        <footer class="pie-pagina">
            <div class="container text-center">
                <small>
                    &copy; Clínica Veterinaria Sienra.
                </small>
            </div>
        </footer>
    </body>
</html>
