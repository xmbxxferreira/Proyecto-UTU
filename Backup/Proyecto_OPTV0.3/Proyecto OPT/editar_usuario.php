<?php

$tituloPanel = "Modificar usuario";
$seccionPanel = "usuarios";
$descripcionPanel = "Modificá los datos personales y los permisos de la cuenta seleccionada.";
require_once __DIR__ . "/config/panel.php";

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

$datosUsuario = [
    "cedula" => $cedulaUsuario,
    "nombre" => "",
    "apellido" => "",
    "correo" => "",
    "nombre_usuario" => "",
    "domicilio" => "",
    "barrio" => "",
    "genero" => "no_especifica",
    "cargo" => "",
    "horario" => "",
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
        l.nombre_usuario,
        u.domicilio,
        u.barrio,
        u.genero,
        e.cargo,
        e.horario,
        t.telefono,
        e.permiso
    FROM usuario AS u
    LEFT JOIN login AS l
        ON l.cedula_usuario = u.cedula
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
        $datosUsuario["nombre_usuario"] = $filaUsuario["nombre_usuario"] ?? "";
        $datosUsuario["domicilio"] = $filaUsuario["domicilio"];
        $datosUsuario["barrio"] = $filaUsuario["barrio"];
        $datosUsuario["genero"] = $filaUsuario["genero"];
        $datosUsuario["cargo"] = $filaUsuario["cargo"] ?? "";
        $datosUsuario["horario"] = $filaUsuario["horario"] ?? "";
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

// Muestra todos los teléfonos, no solamente el primero.
if ($usuarioEncontrado) {
    $sentenciaTelefonos = $conexion->prepare("SELECT telefono FROM usuario_telefono WHERE cedula_usuario = ? ORDER BY telefono");
    $sentenciaTelefonos->bind_param("s", $cedulaUsuario);
    $sentenciaTelefonos->execute();
    $resultadoTelefonos = $sentenciaTelefonos->get_result();
    $telefonos = [];

    while ($filaTelefono = $resultadoTelefonos->fetch_assoc()) {
        $telefonos[] = $filaTelefono["telefono"];
    }

    $datosUsuario["telefono"] = implode("\n", $telefonos);
    $sentenciaTelefonos->close();
}

// Recibe y valida los cambios del formulario.
if ($_SERVER["REQUEST_METHOD"] === "POST" && $usuarioEncontrado) {
    if (!verificarFormularioPanel()) {
        $errores[] = $errorPanel;
    }
    $datosUsuario["nombre"] = trim($_POST["nombre"] ?? "");
    $datosUsuario["apellido"] = trim($_POST["apellido"] ?? "");
    $datosUsuario["correo"] = trim($_POST["correo"] ?? "");
    $datosUsuario["nombre_usuario"] = trim($_POST["nombre_usuario"] ?? "");
    $datosUsuario["telefono"] = trim($_POST["telefono"] ?? "");
    $datosUsuario["rol"] = trim($_POST["rol"] ?? "");
    foreach (["domicilio", "barrio", "genero", "cargo", "horario"] as $campo) {
        $datosUsuario[$campo] = trim($_POST[$campo] ?? "");
    }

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
    if (!preg_match('/^[A-Za-z0-9._]{4,30}$/', $datosUsuario["nombre_usuario"])) {
        $errores[] = "El nombre de usuario debe tener entre 4 y 30 caracteres válidos.";
    }

    $telefonos = array_filter(array_map("trim", preg_split('/\r\n|\r|\n/', $datosUsuario["telefono"])));
    foreach ($telefonos as $telefono) {
        if (!preg_match("/^[0-9+() .-]{8,20}$/", $telefono)) {
            $errores[] = "Ingresá un teléfono válido por renglón.";
        }
    }
    if (count($telefonos) !== count(array_unique($telefonos)) || strlen($datosUsuario["telefono"]) > 5000) {
        $errores[] = "La lista de teléfonos tiene datos repetidos o es demasiado larga.";
    }
    if (strlen($datosUsuario["correo"]) > 150 || $datosUsuario["domicilio"] === "" || strlen($datosUsuario["domicilio"]) > 120 || $datosUsuario["barrio"] === "" || strlen($datosUsuario["barrio"]) > 60) {
        $errores[] = "Revisá el correo, el domicilio y el barrio.";
    }
    if (!in_array($datosUsuario["genero"], ["femenino", "masculino", "otro", "no_especifica"], true)) {
        $errores[] = "Seleccioná un género válido.";
    }
    if ($datosUsuario["rol"] !== "cliente" && ($datosUsuario["cargo"] === "" || strlen($datosUsuario["cargo"]) > 50 || $datosUsuario["horario"] === "" || strlen($datosUsuario["horario"]) > 100)) {
        $errores[] = "Para un empleado, completá el cargo y el horario.";
    }
    if ($cedulaUsuario === $cedulaSesion && $datosUsuario["rol"] !== "administrador") {
        $errores[] = "No podés quitarte tu propio permiso de administrador.";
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
        $sentenciaNombre = $conexion->prepare("SELECT cedula_usuario FROM login WHERE nombre_usuario = ? AND cedula_usuario <> ?");
        $sentenciaNombre->bind_param("ss", $datosUsuario["nombre_usuario"], $cedulaUsuario);
        $sentenciaNombre->execute();
        if ($sentenciaNombre->get_result()->num_rows > 0) {
            $errores[] = "El nombre de usuario ya pertenece a otra cuenta.";
        }
        $sentenciaNombre->close();
    }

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

            $sentenciaActualizarUsuario = $conexion->prepare($consultaActualizarUsuario);
            $sentenciaActualizarUsuario->bind_param(
                "sssssss",
                $datosUsuario["nombre"],
                $datosUsuario["apellido"],
                $datosUsuario["correo"],
                $datosUsuario["domicilio"],
                $datosUsuario["barrio"],
                $datosUsuario["genero"],
                $cedulaUsuario
            );
            $sentenciaActualizarUsuario->execute();
            $sentenciaActualizarUsuario->close();
            $sentenciaLogin = $conexion->prepare("UPDATE login SET nombre_usuario = ? WHERE cedula_usuario = ?");
            $sentenciaLogin->bind_param("ss", $datosUsuario["nombre_usuario"], $cedulaUsuario);
            $sentenciaLogin->execute();
            $sentenciaLogin->close();

            $consultaEliminarTelefonos = "DELETE FROM usuario_telefono
        WHERE cedula_usuario = ?";

            $sentenciaEliminarTelefonos = $conexion->prepare($consultaEliminarTelefonos);
            $sentenciaEliminarTelefonos->bind_param("s", $cedulaUsuario);
            $sentenciaEliminarTelefonos->execute();
            $sentenciaEliminarTelefonos->close();

            $consultaGuardarTelefono = "INSERT INTO usuario_telefono
            (cedula_usuario, telefono)
        VALUES (?, ?)";

            foreach ($telefonos as $telefono) {
                $sentenciaTelefono = $conexion->prepare($consultaGuardarTelefono);
                $sentenciaTelefono->bind_param("ss", $cedulaUsuario, $telefono);
                $sentenciaTelefono->execute();
                $sentenciaTelefono->close();
            }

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
                $cargo = $datosUsuario["cargo"];
                $horario = $datosUsuario["horario"];

                if ($empleadoExiste) {
                    $consultaGuardarEmpleado = "UPDATE empleado
                SET cargo = ?,
                    permiso = ?,
                    horario = ?
                WHERE cedula_empleado = ?";

                    $sentenciaGuardarEmpleado = $conexion->prepare($consultaGuardarEmpleado);
                    $sentenciaGuardarEmpleado->bind_param("ssss", $cargo, $datosUsuario["rol"], $horario, $cedulaUsuario);
                } else {
                    $consultaGuardarEmpleado = "INSERT INTO empleado
                    (cedula_empleado, cargo, permiso, horario)
                VALUES (?, ?, ?, ?)";

                    $sentenciaGuardarEmpleado = $conexion->prepare($consultaGuardarEmpleado);
                    $sentenciaGuardarEmpleado->bind_param("ssss", $cedulaUsuario, $cargo, $datosUsuario["rol"], $horario);
                }

                $sentenciaGuardarEmpleado->execute();
                $sentenciaGuardarEmpleado->close();
            }

            $conexion->commit();

            // Actualiza la sesión si el administrador modificó su propia cuenta.
            if ($_SESSION["cedula_usuario"] === $cedulaUsuario) {
                $_SESSION["nombre"] = $datosUsuario["nombre"];
                $_SESSION["apellido"] = $datosUsuario["apellido"];
                $_SESSION["rol_usuario"] = $datosUsuario["rol"];
                $_SESSION["nombre_usuario"] = $datosUsuario["nombre_usuario"];
            }

            $mensajeInformativo = "El usuario se actualizó correctamente.";
        } catch (mysqli_sql_exception $error) {
            $conexion->rollback();
            $errores[] = "No se guardaron los cambios. Un empleado con servicios o vacunaciones no puede convertirse en cliente.";
        }
    }
}

require __DIR__ . "/partes/encabezado_panel.php";
?>
                <!-- Mensajes del formulario. -->
                <?php if ($errores !== []): ?>
                    <div id="mensaje-error-edicion" class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach (array_unique($errores) as $error): ?>
                                <li>
                                    <?= escaparEdicion($error) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

            <?php if ($mensajeInformativo !== ""): ?>
                    <div id="mensaje-exito-edicion" class="alert alert-success">
                        <?= escaparEdicion($mensajeInformativo) ?>
                    </div>
                <?php endif; ?>
                <!-- Formulario para modificar al usuario. -->
                <?php if ($usuarioEncontrado): ?>
                    <section id="seccion-edicion-usuario" class="tarjeta-interna">
                        <div class="titulo-tarjeta-interna">
                            <div>
                                <h2>
                                    Datos del usuario
                                </h2>
                                <p>
                                    La cédula identifica el registro y no se modifica.
                                </p>
                            </div>
                        </div>
                        <form id="formulario-editar-usuario" action="editar_usuario.php" method="post" class="formulario-acceso">
                            <input type="hidden" name="token_panel" value="<?= escaparEdicion($_SESSION["token_panel"]) ?>">
                            <div class="mb-3">
                                <label for="campo-cedula" class="form-label">
                                    Cédula
                                </label>
                                <input type="text" id="campo-cedula" name="cedula" class="form-control" value="<?= escaparEdicion($datosUsuario["cedula"]) ?>" readonly>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="campo-nombre" class="form-label">
                                        Nombre
                                    </label>
                                    <input type="text" id="campo-nombre" name="nombre" class="form-control" value="<?= escaparEdicion($datosUsuario["nombre"]) ?>" maxlength="50" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="campo-apellido" class="form-label">
                                        Apellido
                                    </label>
                                    <input type="text" id="campo-apellido" name="apellido" class="form-control" value="<?= escaparEdicion($datosUsuario["apellido"]) ?>" maxlength="50" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-7 mb-3">
                                    <label for="campo-correo" class="form-label">
                                        Correo electrónico
                                    </label>
                                    <input type="email" id="campo-correo" name="correo" class="form-control" value="<?= escaparEdicion($datosUsuario["correo"]) ?>" maxlength="150" required>
                                </div>
                                <div class="col-md-5 mb-3">
                                    <label for="campo-telefono" class="form-label">
                                        Teléfono
                                    </label>
                                    <textarea id="campo-telefono" name="telefono" class="form-control" maxlength="5000" required><?= escaparEdicion($datosUsuario["telefono"]) ?></textarea>
                                    <small>
                                        Un teléfono por renglón. Quitar un teléfono de la lista lo elimina al guardar.
                                    </small>
                                </div>
                            </div>
                            <div class="row g-3 mb-4">
                                <div class="col-12">
                                    <label class="form-label" for="campo-nombre-usuario">
                                        Nombre de usuario
                                    </label>
                                    <input id="campo-nombre-usuario" class="form-control" name="nombre_usuario" maxlength="30" value="<?= escaparEdicion($datosUsuario["nombre_usuario"]) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-domicilio">
                                        Domicilio
                                    </label>
                                    <input id="campo-domicilio" class="form-control" name="domicilio" maxlength="120" value="<?= escaparEdicion($datosUsuario["domicilio"]) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-barrio">
                                        Barrio
                                    </label>
                                    <input id="campo-barrio" class="form-control" name="barrio" maxlength="60" value="<?= escaparEdicion($datosUsuario["barrio"]) ?>" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="selector-genero">
                                        Género
                                    </label>
                                    <select id="selector-genero" name="genero" class="form-select">
                                        <?php foreach (["femenino" => "Femenino", "masculino" => "Masculino", "otro" => "Otro", "no_especifica" => "Prefiere no especificar"] as $valor => $etiqueta): ?>
                                            <option value="<?= $valor ?>" <?= $datosUsuario["genero"] === $valor ? "selected" : "" ?>>
                                                <?= $etiqueta ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-cargo">
                                        Cargo (para empleados)
                                    </label>
                                    <input id="campo-cargo" class="form-control" name="cargo" maxlength="50" value="<?= escaparEdicion($datosUsuario["cargo"]) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-horario">
                                        Horario (para empleados)
                                    </label>
                                    <input id="campo-horario" class="form-control" name="horario" maxlength="100" value="<?= escaparEdicion($datosUsuario["horario"]) ?>">
                                </div>
                            </div>
                            <div class="mb-4">
                                <label for="selector-rol" class="form-label">
                                    Rol
                                </label>
                                <select id="selector-rol" name="rol" class="form-select" required>
                                    <option value="cliente" <?= $datosUsuario["rol"] === "cliente" ? "selected" : "" ?>>
                                        Cliente
                                    </option>
                                    <option value="recepcionista" <?= $datosUsuario["rol"] === "recepcionista" ? "selected" : "" ?>>
                                        Recepcionista
                                    </option>
                                    <option value="veterinario" <?= $datosUsuario["rol"] === "veterinario" ? "selected" : "" ?>>
                                        Veterinario
                                    </option>
                                    <option value="administrador" <?= $datosUsuario["rol"] === "administrador" ? "selected" : "" ?>>
                                        Administrador (veterinario autorizado)
                                    </option>
                                </select>
                            </div>
                            <div class="d-flex flex-column flex-sm-row gap-3 justify-content-end">
                                <a class="btn boton-borde-sienra" href="panel_control.php">
                                    Cancelar
                                </a>
                                <button id="boton-guardar-modificacion" type="submit" class="btn boton-sienra">
                                    Guardar modificación
                                </button>
                            </div>
                        </form>
                    </section>
                <?php endif; ?>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
