<?php
// Contraseña ingresada por el usuario en el formulario
$passwordUsuario = "MiContraseñaSegura123!";

// Generar el hash de la contraseña
$hash = password_hash($passwordUsuario, PASSWORD_DEFAULT);

// Este es el valor que debes guardar en la base de datos (campo VARCHAR 255)
echo "Hash generado: " . $hash;
?>