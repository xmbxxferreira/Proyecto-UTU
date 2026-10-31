<?php
// Los nombres de cargos y operaciones son fijos; no se aceptan permisos libres.
if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
$nombresRoles = [
    "administrador" => "Administrador", "recepcionista" => "Recepcionista",
    "veterinario" => "Veterinario", "peluquero" => "Peluquero",
    "tecnico" => "Técnico de guardería", "stock" => "Encargado de stock",
    "soporte" => "Soporte técnico", "cliente" => "Cliente",
];

// Cada operación se comprueba en PHP, además de mostrar los enlaces correspondientes.
$permisosRoles = [
    "recepcionista" => [
        "inicio" => ["leer"], "usuarios" => ["leer", "crear", "modificar"],
        "mascotas" => ["leer", "crear", "modificar"],
        "citas" => ["leer", "crear", "modificar", "eliminar"],
        "servicios" => ["leer", "crear", "modificar"],
        "proveedores" => ["leer"], "productos" => ["leer"],
        "vacunas" => ["leer"], "lotes_vacunas" => ["leer"],
        "facturas" => ["leer", "crear", "modificar"], "reportes" => ["leer"],
        "llegadas" => ["leer", "crear", "modificar"], "avisos" => ["leer", "modificar"],
    ],
    "veterinario" => [
        "inicio" => ["leer"], "usuarios" => ["leer"], "mascotas" => ["leer"],
        "historias" => ["leer", "crear", "modificar"], "citas" => ["leer"],
        "servicios" => ["leer", "crear", "modificar"],
        "vacunas" => ["leer"], "lotes_vacunas" => ["leer"],
        "vacunaciones" => ["leer", "crear", "modificar"], "productos" => ["leer"],
        "llegadas" => ["leer", "modificar"], "avisos" => ["leer", "modificar"],
    ],
    "peluquero" => ["inicio" => ["leer"], "servicios" => ["leer", "crear", "modificar"], "llegadas" => ["leer", "modificar"], "avisos" => ["leer", "modificar"]],
    "tecnico" => ["inicio" => ["leer"], "servicios" => ["leer", "crear", "modificar"], "llegadas" => ["leer", "modificar"], "avisos" => ["leer", "modificar"]],
    "stock" => [
        "inicio" => ["leer"], "productos" => ["leer", "crear", "modificar"],
        "lotes_productos" => ["leer", "crear", "modificar"], "proveedores" => ["leer"],
        "vacunas" => ["leer", "crear", "modificar"], "lotes_vacunas" => ["leer", "crear", "modificar"],
        "reportes" => ["leer"], "movimientos" => ["leer", "crear"], "avisos" => ["leer", "modificar"],
    ],
    "soporte" => ["inicio" => ["leer"], "sistema" => ["leer", "modificar"]],
    "cliente" => ["avisos" => ["leer", "modificar"], "mi_clinica" => ["leer"]],
];

function tienePermiso($rol, $seccion, $operacion = "leer")
{
    global $permisosRoles;
    // El portal personal pertenece únicamente a clientes, también frente al acceso directo.
    if ($seccion==="mi_clinica") return $rol==="cliente" && $operacion==="leer";
    return $rol === "administrador" || in_array($operacion, $permisosRoles[$rol][$seccion] ?? [], true);
}

function tiposServiciosPermitidos($rol)
{
    // La guardería y la peluquería conservan sus responsables propios.
    $tipos = ["veterinario" => ["consulta", "cirugia"], "peluquero" => ["acicalamiento"], "tecnico" => ["guarderia"]];
    return $tipos[$rol] ?? ["consulta", "cirugia", "guarderia", "acicalamiento"];
}
