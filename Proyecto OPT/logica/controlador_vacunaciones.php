<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: aplicaciones de vacunas con mascota, lote y profesional responsable.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_vacunaciones.php";

$tituloPanel = "Listado de vacunaciones";
$seccionPanel = "vacunaciones";
$descripcionPanel = "Registrá cada aplicación de una vacuna y el veterinario responsable.";
require_once dirname(__DIR__) . "/config/panel.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
$idSeleccionado = (int) ($_POST["id_vacunacion"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accion = $_POST["accion"] ?? (isset($_GET["eliminar"]) ? "eliminar" : "modificar");
$esNuevo = isset($_GET["nuevo"]) || $accion === "agregar";
// La aplicación relaciona una mascota, un lote existente y un empleado responsable.
// La fecha y el sitio corporal describen esa aplicación concreta, no el catálogo.
$datos = [
    "id_mascota" => "",
    "id_lote_vacuna" => "",
    "cedula_empleado" => "",
    "sitio_corporal" => "",
    "fecha_administracion" => "",
    "hora_administracion" => ""
];
$hayRegistro = false;

// La ficha clínica puede dejar seleccionada la mascota, sin duplicar su registro.
if ($esNuevo && isset($_GET["mascota"])) {
    $idOrigen = (int) $_GET["mascota"];
    $consulta = DatosVacunaciones::buscarMascotaOrigen($conexion, $idOrigen);

    if ($consulta->get_result()->num_rows === 1) {
        $datos["id_mascota"] = (string) $idOrigen;
    }
    $consulta->close();
}
if ($esNuevo && $_SERVER["REQUEST_METHOD"] === "GET") {
    $datos["cedula_empleado"] = $cedulaSesion;
}

// Los selectores muestran solamente registros existentes.
$listaMascotas = DatosVacunaciones::listarMascotas($conexion)->fetch_all(MYSQLI_ASSOC);
$listaLotes = DatosVacunaciones::listarLotes($conexion)->fetch_all(MYSQLI_ASSOC);
$listaEmpleados = DatosVacunaciones::listarVeterinarios($conexion)->fetch_all(MYSQLI_ASSOC);

// Busca el registro por su clave antes de permitir cambios.
if ($idSeleccionado > 0 && !$esNuevo) {
    $consulta = DatosVacunaciones::buscarVacunacion($conexion, $idSeleccionado);

    $fila = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    if ($fila) {
        $datos = $fila;
        $hayRegistro = true;
    } else {
        $errorPanel = "El registro ya no existe.";
    }
}

// Alta, modificación y baja usan POST y verifican el formulario.
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    if ($accion === "eliminar" && $hayRegistro) {
        if (eliminarRegistroPanel("vacunacion", "id_vacunacion", $idSeleccionado)) {
            terminarPanel("vacunaciones.php", "El registro se eliminó correctamente.");
        }
    } elseif (in_array($accion, ["agregar", "modificar"], true) && ($esNuevo || $hayRegistro)) {
        foreach (["id_mascota", "id_lote_vacuna", "cedula_empleado", "sitio_corporal", "fecha_administracion", "hora_administracion"] as $campo) {
            $datos[$campo] = trim($_POST[$campo] ?? "");
        }

        if (!in_array($datos["id_mascota"], array_map("strval", array_column($listaMascotas, "id_mascota")), true)) {
            $errorPanel = "Seleccioná un valor registrado en mascota.";
        }
        if (!in_array($datos["id_lote_vacuna"], array_map("strval", array_column($listaLotes, "id_lote_vacuna")), true)) {
            $errorPanel = "Seleccioná un valor registrado en lote de vacuna.";
        }
        if (!in_array($datos["cedula_empleado"], array_map("strval", array_column($listaEmpleados, "cedula_empleado")), true)) {
            $errorPanel = "Seleccioná un valor registrado en veterinario responsable.";
        }
        if ($datos["sitio_corporal"] === "" || mb_strlen($datos["sitio_corporal"]) > 80) {
            $errorPanel = "Sitio corporal: completá un valor de hasta 80 caracteres.";
        }
        if (!fechaValidaPanel($datos["fecha_administracion"])) {
            $errorPanel = "Fecha de administración: ingresá un valor válido.";
        }
        if (!fechaValidaPanel($datos["hora_administracion"], "H:i")) {
            $errorPanel = "Hora de administración: ingresá un valor válido.";
        }
        if ($errorPanel === "") {
            $consulta = DatosVacunaciones::buscarFechasDelLoteYPaciente($conexion, $datos);

            $fechas = $consulta->get_result()->fetch_assoc();
            $consulta->close();
            if (!$fechas || $datos["fecha_administracion"] < $fechas["fecha_nacimiento"] || $datos["fecha_administracion"] . " " . $datos["hora_administracion"] > date("Y-m-d H:i")) {
                $errorPanel = "La aplicación no puede ser anterior al nacimiento ni estar en una fecha u hora futura.";
            } elseif ($datos["fecha_administracion"] > $fechas["fecha_vencimiento"]) {
                agregarAdvertenciaPanel("La aplicación indicada es posterior al vencimiento del lote. Se permite registrar el antecedente, pero revisá este dato: no autoriza usar una vacuna vencida.");
            }
        }

        if ($errorPanel === "") {

            try {
                if ($esNuevo) {
                    $consulta = DatosVacunaciones::agregarVacunacion($conexion, $datos);

                } else {
                    $consulta = DatosVacunaciones::modificarVacunacion($conexion, $datos, $idSeleccionado);

                }

                $consulta->close();
                terminarPanel("vacunaciones.php", "El registro se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $errorPanel = "No se pudo guardar. Revisá que los datos no estén repetidos y que sus relaciones existan.";
            }
        }
    } else {
        $errorPanel = "La operación seleccionada no es válida.";
    }
}

// Aplica la búsqueda con el mismo recorrido utilizado en el listado de usuarios.
$listaRegistros = [];
$resultado = DatosVacunaciones::listarVacunaciones($conexion);

while ($fila = $resultado->fetch_assoc()) {
    $datosBusqueda = mb_strtolower(implode(" ", array_map("strval", $fila)));
    if ($textoBusqueda === "" || strpos($datosBusqueda, mb_strtolower($textoBusqueda)) !== false) {
        $listaRegistros[] = $fila;
    }
}

$hayVentanaPanel = $esNuevo || $hayRegistro;

// Prepara el listado y los nombres antes de mostrar la página.
$cantidadRegistros = count($listaRegistros); $listaRegistros = paginarListadoPanel($listaRegistros);
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/vacunaciones.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
