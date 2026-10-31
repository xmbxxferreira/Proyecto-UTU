<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: historia de cada paciente y sus antecedentes clínicos separados.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_historias_clinicas.php";

$tituloPanel = "Historias clínicas";
$seccionPanel = "historias";
$descripcionPanel = "Consultá y actualizá la información clínica de cada mascota.";
require_once dirname(__DIR__) . "/config/panel.php";

$idMascota = (int) ($_POST["id_mascota"] ?? $_GET["editar"] ?? 0);
$textoBusqueda = trim($_GET["busqueda"] ?? "");
$mascota = null;
$historia = null;

// La historia siempre corresponde a una mascota registrada.
if ($idMascota > 0) {
    $consulta = DatosHistoriasClinicas::buscarPaciente($conexion, $idMascota);

    $mascota = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    $consulta = DatosHistoriasClinicas::buscarHistoria($conexion, $idMascota);

    $historia = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    if (!$mascota) {
        $errorPanel = "La mascota seleccionada no existe.";
    }
}

// Cada antecedente se guarda por separado, conservando su identificador.
$historiaBaja=$idMascota>0 && DatosHistoriasClinicas::estaDadaDeBaja($conexion,$idMascota);
if ($historiaBaja) $errorPanel="La historia está dada de baja. El administrador puede reactivarla desde Registros dados de baja para conservar sus antecedentes.";
// Las alergias, condiciones y cirugías pasadas tienen registros independientes.
// La lista fija define qué tabla, clave y campo corresponden a cada antecedente.
$secciones = [
    "alergia" => ["tabla" => "mascota_alergia", "clave" => "id_alergia", "campo" => "alergia", "titulo" => "Alergias"],
    "condicion" => ["tabla" => "mascota_condicion", "clave" => "id_condicion", "campo" => "condicion", "titulo" => "Condiciones y enfermedades"],
    "cirugia" => ["tabla" => "antecedente_cirugia", "clave" => "id_antecedente", "campo" => "tipo_cirugia", "titulo" => "Antecedentes quirúrgicos"]
];

// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel() && $mascota && !$historiaBaja) {
    $accion = $_POST["accion"] ?? "";
    $categoria = $_POST["categoria"] ?? "";
    // Este identificador distingue un antecedente existente de uno nuevo.
    // También se comprueba que ese antecedente pertenezca al paciente abierto.
    $idRegistro = (int) ($_POST["id_registro"] ?? 0);

    if ($accion === "guardar_historia") {
        $tieneCastrado = $_POST["tiene_castrado"] ?? "";
        if (!in_array($tieneCastrado, ["0", "1"], true)) {
            $errorPanel = "Seleccioná si la mascota está castrada.";
        } else {
            if ($historia) {
                $consulta = DatosHistoriasClinicas::modificarCastracion($conexion, $tieneCastrado, $idMascota);
            } else {
                $consulta = DatosHistoriasClinicas::agregarHistoriaConCastracion($conexion, $tieneCastrado, $idMascota);
            }

            terminarPanel("historias_clinicas.php?editar=" . $idMascota, "La historia clínica se guardó correctamente.");
        }
    } elseif ($accion === "eliminar_historia") {
        // No borra antecedentes, vacunaciones ni servicios junto con la historia.
        $consulta = DatosHistoriasClinicas::contarAntecedentes($conexion, $idMascota);

        $cantidad = $consulta->get_result()->fetch_assoc()["cantidad"];
        $consulta->close();
        if (($_POST["confirmar"] ?? "") !== "si") {
            $errorPanel = "Confirmá la eliminación de la historia.";
        } elseif (eliminarRegistroPanel("historia_clinica", "id_mascota", $idMascota)) {
            terminarPanel("historias_clinicas.php", "La historia clínica se eliminó. La mascota se conserva.");
        }
    } elseif (isset($secciones[$categoria]) && in_array($accion, ["guardar_registro", "eliminar_registro"], true)) {
        $seccion = $secciones[$categoria];
        $tabla = $seccion["tabla"];
        $clave = $seccion["clave"];
        $campo = $seccion["campo"];
        $registroExiste = $idRegistro === 0;

        if ($idRegistro > 0) {
            $consulta = DatosHistoriasClinicas::buscarRegistroDelPaciente($conexion, $clave, $tabla, $idRegistro, $idMascota);

            $registroExiste = $consulta->get_result()->num_rows === 1;
            $consulta->close();
        }

        if (!$registroExiste) {
            $errorPanel = "El antecedente no pertenece a esta mascota.";
        } elseif ($accion === "eliminar_registro" && $idRegistro > 0) {
            if (($_POST["confirmar"] ?? "") !== "si") {
                $errorPanel = "Confirmá la eliminación desde la ventana correspondiente.";
            } elseif (eliminarRegistroPanel($tabla, $clave, $idRegistro)) {
                terminarPanel("historias_clinicas.php?editar=" . $idMascota, "El antecedente se eliminó correctamente.");
            }
        } elseif ($accion === "guardar_registro") {
            $descripcion = trim($_POST["descripcion"] ?? "");
            $observacion = trim($_POST["observacion"] ?? "");
            $fechaCirugia = trim($_POST["fecha_cirugia"] ?? "");
            if ($descripcion === "" || mb_strlen($descripcion) > 100 || mb_strlen($observacion) > 255) {
                $errorPanel = "La descripción es obligatoria (hasta 100 caracteres) y la observación admite 255.";
            } elseif ($categoria === "cirugia" && $fechaCirugia !== "" && (!fechaValidaPanel($fechaCirugia) || $fechaCirugia > date("Y-m-d") || $fechaCirugia < $mascota["fecha_nacimiento"])) {
                $errorPanel = "La fecha de la cirugía debe ser válida y estar entre el nacimiento y hoy.";
            }

            if ($errorPanel === "") {
                $observacion = $observacion === "" ? null : $observacion;
                $fechaCirugia = $fechaCirugia === "" ? null : $fechaCirugia;
                // Los cambios relacionados comienzan como una única operación.
                // Se confirman con commit; si algo falla, rollback evita un guardado incompleto.
                $conexion->begin_transaction();
                try {
                    if (!$historia) {
                        $consulta = DatosHistoriasClinicas::agregarHistoria($conexion, $idMascota);

                    }
                    if ($categoria === "cirugia") {
                        if ($idRegistro === 0) {
                            $consulta = DatosHistoriasClinicas::agregarCirugiaPasada($conexion, $descripcion, $observacion, $fechaCirugia, $idMascota);

                        } else {
                            $consulta = DatosHistoriasClinicas::modificarCirugiaPasada($conexion, $descripcion, $observacion, $fechaCirugia, $idRegistro, $idMascota);

                        }
                    } elseif ($idRegistro === 0) {
                        $consulta = DatosHistoriasClinicas::agregarAntecedente($conexion, $tabla, $campo, $descripcion, $observacion, $idMascota);

                    } else {
                        $consulta = DatosHistoriasClinicas::modificarAntecedente($conexion, $tabla, $campo, $clave, $descripcion, $observacion, $idRegistro, $idMascota);

                    }

                    $consulta->close();
                    // Solo después de guardar correctamente todas las partes se confirma la operación.
                    // Esto deja juntas las filas que deben representar un mismo registro.
                    $conexion->commit();
                    terminarPanel("historias_clinicas.php?editar=" . $idMascota, "El antecedente se guardó correctamente.");
                } catch (mysqli_sql_exception $error) {
                    // Ante un error se revierten los cambios de esta operación.
                    // No se dejan teléfonos, detalles o credenciales guardados a medias.
                    $conexion->rollback();
                    $errorPanel = "No se guardó el antecedente. Revisá que no esté repetido.";
                }
            }
        }
    } else {
        $errorPanel = "La operación seleccionada no es válida.";
    }
}

$listaHistorias = [];
$resultado = DatosHistoriasClinicas::listarHistorias($conexion);
while ($fila = $resultado->fetch_assoc()) {
    if ($textoBusqueda === "" || strpos(mb_strtolower(implode(" ", array_map("strval", $fila))), mb_strtolower($textoBusqueda)) !== false) {
        $listaHistorias[] = $fila;
    }
}

$datosSecciones = [];
$vacunaciones = [];
$servicios = [];
if ($mascota) {
    foreach ($secciones as $categoriaSeccion => $seccion) {
        $consulta = DatosHistoriasClinicas::listarAntecedentes($conexion, $seccion, $idMascota);

        $datosSecciones[$categoriaSeccion] = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        $consulta->close();
    }
    $consulta = DatosHistoriasClinicas::listarVacunaciones($conexion, $idMascota);

    $vacunaciones = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
    $consulta->close();
    $consulta = DatosHistoriasClinicas::listarCirugiasRealizadas($conexion, $idMascota);

    $servicios = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
    $consulta->close();
    // Obtiene todas las atenciones sin limitar el texto a una concatenación SQL.
    foreach ($servicios as $indice => $servicio) {
        $consulta = DatosHistoriasClinicas::listarAtencionesCirugia($conexion, $servicio);

        $filasAtenciones = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        $servicios[$indice]["atenciones"] = implode("; ", array_column($filasAtenciones, "atencion_realizada"));
        $consulta->close();
    }
}

$hayVentanaPanel = (bool) $mascota;

// Prepara el listado y los nombres antes de mostrar la página.
$cantidadRegistros = count($listaHistorias); $listaHistorias = paginarListadoPanel($listaHistorias);
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/historias_clinicas.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
