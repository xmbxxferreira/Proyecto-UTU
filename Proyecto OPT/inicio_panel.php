<?php

$tituloPanel = "Panel de control";
$seccionPanel = "inicio";
$descripcionPanel = "Elegí el área en la que necesitás trabajar.";
require_once __DIR__ . "/config/panel.php";
require_once __DIR__ . "/config/areas_panel.php";

// Cuenta los registros reales; los nombres de tabla provienen de la lista fija.
$cantidadesPanel = [];

foreach ($seccionesPanel as $claveSeccion => $seccion) {
    $resultadoCantidad = $conexion->query("SELECT COUNT(*) AS cantidad FROM " . $seccion["tabla"]);
    $cantidadesPanel[$claveSeccion] = (int) $resultadoCantidad->fetch_assoc()["cantidad"];
}

// Clientes no es lo mismo que usuarios: también existen cuentas de empleados.
$cantidadClientes = (int) $conexion->query("SELECT COUNT(*) AS cantidad FROM cliente")->fetch_assoc()["cantidad"];
$resumenPanel = [
    [
        "nombre" => "Clientes",
        "cantidad" => $cantidadClientes,
        "detalle" => "Personas registradas como clientes",
        "enlace" => "panel_control.php?rol=cliente"
    ],
    [
        "nombre" => "Mascotas",
        "cantidad" => $cantidadesPanel["mascotas"],
        "detalle" => "Pacientes vinculados a sus responsables",
        "enlace" => "mascotas.php"
    ],
    [
        "nombre" => "Citas",
        "cantidad" => $cantidadesPanel["citas"],
        "detalle" => "Todas las citas, incluidas las ya atendidas",
        "enlace" => "citas.php"
    ],
    [
        "nombre" => "Servicios",
        "cantidad" => $cantidadesPanel["servicios"],
        "detalle" => "Servicios registrados para las mascotas",
        "enlace" => "servicios.php"
    ],
    [
        "nombre" => "Facturas",
        "cantidad" => $cantidadesPanel["facturas"],
        "detalle" => "Comprobantes con sus líneas de detalle",
        "enlace" => "facturas.php"
    ],
    [
        "nombre" => "Vacunaciones",
        "cantidad" => $cantidadesPanel["vacunaciones"],
        "detalle" => "Aplicaciones registradas en las mascotas",
        "enlace" => "vacunaciones.php"
    ]
];

require __DIR__ . "/partes/encabezado_panel.php";
?>
<section class="resumen-inicio-panel" aria-labelledby="titulo-resumen-panel">
    <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-3">
        <h2 id="titulo-resumen-panel" class="h4 mb-0">Resumen de datos registrados</h2>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm boton-borde-sienra" href="agregar_usuario.php">Agregar cliente</a>
            <a class="btn btn-sm boton-borde-sienra" href="mascotas.php?nuevo=1">Agregar mascota</a>
            <a class="btn btn-sm boton-sienra" href="citas.php?nuevo=1">Agendar cita</a>
        </div>
    </div>
    <div class="row g-3">
        <?php foreach ($resumenPanel as $dato): ?>
            <div class="col-12 col-sm-6 col-xl-4">
                <a class="tarjeta-resumen-panel" href="<?= escaparPanel($dato['enlace']) ?>">
                    <span class="nombre-resumen-panel"><?= escaparPanel($dato["nombre"]) ?></span>
                    <strong class="numero-resumen-panel"><?= $dato["cantidad"] ?></strong>
                    <span class="detalle-resumen-panel"><?= escaparPanel($dato["detalle"]) ?></span>
                    <span class="enlace-resumen-panel">Ver listado →</span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<!-- La guía separa el registro previo, la agenda y la atención realizada. -->
<section class="orientacion-panel" aria-labelledby="titulo-guia-agenda">
    <h2 id="titulo-guia-agenda" class="h4 mb-2">Cómo agendar y registrar una atención</h2>
    <p class="mb-3">Buscá primero al cliente y su mascota para no registrarlos dos veces. Si ya están creados, podés ir directamente a las citas.</p>
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <div class="h-100 bg-white border rounded-3 p-3">
                <h3 class="h6">Comprobar los datos</h3>
                <p class="small mb-2">En Usuarios, revisá los datos de contacto del cliente. Si es nuevo, registralo como cliente y agregá su mascota indicando quién es el responsable.</p>
                <a class="small" href="panel_control.php?rol=cliente">Consultar clientes</a>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="h-100 bg-white border rounded-3 p-3">
                <h3 class="h6">Agendar la cita</h3>
                <p class="small mb-2">En Citas, elegí al cliente y su mascota. Completá la fecha, la hora, el motivo y el estado. Revisá el horario antes de guardar.</p>
                <a class="small" href="citas.php?nuevo=1">Crear una cita</a>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="h-100 bg-white border rounded-3 p-3">
                <h3 class="h6">Registrar lo realizado</h3>
                <p class="small mb-2">Cuando se atienda a la mascota, registrá el servicio asociado a su cita, el veterinario, el precio y las observaciones. Revisá también su historia clínica.</p>
                <a class="small" href="servicios.php">Consultar servicios</a>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="h-100 bg-white border rounded-3 p-3">
                <h3 class="h6">Completar los registros</h3>
                <p class="small mb-2">Si se aplicó una vacuna, registrala con su lote y fecha. Para facturar, seleccioná al cliente y agregá los servicios o productos correspondientes.</p>
                <a class="small" href="facturas.php">Consultar facturas</a>
            </div>
        </div>
    </div>
</section>
<h2 class="h4 mb-3">Elegí un área de trabajo</h2>
<!-- Las tarjetas reúnen las funciones de una misma área. -->
<section class="inicio-areas-panel" aria-label="Áreas de administración">
    <?php foreach ($areasPanel as $claveArea => $area): ?>
        <article class="tarjeta-area-panel">
            <div class="titulo-area-panel">
                <span class="etiqueta-panel">Área de trabajo</span>
                <h2><?= escaparPanel($area["nombre"]) ?></h2>
                <p><?= escaparPanel($area["descripcion"]) ?></p>
            </div>
            <div class="accesos-area-panel">
                <?php foreach ($area["secciones"] as $claveSeccion): ?>
                    <?php $seccion = $seccionesPanel[$claveSeccion]; ?>
                    <a class="acceso-area-panel" href="<?= escaparPanel($seccion['pagina']) ?>">
                        <span>
                            <strong><?= escaparPanel($seccion["nombre"]) ?></strong>
                            <small><?= escaparPanel($seccion["descripcion"]) ?></small>
                        </span>
                        <span class="contador-area-panel" aria-label="<?= $cantidadesPanel[$claveSeccion] ?> <?= $cantidadesPanel[$claveSeccion] === 1 ? 'registro' : 'registros' ?>">
                            <strong><?= $cantidadesPanel[$claveSeccion] ?></strong>
                            <small><?= $cantidadesPanel[$claveSeccion] === 1 ? 'registro' : 'registros' ?></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . "/partes/pie_panel.php"; ?>
