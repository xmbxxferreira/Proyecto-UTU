<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: contactos de los proveedores y su lista de teléfonos.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_proveedores.php";

$tituloPanel = "Listado de proveedores";
$seccionPanel = "proveedores";
$descripcionPanel = "Consultá los proveedores y modificá sus datos de contacto.";
require_once dirname(__DIR__) . "/config/panel.php";

$textoBusqueda = trim($_GET["busqueda"] ?? "");
$idEditar = (int) ($_POST["id_proveedor"] ?? $_GET["editar"] ?? 0);
$idEliminar = (int) ($_GET["eliminar"] ?? 0);
$proveedorEditar = null;
$proveedorEliminar = null;
$textoTelefonos = "";
$esNuevo = isset($_GET["nuevo"]) || ($_POST["accion"] ?? "") === "agregar";
if ($esNuevo) {
    $proveedorEditar = ["id_proveedor" => 0, "nombre" => "", "correo" => ""];
}

if ($idEditar > 0 && !$esNuevo) {
    $consulta = DatosProveedores::buscarProveedor($conexion, $idEditar);

    $proveedorEditar = $consulta->get_result()->fetch_assoc();
    $consulta->close();

    $consulta = DatosProveedores::listarTelefonos($conexion, $idEditar);

    $resultadoTelefonos = $consulta->get_result();
    $telefonosProveedor = [];
    while ($telefono = $resultadoTelefonos->fetch_assoc()) {
        $telefonosProveedor[] = $telefono["telefono"];
    }
    $consulta->close();
    $textoTelefonos = implode("\n", $telefonosProveedor);
}

// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "eliminar" && $proveedorEditar) {
        // Si el proveedor tiene lotes, la clave foránea impide eliminarlo.
        // Los cambios relacionados comienzan como una única operación.
        // Se confirman con commit; si algo falla, rollback evita un guardado incompleto.
        $conexion->begin_transaction();
        try {
            $consulta = DatosProveedores::quitarTelefonos($conexion, $idEditar);

            $consulta->close();
            $consulta = DatosProveedores::quitarProveedor($conexion, $idEditar);

            $consulta->close();
            // Solo después de guardar correctamente todas las partes se confirma la operación.
            // Esto deja juntas las filas que deben representar un mismo registro.
            $conexion->commit();
            terminarPanel("proveedores.php", "El proveedor y sus teléfonos fueron eliminados.");
        } catch (mysqli_sql_exception $error) {
            // Ante un error se revierten los cambios de esta operación.
            // No se dejan teléfonos, detalles o credenciales guardados a medias.
            $conexion->rollback();
            $errorPanel = "No se pudo eliminar el proveedor. Puede tener lotes de productos relacionados.";
        }
        $idEliminar = $idEditar;
        $proveedorEliminar = $proveedorEditar;
        $proveedorEditar = null;
    } elseif (in_array($accion, ["agregar", "modificar"], true) && $proveedorEditar) {
        $nombreProveedor = trim($_POST["nombre"] ?? "");
        $correoProveedor = trim($_POST["correo"] ?? "");
        $textoTelefonos = trim($_POST["telefonos"] ?? "");
        $proveedorEditar["nombre"] = $nombreProveedor;
        $proveedorEditar["correo"] = $correoProveedor;
        $listaTelefonos = [];

        if ($nombreProveedor === "" || mb_strlen($nombreProveedor) > 100) {
            $errorPanel = "El nombre es obligatorio y admite hasta 100 caracteres.";
        } elseif (!filter_var($correoProveedor, FILTER_VALIDATE_EMAIL) || strlen($correoProveedor) > 150) {
            $errorPanel = "Ingresá un correo válido de hasta 150 caracteres.";
        } elseif (strlen($textoTelefonos) > 5000) {
            $errorPanel = "La lista de teléfonos es demasiado larga.";
        }

        // Cada renglón representa un teléfono independiente.
        // Cada renglón se valida antes de guardarse como teléfono del proveedor.
        // Los números repetidos no deben generar dos filas con la misma clave.
        foreach (preg_split('/\r\n|\r|\n/', $textoTelefonos) as $telefono) {
            $telefono = trim($telefono);
            if ($telefono === "") {
                continue;
            }
            if (!preg_match('/^[0-9+ ()-]{8,20}$/', $telefono)) {
                $errorPanel = "Cada teléfono debe tener entre 8 y 20 caracteres y usar números, espacios, +, - o paréntesis.";
            } elseif (in_array($telefono, $listaTelefonos, true)) {
                $errorPanel = "No repitas el mismo teléfono en la lista.";
            }
            $listaTelefonos[] = $telefono;
        }

        if (!$errorPanel) {
            // Guarda el contacto y sus teléfonos juntos, o no guarda ninguno.
            $conexion->begin_transaction();
            try {
                if ($esNuevo) {
                    $consulta = DatosProveedores::agregarProveedor($conexion, $nombreProveedor, $correoProveedor);

                } else {
                    $consulta = DatosProveedores::modificarProveedor($conexion, $nombreProveedor, $correoProveedor, $idEditar);

                }

                if ($esNuevo) {
                    $idEditar = $conexion->insert_id;
                }
                $consulta->close();
                $consulta = DatosProveedores::quitarTelefonosAnteriores($conexion, $idEditar);

                $consulta->close();

                foreach ($listaTelefonos as $telefono) {
                    $consulta = DatosProveedores::agregarTelefono($conexion, $idEditar, $telefono);

                    $consulta->close();
                }
                $conexion->commit();
                terminarPanel("proveedores.php", "El proveedor se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $conexion->rollback();
                $errorPanel = "No se pudo modificar el proveedor. Revisá que el correo no esté repetido.";
            }
        }
    } else {
        $errorPanel = "El proveedor seleccionado no existe.";
    }
}

if ($idEliminar > 0 && !$proveedorEliminar) {
    $consulta = DatosProveedores::buscarProveedorParaEliminar($conexion, $idEliminar);

    $proveedorEliminar = $consulta->get_result()->fetch_assoc();
    $consulta->close();
}

$resultado = DatosProveedores::listarProveedores($conexion);
$listaProveedores = [];

while ($proveedor = $resultado->fetch_assoc()) {
    $datosBusqueda = strtolower($proveedor["id_proveedor"] . " " . $proveedor["nombre"] . " " . $proveedor["correo"] . " " . $proveedor["telefonos"]);
    if ($textoBusqueda === "" || strpos($datosBusqueda, strtolower($textoBusqueda)) !== false) {
        $listaProveedores[] = $proveedor;
    }
}

$hayVentanaPanel = (bool) $proveedorEditar || (bool) $proveedorEliminar;

// Prepara el listado y los nombres antes de mostrar la página.
$cantidadRegistros = count($listaProveedores); $listaProveedores = paginarListadoPanel($listaProveedores);
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/proveedores.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
