<?php
// Comentarios de estudio: entrega 24/10/2026.
// Las áreas y sus enlaces se definen de forma fija, sin aceptar rutas libres del visitante.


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

$areasPanel = array_replace(array_flip(["cuentas", "pacientes", "vacunas", "inventario", "atencion", "facturacion"]), $areasPanel);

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
        "descripcion" => "Consultas, cirugías, guardería y acicalamiento, con o sin cita previa.",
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

// Las funciones nuevas conservan el menú y la estructura del panel.
$seccionesPanel += [
    "credenciales" => ["nombre"=>"Credenciales", "pagina"=>"credenciales.php", "descripcion"=>"Credenciales", "tabla"=>"login", "alta"=>"", "boton"=>""],
    "bajas" => ["nombre"=>"Registros dados de baja", "pagina"=>"bajas.php", "descripcion"=>"Registros dados de baja", "tabla"=>"usuario", "alta"=>"", "boton"=>""],
    "bitacora" => ["nombre"=>"Bitácora", "pagina"=>"bitacora.php", "descripcion"=>"Bitácora", "tabla"=>"bitacora", "alta"=>"", "boton"=>""],
    "avisos" => ["nombre"=>"Mis avisos", "pagina"=>"avisos.php", "descripcion"=>"Mis avisos", "tabla"=>"notificacion", "alta"=>"", "boton"=>""],
    "llegadas" => ["nombre"=>"Sala de espera", "pagina"=>"llegadas.php", "descripcion"=>"Sala de espera", "tabla"=>"cita", "alta"=>"", "boton"=>""],
    "mi_clinica" => ["nombre"=>"Mis mascotas y atenciones", "pagina"=>"mi_clinica.php", "descripcion"=>"Mis mascotas y atenciones", "tabla"=>"mascota", "alta"=>"", "boton"=>""],
    "reportes" => ["nombre"=>"Reportes", "pagina"=>"reportes.php", "descripcion"=>"Reportes de ventas", "tabla"=>"factura", "alta"=>"", "boton"=>""],
    "movimientos" => ["nombre"=>"Movimientos de stock", "pagina"=>"movimientos.php", "descripcion"=>"Movimientos de stock", "tabla"=>"movimiento_stock", "alta"=>"", "boton"=>""],
    "respaldos" => ["nombre"=>"Respaldos y restauración", "pagina"=>"respaldos.php", "descripcion"=>"Respaldos y restauración", "tabla"=>"version_esquema", "alta"=>"", "boton"=>""],
    "sistema" => ["nombre"=>"Estado del sistema", "pagina"=>"sistema.php", "descripcion"=>"Estado del sistema", "tabla"=>"tarea_programada", "alta"=>"", "boton"=>""],
];
$areasPanel["cuentas"]["secciones"][]="credenciales";
$areasPanel["atencion"]["secciones"][]="llegadas";
$areasPanel["facturacion"]["secciones"][]="reportes";
$areasPanel["inventario"]["secciones"][]="movimientos";
// Los avisos y el portal del cliente se abren desde la cabecera, no desde el menú de trabajo.
$areasPanel["administracion"]=["nombre"=>"Administración del sistema", "secciones"=>["bajas","bitacora","respaldos","sistema"]];

if (isset($rolPanel)) {
    foreach ($areasPanel as $clave => &$area) {
        $area["secciones"] = array_values(array_filter($area["secciones"], fn($seccion) => tienePermiso($rolPanel, $seccion)));
        if (!$area["secciones"]) unset($areasPanel[$clave]);
    }
    unset($area);
}
$areaActualPanel = "";
$nombreAreaPanel = "Administración";
$datosSeccionPanel = $seccionesPanel[$seccionPanel] ?? null;

foreach ($areasPanel as $claveArea => $area) {
    if (in_array($seccionPanel, $area["secciones"], true)) {
        $areaActualPanel = $claveArea;
        $nombreAreaPanel = $area["nombre"];
    }
}
