<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: atenciones realizadas y atributos propios de cada tipo de servicio.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

// Capa lógica: recibe formularios, valida permisos y prepara la vista.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
require_once dirname(__DIR__) . "/datos/datos_servicios.php";
require_once dirname(__DIR__) . "/datos/datos_campos_documento.php";

$tituloPanel = "Listado de servicios";
$seccionPanel = "servicios";
$descripcionPanel = "Registrá la atención realizada a cada mascota, con o sin cita previa.";
require_once dirname(__DIR__) . "/config/panel.php";

$idServicio = (int) ($_POST["id_servicio"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accion = $_POST["accion"] ?? (isset($_GET["eliminar"]) ? "eliminar" : "modificar");
$esNuevo = isset($_GET["nuevo"]) || $accion === "agregar";
$textoBusqueda = trim($_GET["busqueda"] ?? "");
$datos = ["estado_servicio" => "Finalizado", "cedula_cliente" => "", "id_mascota" => "", "id_cita" => "", "cedula_empleado" => $cedulaSesion, "precio" => "", "fecha_realizacion" => date("Y-m-d"), "duracion_minutos" => "", "observacion" => "", "tipo_servicio" => "", "tipo_consulta" => "", "tipo_cirugia" => "", "fecha_hora_ingreso" => "", "fecha_hora_salida" => "", "estado_estadia" => "", "cantidad_animales" => "", "espacios_disponibles" => "", "alergias_observadas" => "", "ansioso" => "0", "descubrimientos" => "", "atenciones" => ""];
$hayServicio = false;
// Esta lista fija relaciona los tipos permitidos con sus tablas de especialización.
// El nombre de la tabla no se toma libremente de un campo recibido.
$tiposServicio = ["consulta" => "s_consulta", "guarderia" => "s_guarderia", "acicalamiento" => "s_acicalamiento", "cirugia" => "s_cirugia"];
$tipoOriginal = "";
$etiquetasServicio = ["consulta" => "Consulta", "guarderia" => "Guardería", "acicalamiento" => "Acicalamiento", "cirugia" => "Cirugía"];
$etiquetasServicio=array_intersect_key($etiquetasServicio,array_flip(tiposServiciosPermitidos($rolPanel)));
if ($esNuevo && $_SERVER["REQUEST_METHOD"] === "GET") {
    $datos["tipo_servicio"] = isset($tiposServicio[$_GET["tipo"] ?? ""]) ? $_GET["tipo"] : "";
    $datos["id_cita"] = (int) ($_GET["cita"] ?? 0) ?: "";
    $datos["cedula_cliente"] = trim($_GET["cliente"] ?? "");
}

// Carga el servicio y sus atributos específicos desde las tablas correspondientes.
if ($idServicio > 0 && !$esNuevo) {
    $consulta = DatosServicios::buscarServicio($conexion, $idServicio);

    $servicio = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    if ($servicio) {
        $hayServicio = true;
        $datos = array_merge($datos, $servicio);
        $datos["cedula_cliente"] = (string) DatosServicios::buscarClienteDeMascota($conexion, $servicio)->fetch_row()[0];
        foreach ($tiposServicio as $tipo => $tabla) {
            $consulta = DatosServicios::buscarEspecializacion($conexion, $tabla, $idServicio);

            $especializacion = $consulta->get_result()->fetch_assoc();
            $consulta->close();
            if ($especializacion) {
                if ($tipoOriginal !== "") {
                    $errorPanel = "El servicio tiene más de un tipo. Revisá sus datos antes de editarlo.";
                }
                $tipoOriginal = $tipo;
                $datos = array_merge($datos, $especializacion);
            }
        }
        $datos["tipo_servicio"] = $tipoOriginal;
        comprobarTipoServicioPanel($tipoOriginal);
        $consulta = DatosServicios::listarAtenciones($conexion, $idServicio);

        $resultado = $consulta->get_result();
        $atenciones = [];
        while ($fila = $resultado->fetch_assoc()) {
            $atenciones[] = $fila["atencion_realizada"];
        }
        $datos["atenciones"] = implode("\n", $atenciones);
        $consulta->close();
    } else {
        $errorPanel = "El servicio ya no existe.";
    }
}

// POST identifica el envío de un formulario; abrir la página no debe guardar cambios.
// Las condiciones siguientes deciden si la solicitud tiene datos y permisos válidos.
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel() && ($esNuevo || $hayServicio)) {
    if ($accion === "eliminar") {
        // La baja completa incluye sus atenciones y su especialización, pero no una factura.
        if (($_POST["confirmar"] ?? "") !== "si") {
            $errorPanel = "Confirmá la eliminación completa del servicio.";
        } else {
            // Los cambios relacionados comienzan como una única operación.
            // Se confirman con commit; si algo falla, rollback evita un guardado incompleto.
            $conexion->begin_transaction();
            try {
                // La baja lógica conserva todos los registros del servicio.
                $consulta = DatosServicios::quitarServicio($conexion, $idServicio);

                $hayBaja = $consulta->affected_rows === 1;
                $consulta->close();
                if (!$hayBaja) {
                    // Ante un error se revierten los cambios de esta operación.
                    // No se dejan teléfonos, detalles o credenciales guardados a medias.
                    $conexion->rollback();
                    $errorPanel = "El servicio ya no existe.";
                } else {
                    // Solo después de guardar correctamente todas las partes se confirma la operación.
                    // Esto deja juntas las filas que deben representar un mismo registro.
                    $conexion->commit();
                    terminarPanel("servicios.php", "El servicio y sus atenciones se eliminaron.");
                }
            } catch (mysqli_sql_exception $error) {
                $conexion->rollback();
                $errorPanel = "No se eliminó el servicio porque tiene una factura relacionada.";
            }
        }
    } elseif (in_array($accion, ["agregar", "modificar"], true)) {
        $idCitaOriginal = (int) $datos["id_cita"];
        $idMascotaOriginal = (int) $datos["id_mascota"];
        foreach ($datos as $campo => $valor) {
            if ($campo !== "id_servicio") {
                $datos[$campo] = trim($_POST[$campo] ?? "");
            }
        }
        $tipo = $datos["tipo_servicio"];
        comprobarTipoServicioPanel($tipo);
        $datos["ansioso"] = ($_POST["ansioso"] ?? "0") === "1" ? 1 : 0;
        if (!in_array($datos["estado_servicio"], ["En curso", "Finalizado"], true)) {
            $errorPanel = "Seleccioná En curso o Finalizado.";
        }
        if ($tipo === "guarderia") {
            $datos["estado_servicio"] = $datos["estado_estadia"] === "Finalizada" ? "Finalizado" : "En curso";
            if ($datos["estado_servicio"] === "Finalizado" && ($datos["fecha_hora_salida"] === "" || $datos["fecha_hora_salida"] > date("Y-m-d\TH:i"))) {
                $errorPanel = "Para finalizar la guardería, registrá la fecha y hora de salida, sin fechas futuras.";
            }
        }
        if (!$esNuevo && $datos["estado_servicio"] !== "Finalizado") {
            $facturado = DatosServicios::buscarFacturaDelServicio($conexion, $idServicio)->num_rows > 0;
            if ($facturado) $errorPanel = "Un servicio facturado debe permanecer finalizado.";
        }
        // Las atenciones escritas en distintos renglones se guardan como registros separados.
        // Se puede conservar más de una atención sin agregar columnas numeradas.
        $atenciones = array_filter(array_map("trim", preg_split('/\r\n|\r|\n/', $datos["atenciones"])));

        if (!isset($tiposServicio[$tipo]) || (!$esNuevo && $tipo !== $tipoOriginal)) {
            $errorPanel = "Seleccioná un tipo válido. El tipo de un servicio registrado no se cambia.";
        } elseif ($datos["id_cita"] !== "" && !preg_match('/^[1-9]\d{0,8}$/', $datos["id_cita"])) {
            $errorPanel = "Seleccioná una cita válida o dejá Sin cita previa.";
        } elseif (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $datos["precio"]) || !preg_match('/^\d{1,9}$/', $datos["duracion_minutos"])) {
            $errorPanel = "Ingresá un precio válido y una duración entera en minutos.";
        } elseif (!fechaValidaPanel($datos["fecha_realizacion"]) || $datos["fecha_realizacion"] > date("Y-m-d") || mb_strlen($datos["observacion"]) > 255) {
            $errorPanel = "Revisá la fecha de realización y la observación (hasta 255 caracteres).";
        } elseif (!esEmpleadoResponsablePanel($datos["cedula_empleado"], $tipo)) {
            $errorPanel = "Seleccioná un profesional con el cargo correspondiente al servicio.";
        }
        foreach ($atenciones as $atencion) {
            if (mb_strlen($atencion) > 200) {
                $errorPanel = "Cada atención admite hasta 200 caracteres.";
            }
        }
        if (count($atenciones) !== count(array_unique($atenciones)) || strlen($datos["atenciones"]) > 20000) {
            $errorPanel = "No repitas atenciones ni superes el tamaño permitido.";
        }
        if ($tipo === "consulta" && ($datos["tipo_consulta"] === "" || mb_strlen($datos["tipo_consulta"]) > 80)) {
            $errorPanel = "Completá el tipo de consulta (hasta 80 caracteres).";
        }
        if ($tipo === "cirugia" && ($datos["tipo_cirugia"] === "" || mb_strlen($datos["tipo_cirugia"]) > 100)) {
            $errorPanel = "Completá el tipo de cirugía (hasta 100 caracteres).";
        }
        if ($tipo === "acicalamiento" && (mb_strlen($datos["alergias_observadas"]) > 200 || mb_strlen($datos["descubrimientos"]) > 255)) {
            $errorPanel = "Las alergias admiten 200 caracteres y los descubrimientos 255.";
        }
        if ($tipo === "guarderia") {
            if (!fechaValidaPanel($datos["fecha_hora_ingreso"], "Y-m-d\TH:i") || ($datos["fecha_hora_salida"] !== "" && (!fechaValidaPanel($datos["fecha_hora_salida"], "Y-m-d\TH:i") || $datos["fecha_hora_salida"] < $datos["fecha_hora_ingreso"]))) {
                $errorPanel = "Revisá el ingreso y la salida de la estadía.";
            } elseif ($datos["estado_estadia"] === "" || mb_strlen($datos["estado_estadia"]) > 30 || !preg_match('/^\d{1,9}$/', $datos["cantidad_animales"]) || !preg_match('/^\d{1,9}$/', $datos["espacios_disponibles"])) {
                $errorPanel = "Completá el estado y las cantidades de guardería con enteros positivos o cero.";
            }
        }

        // Con o sin cita, la mascota debe pertenecer al cliente indicado.
        if ($errorPanel === "") {
            $consulta = DatosServicios::comprobarPaciente($conexion, $datos);

            $mascotaServicio = $consulta->get_result()->fetch_assoc();
            $consulta->close();
            if (!$mascotaServicio || $datos["fecha_realizacion"] < $mascotaServicio["fecha_nacimiento"]) {
                $errorPanel = "Seleccioná una mascota del cliente y revisá la fecha de realización.";
            } elseif (!$esNuevo && ((int) $datos["id_cita"] !== $idCitaOriginal || (int) $datos["id_mascota"] !== $idMascotaOriginal)) {
                $errorPanel = "Un servicio registrado conserva su mascota y su cita de origen.";
            }
        }

        if ($errorPanel === "" && (int) $datos["id_cita"] > 0) {
            $consulta = DatosServicios::buscarCitaConServicio($conexion, $datos);

            $citaServicio = $consulta->get_result()->fetch_assoc();
            $consulta->close();
            if (!$citaServicio || $citaServicio["cedula_cliente"] !== $datos["cedula_cliente"] || (int) $citaServicio["id_mascota"] !== (int) $datos["id_mascota"] || $citaServicio["tipo_servicio"] !== $tipo) {
                $errorPanel = "La cita debe coincidir con el cliente, la mascota y el tipo de servicio.";
            } elseif ($esNuevo && ($citaServicio["fecha"] !== date("Y-m-d") || $citaServicio["estatus"] !== "Pendiente" || $citaServicio["id_servicio"])) {
                $errorPanel = "Elegí una cita pendiente de hoy, sin otro servicio, o registrá la atención sin cita.";
            } elseif ($datos["fecha_realizacion"] < $citaServicio["fecha"]) {
                $errorPanel = "La realización no puede ser anterior a la cita.";
            }
        }

        if ($errorPanel === "") {
            $conexion->begin_transaction();
            try {
                // NULL significa que no hubo cita; no se crea un registro ficticio.
                // NULL significa que la atención ocurrió sin una cita previa.
                // Se conserva la clave foránea: no se inventa una cita para poder registrar el servicio.
                $idCitaGuardar = (int) $datos["id_cita"] > 0 ? (int) $datos["id_cita"] : null;
                if ($esNuevo) {
                    $consulta = DatosServicios::agregarServicio($conexion, $idCitaGuardar, $datos);

                } else {
                    $consulta = DatosServicios::modificarServicio($conexion, $idCitaGuardar, $datos, $idServicio);

                }

                if ($esNuevo) {
                    $idServicio = $conexion->insert_id;
                }
                $consulta->close();

                // Si el profesional comienza aquí, se mide desde la llegada registrada.
                // Al editar o cargar una atención finalizada se conserva el inicio anterior.
                if ($esNuevo && $idCitaGuardar!==null && $datos["estado_servicio"]==="En curso") {
                    DatosServicios::registrarInicioAtencion($conexion,$idCitaGuardar);
                }

                $consulta = DatosServicios::modificarEstado($conexion, $datos, $idServicio);

                $consulta->close();

                // Guarda los atributos del tipo elegido, sin crear otros tipos.
                if ($tipo === "consulta" || $tipo === "cirugia") {
                    $campoTipo = $tipo === "consulta" ? "tipo_consulta" : "tipo_cirugia";
                    if ($esNuevo) {
                        $consulta = DatosServicios::agregarTipoAtencion($conexion, $tiposServicio, $tipo, $campoTipo, $datos, $idServicio);
                    } else {
                        $consulta = DatosServicios::modificarTipoAtencion($conexion, $tiposServicio, $tipo, $campoTipo, $datos, $idServicio);
                    }

                } elseif ($tipo === "acicalamiento") {
                    if ($esNuevo) {
                        $consulta = DatosServicios::agregarAcicalamiento($conexion, $datos, $idServicio);
                    } else {
                        $consulta = DatosServicios::modificarAcicalamiento($conexion, $datos, $idServicio);
                    }

                } else {
                    $ingreso = str_replace("T", " ", $datos["fecha_hora_ingreso"]) . ":00";
                    $salida = $datos["fecha_hora_salida"] === "" ? null : str_replace("T", " ", $datos["fecha_hora_salida"]) . ":00";
                    if ($esNuevo) {
                        $consulta = DatosServicios::agregarGuarderia($conexion, $ingreso, $salida, $datos, $idServicio);
                    } else {
                        $consulta = DatosServicios::modificarGuarderia($conexion, $ingreso, $salida, $datos, $idServicio);
                    }

                }

                $consulta->close();
                $consulta = DatosServicios::quitarAtencionesAnteriores($conexion, $idServicio);

                $consulta->close();
                foreach ($atenciones as $atencion) {
                    $consulta = DatosServicios::agregarAtencion($conexion, $idServicio, $atencion);

                    $consulta->close();
                }
                if ($idCitaGuardar !== null) {
                    $consulta = DatosServicios::actualizarEstadoCita($conexion, $idCitaGuardar);

                    $consulta->close();
                }
                if ($tipo === "acicalamiento") DatosCamposDocumento::guardarAnsiedad($conexion, $idServicio, $datos["ansioso"]);
                $conexion->commit();
                terminarPanel("servicios.php", "El servicio se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $conexion->rollback();
                $errorPanel = "No se guardó el servicio. Revisá que la cita no tenga otro servicio registrado.";
            }
        }
    }
}

$listaServicios = [];
$resultado = DatosServicios::listarServicios($conexion);
while ($fila = $resultado->fetch_assoc()) {
    if ($textoBusqueda === "" || strpos(mb_strtolower(implode(" ", array_map("strval", $fila))), mb_strtolower($textoBusqueda)) !== false) {
        $tipoFila = ["Consulta"=>"consulta", "Cirugía"=>"cirugia", "Guardería"=>"guarderia", "Acicalamiento"=>"acicalamiento"][$fila["tipo"]] ?? "";
        if (in_array($tipoFila, tiposServiciosPermitidos($rolPanel), true)) $listaServicios[] = $fila;
    }
}
// Desde una cita se conservan el tipo, el cliente y la mascota.
if ($esNuevo && $_SERVER["REQUEST_METHOD"] === "GET" && (int) $datos["id_cita"] > 0) {
    $consulta = DatosServicios::buscarCitaOrigen($conexion, $datos);

    $citaOrigen = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    if ($citaOrigen) {
        $datos["tipo_servicio"] = $datos["tipo_servicio"] ?: $citaOrigen["tipo_servicio"];
        $datos["cedula_cliente"] = $datos["cedula_cliente"] ?: $citaOrigen["cedula_cliente"];
        if ($datos["tipo_servicio"] === $citaOrigen["tipo_servicio"] && $datos["cedula_cliente"] === $citaOrigen["cedula_cliente"]) {
            $datos["id_mascota"] = $citaOrigen["id_mascota"];
        } else {
            $datos["id_cita"] = "";
        }
    } else {
        $datos["id_cita"] = "";
    }
}
$listaClientes = DatosServicios::listarClientes($conexion)->fetch_all(MYSQLI_ASSOC);
$consulta = DatosServicios::listarMascotasCliente($conexion, $datos);

$listaMascotas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
$consulta->close();
if ($esNuevo && $_SERVER["REQUEST_METHOD"] === "GET" && $listaMascotas && !$datos["id_mascota"]) {
    $datos["id_mascota"] = $listaMascotas[0]["id_mascota"];
}

// Solo ofrece citas pendientes de hoy del cliente y del tipo seleccionado.
// La lista de citas utilizables se consulta para el día actual.
// Además se filtra por cliente y tipo para no vincular una atención distinta.
$hoyServicio = date("Y-m-d");
$consulta = DatosServicios::listarCitasPendientes($conexion, $datos, $hoyServicio);

$listaCitas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
$consulta->close();
$listaVeterinarios = DatosServicios::listarResponsables($conexion, $datos)->fetch_all(MYSQLI_ASSOC);
$hayVentanaPanel = $esNuevo || $hayServicio;

// Prepara el listado y los nombres antes de mostrar la página.
$cantidadRegistros = count($listaServicios); $listaServicios = paginarListadoPanel($listaServicios);
$nombreClienteServicio = nombreRegistroPanel("usuarios", $datos["cedula_cliente"]);
$nombreCitaServicio = nombreRegistroPanel("citas", $datos["id_cita"]);
$nombreMascotaServicio = nombreRegistroPanel("mascotas", $datos["id_mascota"]);
$nombreEliminarPanel = $estaEliminandoPanel && $idEliminarPanel !== "" ? nombreRegistroPanel($seccionPanel, $idEliminarPanel) : "";
require __DIR__ . "/preparar_confirmacion.php";

// La vista recibe los datos preparados; no consulta la base de datos.
// En este punto ya están preparados los datos y mensajes de la pantalla.
// require incluye la plantilla, que presenta esas variables sin ejecutar SQL.
require dirname(__DIR__) . "/vistas/servicios.php";

// Cierra la conexión después de terminar la presentación.
$conexion->close();
