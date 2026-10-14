<?php
// Carga e interpreta el código de conexion.php. Si el archivo no existe, corta la ejecución por seguridad (require_once)
require_once 'conexion.php';

// Evalúa la variable global $_SERVER para verificar si el usuario llegó aquí mediante un envío por formulario POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // -----------------------------------------------------------------------------------------
    // 1. RECEPCIÓN DE DATOS (Lectura de las cajas enviadas por el pasamanos HTML)
    // -----------------------------------------------------------------------------------------

    // Lee la variable 'producto' que viene en el formulario y la almacena en $nombreProducto
    $nombreProducto = $_POST['producto'];

    // Lee la variable 'precio' y mediante (float) la convierte forzadamente a un número de punto flotante por seguridad
    $precio = (float)$_POST['precio'];

    // Lee la cadena de texto de 'categorias' (ejemplo: "Muebles, Oficina, Oferta") y la guarda en $categoriasTexto
    $categoriasTexto = $_POST['categorias'];

    // -----------------------------------------------------------------------------------------
    // 2. INSERCIÓN EN LA BASE DE DATOS MEDIANTE PDO (CONSULTA PREPARADA)
    // -----------------------------------------------------------------------------------------
    try {
        // Redactamos la instrucción SQL usando marcadores con nombre (:nombre, :precio, :cats) para prevenir Inyección SQL
        $sql = "INSERT INTO productos (nombre, precio, categorias) VALUES (:nombre, :precio, :cats)";
        
        // Preparamos la consulta en el servidor de base de datos antes de enviarle los datos reales
        $stmt = $conexion->prepare($sql);

        // Asociamos los marcadores con las variables de PHP y ejecutamos la consulta en la BD
        $stmt->execute([
            ':nombre' => $nombreProducto,
            ':precio' => $precio,
            ':cats'   => $categoriasTexto
        ]);

        // Si la inserción ocurrió sin ningún problema, creamos esta variable bandera en true
        $exito = true;

    } catch (PDOException $e) {
        // Si ocurre un error en la base de datos (ejemplo: la tabla no existe), capturamos el mensaje de error
        $error = $e->getMessage();
    }

    // -----------------------------------------------------------------------------------------
    // 3. TRANSFORMACIÓN DE DATOS (Procesamiento de cadenas a arrays)
    // -----------------------------------------------------------------------------------------

    // Toma la cadena $categoriasTexto y la corta por cada coma ",", generando un Array con cada elemento
    $listaCategorias = explode(",", $categoriasTexto);

} else {
    // Si la persona intenta entrar a este archivo directo escribiendo la URL sin usar el formulario, se activa el else
    
    // Redirige automáticamente el navegador hacia la página del formulario
    header("Location: alta_producto.php");

    // Detiene completamente la ejecución del servidor para que no cargue el resto del código
    exit();
}
?>

<!-- Comienza la plantilla HTML que responderá en pantalla tras procesar los datos -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Resumen de Producto</title>
</head>
<body>

    <!-- Estructura condicional corta: Verifica si existe la variable $exito para mostrar el mensaje de confirmación -->
    <?php if (isset($exito)): ?>
        <!-- Muestra una confirmación en color verde -->
        <p style="color: green; font-weight: bold;">✔ Producto guardado con éxito en la BD.</p>
    <?php endif; ?>

    <!-- Verifica si ocurrió una excepción durante el INSERT para mostrar la alerta correspondiente -->
    <?php if (isset($error)): ?>
        <!-- Muestra el mensaje detallado del error de base de datos en color rojo -->
        <p style="color: red; font-weight: bold;">✘ Error: <?php echo $error; ?></p>
    <?php endif; ?>

    <!-- htmlspecialchars() desinfecta el texto imprimiendo caracteres especiales como entidades HTML, evitando ataques XSS -->
    <h1>Producto: <?php echo htmlspecialchars($nombreProducto); ?></h1>

    <!-- number_format() le da formato de moneda al número definiendo 2 decimales -->
    <p>Precio: $<?php echo number_format($precio, 2); ?></p>

    <!-- ----------------------------------------------------------------------------------------- -->
    <!-- LÓGICA CONDICIONAL EVALUANDO DATO NUMÉRICO -->
    <!-- ----------------------------------------------------------------------------------------- -->
    <?php if ($precio > 100): ?>
        <!-- Si el precio es estrictamente mayor a 100, se renderiza este párrafo -->
        <p><strong>Clasificación:</strong> Producto de Alta Gama.</p>
    <?php else: ?>
        <!-- Si el precio es menor o igual a 100, se renderiza esta alternativa -->
        <p><strong>Clasificación:</strong> Producto Accesible.</p>
    <?php endif; ?>

    <h3>Categorías asignadas:</h3>
    <ul>
        <!-- ----------------------------------------------------------------------------------------- -->
        <!-- RECORRIDO DEL ARRAY MEDIANTE UN BUCLE FOREACH -->
        <!-- ----------------------------------------------------------------------------------------- -->
        <?php foreach ($listaCategorias as $cat): ?>
            <!-- trim() elimina espacios en blanco adicionales antes y después de cada palabra -->
            <li><?php echo trim($cat); ?></li>
        <?php endforeach; ?>
    </ul>

    <br>
    <!-- Enlace que permite regresar al formulario para cargar un nuevo registro -->
    <a href="alta_producto.php">← Cargar otro producto</a>

</body>
</html>