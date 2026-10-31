<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: alta conjunta de los datos personales, la cuenta y sus teléfonos.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_agregar_usuario.php";
require_once dirname(__DIR__) . "/datos/datos_campos_documento.php";

$tituloPanel = "Agregar usuario";
$seccionPanel = "usuarios";
$descripcionPanel = "Registrá una cuenta nueva y asignale su rol.";
require_once dirname(__DIR__) . "/config/panel.php";

$datos = ["cedula" => "", "nombre" => "", "apellido" => "", "correo" => "", "domicilio" => "", "barrio" => "", "genero" => "no_especifica", "nombre_usuario" => "", "telefono" => "", "rol" => "cliente", "cargo" => "", "horario" => ""];

// La cuenta nueva se valida de la misma manera que el registro público.
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.

// Las calles se conservan separadas del barrio y del domicilio original.
$callesFormulario = ["calle1" => "", "calle2" => ""];
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    foreach ($datos as $campo => $valor) {
        $datos[$campo] = trim($_POST[$campo] ?? "");
    }
    if (($_POST["tipo_cuenta"] ?? "cliente") === "cliente") {
        $datos["rol"] = "cliente";
        $datos["cargo"] = "";
        $datos["horario"] = "";
    } elseif (($_POST["tipo_cuenta"] ?? "") === "empleado") {
        $datos["rol"] = trim($_POST["rol"] ?? "recepcionista");
    } else {
        $errorPanel = "Seleccioná cliente o empleado.";
    }
    $contrasena = $_POST["contrasena"] ?? "";
    $confirmarContrasena = $_POST["confirmar_contrasena"] ?? "";
    // Cada renglón se convierte en un teléfono independiente.
    // Esto permite guardarlos en usuario_telefono y no en columnas telefono1, telefono2, etc.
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
    if (!in_array($datos["rol"], array_keys($nombresRoles), true)) {
        $errorPanel = "Seleccioná un rol válido.";
    }
    if ($datos["rol"] !== "cliente" && ($datos["cargo"] === "" || mb_strlen($datos["cargo"]) > 50 || $datos["horario"] === "" || mb_strlen($datos["horario"]) > 100)) {
        $errorPanel = "Para un empleado, completá el cargo y el horario.";
    }
    // Se controla la longitud y también que las dos contraseñas coincidan.
    // La operación no se ejecuta si algún dato de la cuenta es inválido.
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

    // Recepción registra clientes, pero no puede convertirlos en empleados ni asignar permisos.
    if ($rolPanel !== "administrador" && ($_POST["tipo_cuenta"] ?? "cliente") !== "cliente") $errorPanel = "Solo el administrador registra empleados.";
    if (($_POST["tipo_cuenta"] ?? "cliente") === "empleado" && $datos["rol"] === "cliente") $errorPanel = "Seleccioná el permiso del empleado.";
    foreach ($callesFormulario as $campoCalle => $valorCalle) {
        $callesFormulario[$campoCalle] = trim($_POST[$campoCalle] ?? "");
        if (mb_strlen($callesFormulario[$campoCalle]) > 120) $errorPanel = "Cada calle admite hasta 120 caracteres.";
    }
    if ($errorPanel === "") {
        // La cuenta completa se guarda junta para no dejar registros incompletos.
        // Los cambios relacionados comienzan como una única operación.
        // Se confirman con commit; si algo falla, rollback evita un guardado incompleto.
        $conexion->begin_transaction();
        try {
            $consulta = DatosAgregarUsuario::agregarDatosPersonales($conexion, $datos);

            $consulta->close();

            // Se almacena el hash, nunca la contraseña original.
            // Se obtiene un hash para guardar la contraseña sin conservar el texto original.
            // Al ingresar se utiliza password_verify, no una comparación directa con el hash.
            $contrasenaHash = password_hash($contrasena, PASSWORD_DEFAULT);
            $consulta = DatosAgregarUsuario::agregarLogin($conexion, $datos, $contrasenaHash);

            $consulta->close();
            if ($datos["rol"] === "cliente") {
                $consulta = DatosAgregarUsuario::agregarCliente($conexion, $datos);

            } else {
                $consulta = DatosAgregarUsuario::agregarEmpleado($conexion, $datos);

            }

            $consulta->close();
            foreach ($telefonos as $telefono) {
                $consulta = DatosAgregarUsuario::agregarTelefono($conexion, $datos, $telefono);

                $consulta->close();
            }
            // Solo después de guardar correctamente todas las partes se confirma la operación.
            // Esto deja juntas las filas que deben representar un mismo registro.
            DatosCamposDocumento::guardarCalles($conexion, $datos["cedula"], $callesFormulario["calle1"], $callesFormulario["calle2"]);
            $conexion->commit();
            terminarPanel("panel_control.php", "La cuenta de usuario se creó correctamente.");
        } catch (mysqli_sql_exception $error) {
            // Ante un error se revierten los cambios de esta operación.
            // No se dejan teléfonos, detalles o credenciales guardados a medias.
            $conexion->rollback();
            $errorPanel = "No se creó la cuenta. Revisá que la cédula, el correo y el usuario no estén repetidos.";
        }
    }
}

// Prepara el listado y los nombres antes de mostrar la página.
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/agregar_usuario.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
