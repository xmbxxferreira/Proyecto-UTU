<?php
// Configuración de esta entrega académica para XAMPP.
// Importar base_datos/instalacion_completa.sql con phpMyAdmin.
// XAMPP normalmente usa root sin contraseña y el puerto 3306.
// Si MySQL tiene otra clave o puerto, modificar los valores correspondientes.
if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
return [
    "servidor" => getenv("VET_DB_HOST") ?: "127.0.0.1",
    "puerto" => (int) (getenv("VET_DB_PORT") ?: 3306),
    "usuario" => getenv("VET_DB_USER") ?: "root",
    "contrasena" => getenv("VET_DB_PASSWORD") ?: "",
    "base" => getenv("VET_DB_NAME") ?: "veterinaria_sienra",
    "url" => rtrim(getenv("VET_URL") ?: "http://localhost/Proyecto%20OPT", "/"),
    // La clave de esta copia permite probar los respaldos y la restauración.
    "clave_respaldo" => getenv("VET_BACKUP_KEY") ?: "81b853394e3c2a41137bdd2ce8bbafd7ec65bfd4b8f60724a241a4b11365bf96",
    // Valores ilustrativos para los pedidos y las facturas de la entrega.
    "rut_establecimiento" => getenv("VET_RUT") ?: "219999990019",
    "iva_tienda" => (float) (getenv("VET_SHOP_TAX") ?: 22),
    // El correo real se configurará después con la cuenta SMTP autorizada.
    "correo_host" => getenv("VET_SMTP_HOST") ?: "",
];
