<?php
// El administrador habilita accesos, modifica el usuario y restablece contraseñas.
if (!defined("ACCESO_APLICACION")) exit("Acceso no permitido.");
require_once dirname(__DIR__) . "/datos/datos_credenciales.php";
require_once dirname(__DIR__) . "/datos/datos_campos_documento.php";
$tituloPanel="Credenciales de acceso"; $seccionPanel="credenciales";
$descripcionPanel="Administrá el acceso sin borrar los datos personales ni los historiales.";
require dirname(__DIR__) . "/config/panel.php";
$busqueda=trim($_GET["busqueda"] ?? "");
if ($_SERVER["REQUEST_METHOD"] === "POST" && verificarFormularioPanel()) {
    $cedula=trim($_POST["cedula"] ?? ""); $nombre=trim($_POST["nombre_usuario"] ?? "");
    $clave=$_POST["contrasena"] ?? ""; $confirmacion=$_POST["confirmar_contrasena"] ?? "";
    $activo=($_POST["activo"] ?? "0") === "1" ? 1 : 0;
    if (!preg_match('/^\d{7,8}$/',$cedula) || !preg_match('/^[A-Za-z0-9._]{4,30}$/',$nombre)) $errorPanel="Revisá la cédula y el nombre de acceso.";
    elseif ($clave !== "" && (strlen($clave)<8 || strlen($clave)>72 || $clave!==$confirmacion)) $errorPanel="La contraseña debe tener entre 8 y 72 caracteres y coincidir con su confirmación.";
    elseif ($cedula===$cedulaSesion && (!$activo || $clave!=="")) $errorPanel="Para cambiar tu contraseña usá Mi perfil. Tu acceso actual debe permanecer activo.";
    elseif (($_POST["confirmar"] ?? "")!=="si") $errorPanel="Confirmá el cambio de credenciales.";
    if ($errorPanel==="") {
        $conexion->begin_transaction();
        try {
            DatosCredenciales::guardar($conexion,$cedula,$nombre,$clave==="" ? "" : password_hash($clave,PASSWORD_DEFAULT),$activo);
            DatosCamposDocumento::cambiarVersionSesion($conexion,$cedula);
            $conexion->commit();
            if ($cedula===$cedulaSesion) $_SESSION["version_sesion"]++;
            terminarPanel("credenciales.php","Las credenciales se actualizaron. Las sesiones anteriores quedaron invalidadas.");
        } catch (Throwable $error) {
            $conexion->rollback(); $errorPanel="No se guardó el acceso. Revisá que la cuenta exista y el nombre de usuario no esté repetido.";
        }
    }
}
$consulta=DatosCredenciales::listar($conexion,$busqueda); $cuentas=$consulta->get_result()->fetch_all(MYSQLI_ASSOC);$consulta->close();
$cuentaElegida=null;
foreach ($cuentas as $cuenta) if ($cuenta["cedula"]===($_GET["cedula"] ?? $_POST["cedula"] ?? "")) $cuentaElegida=$cuenta;
require dirname(__DIR__) . "/vistas/credenciales.php";
$conexion->close();
