<?php
// Comentarios de estudio: entrega 24/10/2026.
// Responsabilidad: reglas y elementos compartidos de la aplicación.
// Las decisiones quedan aquí; las consultas se piden a datos y el HTML se deja en vistas.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}

if ($confirmacionEliminarPanel !== null) {
    // Solo admite las tres bajas que se solicitan desde otro formulario.
    $accionConfirmada = $confirmacionEliminarPanel["accion"];
    if ($accionConfirmada === "eliminar_linea") {
        $paginaConfirmacion = "facturas.php";
        $enlaceCancelar = "facturas.php?editar=" . (int) $confirmacionEliminarPanel["num_factura"];
        $descripcionEliminar = nombreRegistroPanel("linea", (int) $confirmacionEliminarPanel["id_detalle"]);
    } else {
        $paginaConfirmacion = "historias_clinicas.php";
        $enlaceCancelar = "historias_clinicas.php?editar=" . (int) $confirmacionEliminarPanel["id_mascota"];
        $descripcionEliminar = $accionConfirmada === "eliminar_historia"
            ? "la historia clínica de " . nombreRegistroPanel("historias", (int) $confirmacionEliminarPanel["id_mascota"])
            : "el antecedente: " . ($confirmacionEliminarPanel["descripcion"] ?? "registro seleccionado");
    }
}
