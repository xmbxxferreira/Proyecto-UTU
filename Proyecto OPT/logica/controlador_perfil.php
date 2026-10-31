<?php
require_once __DIR__ . "/operaciones.php";
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: actualización de la información de la cuenta que inició sesión.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_perfil.php";
require_once dirname(__DIR__) . "/datos/datos_campos_documento.php";
require_once __DIR__ . "/auditoria.php";

require_once dirname(__DIR__) . "/config/sesion.php";
require_once dirname(__DIR__) . "/config/conexion.php";

// Inicia la sesión y comprueba que el usuario haya ingresado.
iniciarSesionSegura();

if (!isset($_SESSION["cedula_usuario"])) {
    // La redirección envía al navegador a la página de destino.
    // Cuando se completa una acción, exit impide seguir ejecutando el archivo.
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
// La cuenta a modificar se toma de la sesión, no de una cédula elegida por el visitante.
// Por eso un usuario no puede cambiar el perfil de otra persona alterando un campo.
$cedulaSesion = $_SESSION["cedula_usuario"];
$rolSesion = $_SESSION["rol_usuario"] ?? "cliente";
$objetoConexion = new ConexionBaseDatos();
$conexion = $objetoConexion->conectar();
if (($_SERVER["REQUEST_METHOD"] ?? "")==="POST" && !bloquearCambios($conexion)) {http_response_code(409);exit("Hay otra operación en curso. Volvé a intentarlo en un momento.");}
comprobarSesionActual($conexion);
if (isset($_SESSION["cedula_usuario"]) && $_SERVER["REQUEST_METHOD"]==="GET") registrarAuditoria($conexion,"consulta_perfil","Se consultó el perfil propio.");
if (!isset($_SESSION["cedula_usuario"])) { header("Location: login.php"); exit; }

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

$sentenciaPerfil = DatosPerfil::buscarPerfil($conexion, $cedulaSesion);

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
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.

// Las calles se conservan separadas del barrio y del domicilio original.
$callesFormulario = DatosCamposDocumento::buscarCalles($conexion,$cedulaSesion);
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
    // Los datos personales se pueden guardar sin pedir una contraseña nueva.
    // La verificación adicional se activa cuando se completó alguno de esos tres campos.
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
        } elseif ((strlen($contrasenaNueva) < 8 || strlen($contrasenaNueva)>72)) {
            $errores[] = "La contraseña nueva debe tener al menos 8 caracteres.";
        }
    }

    // Comprueba que el correo no esté usado por otra cuenta.
    foreach ($callesFormulario as $campoCalle => $valorCalle) {
        $callesFormulario[$campoCalle] = trim($_POST[$campoCalle] ?? "");
        if (mb_strlen($callesFormulario[$campoCalle]) > 120) $errores[] = "Cada calle admite hasta 120 caracteres.";
    }
    if ($errores === []) {

        $sentenciaCorreo = DatosPerfil::buscarCorreoRepetido($conexion, $datosPerfil, $cedulaSesion);

        if ($sentenciaCorreo->get_result()->num_rows > 0) {
            $errores[] = "El correo ya pertenece a otro usuario.";
        }

        $sentenciaCorreo->close();
    }

    // Comprueba que el nombre de usuario no esté repetido.
    if ($errores === []) {

        $sentenciaNombreUsuario = DatosPerfil::buscarNombreRepetido($conexion, $datosPerfil, $cedulaSesion);

        if ($sentenciaNombreUsuario->get_result()->num_rows > 0) {
            $errores[] = "El nombre de usuario ya está registrado.";
        }

        $sentenciaNombreUsuario->close();
    }

    // Verifica la contraseña actual antes de cambiarla.
    if ($errores === [] && $quiereCambiarContrasena) {

        $sentenciaContrasena = DatosPerfil::buscarContrasenaActual($conexion, $cedulaSesion);

        $filaContrasena = $sentenciaContrasena->get_result()->fetch_assoc();
        $sentenciaContrasena->close();

        if (!$filaContrasena || !password_verify($contrasenaActual, $filaContrasena["contrasena_hash"])) {
            $errores[] = "La contraseña actual no es correcta.";
        }
    }

    // Guarda los datos personales.
    if ($errores === []) {
        // Los cambios relacionados comienzan como una única operación.
        // Se confirman con commit; si algo falla, rollback evita un guardado incompleto.
        $conexion->begin_transaction();
        try {

            $sentenciaUsuario = DatosPerfil::modificarDatosPersonales($conexion, $datosPerfil, $cedulaSesion);

            $sentenciaUsuario->close();

            $sentenciaLogin = DatosPerfil::modificarNombreUsuario($conexion, $datosPerfil, $cedulaSesion);

            $sentenciaLogin->close();

            // Reemplaza el teléfono mostrado y conserva los demás teléfonos de la cuenta.

            $sentenciaEliminarTelefonos = DatosPerfil::quitarTelefonoAnterior($conexion, $cedulaSesion, $telefonoOriginal);

            $sentenciaEliminarTelefonos->close();

            // Si el número ya era otro teléfono de la cuenta, se conserva sin duplicarlo.
            $sentenciaTelefono = DatosPerfil::buscarTelefono($conexion, $cedulaSesion, $datosPerfil["telefono"]);
            // Un número ya registrado para esta cuenta no se inserta otra vez.
            // Esto evita que una clave repetida impida guardar el resto del perfil.
            $tieneTelefono = $sentenciaTelefono->get_result()->num_rows > 0;
            $sentenciaTelefono->close();
            if (!$tieneTelefono) {
                $sentenciaTelefono = DatosPerfil::agregarTelefono($conexion, $cedulaSesion, $datosPerfil);
                $sentenciaTelefono->close();
            }

            // Guarda la contraseña nueva convertida en hash.
            if ($quiereCambiarContrasena) {
                // Se obtiene un hash para guardar la contraseña sin conservar el texto original.
                // Al ingresar se utiliza password_verify, no una comparación directa con el hash.
                $contrasenaHash = password_hash($contrasenaNueva, PASSWORD_DEFAULT);

                $sentenciaActualizarContrasena = DatosPerfil::modificarContrasena($conexion, $contrasenaHash, $cedulaSesion);

                $sentenciaActualizarContrasena->close();
            }

            // Solo después de guardar correctamente todas las partes se confirma la operación.
            // Esto deja juntas las filas que deben representar un mismo registro.
            DatosCamposDocumento::guardarCalles($conexion, $cedulaSesion, $callesFormulario["calle1"], $callesFormulario["calle2"]);
            if ($quiereCambiarContrasena) DatosCamposDocumento::cambiarVersionSesion($conexion,$cedulaSesion);
            registrarAuditoria($conexion,"modificar_perfil","Se actualizaron los datos de la cuenta.","usuario",$cedulaSesion);
            $conexion->commit();
            if ($quiereCambiarContrasena) $_SESSION["version_sesion"]++;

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
            // Ante un error se revierten los cambios de esta operación.
            // No se dejan teléfonos, detalles o credenciales guardados a medias.
            $conexion->rollback();
            $errores[] = "No se guardaron los cambios. Revisá el usuario, el correo y el teléfono para evitar datos repetidos.";
        }
    }
}

$conexion->close();

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/perfil.php";
