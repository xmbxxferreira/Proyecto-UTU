<?php

$tituloPanel = "Historias clínicas";
$seccionPanel = "historias";
$descripcionPanel = "Consultá y actualizá la información clínica de cada mascota.";
require_once __DIR__ . "/config/panel.php";

$idMascota = (int) ($_POST["id_mascota"] ?? $_GET["editar"] ?? 0);
$textoBusqueda = trim($_GET["busqueda"] ?? "");
$mascota = null;
$historia = null;

// La historia siempre corresponde a una mascota registrada.
if ($idMascota > 0) {
    $consulta = $conexion->prepare("SELECT m.*, CONCAT(u.nombre, ' ', u.apellido) AS cliente
        FROM mascota AS m INNER JOIN usuario AS u ON u.cedula = m.cedula_cliente
        WHERE m.id_mascota = ?");
    $consulta->bind_param("i", $idMascota);
    $consulta->execute();
    $mascota = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    $consulta = $conexion->prepare("SELECT * FROM historia_clinica WHERE id_mascota = ?");
    $consulta->bind_param("i", $idMascota);
    $consulta->execute();
    $historia = $consulta->get_result()->fetch_assoc();
    $consulta->close();
    if (!$mascota) {
        $errorPanel = "La mascota seleccionada no existe.";
    }
}

// Cada antecedente se guarda por separado, conservando su identificador.
$secciones = [
    "alergia" => ["tabla" => "mascota_alergia", "clave" => "id_alergia", "campo" => "alergia", "titulo" => "Alergias"],
    "condicion" => ["tabla" => "mascota_condicion", "clave" => "id_condicion", "campo" => "condicion", "titulo" => "Condiciones y enfermedades"],
    "cirugia" => ["tabla" => "antecedente_cirugia", "clave" => "id_antecedente", "campo" => "tipo_cirugia", "titulo" => "Antecedentes quirúrgicos"]
];

if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel() && $mascota) {
    $accion = $_POST["accion"] ?? "";
    $categoria = $_POST["categoria"] ?? "";
    $idRegistro = (int) ($_POST["id_registro"] ?? 0);

    if ($accion === "guardar_historia") {
        $tieneCastrado = $_POST["tiene_castrado"] ?? "";
        if (!in_array($tieneCastrado, ["0", "1"], true)) {
            $errorPanel = "Seleccioná si la mascota está castrada.";
        } else {
            if ($historia) {
                $consulta = $conexion->prepare("UPDATE historia_clinica SET tiene_castrado = ? WHERE id_mascota = ?");
            } else {
                $consulta = $conexion->prepare("INSERT INTO historia_clinica (tiene_castrado, id_mascota) VALUES (?, ?)");
            }
            $consulta->bind_param("ii", $tieneCastrado, $idMascota);
            $consulta->execute();
            terminarPanel("historias_clinicas.php?editar=" . $idMascota, "La historia clínica se guardó correctamente.");
        }
    } elseif ($accion === "eliminar_historia") {
        // No borra antecedentes, vacunaciones ni servicios junto con la historia.
        $consulta = $conexion->prepare("SELECT
            (SELECT COUNT(*) FROM mascota_alergia WHERE id_mascota = ?) +
            (SELECT COUNT(*) FROM mascota_condicion WHERE id_mascota = ?) +
            (SELECT COUNT(*) FROM antecedente_cirugia WHERE id_mascota = ?) +
            (SELECT COUNT(*) FROM vacunacion WHERE id_mascota = ?) +
            (SELECT COUNT(*) FROM servicio AS s INNER JOIN cita AS c ON c.id_cita = s.id_cita WHERE c.id_mascota = ?) AS cantidad");
        $consulta->bind_param("iiiii", $idMascota, $idMascota, $idMascota, $idMascota, $idMascota);
        $consulta->execute();
        $cantidad = $consulta->get_result()->fetch_assoc()["cantidad"];
        $consulta->close();
        if (($_POST["confirmar"] ?? "") !== "si") {
            $errorPanel = "Confirmá la eliminación de la historia.";
        } elseif ((int) $cantidad > 0) {
            $errorPanel = "La historia tiene información clínica relacionada y no se puede eliminar.";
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
            $consulta = $conexion->prepare("SELECT " . $clave . " FROM " . $tabla . " WHERE " . $clave . " = ? AND id_mascota = ?");
            $consulta->bind_param("ii", $idRegistro, $idMascota);
            $consulta->execute();
            $registroExiste = $consulta->get_result()->num_rows === 1;
            $consulta->close();
        }

        if (!$registroExiste) {
            $errorPanel = "El antecedente no pertenece a esta mascota.";
        } elseif ($accion === "eliminar_registro" && $idRegistro > 0) {
            if (($_POST["confirmar"] ?? "") !== "si") {
                $errorPanel = "Marcá la confirmación para quitar este antecedente.";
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
                $conexion->begin_transaction();
                try {
                    if (!$historia) {
                        $consulta = $conexion->prepare("INSERT INTO historia_clinica (id_mascota, tiene_castrado) VALUES (?, 0)");
                        $consulta->bind_param("i", $idMascota);
                        $consulta->execute();
                    }
                    if ($categoria === "cirugia") {
                        if ($idRegistro === 0) {
                            $consulta = $conexion->prepare("INSERT INTO antecedente_cirugia (tipo_cirugia, observacion, fecha_cirugia, id_mascota) VALUES (?, ?, ?, ?)");
                            $consulta->bind_param("sssi", $descripcion, $observacion, $fechaCirugia, $idMascota);
                        } else {
                            $consulta = $conexion->prepare("UPDATE antecedente_cirugia SET tipo_cirugia = ?, observacion = ?, fecha_cirugia = ? WHERE id_antecedente = ? AND id_mascota = ?");
                            $consulta->bind_param("sssii", $descripcion, $observacion, $fechaCirugia, $idRegistro, $idMascota);
                        }
                    } elseif ($idRegistro === 0) {
                        $consulta = $conexion->prepare("INSERT INTO " . $tabla . " (" . $campo . ", observacion, id_mascota) VALUES (?, ?, ?)");
                        $consulta->bind_param("ssi", $descripcion, $observacion, $idMascota);
                    } else {
                        $consulta = $conexion->prepare("UPDATE " . $tabla . " SET " . $campo . " = ?, observacion = ? WHERE " . $clave . " = ? AND id_mascota = ?");
                        $consulta->bind_param("ssii", $descripcion, $observacion, $idRegistro, $idMascota);
                    }
                    $consulta->execute();
                    $consulta->close();
                    $conexion->commit();
                    terminarPanel("historias_clinicas.php?editar=" . $idMascota, "El antecedente se guardó correctamente.");
                } catch (mysqli_sql_exception $error) {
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
$resultado = $conexion->query("SELECT m.id_mascota, m.nombre, m.tipo, m.cedula_cliente,
    CONCAT(u.nombre, ' ', u.apellido) AS cliente, h.tiene_castrado
    FROM mascota AS m INNER JOIN usuario AS u ON u.cedula = m.cedula_cliente
    LEFT JOIN historia_clinica AS h ON h.id_mascota = m.id_mascota ORDER BY m.nombre");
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
        $consulta = $conexion->prepare("SELECT * FROM " . $seccion["tabla"] . " WHERE id_mascota = ? ORDER BY " . $seccion["clave"]);
        $consulta->bind_param("i", $idMascota);
        $consulta->execute();
        $datosSecciones[$categoriaSeccion] = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        $consulta->close();
    }
    $consulta = $conexion->prepare("SELECT a.*, v.nombre_vacuna, l.numero_lote, l.fecha_vencimiento, CONCAT(u.nombre, ' ', u.apellido) AS veterinario
        FROM vacunacion AS a INNER JOIN lote_vacuna AS l ON l.id_lote_vacuna = a.id_lote_vacuna
        INNER JOIN vacuna AS v ON v.id_vacuna = l.id_vacuna INNER JOIN usuario AS u ON u.cedula = a.cedula_empleado
        WHERE a.id_mascota = ? ORDER BY a.fecha_administracion DESC");
    $consulta->bind_param("i", $idMascota);
    $consulta->execute();
    $vacunaciones = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
    $consulta->close();
    $consulta = $conexion->prepare("SELECT s.*, CONCAT(u.nombre, ' ', u.apellido) AS veterinario
        FROM servicio AS s INNER JOIN cita AS c ON c.id_cita = s.id_cita INNER JOIN usuario AS u ON u.cedula = s.cedula_empleado
        WHERE c.id_mascota = ? ORDER BY s.fecha_realizacion DESC");
    $consulta->bind_param("i", $idMascota);
    $consulta->execute();
    $servicios = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
    $consulta->close();
    // Obtiene todas las atenciones sin limitar el texto a una concatenación SQL.
    foreach ($servicios as $indice => $servicio) {
        $consulta = $conexion->prepare("SELECT atencion_realizada FROM atencion_servicio WHERE id_servicio = ? ORDER BY id_atencion");
        $consulta->bind_param("i", $servicio["id_servicio"]);
        $consulta->execute();
        $filasAtenciones = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
        $servicios[$indice]["atenciones"] = implode("; ", array_column($filasAtenciones, "atencion_realizada"));
        $consulta->close();
    }
}

require __DIR__ . "/partes/encabezado_panel.php";
?>
<section class="tarjeta-interna">
    <?php $cantidadRegistros = count($listaHistorias); ?>
    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <div class="bloque-filtros-panel">
        <h3 class="titulo-filtros-panel">Buscar y filtrar</h3>
        <form id="formulario-buscar-historia" class="row g-3 align-items-end" method="get" action="historias_clinicas.php">
            <div class="col-md-8">
                <label for="campo-busqueda-historia" class="form-label">
                    Buscar mascota o cliente
                </label>
                <input id="campo-busqueda-historia" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Mascota, nombre o cédula del cliente">
            </div>
            <div class="col-6 col-md-2 d-grid">
                <button class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
            </div>
            <div class="col-6 col-md-2 d-grid">
                <a class="btn boton-borde-sienra" href="historias_clinicas.php">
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
                        Mascota
                    </th>
                    <th>
                        Tipo
                    </th>
                    <th>
                        Cliente
                    </th>
                    <th>
                        Historia
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$listaHistorias): ?>
                    <tr>
<td colspan="5">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($listaHistorias as $fila): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($fila["nombre"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila["tipo"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($fila["cliente"]) ?>
                        </td>
                        <td>
                            <?= $fila["tiene_castrado"] === null ? "Sin registrar" : "Registrada" ?>
                        </td>
                        <td>
                            <a class="btn btn-sm boton-borde-sienra" href="historias_clinicas.php?editar=<?= (int) $fila['id_mascota'] ?>">
                                <?= $fila["tiene_castrado"] === null ? "Crear historia" : "Ver y modificar" ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if ($mascota): ?>
    <div class="modal show d-block" role="dialog" aria-modal="true" aria-labelledby="titulo-historia">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="titulo-historia" class="modal-title">
                        Historia clínica de <?= escaparPanel($mascota["nombre"]) ?>
                    </h2>
                    <a class="btn-close" href="historias_clinicas.php" aria-label="Cerrar">
                    </a>
                </div>
                <div class="modal-body">
                    <?php if ($errorPanel !== ""): ?>
                        <div class="alert alert-danger">
                            <?= escaparPanel($errorPanel) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($mensajePanel !== ""): ?>
                        <div class="alert alert-success">
                            <?= escaparPanel($mensajePanel) ?>
                        </div>
                    <?php endif; ?>
                    <h3 class="h5 titulo-bloque-clinico">
                        Datos del paciente
                    </h3>
                    <dl class="row datos-paciente-panel">
                        <?php foreach (["id_mascota" => "Identificador", "cliente" => "Responsable", "cedula_cliente" => "Cédula", "id_microchip" => "Microchip", "tipo" => "Tipo", "raza" => "Raza", "color" => "Color", "sexo" => "Sexo", "peso" => "Peso (kg)", "fecha_nacimiento" => "Nacimiento"] as $campo => $etiqueta): ?>
                            <dt class="col-sm-3">
                                <?= $etiqueta ?>
                            </dt>
                            <dd class="col-sm-9">
                                <?= escaparPanel($mascota[$campo] ?? "Sin registrar") ?>
                            </dd>
                        <?php endforeach; ?>
                    </dl>
                    <a class="btn btn-sm boton-borde-sienra mb-3" href="mascotas.php?editar=<?= $idMascota ?>">
                        Modificar datos del paciente
                    </a>
                    <form id="formulario-castracion" action="historias_clinicas.php?editar=<?= $idMascota ?>" method="post" class="border rounded p-3 mb-4">
                        <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>">
                        <input type="hidden" name="id_mascota" value="<?= $idMascota ?>">
                        <input type="hidden" name="accion" value="guardar_historia">
                        <label class="form-label" for="selector-castracion">
                            ¿Está castrada?
                        </label>
                        <?php $valorCastracion = $_SERVER['REQUEST_METHOD'] === 'POST' && $errorPanel !== '' && ($_POST['accion'] ?? '') === 'guardar_historia' ? ($_POST['tiene_castrado'] ?? '0') : ($historia['tiene_castrado'] ?? '0'); ?>
                        <select id="selector-castracion" class="form-select mb-3" name="tiene_castrado">
                            <option value="0">
                                No
                            </option>
                            <option value="1" <?= (string) $valorCastracion === '1' ? 'selected' : '' ?>>
                                Sí
                            </option>
                        </select>
                        <button class="btn boton-sienra" type="submit">
                            <?= $historia ? "Guardar" : "Crear historia clínica" ?>
                        </button>
                    </form>
                    <!-- Los formularios de antecedentes comparten la misma estructura. -->
                    <?php foreach ($secciones as $categoriaSeccion => $seccion): ?>
                        <details class="bloque-historia-panel" <?= ($_POST['categoria'] ?? '') === $categoriaSeccion ? 'open' : '' ?>>
                            <summary>
                                <?= $seccion["titulo"] ?>
                                <span class="cantidad-listado-panel"><?= count($datosSecciones[$categoriaSeccion]) ?> registros</span>
                            </summary>
                            <?php $registros = $datosSecciones[$categoriaSeccion]; $registros[] = [$seccion['clave'] => 0, $seccion['campo'] => '', 'observacion' => '', 'fecha_cirugia' => '']; ?>
                    <?php foreach ($registros as $registro): ?>
                        <?php $esNuevo = (int) $registro[$seccion['clave']] === 0; $identificador = $categoriaSeccion . '-' . $registro[$seccion['clave']]; ?>
                        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errorPanel !== '' && ($_POST['categoria'] ?? '') === $categoriaSeccion && (int) ($_POST['id_registro'] ?? 0) === (int) $registro[$seccion['clave']]): $registro[$seccion['campo']] = $_POST['descripcion'] ?? ''; $registro['observacion'] = $_POST['observacion'] ?? ''; $registro['fecha_cirugia'] = $_POST['fecha_cirugia'] ?? ''; endif; ?>
                            <form id="formulario-<?= $identificador ?>" class="border-top pt-3 mb-3" action="historias_clinicas.php?editar=<?= $idMascota ?>" method="post">
                                <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>">
                                <input type="hidden" name="id_mascota" value="<?= $idMascota ?>">
                                <input type="hidden" name="categoria" value="<?= $categoriaSeccion ?>">
                                <input type="hidden" name="id_registro" value="<?= (int) $registro[$seccion['clave']] ?>">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="campo-descripcion-<?= $identificador ?>">
                                            <?= $esNuevo ? 'Nuevo registro' : 'Descripción' ?>
                                        </label>
                                        <input id="campo-descripcion-<?= $identificador ?>" class="form-control" name="descripcion" maxlength="100" value="<?= escaparPanel($registro[$seccion['campo']]) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="campo-observacion-<?= $identificador ?>">
                                            Observación
                                        </label>
                                        <input id="campo-observacion-<?= $identificador ?>" class="form-control" name="observacion" maxlength="255" value="<?= escaparPanel($registro['observacion'] ?? '') ?>">
                                    </div>
                                    <?php if ($categoriaSeccion === 'cirugia'): ?>
                                        <div class="col-md-6">
                                            <label class="form-label" for="campo-fecha-<?= $identificador ?>">
                                                Fecha (opcional)
                                            </label>
                                            <input id="campo-fecha-<?= $identificador ?>" class="form-control" name="fecha_cirugia" type="date" value="<?= escaparPanel($registro['fecha_cirugia'] ?? '') ?>">
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                                    <button class="btn btn-sm boton-sienra" name="accion" value="guardar_registro" type="submit">
                                        <?= $esNuevo ? 'Agregar' : 'Guardar cambios' ?>
                                    </button>
                                    <?php if (!$esNuevo): ?>
                                        <label class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" name="confirmar" value="si">
                                            Confirmar baja
                                        </label>
                                        <button class="btn btn-sm btn-outline-danger" name="accion" value="eliminar_registro" type="submit" formnovalidate>
                                            Eliminar
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </form>
                        <?php endforeach; ?>
                    </details>
                <?php endforeach; ?>
                <h3 class="h5 titulo-bloque-clinico mt-4">
                    Historial de vacunación
                </h3>
                <?php if (!$vacunaciones): ?>
                    <p>
                        No hay vacunaciones registradas.
                    </p>
                <?php endif; ?>
                <?php foreach ($vacunaciones as $aplicacion): ?>
                    <div class="border rounded p-3 mb-2">
                        <strong>
                            <?= escaparPanel($aplicacion['nombre_vacuna']) ?>
                        </strong>
                        <p class="mb-1">
                            <?= escaparPanel($aplicacion['fecha_administracion'] . ' ' . $aplicacion['hora_administracion'] . ' · ' . $aplicacion['veterinario']) ?>
                        </p>
                        <p class="mb-2">
                            <?= escaparPanel('Lote: ' . $aplicacion['numero_lote'] . ' · Vencimiento: ' . $aplicacion['fecha_vencimiento'] . ' · Sitio: ' . $aplicacion['sitio_corporal']) ?>
                        </p>
                        <a class="btn btn-sm boton-borde-sienra" href="vacunaciones.php?editar=<?= (int) $aplicacion['id_vacunacion'] ?>">
                            Modificar vacunación
                        </a>
                    </div>
                <?php endforeach; ?>
                <a class="btn btn-sm boton-sienra mb-4" href="vacunaciones.php?nuevo=1">
                    Registrar vacunación
                </a>
                <h3 class="h5 titulo-bloque-clinico">
                    Servicios realizados
                </h3>
                <?php if (!$servicios): ?>
                    <p>
                        No hay servicios registrados.
                    </p>
                <?php endif; ?>
                <?php foreach ($servicios as $servicio): ?>
                    <div class="border rounded p-3 mb-2">
                        <strong>
                            <?= escaparPanel($servicio['fecha_realizacion'] . ' · ' . $servicio['veterinario']) ?>
                        </strong>
                        <p>
                            <?= escaparPanel($servicio['atenciones'] ?? 'Sin atenciones registradas') ?>
                        </p>
                        <p>
                            <?= escaparPanel($servicio['observacion'] ?? 'Sin observaciones') ?>
                        </p>
                        <a class="btn btn-sm boton-borde-sienra" href="servicios.php?editar=<?= (int) $servicio['id_servicio'] ?>">
                            Ver y modificar servicio
                        </a>
                    </div>
                    <?php endforeach; ?>
            <?php if ($historia): ?>
                    <details class="border rounded p-3 mt-4">
                        <summary>
                            Eliminar historia clínica
                        </summary>
                        <p>
                            Solo se puede eliminar si no tiene antecedentes, vacunaciones ni servicios registrados. La mascota se conserva.
                        </p>
                        <form action="historias_clinicas.php?editar=<?= $idMascota ?>" method="post">
                            <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION['token_panel']) ?>">
                            <input type="hidden" name="id_mascota" value="<?= $idMascota ?>">
                            <input type="hidden" name="accion" value="eliminar_historia">
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="confirmar" value="si" required>
                                Confirmo esta eliminación.
                            </label>
                            <button class="btn btn-danger mt-2" type="submit">
                                Eliminar historia
                            </button>
                        </form>
                    </details>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <a class="btn boton-borde-sienra" href="historias_clinicas.php">
                    Cerrar historia
                </a>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop show">
</div>
<?php endif; ?>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
