<!-- Indica al navegador que la estructura del documento cumple con el estándar HTML5 -->
<!DOCTYPE html>

<!-- Apertura de la etiqueta principal definiendo el idioma de la página como español -->
<html lang="es">

<!-- El contenedor <head> almacena la configuración técnica de la página -->
<head>
    <!-- Define la codificación UTF-8 para garantizar la visualización correcta de tildes, eñes y caracteres especiales -->
    <meta charset="UTF-8">

    <!-- Título de la página que se muestra en la pestaña superior del navegador web -->
    <title>Alta de Producto</title>
</head>

<!-- El <body> encierra todo el contenido visual con el que va a interactuar el usuario -->
<body>

    <!-- Encabezado de nivel 2 que sirve de título para el formulario -->
    <h2>Registrar Nuevo Producto</h2>

    <!--
        ETIQUETA FORMULARIO: Es el contenedor del "pasamanos" de datos.
        - action="guardar_producto.php": Es la URL del archivo PHP destinatario que procesará la información.
        - method="POST": Especifica que los datos viajarán encapsulados en el cuerpo de la petición HTTP (no expuestos en la URL).
    -->
    <form action="guardar_producto.php" method="POST">
        
        <!-- Texto descriptivo para el campo 'nombre'. El atributo 'for' se enlaza directamente con el id="prod_nombre" -->
        <label for="prod_nombre">Nombre del Producto:</label><br>

        <!-- 
            CAMPO DE TEXTO:
            - type="text": Campo estándar para escribir texto.
            - id="prod_nombre": Usado por etiquetas <label>, estilos CSS y scripts JavaScript.
            - name="producto": ¡CLAVE PRINCIPAL! Es la etiqueta que usará PHP para leer el dato mediante $_POST['producto'].
            - required: Validación en cliente de HTML5 que impide enviar el formulario si este campo está vacío.
        -->
        <input type="text" id="prod_nombre" name="producto" required><br><br>

        <!-- Texto descriptivo para el campo de precio numérico -->
        <label for="prod_precio">Precio ($):</label><br>

        <!-- 
            CAMPO NUMÉRICO:
            - type="number": Restringe la entrada a números en navegadores.
            - step="0.01": Permite ingresar valores con centavos/decimales (por ejemplo: 19.99).
            - name="precio": Nombre con el que PHP recibirá el número en $_POST['precio'].
        -->
        <input type="number" step="0.01" id="prod_precio" name="precio" required><br><br>

        <!-- Texto descriptivo para las categorías -->
        <label for="prod_cat">Categorías (separadas por coma):</label><br>

        <!-- 
            CAMPO DE TEXTO CON EJEMPLO:
            - placeholder: Muestra un texto tenue dentro del campo que desaparece al escribir (orientación al usuario).
            - name="categorias": Nombre clave que utilizará PHP en $_POST['categorias'].
        -->
        <input type="text" id="prod_cat" name="categorias" placeholder="Electrónica, Hogar, Oferta" required><br><br>

        <!-- Botón de envío: Al hacer clic, dispara el método POST hacia la acción configurada en el <form> -->
        <button type="submit">Guardar Producto</button>

    </form> <!-- Fin del formulario -->

</body>
</html>