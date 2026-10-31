<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: listado de cuentas, filtros, permisos y bajas de usuarios.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_panel_control.php";

$tituloPanel = "Listado de usuarios";
$seccionPanel = "usuarios";
$descripcionPanel = "Consultá las cuentas registradas, modificá sus datos y administrá sus permisos.";
require_once dirname(__DIR__) . "/config/panel.php";

// La baja requiere confirmación y no elimina registros clínicos ni facturas.
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    $cedulaEliminar = trim($_POST["cedula"] ?? "");

    // La baja se valida en el servidor y no se produce por abrir un enlace GET.
    // La cuenta que se está utilizando tampoco puede eliminarse a sí misma.
    if (($_POST["accion"] ?? "") !== "eliminar" || !preg_match("/^\d{7,8}$/", $cedulaEliminar)) {
        $errorPanel = "El usuario seleccionado no es válido.";
    } elseif ($cedulaEliminar === $cedulaSesion) {
        $errorPanel = "No podés eliminar tu propia cuenta mientras estás usándola.";
    } else {
        $sentenciaExiste = DatosPanelControl::buscarUsuario($conexion, $cedulaEliminar);

        $hayUsuario = $sentenciaExiste->get_result()->num_rows === 1;
        $sentenciaExiste->close();

        if (!$hayUsuario) {
            $errorPanel = "El usuario ya no existe.";
        } else {
            // Si falla una baja relacionada, se deshacen todas las bajas de la cuenta.
            // Los cambios relacionados comienzan como una única operación.
            // Se confirman con commit; si algo falla, rollback evita un guardado incompleto.
            $conexion->begin_transaction();

            try {
                foreach (["cliente" => "cedula_cliente", "empleado" => "cedula_empleado", "usuario_telefono" => "cedula_usuario", "login" => "cedula_usuario"] as $tabla => $campo) {
                    $sentenciaEliminar = DatosPanelControl::quitarDatosDependientes($conexion, $tabla, $campo, $cedulaEliminar);

                    $sentenciaEliminar->close();
                }

                $sentenciaEliminar = DatosPanelControl::quitarUsuario($conexion, $cedulaEliminar);

                $hayEliminacion = $sentenciaEliminar->affected_rows === 1;
                $sentenciaEliminar->close();

                if ($hayEliminacion) {
                    // Solo después de guardar correctamente todas las partes se confirma la operación.
                    // Esto deja juntas las filas que deben representar un mismo registro.
                    $conexion->commit();
                    terminarPanel("panel_control.php", "El usuario se dio de baja. Sus datos e historiales se conservaron.");
                }

                // Ante un error se revierten los cambios de esta operación.
                // No se dejan teléfonos, detalles o credenciales guardados a medias.
                $conexion->rollback();
                $errorPanel = "El usuario ya no existe.";
            } catch (mysqli_sql_exception $error) {
                $conexion->rollback();
                $errorPanel = "No se puede eliminar este usuario: tiene mascotas, citas, servicios, vacunaciones o facturas relacionados.";
            }
        }
    }
}

// Recibe los valores de los filtros.
$textoBusqueda = trim($_GET["busqueda"] ?? "");
$rolSeleccionado = trim($_GET["rol"] ?? "");
$cargosDisponibles = ["Veterinario", "Peluquero", "Recepcionista", "Administrador"];
foreach (DatosPanelControl::listarCargos($conexion) as $filaCargo) {
    if (!in_array($filaCargo["cargo"], $cargosDisponibles, true)) $cargosDisponibles[] = $filaCargo["cargo"];
}
// Se aceptan solamente roles y cargos conocidos para filtrar el listado.
// Un filtro no debe convertirse en una instrucción SQL escrita por el visitante.
$rolesPermitidos = array_merge(["", "cliente", "empleado", "administrador"], $cargosDisponibles);

if (!in_array($rolSeleccionado, $rolesPermitidos)) {
    $rolSeleccionado = "";
}

// Obtiene todos los usuarios registrados.

$resultadoUsuarios = DatosPanelControl::listarUsuarios($conexion, $rolPanel !== "administrador");
$listaUsuarios = [];

while ($filaUsuario = $resultadoUsuarios->fetch_assoc()) {
    $rolUsuario = $filaUsuario["permiso"] ?: "cliente";

    if ($rolUsuario === null || $rolUsuario === "") {
        $rolUsuario = "cliente";
    }

    $listaUsuarios[] = [
        "cedula" => $filaUsuario["cedula"],
        "nombre_completo" => $filaUsuario["nombre"] . " " . $filaUsuario["apellido"],
        "nombre_usuario" => $filaUsuario["nombre_usuario"],
        "correo" => $filaUsuario["correo"],
        "rol" => $rolUsuario,
        "tipo" => $filaUsuario["cedula_empleado"] !== null ? "empleado" : "cliente",
        "cargo" => $filaUsuario["cargo"] ?? ""
    ];
}

// Aplica la búsqueda y el filtro de rol.
$listaUsuariosFiltrados = [];

foreach ($listaUsuarios as $usuario) {
    $datosUsuario = strtolower(
        $usuario["cedula"] . " " .
        $usuario["nombre_completo"] . " " .
        $usuario["nombre_usuario"] . " " .
        $usuario["correo"] . " " . $usuario["cargo"]
    );

    $coincideBusqueda = $textoBusqueda === ""
    || strpos($datosUsuario, strtolower($textoBusqueda)) !== false;
    $coincideRol = $rolSeleccionado === ""
    || ($rolSeleccionado === "cliente" && $usuario["tipo"] === "cliente")
    || ($rolSeleccionado === "empleado" && $usuario["tipo"] === "empleado")
    || ($rolSeleccionado === "administrador" && $usuario["rol"] === "administrador")
    || ($usuario["tipo"] === "empleado" && $usuario["cargo"] === $rolSeleccionado);

    if ($coincideBusqueda && $coincideRol) {
        $listaUsuariosFiltrados[] = $usuario;
    }
}

$hayFiltros = $textoBusqueda !== "" || $rolSeleccionado !== "";
$usuarioEliminar = null;
$cedulaSeleccionada = $_GET["eliminar"] ?? "";

foreach ($listaUsuarios as $usuario) {
    if ($usuario["cedula"] === $cedulaSeleccionada) {
        $usuarioEliminar = $usuario;
    }
}

// Prepara el listado y los nombres antes de mostrar la página.
$cantidadRegistros = count($listaUsuariosFiltrados); $listaUsuariosFiltrados = paginarListadoPanel($listaUsuariosFiltrados);
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/panel_control.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
