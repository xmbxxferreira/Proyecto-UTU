<?php

$tituloPanel = "Listado de servicios";
$seccionPanel = "servicios";
$descripcionPanel = "Registrá los servicios realizados y sus atenciones.";
require_once __DIR__ . "/config/panel.php";

$idServicio = (int) ($_POST["id_servicio"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accion = $_POST["accion"] ?? (isset($_GET["eliminar"]) ? "eliminar" : "modificar");
$esNuevo = isset($_GET["nuevo"]) || $accion === "agregar";
$textoBusqueda = trim($_GET["busqueda"] ?? "");
$datos = ["id_cita" => "", "cedula_empleado" => "", "precio" => "", "fecha_realizacion" => date("Y-m-d"), "duracion_minutos" => "", "observacion" => "", "tipo_servicio" => "consulta", "tipo_consulta" => "", "tipo_cirugia" => "", "fecha_hora_ingreso" => "", "fecha_hora_salida" => "", "estado_estadia" => "", "cantidad_animales" => "", "espacios_disponibles" => "", "alergias_observadas" => "", "descubrimientos" => "", "atenciones" => ""];
$hayServicio = false;
$tiposServicio = ["consulta" => "s_consulta", "guarderia" => "s_guarderia", "acicalamiento" => "s_acicalamiento", "cirugia" => "s_cirugia"];
$tipoOriginal = "";

// Carga el servicio y sus atributos específicos desde las tablas correspondientes.
if ($idServicio > 0 && !$esNuevo) {
    $consulta = $conexion->prepare("SELECT * FROM servicio WHERE id_servicio = ?");
    $consulta->bind_param("i", $idServicio);
    $consulta->execute();
    $servicio = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    if ($servicio) {
        $hayServicio = true;
        $datos = array_merge($datos, $servicio);
        foreach ($tiposServicio as $tipo => $tabla) {
            $consulta = $conexion->prepare("SELECT * FROM " . $tabla . " WHERE id_servicio = ?");
            $consulta->bind_param("i", $idServicio);
            $consulta->execute();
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
        $consulta = $conexion->prepare("SELECT atencion_realizada FROM atencion_servicio WHERE id_servicio = ? ORDER BY id_atencion");
        $consulta->bind_param("i", $idServicio);
        $consulta->execute();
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

if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel() && ($esNuevo || $hayServicio)) {
    if ($accion === "eliminar") {
        // La baja completa incluye sus atenciones y su especialización, pero no una factura.
        if (($_POST["confirmar"] ?? "") !== "si") {
            $errorPanel = "Confirmá la eliminación completa del servicio.";
        } else {
            $conexion->begin_transaction();
            try {
                foreach (["atencion_servicio", "s_consulta", "s_guarderia", "s_acicalamiento", "s_cirugia"] as $tabla) {
                    $consulta = $conexion->prepare("DELETE FROM " . $tabla . " WHERE id_servicio = ?");
                    $consulta->bind_param("i", $idServicio);
                    $consulta->execute();
                    $consulta->close();
                }
                $consulta = $conexion->prepare("DELETE FROM servicio WHERE id_servicio = ?");
                $consulta->bind_param("i", $idServicio);
                $consulta->execute();
                $hayBaja = $consulta->affected_rows === 1;
                $consulta->close();
                if (!$hayBaja) {
                    $conexion->rollback();
                    $errorPanel = "El servicio ya no existe.";
                } else {
                    $conexion->commit();
                    terminarPanel("servicios.php", "El servicio y sus atenciones se eliminaron.");
                }
            } catch (mysqli_sql_exception $error) {
                $conexion->rollback();
                $errorPanel = "No se eliminó el servicio porque tiene una factura relacionada.";
            }
        }
    } elseif (in_array($accion, ["agregar", "modificar"], true)) {
        $idCitaOriginal = $datos["id_cita"];
        foreach ($datos as $campo => $valor) {
            if ($campo !== "id_servicio") {
                $datos[$campo] = trim($_POST[$campo] ?? "");
            }
        }
        $tipo = $datos["tipo_servicio"];
        $atenciones = array_filter(array_map("trim", preg_split('/\r\n|\r|\n/', $datos["atenciones"])));

        if (!isset($tiposServicio[$tipo]) || (!$esNuevo && $tipo !== $tipoOriginal)) {
            $errorPanel = "Seleccioná un tipo válido. El tipo de un servicio registrado no se cambia.";
        } elseif (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $datos["precio"]) || !preg_match('/^\d{1,9}$/', $datos["duracion_minutos"])) {
            $errorPanel = "Ingresá un precio válido y una duración entera en minutos.";
        } elseif (!fechaValidaPanel($datos["fecha_realizacion"]) || $datos["fecha_realizacion"] > date("Y-m-d") || mb_strlen($datos["observacion"]) > 255) {
            $errorPanel = "Revisá la fecha de realización y la observación (hasta 255 caracteres).";
        } elseif (!esEmpleadoVeterinarioPanel($datos["cedula_empleado"])) {
            $errorPanel = "Seleccioná un veterinario registrado.";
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

        // No reasigna a otra mascota un servicio que ya fue facturado.
        if ($errorPanel === "") {
            $consulta = $conexion->prepare("SELECT id_cita FROM cita WHERE id_cita = ?");
            $consulta->bind_param("s", $datos["id_cita"]);
            $consulta->execute();
            if ($consulta->get_result()->num_rows !== 1) {
                $errorPanel = "Seleccioná una cita registrada.";
            }
            $consulta->close();
            $consulta = $conexion->prepare("SELECT id_detalle FROM detalle_factura WHERE id_servicio = ?");
            $consulta->bind_param("i", $idServicio);
            $consulta->execute();
            if ($consulta->get_result()->num_rows > 0 && (string) $idCitaOriginal !== $datos["id_cita"]) {
                $errorPanel = "No se puede cambiar la cita de un servicio facturado.";
            }
            $consulta->close();
        }

        if ($errorPanel === "") {
            $conexion->begin_transaction();
            try {
                if ($esNuevo) {
                    $consulta = $conexion->prepare("INSERT INTO servicio (id_cita, cedula_empleado, precio, fecha_realizacion, duracion_minutos, observacion) VALUES (?, ?, ?, ?, ?, ?)");
                    $consulta->bind_param("ssssss", $datos["id_cita"], $datos["cedula_empleado"], $datos["precio"], $datos["fecha_realizacion"], $datos["duracion_minutos"], $datos["observacion"]);
                } else {
                    $consulta = $conexion->prepare("UPDATE servicio SET id_cita = ?, cedula_empleado = ?, precio = ?, fecha_realizacion = ?, duracion_minutos = ?, observacion = ? WHERE id_servicio = ?");
                    $consulta->bind_param("ssssssi", $datos["id_cita"], $datos["cedula_empleado"], $datos["precio"], $datos["fecha_realizacion"], $datos["duracion_minutos"], $datos["observacion"], $idServicio);
                }
                $consulta->execute();
                if ($esNuevo) {
                    $idServicio = $conexion->insert_id;
                }
                $consulta->close();

                // Guarda los atributos del tipo elegido, sin crear otros tipos.
                if ($tipo === "consulta" || $tipo === "cirugia") {
                    $campoTipo = $tipo === "consulta" ? "tipo_consulta" : "tipo_cirugia";
                    if ($esNuevo) {
                        $consulta = $conexion->prepare("INSERT INTO " . $tiposServicio[$tipo] . " (" . $campoTipo . ", id_servicio) VALUES (?, ?)");
                    } else {
                        $consulta = $conexion->prepare("UPDATE " . $tiposServicio[$tipo] . " SET " . $campoTipo . " = ? WHERE id_servicio = ?");
                    }
                    $consulta->bind_param("si", $datos[$campoTipo], $idServicio);
                } elseif ($tipo === "acicalamiento") {
                    if ($esNuevo) {
                        $consulta = $conexion->prepare("INSERT INTO s_acicalamiento (alergias_observadas, descubrimientos, id_servicio) VALUES (?, ?, ?)");
                    } else {
                        $consulta = $conexion->prepare("UPDATE s_acicalamiento SET alergias_observadas = ?, descubrimientos = ? WHERE id_servicio = ?");
                    }
                    $consulta->bind_param("ssi", $datos["alergias_observadas"], $datos["descubrimientos"], $idServicio);
                } else {
                    $ingreso = str_replace("T", " ", $datos["fecha_hora_ingreso"]) . ":00";
                    $salida = $datos["fecha_hora_salida"] === "" ? null : str_replace("T", " ", $datos["fecha_hora_salida"]) . ":00";
                    if ($esNuevo) {
                        $consulta = $conexion->prepare("INSERT INTO s_guarderia (fecha_hora_ingreso, fecha_hora_salida, estado_estadia, cantidad_animales, espacios_disponibles, id_servicio) VALUES (?, ?, ?, ?, ?, ?)");
                    } else {
                        $consulta = $conexion->prepare("UPDATE s_guarderia SET fecha_hora_ingreso = ?, fecha_hora_salida = ?, estado_estadia = ?, cantidad_animales = ?, espacios_disponibles = ? WHERE id_servicio = ?");
                    }
                    $consulta->bind_param("sssssi", $ingreso, $salida, $datos["estado_estadia"], $datos["cantidad_animales"], $datos["espacios_disponibles"], $idServicio);
                }
                $consulta->execute();
                $consulta->close();
                $consulta = $conexion->prepare("DELETE FROM atencion_servicio WHERE id_servicio = ?");
                $consulta->bind_param("i", $idServicio);
                $consulta->execute();
                $consulta->close();
                foreach ($atenciones as $atencion) {
                    $consulta = $conexion->prepare("INSERT INTO atencion_servicio (id_servicio, atencion_realizada) VALUES (?, ?)");
                    $consulta->bind_param("is", $idServicio, $atencion);
                    $consulta->execute();
                    $consulta->close();
                }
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
$resultado = $conexion->query("SELECT s.*, m.nombre AS mascota, CONCAT(u.nombre, ' ', u.apellido) AS veterinario,
    CASE WHEN co.id_servicio IS NOT NULL THEN 'Consulta' WHEN gu.id_servicio IS NOT NULL THEN 'Guardería' WHEN ac.id_servicio IS NOT NULL THEN 'Acicalamiento' WHEN ci.id_servicio IS NOT NULL THEN 'Cirugía' ELSE 'Sin tipo' END AS tipo
    FROM servicio AS s INNER JOIN cita AS c ON c.id_cita = s.id_cita INNER JOIN mascota AS m ON m.id_mascota = c.id_mascota INNER JOIN usuario AS u ON u.cedula = s.cedula_empleado
    LEFT JOIN s_consulta AS co ON co.id_servicio = s.id_servicio LEFT JOIN s_guarderia AS gu ON gu.id_servicio = s.id_servicio LEFT JOIN s_acicalamiento AS ac ON ac.id_servicio = s.id_servicio LEFT JOIN s_cirugia AS ci ON ci.id_servicio = s.id_servicio ORDER BY s.fecha_realizacion DESC");
while ($fila = $resultado->fetch_assoc()) {
    if ($textoBusqueda === "" || strpos(mb_strtolower(implode(" ", array_map("strval", $fila))), mb_strtolower($textoBusqueda)) !== false) {
        $listaServicios[] = $fila;
    }
}
$listaCitas = $conexion->query("SELECT c.id_cita, CONCAT(c.id_cita, ' · ', m.nombre, ' · ', c.fecha) AS etiqueta FROM cita AS c INNER JOIN mascota AS m ON m.id_mascota = c.id_mascota ORDER BY c.fecha DESC")->fetch_all(MYSQLI_ASSOC);
$listaVeterinarios = $conexion->query("SELECT e.cedula_empleado, CONCAT(u.nombre, ' ', u.apellido) AS nombre FROM empleado AS e INNER JOIN usuario AS u ON u.cedula = e.cedula_empleado WHERE e.permiso IN ('veterinario', 'administrador') ORDER BY u.nombre")->fetch_all(MYSQLI_ASSOC);
require __DIR__ . "/partes/encabezado_panel.php";
?>
<section class="tarjeta-interna">
    <?php $cantidadRegistros = count($listaServicios); ?>
    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <?php if (!$listaCitas): ?>
        <div class="aviso-listado-panel">
            Para registrar un servicio, primero registrá su <a href="citas.php">cita de atención</a>.
        </div>
    <?php endif; ?>
    <div class="bloque-filtros-panel">
        <h3 class="titulo-filtros-panel">Buscar y filtrar</h3>
        <form class="row g-3 align-items-end" method="get">
            <div class="col-md-8">
                <label for="campo-buscar-servicio" class="form-label">
                    Buscar servicio, mascota o veterinario
                </label>
                <input id="campo-buscar-servicio" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Mascota, servicio o veterinario">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
                <a class="btn boton-borde-sienra" href="servicios.php">
                    Limpiar
                </a>
            </div>
        </form>
    </div>
    <?php require __DIR__ . "/partes/resumen_listado.php"; ?>
    <div class="table-responsive contenedor-tabla-panel" tabindex="0" role="region" aria-label="Listado de <?= escaparPanel($datosSeccionPanel['nombre']) ?>">
        <table class="table tabla-usuarios table-hover align-middle mb-0">
            <caption class="visually-hidden"><?= escaparPanel($datosSeccionPanel["nombre"]) ?></caption>
            <thead>
                <tr>
                    <th>
                        Servicio
                    </th>
                    <th>
                        Mascota
                    </th>
                    <th>
                        Tipo
                    </th>
                    <th>
                        Veterinario
                    </th>
                    <th>
                        Fecha
                    </th>
                    <th>
                        Precio
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaServicios): ?>
                    <tr>
<td colspan="7">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($listaServicios as $fila): ?>
                    <tr>
                        <td>
                            <?= (int) $fila['id_servicio'] ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila['mascota']) ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila['tipo']) ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila['veterinario']) ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila['fecha_realizacion']) ?>
                        </td>
                        <td>
                            $ <?= escaparPanel($fila['precio']) ?>
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <a class="btn btn-sm boton-borde-sienra" href="servicios.php?editar=<?= (int) $fila['id_servicio'] ?>">
                                    Modificar
                                </a>
                                <a class="btn btn-sm btn-outline-danger" href="servicios.php?eliminar=<?= (int) $fila['id_servicio'] ?>">
                                    Eliminar
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if ($esNuevo || $hayServicio): ?>
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-servicio">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <form id="formulario-servicio" action="servicios.php" method="post">
                    <div class="modal-header">
                        <h2 id="titulo-servicio" class="modal-title">
                            <?= $accion === 'eliminar' ? 'Eliminar' : ($esNuevo ? 'Agregar' : 'Modificar') ?>
                            servicio
                        </h2>
                        <a class="btn-close" href="servicios.php" aria-label="Cerrar">
                        </a>
                    </div>
                    <div class="modal-body">
                        <?php if ($errorPanel !== ''): ?>
                            <div class="alert alert-danger">
                                <?= escaparPanel($errorPanel) ?>
                            </div>
                        <?php endif; ?>
                        <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>">
                        <input type="hidden" name="id_servicio" value="<?= $idServicio ?>">
                        <input type="hidden" name="accion" value="<?= $esNuevo ? 'agregar' : escaparPanel($accion) ?>">
                        <?php if ($accion === 'eliminar'): ?>
                            <p>
                                Se eliminarán el servicio, sus atenciones y los datos de su tipo. Si está facturado, no se eliminará.
                            </p>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="confirmar" value="si" required>
                                Confirmo la baja completa.
                            </label>
                        <?php else: ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="selector-cita">
                                        Cita
                                    </label>
                                    <select id="selector-cita" class="form-select" name="id_cita" required>
                                        <option value="">
                                            Seleccioná una cita
                                        </option>
                                        <?php foreach ($listaCitas as $opcion): ?>
                                            <option value="<?= (int) $opcion['id_cita'] ?>" <?= (string) $datos['id_cita'] === (string) $opcion['id_cita'] ? 'selected' : '' ?>>
                                                <?= escaparPanel($opcion['etiqueta']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="selector-veterinario">
                                        Veterinario
                                    </label>
                                    <select id="selector-veterinario" class="form-select" name="cedula_empleado" required>
                                        <option value="">
                                            Seleccioná un veterinario
                                        </option>
                                        <?php foreach ($listaVeterinarios as $opcion): ?>
                                            <option value="<?= escaparPanel($opcion['cedula_empleado']) ?>" <?= $datos['cedula_empleado'] === $opcion['cedula_empleado'] ? 'selected' : '' ?>>
                                                <?= escaparPanel($opcion['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="campo-precio-servicio">
                                        Precio
                                    </label>
                                    <input id="campo-precio-servicio" class="form-control" type="number" step="0.01" min="0" max="99999999.99" name="precio" value="<?= escaparPanel($datos['precio']) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="campo-fecha-servicio">
                                        Fecha realizada
                                    </label>
                                    <input id="campo-fecha-servicio" class="form-control" type="date" name="fecha_realizacion" value="<?= escaparPanel($datos['fecha_realizacion']) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="campo-duracion-servicio">
                                        Duración (minutos)
                                    </label>
                                    <input id="campo-duracion-servicio" class="form-control" type="number" min="0" step="1" name="duracion_minutos" value="<?= escaparPanel($datos['duracion_minutos']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-observacion-servicio">
                                        Observación
                                    </label>
                                    <textarea id="campo-observacion-servicio" class="form-control" name="observacion" maxlength="255"><?= escaparPanel($datos['observacion']) ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-atenciones">
                                        Atenciones realizadas
                                    </label>
                                    <textarea id="campo-atenciones" class="form-control" name="atenciones" maxlength="20000"><?= escaparPanel($datos['atenciones']) ?></textarea>
                                    <small>
                                        Una atención por renglón. Quitar una de la lista la elimina al guardar.
                                    </small>
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="selector-tipo-servicio">
                                        Tipo de servicio
                                    </label>
                                    <select id="selector-tipo-servicio" class="form-select" name="tipo_servicio" <?= $esNuevo ? '' : 'disabled' ?>>
                                        <?php foreach ($tiposServicio as $tipo => $tabla): ?>
                                            <option value="<?= $tipo ?>" <?= $datos['tipo_servicio'] === $tipo ? 'selected' : '' ?>>
                                                <?= ucfirst($tipo) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (!$esNuevo): ?>
                                        <input type="hidden" name="tipo_servicio" value="<?= escaparPanel($datos['tipo_servicio']) ?>">
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ($esNuevo): ?>
                                <p class="aviso-listado-panel mt-3">Completá solamente el bloque del tipo de servicio elegido. Los datos de los otros tipos no se guardan.</p>
                            <?php endif; ?>
                            <?php if ($esNuevo || $datos['tipo_servicio'] === 'consulta'): ?>
                                <fieldset class="border rounded p-3 mt-3">
                                    <legend class="h6">
                                        Solo para consulta
                                    </legend>
                                    <label for="campo-tipo-consulta" class="form-label">
                                        Tipo de consulta
                                    </label>
                                    <input id="campo-tipo-consulta" class="form-control" name="tipo_consulta" maxlength="80" value="<?= escaparPanel($datos['tipo_consulta']) ?>">
                                </fieldset>
                            <?php endif; ?>
                            <?php if ($esNuevo || $datos['tipo_servicio'] === 'cirugia'): ?>
                                <fieldset class="border rounded p-3 mt-3">
                                    <legend class="h6">
                                        Solo para cirugía
                                    </legend>
                                    <label for="campo-tipo-cirugia" class="form-label">
                                        Tipo de cirugía
                                    </label>
                                    <input id="campo-tipo-cirugia" class="form-control" name="tipo_cirugia" maxlength="100" value="<?= escaparPanel($datos['tipo_cirugia']) ?>">
                                </fieldset>
                            <?php endif; ?>
                            <?php if ($esNuevo || $datos['tipo_servicio'] === 'guarderia'): ?>
                                <fieldset class="border rounded p-3 mt-3">
                                    <legend class="h6">
                                        Solo para guardería
                                    </legend>
                                    <div class="row g-3">
                                        <?php foreach (['fecha_hora_ingreso' => 'Ingreso', 'fecha_hora_salida' => 'Salida (opcional)', 'estado_estadia' => 'Estado de la estadía', 'cantidad_animales' => 'Cantidad de animales', 'espacios_disponibles' => 'Espacios disponibles'] as $campo => $etiqueta): ?>
                                            <div class="col-md-6">
                                                <label for="campo-<?= $campo ?>" class="form-label">
                                                    <?= $etiqueta ?>
                                                </label>
                                                <input id="campo-<?= $campo ?>" class="form-control" name="<?= $campo ?>" type="<?= strpos($campo, 'fecha_') === 0 ? 'datetime-local' : ($campo === 'estado_estadia' ? 'text' : 'number') ?>" value="<?= escaparPanel(strpos($campo, 'fecha_') === 0 ? str_replace(' ', 'T', substr((string) $datos[$campo], 0, 16)) : $datos[$campo]) ?>">
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </fieldset>
                            <?php endif; ?>
                            <?php if ($esNuevo || $datos['tipo_servicio'] === 'acicalamiento'): ?>
                                <fieldset class="border rounded p-3 mt-3">
                                    <legend class="h6">
                                        Solo para acicalamiento
                                    </legend>
                                    <label for="campo-alergias-servicio" class="form-label">
                                        Alergias observadas
                                    </label>
                                    <input id="campo-alergias-servicio" class="form-control mb-3" name="alergias_observadas" maxlength="200" value="<?= escaparPanel($datos['alergias_observadas']) ?>">
                                    <label for="campo-descubrimientos" class="form-label">
                                        Descubrimientos
                                    </label>
                                    <input id="campo-descubrimientos" class="form-control" name="descubrimientos" maxlength="255" value="<?= escaparPanel($datos['descubrimientos']) ?>">
                                </fieldset>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <a class="btn boton-borde-sienra" href="servicios.php">
                            Cancelar
                        </a>
                        <button class="btn <?= $accion === 'eliminar' ? 'btn-danger' : 'boton-sienra' ?>" type="submit">
                            <?= $accion === 'eliminar' ? 'Eliminar servicio' : 'Guardar' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal-backdrop show">
    </div>
    <?php endif; ?>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
