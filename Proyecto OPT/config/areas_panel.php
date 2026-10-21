<?php

// Agrupa las funciones existentes sin cambiar sus tablas ni sus formularios.
$areasPanel = [
    "cuentas" => [
        "nombre" => "Usuarios",
        "descripcion" => "Cuentas, datos personales y permisos de acceso.",
        "secciones" => ["usuarios"]
    ],
    "pacientes" => [
        "nombre" => "Pacientes",
        "descripcion" => "Mascotas, datos de sus responsables e historias clínicas.",
        "secciones" => ["mascotas", "historias"]
    ],
    "atencion" => [
        "nombre" => "Atención veterinaria",
        "descripcion" => "Citas y registro de los servicios realizados.",
        "secciones" => ["citas", "servicios"]
    ],
    "vacunas" => [
        "nombre" => "Vacunas",
        "descripcion" => "Tipos de vacunas, lotes y aplicaciones a las mascotas.",
        "secciones" => ["vacunas", "lotes_vacunas", "vacunaciones"]
    ],
    "inventario" => [
        "nombre" => "Inventario",
        "descripcion" => "Productos, cantidades por lote y proveedores.",
        "secciones" => ["productos", "lotes_productos", "proveedores"]
    ],
    "facturacion" => [
        "nombre" => "Facturación",
        "descripcion" => "Facturas y su detalle de productos o servicios.",
        "secciones" => ["facturas"]
    ]
];

// Los nombres y enlaces se reutilizan en el menú, el inicio y los listados.
$seccionesPanel = [
    "usuarios" => [
        "nombre" => "Usuarios",
        "pagina" => "panel_control.php",
        "descripcion" => "Datos personales, cuentas y roles de los usuarios.",
        "tabla" => "usuario",
        "alta" => "agregar_usuario.php",
        "boton" => "Agregar usuario"
    ],
    "mascotas" => [
        "nombre" => "Mascotas",
        "pagina" => "mascotas.php",
        "descripcion" => "Pacientes registrados y el cliente responsable de cada uno.",
        "tabla" => "mascota",
        "alta" => "mascotas.php?nuevo=1",
        "boton" => "Agregar mascota"
    ],
    "historias" => [
        "nombre" => "Historias clínicas",
        "pagina" => "historias_clinicas.php",
        "descripcion" => "Elegí una mascota para consultar, crear o modificar su historia clínica.",
        "tabla" => "historia_clinica",
        "alta" => "",
        "boton" => ""
    ],
    "citas" => [
        "nombre" => "Citas",
        "pagina" => "citas.php",
        "descripcion" => "Fecha, motivo y estado de la atención de cada mascota.",
        "tabla" => "cita",
        "alta" => "citas.php?nuevo=1",
        "boton" => "Agregar cita"
    ],
    "servicios" => [
        "nombre" => "Servicios realizados",
        "pagina" => "servicios.php",
        "descripcion" => "Consultas, cirugías, guardería y acicalamiento asociados a una cita.",
        "tabla" => "servicio",
        "alta" => "servicios.php?nuevo=1",
        "boton" => "Agregar servicio"
    ],
    "vacunas" => [
        "nombre" => "Catálogo de vacunas",
        "pagina" => "vacunas.php",
        "descripcion" => "Nombres de las vacunas. Sus lotes y aplicaciones se registran por separado.",
        "tabla" => "vacuna",
        "alta" => "vacunas.php?nuevo=1",
        "boton" => "Agregar vacuna"
    ],
    "lotes_vacunas" => [
        "nombre" => "Lotes de vacunas",
        "pagina" => "lotes_vacunas.php",
        "descripcion" => "Partida identificada por su número, proveedor y vencimiento.",
        "tabla" => "lote_vacuna",
        "alta" => "lotes_vacunas.php?nuevo=1",
        "boton" => "Agregar lote de vacuna"
    ],
    "vacunaciones" => [
        "nombre" => "Vacunaciones aplicadas",
        "pagina" => "vacunaciones.php",
        "descripcion" => "Vacunas aplicadas a una mascota, con fecha, lote y veterinario responsable.",
        "tabla" => "vacunacion",
        "alta" => "vacunaciones.php?nuevo=1",
        "boton" => "Registrar vacunación"
    ],
    "productos" => [
        "nombre" => "Productos",
        "pagina" => "productos.php",
        "descripcion" => "Datos generales y stock disponible, calculado a partir de sus lotes.",
        "tabla" => "producto",
        "alta" => "productos.php?nuevo=1",
        "boton" => "Agregar producto"
    ],
    "lotes_productos" => [
        "nombre" => "Lotes de productos",
        "pagina" => "lotes_productos.php",
        "descripcion" => "Cada ingreso de mercadería: producto, proveedor, cantidades y fechas.",
        "tabla" => "lote_producto",
        "alta" => "lotes_productos.php?nuevo=1",
        "boton" => "Agregar lote de producto"
    ],
    "proveedores" => [
        "nombre" => "Proveedores",
        "pagina" => "proveedores.php",
        "descripcion" => "Datos de contacto de quienes suministran los productos.",
        "tabla" => "proveedor",
        "alta" => "proveedores.php?nuevo=1",
        "boton" => "Agregar proveedor"
    ],
    "facturas" => [
        "nombre" => "Facturas",
        "pagina" => "facturas.php",
        "descripcion" => "Facturas registradas y sus líneas de productos o servicios.",
        "tabla" => "factura",
        "alta" => "facturas.php?nuevo=1",
        "boton" => "Agregar factura"
    ]
];

$areaActualPanel = "";
$nombreAreaPanel = "Administración";
$datosSeccionPanel = $seccionesPanel[$seccionPanel] ?? null;

foreach ($areasPanel as $claveArea => $area) {
    if (in_array($seccionPanel, $area["secciones"], true)) {
        $areaActualPanel = $claveArea;
        $nombreAreaPanel = $area["nombre"];
    }
}
