<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: modificación de datos personales y permisos de una cuenta existente.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_editar_usuario.php";
require_once dirname(__DIR__) . "/datos/datos_campos_documento.php";

$tituloPanel = "Modificar usuario";
$seccionPanel = "usuarios";
$descripcionPanel = "Modificá los datos personales y los permisos de la cuenta seleccionada.";
require_once dirname(__DIR__) . "/config/panel.php";

// Evita que los datos se interpreten como código HTML.
function escaparEdicion($valor)
{
    return htmlspecialchars($valor, ENT_QUOTES, "UTF-8");
}

// Prepara los datos del usuario seleccionado.
$errores = [];
$mensajeInformativo = "";
$usuarioEncontrado = false;
// La cédula identifica la cuenta que se modifica, no se usa como número para operar.
// El formulario conserva esa clave para no romper sus relaciones.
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

    $sentenciaUsuario = DatosEditarUsuario::buscarUsuario($conexion, $cedulaUsuario);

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
            $datosUsuario["rol"] = isset($nombresRoles[$filaUsuario["permiso"]]) ? $filaUsuario["permiso"] : "cliente";
        }
    } else {
        $errores[] = "No se encontró el usuario seleccionado.";
    }
} else {
    $errores[] = "La cédula del usuario no es válida.";
}

// Muestra todos los teléfonos, no solamente el primero.
if ($usuarioEncontrado) {
    $sentenciaTelefonos = DatosEditarUsuario::listarTelefonos($conexion, $cedulaUsuario);

    $resultadoTelefonos = $sentenciaTelefonos->get_result();
    $telefonos = [];

    while ($filaTelefono = $resultadoTelefonos->fetch_assoc()) {
        $telefonos[] = $filaTelefono["telefono"];
    }

    $datosUsuario["telefono"] = implode("\n", $telefonos);
    $sentenciaTelefonos->close();
}

// Recibe y valida los cambios del formulario.
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
// La recepción solo modifica fichas de clientes; el veterinario tiene consulta de esas fichas.
if ($usuarioEncontrado && $rolPanel !== "administrador" && !empty($filaUsuario["permiso"])) {
    http_response_code(403); exit("Esta cuenta pertenece al personal de la clínica.");
}

// Las calles se conservan separadas del barrio y del domicilio original.
$callesFormulario = DatosCamposDocumento::buscarCalles($conexion,$cedulaUsuario);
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

    if (isset($_POST["tipo_cuenta"])) {
        if ($_POST["tipo_cuenta"] === "cliente") {
            $datosUsuario["rol"] = "cliente";
            $datosUsuario["cargo"] = "";
            $datosUsuario["horario"] = "";
        } elseif ($_POST["tipo_cuenta"] === "empleado") {
            $datosUsuario["rol"] = trim($_POST["rol"] ?? "recepcionista");
        } else {
            $errores[] = "Seleccioná cliente o empleado.";
        }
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
    // La cuenta activa no puede quitarse su propio permiso de administrador.
    // Esta validación también se hace en PHP, aunque se altere el formulario del navegador.
    if ($cedulaUsuario === $cedulaSesion && $datosUsuario["rol"] !== "administrador") {
        $errores[] = "No podés quitarte tu propio permiso de administrador.";
    }

    if (strlen($datosUsuario["nombre"]) > 50 || strlen($datosUsuario["apellido"]) > 50) {
        $errores[] = "El nombre y el apellido pueden tener hasta 50 caracteres.";
    }

    $rolesPermitidos = array_keys($nombresRoles);

    if (!in_array($datosUsuario["rol"], $rolesPermitidos)) {
        $errores[] = "Seleccioná un rol válido.";
    }

    // Comprueba que el correo no esté usado por otra cuenta.
    if ($rolPanel !== "administrador" && ($datosUsuario["rol"] !== "cliente" || $datosUsuario["nombre_usuario"] !== $filaUsuario["nombre_usuario"])) $errores[] = "Solo el administrador modifica credenciales o permisos.";
    if (($_POST["tipo_cuenta"] ?? "cliente") === "empleado" && $datosUsuario["rol"] === "cliente") $errores[] = "Seleccioná el permiso del empleado.";
    foreach ($callesFormulario as $campoCalle => $valorCalle) {
        $callesFormulario[$campoCalle] = trim($_POST[$campoCalle] ?? "");
        if (mb_strlen($callesFormulario[$campoCalle]) > 120) $errores[] = "Cada calle admite hasta 120 caracteres.";
    }
    if ($errores === []) {

        $sentenciaCorreo = DatosEditarUsuario::buscarCorreoRepetido($conexion, $datosUsuario, $cedulaUsuario);

        if ($sentenciaCorreo->get_result()->num_rows > 0) {
            $errores[] = "El correo ya pertenece a otro usuario.";
        }

        $sentenciaCorreo->close();
    }

    // Guarda los datos personales y el teléfono.
    if ($errores === []) {
        $sentenciaNombre = DatosEditarUsuario::buscarUsuarioRepetido($conexion, $datosUsuario, $cedulaUsuario);

        if ($sentenciaNombre->get_result()->num_rows > 0) {
            $errores[] = "El nombre de usuario ya pertenece a otra cuenta.";
        }
        $sentenciaNombre->close();
    }

    if ($errores === []) {
        // Los cambios relacionados comienzan como una única operación.
        // Se confirman con commit; si algo falla, rollback evita un guardado incompleto.
        $conexion->begin_transaction();
        try {

            $sentenciaActualizarUsuario = DatosEditarUsuario::modificarDatosPersonales($conexion, $datosUsuario, $cedulaUsuario);

            $sentenciaActualizarUsuario->close();
            $sentenciaLogin = DatosEditarUsuario::modificarNombreUsuario($conexion, $datosUsuario, $cedulaUsuario);

            $sentenciaLogin->close();

            $sentenciaEliminarTelefonos = DatosEditarUsuario::quitarTelefonos($conexion, $cedulaUsuario);

            $sentenciaEliminarTelefonos->close();

            foreach ($telefonos as $telefono) {
                $sentenciaTelefono = DatosEditarUsuario::agregarTelefono($conexion, $cedulaUsuario, $telefono);

                $sentenciaTelefono->close();
            }

            // Comprueba si el usuario ya figura como empleado.

            $sentenciaEmpleado = DatosEditarUsuario::buscarEmpleado($conexion, $cedulaUsuario);

            $empleadoExiste = $sentenciaEmpleado->get_result()->num_rows > 0;
            $sentenciaEmpleado->close();

            if ($datosUsuario["rol"] === "cliente") {
                // Quita el permiso de empleado y asegura que figure como cliente.
                if ($empleadoExiste) {

                    $sentenciaEliminarEmpleado = DatosEditarUsuario::quitarEmpleado($conexion, $cedulaUsuario);

                    $sentenciaEliminarEmpleado->close();
                }

                $sentenciaCliente = DatosEditarUsuario::buscarCliente($conexion, $cedulaUsuario);

                $clienteExiste = $sentenciaCliente->get_result()->num_rows > 0;
                $sentenciaCliente->close();

                if (!$clienteExiste) {

                    $sentenciaInsertarCliente = DatosEditarUsuario::agregarCliente($conexion, $cedulaUsuario);

                    $sentenciaInsertarCliente->close();
                }
            } else {
                // Define el cargo y el permiso del empleado.
                $cargo = $datosUsuario["cargo"];
                $horario = $datosUsuario["horario"];

                if ($empleadoExiste) {

                    $sentenciaGuardarEmpleado = DatosEditarUsuario::modificarEmpleado($conexion, $cargo, $datosUsuario, $horario, $cedulaUsuario);

                } else {

                    $sentenciaGuardarEmpleado = DatosEditarUsuario::agregarEmpleado($conexion, $cedulaUsuario, $cargo, $datosUsuario, $horario);

                }

                $sentenciaGuardarEmpleado->close();
            }

            // Solo después de guardar correctamente todas las partes se confirma la operación.
            // Esto deja juntas las filas que deben representar un mismo registro.
            DatosCamposDocumento::guardarCalles($conexion, $cedulaUsuario, $callesFormulario["calle1"], $callesFormulario["calle2"]);
            $conexion->commit();

            // Actualiza la sesión si el administrador modificó su propia cuenta.
            if ($_SESSION["cedula_usuario"] === $cedulaUsuario) {
                $_SESSION["nombre"] = $datosUsuario["nombre"];
                $_SESSION["apellido"] = $datosUsuario["apellido"];
                $_SESSION["rol_usuario"] = $datosUsuario["rol"];
                $_SESSION["nombre_usuario"] = $datosUsuario["nombre_usuario"];
            }

            $mensajeInformativo = "El usuario se actualizó correctamente.";
            registrarAuditoria($conexion,"modificar_usuario",$mensajeInformativo,"usuario",$cedulaUsuario);
        } catch (mysqli_sql_exception $error) {
            // Ante un error se revierten los cambios de esta operación.
            // No se dejan teléfonos, detalles o credenciales guardados a medias.
            $conexion->rollback();
            $errores[] = "No se guardaron los cambios. Un empleado con servicios o vacunaciones no puede convertirse en cliente.";
        }
    }
}

// Prepara el listado y los nombres antes de mostrar la página.
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/editar_usuario.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
