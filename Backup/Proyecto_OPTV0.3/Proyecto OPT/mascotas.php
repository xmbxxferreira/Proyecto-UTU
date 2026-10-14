<?php

$tituloPanel = "Listado de mascotas";
$seccionPanel = "mascotas";
$descripcionPanel = "Consultá los pacientes registrados y modificá sus datos.";
require_once __DIR__ . "/config/panel.php";

// Obtiene la mascota seleccionada sin aceptar identificadores negativos.
$idMascota = (int) ($_POST["id_mascota"] ?? $_GET["editar"] ?? $_GET["eliminar"] ?? 0);
$accion = $_POST["accion"] ?? "";
$mascotaSeleccionada = null;
$esNuevo = isset($_GET["nuevo"]) || $accion === "agregar";
if ($esNuevo) {
    $mascotaSeleccionada = ["id_mascota" => 0, "cedula_cliente" => "", "id_microchip" => "", "nombre" => "", "raza" => "", "color" => "", "peso" => "", "tipo" => "", "sexo" => "", "fecha_nacimiento" => ""];
}

if ($idMascota > 0 && !$esNuevo) {
    $consulta = $conexion->prepare("SELECT * FROM mascota WHERE id_mascota = ?");
    $consulta->bind_param("i", $idMascota);
    $consulta->execute();
    $mascotaSeleccionada = $consulta->get_result()->fetch_assoc();
    $consulta->close();

    if (!$mascotaSeleccionada) {
        $errorPanel = "No se encontró la mascota seleccionada.";
    }
}

// Comprueba los datos antes de modificar o eliminar una mascota.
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
        if (!$esNuevo && $cedulaCliente !== $mascotaSeleccionada["cedula_cliente"]) {
            $consulta = $conexion->prepare("SELECT id_cita FROM cita WHERE id_mascota = ? LIMIT 1");
            $consulta->bind_param("i", $idMascota);
            $consulta->execute();
            if ($consulta->get_result()->num_rows > 0) {
                $errorPanel = "No se puede cambiar el responsable de una mascota con citas registradas.";
            }
            $consulta->close();
        }
        if (!$esNuevo) {
            $consulta = $conexion->prepare("SELECT id_vacunacion FROM vacunacion WHERE id_mascota = ? AND fecha_administracion < ? UNION SELECT id_antecedente FROM antecedente_cirugia WHERE id_mascota = ? AND fecha_cirugia < ?");
            $consulta->bind_param("isis", $idMascota, $fechaNacimiento, $idMascota, $fechaNacimiento);
            $consulta->execute();
            if ($consulta->get_result()->num_rows > 0) {
                $errorPanel = "El nacimiento no puede ser posterior a los antecedentes o vacunaciones registrados.";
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
            $consulta = $conexion->prepare("SELECT cedula_cliente FROM cliente WHERE cedula_cliente = ?");
            $consulta->bind_param("s", $cedulaCliente);
            $consulta->execute();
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
            $microchip = $microchip === "" ? null : $microchip;
            $peso = (float) $peso;
            if ($esNuevo) {
                $consulta = $conexion->prepare("INSERT INTO mascota
                    (cedula_cliente, id_microchip, nombre, raza, color, peso, tipo, sexo, fecha_nacimiento)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $consulta->bind_param("sssssdsss", $cedulaCliente, $microchip, $nombre, $raza, $color, $peso, $tipo, $sexo, $fechaNacimiento);
            } else {
                $consulta = $conexion->prepare("UPDATE mascota SET
                cedula_cliente = ?, id_microchip = ?, nombre = ?, raza = ?, color = ?,
                peso = ?, tipo = ?, sexo = ?, fecha_nacimiento = ?
            WHERE id_mascota = ?");
                $consulta->bind_param("sssssdsssi", $cedulaCliente, $microchip, $nombre, $raza, $color, $peso, $tipo, $sexo, $fechaNacimiento, $idMascota);
            }

            try {
                $consulta->execute();
                $consulta->close();
                terminarPanel("mascotas.php", "La mascota se guardó correctamente.");
            } catch (mysqli_sql_exception $error) {
                $errorPanel = $error->getCode() === 1062
                ? "Ese microchip ya pertenece a otra mascota."
                : "No se pudieron guardar los cambios de la mascota.";
                $consulta->close();
            }
        }
    }
}

// Consulta los clientes disponibles para asignar el responsable de la mascota.
$clientes = [];
$resultado = $conexion->query("SELECT c.cedula_cliente, u.nombre, u.apellido
    FROM cliente AS c
    INNER JOIN usuario AS u ON u.cedula = c.cedula_cliente
    ORDER BY u.apellido, u.nombre");

while ($fila = $resultado->fetch_assoc()) {
    $clientes[] = $fila;
}

// Aplica la búsqueda sobre los datos de la mascota y de su responsable.
$textoBusqueda = trim($_GET["busqueda"] ?? "");
$mascotas = [];
$resultado = $conexion->query("SELECT m.*, u.nombre AS nombre_cliente, u.apellido AS apellido_cliente
    FROM mascota AS m
    INNER JOIN usuario AS u ON u.cedula = m.cedula_cliente
    ORDER BY m.nombre, m.id_mascota");

while ($fila = $resultado->fetch_assoc()) {
    $datosBusqueda = mb_strtolower($fila["id_mascota"] . " " . $fila["nombre"] . " " . $fila["tipo"] . " " . $fila["raza"] . " " . $fila["id_microchip"] . " " . $fila["cedula_cliente"] . " " . $fila["nombre_cliente"] . " " . $fila["apellido_cliente"]);

    if ($textoBusqueda === "" || strpos($datosBusqueda, mb_strtolower($textoBusqueda)) !== false) {
        $mascotas[] = $fila;
    }
}

$tieneModalEliminar = isset($_GET["eliminar"]) || $accion === "eliminar";
require __DIR__ . "/partes/encabezado_panel.php";
?>
<section class="tarjeta-interna">
    <?php $cantidadRegistros = count($mascotas); ?>
    <?php require __DIR__ . "/partes/encabezado_listado.php"; ?>
    <div class="bloque-filtros-panel">
        <h3 class="titulo-filtros-panel">Buscar y filtrar</h3>
        <form id="formulario-busqueda-mascotas" class="row g-3 align-items-end" action="mascotas.php" method="get">
            <div class="col-12 col-lg-8">
                <label class="form-label" for="campo-busqueda-mascotas">
                    Buscar mascota o cliente
                </label>
                <input id="campo-busqueda-mascotas" class="form-control" type="search" name="busqueda" value="<?= escaparPanel($textoBusqueda) ?>" placeholder="Nombre, tipo, raza, microchip o cliente">
            </div>
            <div class="col-6 col-lg-2 d-grid">
                <button id="boton-buscar-mascotas" class="btn boton-sienra" type="submit">
                    Filtrar
                </button>
            </div>
            <div class="col-6 col-lg-2 d-grid">
                <a class="btn boton-borde-sienra" href="mascotas.php">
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
                        ID
                    </th>
                    <th>
                        Mascota
                    </th>
                    <th>
                        Tipo y raza
                    </th>
                    <th>
                        Cliente
                    </th>
                    <th>
                        Peso
                    </th>
                    <th>
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php if ($mascotas === []): ?>
                    <tr>
<td colspan="6">
                            <?php require __DIR__ . "/partes/estado_vacio_panel.php"; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                <?php foreach ($mascotas as $mascota): ?>
                    <tr>
                        <td>
                            <?= escaparPanel($mascota["id_mascota"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($mascota["nombre"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($mascota["tipo"] . " · " . $mascota["raza"]) ?>
                        </td>
                        <td>
                            <?= escaparPanel($mascota["nombre_cliente"] . " " . $mascota["apellido_cliente"]) ?>
                            <small class="d-block text-muted">
                                <?= escaparPanel($mascota["cedula_cliente"]) ?>
                            </small>
                        </td>
                        <td>
                            <?= escaparPanel($mascota["peso"]) ?>
                            kg
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm boton-borde-sienra" href="mascotas.php?editar=<?= (int) $mascota["id_mascota"] ?>">
                                    Modificar
                                </a>
                                <a class="btn btn-sm boton-borde-sienra" href="historias_clinicas.php?editar=<?= (int) $mascota["id_mascota"] ?>">
                                    Historia clínica
                                </a>
                                <a class="btn btn-sm btn-outline-danger" href="mascotas.php?eliminar=<?= (int) $mascota["id_mascota"] ?>">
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
<?php if ($mascotaSeleccionada): ?>
    <!-- La ventana se muestra desde PHP, sin agregar JavaScript propio. -->
    <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="titulo-ventana-mascota">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="titulo-ventana-mascota" class="modal-title fs-5">
                        <?= $tieneModalEliminar ? "Eliminar mascota" : ($esNuevo ? "Agregar mascota" : "Modificar mascota") ?>
                    </h2>
                    <a class="btn-close" href="mascotas.php" aria-label="Cerrar ventana">
                    </a>
                </div>
                <div class="modal-body">
                    <?php if ($errorPanel !== ""): ?>
                        <div class="alert alert-danger">
                            <?= escaparPanel($errorPanel) ?>
                        </div>
                    <?php endif; ?>
                    <form id="formulario-mascota" action="mascotas.php" method="post">
                        <input type="hidden" name="token_panel" value="<?= escaparPanel($_SESSION["token_panel"]) ?>">
                        <input type="hidden" name="id_mascota" value="<?= $idMascota ?>">
                        <input type="hidden" name="accion" value="<?= $tieneModalEliminar ? "eliminar" : ($esNuevo ? "agregar" : "modificar") ?>">
                        <?php if ($tieneModalEliminar): ?>
                            <p>
                                ¿Querés eliminar a
                                <strong>
                                    <?= escaparPanel($mascotaSeleccionada["nombre"]) ?>
                                </strong>
                                ?
                            </p>
                            <p class="text-muted">
                                Si tiene historias clínicas, citas u otros registros asociados, no se eliminará.
                            </p>
                            <button id="boton-eliminar-mascota" class="btn btn-danger" type="submit">
                                Confirmar eliminación
                            </button>
                        <?php else: ?>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label" for="campo-cliente-mascota">
                                        Cliente responsable
                                    </label>
                                    <select id="campo-cliente-mascota" class="form-select" name="cedula_cliente" required>
                                        <option value="">
                                            Seleccioná un cliente
                                        </option>
                                        <?php foreach ($clientes as $cliente): ?>
                                            <option value="<?= escaparPanel($cliente["cedula_cliente"]) ?>" <?= $mascotaSeleccionada["cedula_cliente"] === $cliente["cedula_cliente"] ? "selected" : "" ?>>
                                                <?= escaparPanel($cliente["nombre"] . " " . $cliente["apellido"] . " · " . $cliente["cedula_cliente"]) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-nombre-mascota">
                                        Nombre
                                    </label>
                                    <input id="campo-nombre-mascota" class="form-control" name="nombre" maxlength="50" value="<?= escaparPanel($mascotaSeleccionada["nombre"]) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-microchip-mascota">
                                        Microchip (opcional)
                                    </label>
                                    <input id="campo-microchip-mascota" class="form-control" name="id_microchip" maxlength="30" value="<?= escaparPanel($mascotaSeleccionada["id_microchip"] ?? "") ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-tipo-mascota">
                                        Tipo de animal
                                    </label>
                                    <input id="campo-tipo-mascota" class="form-control" name="tipo" maxlength="40" value="<?= escaparPanel($mascotaSeleccionada["tipo"]) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-raza-mascota">
                                        Raza
                                    </label>
                                    <input id="campo-raza-mascota" class="form-control" name="raza" maxlength="50" value="<?= escaparPanel($mascotaSeleccionada["raza"]) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-color-mascota">
                                        Color
                                    </label>
                                    <input id="campo-color-mascota" class="form-control" name="color" maxlength="40" value="<?= escaparPanel($mascotaSeleccionada["color"]) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-sexo-mascota">
                                        Sexo
                                    </label>
                                    <input id="campo-sexo-mascota" class="form-control" name="sexo" maxlength="20" value="<?= escaparPanel($mascotaSeleccionada["sexo"]) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-peso-mascota">
                                        Peso (kg)
                                    </label>
                                    <input id="campo-peso-mascota" class="form-control" type="number" name="peso" min="0" max="9999.99" step="0.01" value="<?= escaparPanel($mascotaSeleccionada["peso"]) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="campo-fecha-mascota">
                                        Fecha de nacimiento
                                    </label>
                                    <input id="campo-fecha-mascota" class="form-control" type="date" name="fecha_nacimiento" max="<?= date("Y-m-d") ?>" value="<?= escaparPanel($mascotaSeleccionada["fecha_nacimiento"]) ?>" required>
                                </div>
                            </div>
                            <button id="boton-guardar-mascota" class="btn boton-sienra mt-4" type="submit">
                                Guardar cambios
                            </button>
                        <?php endif; ?>
                        <a class="btn boton-borde-sienra <?= $tieneModalEliminar ? "" : "mt-4" ?>" href="mascotas.php">
                            Cancelar
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show">
    </div>
    <?php endif; ?>

<?php require __DIR__ . "/partes/pie_panel.php"; ?>
