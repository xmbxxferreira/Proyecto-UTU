<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: pacientes y relación de cada mascota con su cliente responsable.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_mascotas.php";

$tituloPanel = "Listado de mascotas";
$seccionPanel = "mascotas";
$descripcionPanel = "Consultá los pacientes registrados y modificá sus datos.";
require_once dirname(__DIR__) . "/config/panel.php";

// Obtiene la mascota seleccionada sin aceptar identificadores negativos.
$idMascota = (int) ($_POST["id_mascota"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accion = $_POST["accion"] ?? "";
$mascotaSeleccionada = null;
$esNuevo = isset($_GET["nuevo"]) || $accion === "agregar";
if ($esNuevo) {
    $mascotaSeleccionada = ["id_mascota" => 0, "cedula_cliente" => "", "id_microchip" => "", "nombre" => "", "raza" => "", "color" => "", "peso" => "", "tipo" => "", "sexo" => "", "fecha_nacimiento" => ""];
    $mascotaSeleccionada["cedula_cliente"] = trim($_GET["cliente"] ?? "");
}

if ($idMascota > 0 && !$esNuevo) {
    $consulta = DatosMascotas::buscarMascota($conexion, $idMascota);

    $mascotaSeleccionada = $consulta->get_result()->fetch_assoc();
    $consulta->close();

    if (!$mascotaSeleccionada) {
        $errorPanel = "No se encontró la mascota seleccionada.";
    }
}

// Comprueba los datos antes de modificar o eliminar una mascota.
// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel() && $mascotaSeleccionada) {
    if ($accion === "eliminar") {
        if (eliminarRegistroPanel("mascota", "id_mascota", $idMascota)) {
            terminarPanel("mascotas.php", "La mascota fue eliminada.");
        }
    }

    if (in_array($accion, ["modificar", "agregar"], true)) {
        $cedulaCliente = trim($_POST["cedula_cliente"] ?? "");
        $microchip = trim($_POST["id_microchip"] ?? "");
        $nombre = trim($_POST["nombre"] ?? "");
        $raza = trim($_POST["raza"] ?? "");
        $color = trim($_POST["color"] ?? "");
        $peso = trim($_POST["peso"] ?? "");
        $tipo = trim($_POST["tipo"] ?? "");
        $sexo = trim($_POST["sexo"] ?? "");
        $fechaNacimiento = trim($_POST["fecha_nacimiento"] ?? "");
        $fecha = DateTime::createFromFormat("!Y-m-d", $fechaNacimiento);

        // Conserva la coherencia de las citas y de las fechas clínicas existentes.
        // Un paciente con atenciones no cambia de dueño sin comprobar sus relaciones.
        // Se conserva la coherencia entre mascota, citas, servicios y cliente.
        if (!$esNuevo && $cedulaCliente !== $mascotaSeleccionada["cedula_cliente"]) {
            $consulta = DatosMascotas::buscarAtencionesVinculadas($conexion, $idMascota);

            if ($consulta->get_result()->num_rows > 0) {
                $errorPanel = "No se puede cambiar el responsable de una mascota con citas o servicios registrados.";
            }
            $consulta->close();
        }
        if (!$esNuevo) {
            $consulta = DatosMascotas::buscarAntecedentesAnteriores($conexion, $idMascota, $fechaNacimiento);

            if ($consulta->get_result()->num_rows > 0) {
                $errorPanel = "El nacimiento no puede ser posterior a los antecedentes, vacunaciones o servicios registrados.";
            }
            $consulta->close();
        }

        if ($nombre === "" || $raza === "" || $color === "" || $tipo === "" || $sexo === "") {
            $errorPanel = "Completá todos los datos obligatorios.";
        } elseif (mb_strlen($nombre) > 50 || mb_strlen($raza) > 50 || mb_strlen($color) > 40 || mb_strlen($tipo) > 40 || mb_strlen($sexo) > 20 || mb_strlen($microchip) > 30) {
            $errorPanel = "Uno de los datos supera la cantidad de caracteres permitida.";
        } elseif (!is_numeric($peso) || (float) $peso < 0 || (float) $peso > 9999.99) {
            $errorPanel = "Ingresá un peso válido en kilogramos.";
        } elseif (!$fecha || $fecha->format("Y-m-d") !== $fechaNacimiento || $fechaNacimiento > date("Y-m-d")) {
            $errorPanel = "Ingresá una fecha de nacimiento válida, que no sea futura.";
        } else {
            $consulta = DatosMascotas::buscarCliente($conexion, $cedulaCliente);

            $clienteExiste = $consulta->get_result()->fetch_assoc();
            $consulta->close();

            if (!$clienteExiste) {
                $errorPanel = "Seleccioná un cliente registrado.";
            }
        }

        // Conserva los valores escritos si es necesario corregir el formulario.
        $mascotaSeleccionada = [
            "id_mascota" => $idMascota,
            "cedula_cliente" => $cedulaCliente,
            "id_microchip" => $microchip,
            "nombre" => $nombre,
            "raza" => $raza,
            "color" => $color,
            "peso" => $peso,
            "tipo" => $tipo,
            "sexo" => $sexo,
            "fecha_nacimiento" => $fechaNacimiento
        ];

        if ($errorPanel === "") {
            // La ausencia de microchip se guarda como NULL, no como una cadena vacía repetida.
            // Así varias mascotas pueden no tener chip sin compartir un identificador real.
            $microchip = $microchip === "" ? null : $microchip;
            $peso = (float) $peso;
            try {
                if ($esNuevo) {
                    $consulta = DatosMascotas::agregarMascota($conexion, $cedulaCliente, $microchip, $nombre, $raza, $color, $peso, $tipo, $sexo, $fechaNacimiento);
                } else {
                    $consulta = DatosMascotas::modificarMascota($conexion, $cedulaCliente, $microchip, $nombre, $raza, $color, $peso, $tipo, $sexo, $fechaNacimiento, $idMascota);
                }
                $consulta->close();
                terminarPanel("mascotas.php", "La mascota se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $errorPanel = $error->getCode() === 1062
                ? "Ese microchip ya pertenece a otra mascota."
                : "No se pudieron guardar los cambios de la mascota.";
            }
        }
    }
}

// Consulta los clientes disponibles para asignar el responsable de la mascota.
$clientes = [];
$resultado = DatosMascotas::listarClientes($conexion);

while ($fila = $resultado->fetch_assoc()) {
    $clientes[] = $fila;
}

// Aplica la búsqueda sobre los datos de la mascota y de su responsable.
$textoBusqueda = trim($_GET["busqueda"] ?? "");
$mascotas = [];
$resultado = DatosMascotas::listarMascotas($conexion);

while ($fila = $resultado->fetch_assoc()) {
    $datosBusqueda = mb_strtolower($fila["id_mascota"] . " " . $fila["nombre"] . " " . $fila["tipo"] . " " . $fila["raza"] . " " . $fila["id_microchip"] . " " . $fila["cedula_cliente"] . " " . $fila["nombre_cliente"] . " " . $fila["apellido_cliente"]);

    if ($textoBusqueda === "" || strpos($datosBusqueda, mb_strtolower($textoBusqueda)) !== false) {
        $mascotas[] = $fila;
    }
}

$tieneModalEliminar = isset($_GET["eliminar"]) || $accion === "eliminar";
$hayVentanaPanel = (bool) $mascotaSeleccionada || $tieneModalEliminar;

// Prepara el listado y los nombres antes de mostrar la página.
$cantidadRegistros = count($mascotas); $mascotas = paginarListadoPanel($mascotas);
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/mascotas.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
