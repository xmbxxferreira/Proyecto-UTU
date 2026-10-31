<?php
// Comentarios de estudio: entrega 24/10/2026.
// Presentación: recibe las variables preparadas por el controlador.
// Las condiciones y recorridos de esta plantilla deciden qué mostrar, no qué guardar.

if (!defined("ACCESO_APLICACION")) {
    http_response_code(403);
    exit("Acceso no permitido.");
}
?>
            <?php require __DIR__ . "/confirmar_eliminacion.php"; ?>
        </main>
    </div>
<script src="assets/js/panel.js" defer></script>
<script src="assets/js/confirmaciones.js" defer></script>
<script src="assets/js/avisos.js" defer></script>
</body>
</html>

