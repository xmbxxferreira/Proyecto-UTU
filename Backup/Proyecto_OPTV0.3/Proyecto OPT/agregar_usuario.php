<?php

$tituloPanel = "Agregar usuario";
$seccionPanel = "usuarios";
$descripcionPanel = "Registrá una cuenta nueva y asignale su rol.";
require_once __DIR__ . "/config/panel.php";

$datos = ["cedula" => "", "nombre" => "", "apellido" => "", "correo" => "", "domicilio" => "", "barrio" => "", "genero" => "no_especifica", "nombre_usuario" => "", "telefono" => "", "rol" => "cliente", "cargo" => "", "horario" => ""];

// La cuenta nueva se valida de la misma manera que el registro público.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    foreach ($datos as $campo => $valor) {
        $datos[$campo] = trim($_POST[$campo] ?? "");
    }
    $contrasena = $_POST["contrasena"] ?? "";
    $confirmarContrasena = $_POST["confirmar_contrasena"] ?? "";
    $telefonos = array_filter(array_map("trim", preg_split('/\r\n|\r|\n/', $datos["telefono"])));

    foreach (["cedula", "nombre", "apellido", "correo", "domicilio", "barrio", "nombre_usuario"] as $campo) {
        if ($datos[$campo] === "") {
            $errorPanel = "Completá los datos obligatorios.";
        }
    }
    if (!preg_match('/^\d{7,8}$/', $datos["cedula"]) || !filter_var($datos["correo"], FILTER_VALIDATE_EMAIL) || strlen($datos["correo"]) > 150 || !preg_match('/^[A-Za-z0-9._]{4,30}$/', $datos["nombre_usuario"])) {
        $errorPanel = "Revisá la cédula, el correo y el nombre de usuario.";
    }
    if (mb_strlen($datos["nombre"]) > 50 || mb_strlen($datos["apellido"]) > 50 || mb_strlen($datos["domicilio"]) > 120 || mb_strlen($datos["barrio"]) > 60 || !in_array($datos["genero"], ["femenino", "masculino", "otro", "no_especifica"], true)) {
        $errorPanel = "Revisá la longitud de los datos personales y el género.";
    }
    if (!in_array($datos["rol"], ["cliente", "recepcionista", "veterinario", "administrador"], true)) {
        $errorPanel = "Seleccioná un rol válido.";
    }
    if ($datos["rol"] !== "cliente" && ($datos["cargo"] === "" || mb_strlen($datos["cargo"]) > 50 || $datos["horario"] === "" || mb_strlen($datos["horario"]) > 100)) {
        $errorPanel = "Para un empleado, completá el cargo y el horario.";
    }
    if (strlen($contrasena) < 8 || strlen($contrasena) > 72 || $contrasena !== $confirmarContrasena) {
        $errorPanel = "La contraseña debe tener entre 8 y 72 caracteres y coincidir con su confirmación.";
    }
    if (!$telefonos || strlen($datos["telefono"]) > 5000 || count($telefonos) !== count(array_unique($telefonos))) {
        $errorPanel = "Ingresá al menos un teléfono, sin repetirlo.";
    }
    foreach ($telefonos as $telefono) {
        if (!preg_match('/^[0-9+() .-]{8,20}$/', $telefono)) {
            $errorPanel = "Cada teléfono debe tener entre 8 y 20 caracteres válidos.";
        }
    }

    if ($errorPanel === "") {
        // La cuenta completa se guarda junta para no dejar registros incompletos.
        $conexion->begin_transaction();
        try {
            $consulta = $conexion->prepare("INSERT INTO usuario
                (cedula, nombre, apellido, correo, domicilio, barrio, genero)
            VALUES (?, ?, ?, ?, ?, ?, ?)");
            $consulta->bind_param("sssssss", $datos["cedula"], $datos["nombre"], $datos["apellido"], $datos["correo"], $datos["domicilio"], $datos["barrio"], $datos["genero"]);
            $consulta->execute();
            $consulta->close();

            // Se almacena el hash, nunca la contraseña original.
            $contrasenaHash = password_hash($contrasena, PASSWORD_DEFAULT);
            $consulta = $conexion->prepare("INSERT INTO login (cedula_usuario, nombre_usuario, contrasena_hash) VALUES (?, ?, ?)");
            $consulta->bind_param("sss", $datos["cedula"], $datos["nombre_usuario"], $contrasenaHash);
            $consulta->execute();
            $consulta->close();
            if ($datos["rol"] === "cliente") {
                $consulta = $conexion->prepare("INSERT INTO cliente (cedula_cliente) VALUES (?)");
                $consulta->bind_param("s", $datos["cedula"]);
            } else {
                $consulta = $conexion->prepare("INSERT INTO empleado (cedula_empleado, cargo, permiso, horario) VALUES (?, ?, ?, ?)");
                $consulta->bind_param("ssss", $datos["cedula"], $datos["cargo"], $datos["rol"], $datos["horario"]);
            }
            $consulta->execute();
            $consulta->close();
            foreach ($telefonos as $telefono) {
                $consulta = $conexion->prepare("INSERT INTO usuario_telefono (cedula_usuario, telefono) VALUES (?, ?)");
                $consulta->bind_param("ss", $datos["cedula"], $telefono);
                $consulta->execute();
                $consulta->close();
            }
            $conexion->commit();
            terminarPanel("panel_control.php", "La cuenta de usuario se creó correctamente.");
        } catch (mysqli_sql_exception $error) {
            $conexion->rollback();
            $errorPanel = "No se creó la cuenta. Revisá que la cédula, el correo y el usuario no estén repetidos.";
        }
    }
}

require __DIR__ . "/partes/encabezado_panel.php";
?>
<section class="tarjeta-interna">
    <form id="formulario-agregar-usuario" method="post" action="agregar_usuario.php">
        <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>">
        <div class="row g-3">
            <?php foreach (['cedula' => ['Cédula sin puntos ni guion', 8], 'nombre' => ['Nombre', 50], 'apellido' => ['Apellido', 50], 'correo' => ['Correo', 150], 'domicilio' => ['Domicilio', 120], 'barrio' => ['Barrio', 60], 'nombre_usuario' => ['Nombre de usuario', 30]] as $campo => $opciones): ?>
                <div class="col-md-6">
                    <label for="campo-<?= $campo ?>" class="form-label">
                        <?= $opciones[0] ?>
                    </label>
                    <input id="campo-<?= $campo ?>" name="<?= $campo ?>" class="form-control" type="<?= $campo === 'correo' ? 'email' : 'text' ?>" maxlength="<?= $opciones[1] ?>" value="<?= escaparPanel($datos[$campo]) ?>" required>
                </div>
            <?php endforeach; ?>
            <div class="col-md-6">
                <label for="selector-genero" class="form-label">
                    Género
                </label>
                <select id="selector-genero" name="genero" class="form-select">
                    <?php foreach (['femenino' => 'Femenino', 'masculino' => 'Masculino', 'otro' => 'Otro', 'no_especifica' => 'Prefiere no especificar'] as $valor => $etiqueta): ?>
                        <option value="<?= $valor ?>" <?= $datos['genero'] === $valor ? 'selected' : '' ?>>
                            <?= $etiqueta ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="campo-telefonos" class="form-label">
                    Teléfonos (uno por renglón)
                </label>
                <textarea id="campo-telefonos" name="telefono" class="form-control" maxlength="5000" required><?= escaparPanel($datos['telefono']) ?></textarea>
            </div>
            <div class="col-md-6">
                <label for="selector-rol" class="form-label">
                    Rol
                </label>
                <select id="selector-rol" name="rol" class="form-select">
                    <?php foreach (['cliente' => 'Cliente', 'recepcionista' => 'Recepcionista', 'veterinario' => 'Veterinario', 'administrador' => 'Administrador (veterinario autorizado)'] as $valor => $etiqueta): ?>
                        <option value="<?= $valor ?>" <?= $datos['rol'] === $valor ? 'selected' : '' ?>>
                            <?= $etiqueta ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label for="campo-cargo" class="form-label">
                    Cargo (para empleados)
                </label>
                <input id="campo-cargo" name="cargo" class="form-control" maxlength="50" value="<?= escaparPanel($datos['cargo']) ?>">
            </div>
            <div class="col-md-6">
                <label for="campo-horario" class="form-label">
                    Horario (para empleados)
                </label>
                <input id="campo-horario" name="horario" class="form-control" maxlength="100" value="<?= escaparPanel($datos['horario']) ?>">
            </div>
            <div class="col-md-6">
                <label for="campo-contrasena" class="form-label">
                    Contraseña
                </label>
                <input id="campo-contrasena" name="contrasena" class="form-control" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>
            <div class="col-md-6">
                <label for="campo-confirmar-contrasena" class="form-label">
                    Repetir contraseña
                </label>
                <input id="campo-confirmar-contrasena" name="confirmar_contrasena" class="form-control" type="password" minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>
        </div>
        <div class="d-flex gap-3 justify-content-end mt-4">
            <a class="btn boton-borde-sienra" href="panel_control.php">
                Cancelar
            </a>
            <button id="boton-guardar-usuario" class="btn boton-sienra" type="submit">
                Crear usuario
            </button>
        </div>
    </form>
</section>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
