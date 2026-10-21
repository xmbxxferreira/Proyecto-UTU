<?php

require_once __DIR__ . "/config/sesion.php";

// Inicia la sesión y prepara los datos que cambian la navegación.
iniciarSesionSegura();

$sesionActiva = isset($_SESSION["cedula_usuario"]);
$nombreSesion = htmlspecialchars($_SESSION["nombre"] ?? "");
$rolSesion = $_SESSION["rol_usuario"] ?? "cliente";

// Cantidad de productos en el carrito, para mostrarla junto al botón del carrito.
$conteoCarrito = 0;
if ($sesionActiva) {
    try {
        require_once __DIR__ . "/config/conexion.php";
        require_once __DIR__ . "/config/tienda.php";
        $conexionIndice = (new ConexionBaseDatos())->conectar();
        $conteoCarrito = tiendaConteoCarrito($conexionIndice, $_SESSION["cedula_usuario"]);
        $conexionIndice->close();
    } catch (Throwable $error) {
        $conteoCarrito = 0;
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Clínica Veterinaria Sienra: atención veterinaria, cirugía, vacunación, guardería y productos para mascotas en Maldonado.">
    <title>Clínica Veterinaria Sienra</title>
    <link rel="icon" href="assets/img/logo-sienra-provisional.png" type="image/png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <header>
        <!-- Navegación principal de la página. -->
        <nav class="navbar navbar-expand-lg navbar-dark fixed-top barra-navegacion-sienra">
            <div class="container">
                <a class="navbar-brand marca-sienra" href="#seccion-inicio">
                    <span class="logo-marca">
                        <img src="assets/img/logo-sienra-provisional.png" alt="Logo de Clínica Veterinaria Sienra">
                    </span>
   
                    <span class="texto-marca">
                        <span>Clínica Veterinaria</span>
                        <strong>Sienra</strong>
                    </span>
                </a>

                <?php if ($sesionActiva && $rolSesion === "administrador"): ?>
                    <a class="enlace-panel-administrador" href="inicio_panel.php">Panel de control</a>
                <?php endif; ?>

                <button
                    id="boton-menu-principal"
                    class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#menu-principal"
                    aria-controls="menu-principal"
                    aria-expanded="false"
                    aria-label="Abrir o cerrar menú"
                >
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="menu-principal">
                    <ul class="navbar-nav mx-auto mb-3 mb-lg-0">
                        <!-- Las secciones de la página principal están agrupadas en un menú desplegable. -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="menu-clinica" role="button" data-bs-toggle="dropdown" aria-expanded="false">La clínica</a>
                            <ul class="dropdown-menu" aria-labelledby="menu-clinica">
                                <li><a class="dropdown-item" href="#seccion-inicio">Inicio</a></li>
                                <li><a class="dropdown-item" href="#seccion-nosotros">Nosotros</a></li>
                                <li><a class="dropdown-item" href="#seccion-servicios">Servicios</a></li>
                                <li><a class="dropdown-item" href="#seccion-atencion">Cómo trabajamos</a></li>
                                <li><a class="dropdown-item" href="#seccion-ubicacion">Ubicación</a></li>
                            </ul>
                        </li>
                        
                        <li class="nav-item"><a class="nav-link" href="agenda.php">Agenda</a></li>
                        <li class="nav-item"><a class="nav-link" href="tienda.php">Productos</a></li>
                    </ul>

                    <?php if ($sesionActiva): ?>
                        <div class="d-flex flex-column flex-lg-row gap-2 align-items-lg-center usuario-navegacion">
                            <span>Hola, <strong><?= $nombreSesion ?></strong></span>
                            <a class="btn boton-borde-sienra" href="carrito.php">🛒 Carrito<?php if ($conteoCarrito > 0): ?> <span class="badge text-bg-secondary"><?= (int) $conteoCarrito ?></span><?php endif; ?></a>
                            <a class="btn boton-borde-sienra" href="perfil.php">Mi perfil</a>
                            <a class="btn boton-borde-sienra" href="cerrar_sesion.php">Cerrar sesión</a>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column flex-lg-row gap-2">
                            <a class="btn boton-borde-sienra" href="login.php">Ingresar</a>
                            <a class="btn boton-sienra" href="registro.php">Registrarse</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <main id="contenido-principal">
        <!-- Presentación principal de la veterinaria. -->
        <section class="seccion-principal" id="seccion-inicio">
            <div class="container">
                <div class="row align-items-center gy-5">
                    <div class="col-lg-6">
                        <span class="texto-superior">Atención veterinaria en Maldonado</span>
                        <h1>Cuidamos su salud en cada etapa</h1>
                        <p class="texto-principal">
                            Ofrecemos consulta veterinaria, vacunación, cirugía, guardería, acicalamiento y productos para acompañar el cuidado de su mascota.
                        </p>
                        <div class="d-flex flex-column flex-sm-row gap-3 botones-principales">
                            <a class="btn btn-light btn-lg" href="#seccion-servicios">Conocer los servicios</a>
                            <a class="btn boton-borde-principal btn-lg" href="#seccion-ubicacion">Cómo llegar</a>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="galeria-principal">
                            <div class="foto-principal-grande">
                                <img src="assets/img/clinica-pasillo.png" alt="Pasillo y productos de Clínica Veterinaria Sienra">
                            </div>
                            <div class="foto-principal-pequena">
                                <img src="assets/img/farmacia-veterinaria.png" alt="Farmacia veterinaria de la clínica">
                            </div>
                            <div class="nota-principal">
                                <strong>Todo en un mismo lugar</strong>
                                <span>Salud, cuidado y productos para su mascota.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Información general sobre la veterinaria. -->
        <section class="espacio-seccion seccion-nosotros" id="seccion-nosotros">
            <div class="container">
                <div class="row align-items-center g-5">
                    <div class="col-lg-6">
                        <div class="contenedor-foto-nosotros">
                            <img class="foto-nosotros" src="assets/img/petshop-accesorios-mejorada.png" alt="Accesorios y productos para mascotas">
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="panel-texto-nosotros">
                            <span class="subtitulo-seccion subtitulo-seccion-claro">Sobre nosotros</span>
                            <h2>Un equipo que conoce y acompaña a cada paciente</h2>
                            <p class="texto-destacado-seccion">
                                En Clínica Veterinaria Sienra trabajamos para brindar una atención responsable y comprensible, considerando las necesidades de cada mascota y las inquietudes de su familia.
                            </p>
                            <p>
                                La clínica reúne servicios veterinarios, vacunación, cirugía, guardería, acicalamiento y un sector de productos. Esto permite resolver distintas necesidades en un mismo lugar y mantener una atención más organizada.
                            </p>
                            <p class="mb-0">
                                Nuestro objetivo es que cada persona reciba orientación clara y que cada paciente sea atendido con el tiempo, el cuidado y el seguimiento que corresponden.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Servicios disponibles para las mascotas. -->
        <section class="espacio-seccion seccion-servicios" id="seccion-servicios">
            <div class="container">
                <div class="mb-5">
                    <span class="subtitulo-seccion">Nuestros servicios</span>
                    <h2 class="mb-0">Cuidado completo para su mascota</h2>
                </div>

                <div class="row g-4">
                    <div class="col-md-6 col-xl-4">
                        <article class="tarjeta-servicio h-100">
                            <h3>Consulta veterinaria</h3>
                            <p>Evaluación profesional, diagnóstico y seguimiento de la salud de cada paciente.</p>
                        </article>
                    </div>
                    <div class="col-md-6 col-xl-4">
                        <article class="tarjeta-servicio h-100">
                            <h3>Vacunación</h3>
                            <p>Registro y aplicación de vacunas para mantener al día su plan sanitario.</p>
                        </article>
                    </div>
                    <div class="col-md-6 col-xl-4">
                        <article class="tarjeta-servicio h-100">
                            <h3>Cirugía</h3>
                            <p>Procedimientos programados con el control y los cuidados correspondientes.</p>
                        </article>
                    </div>
                    <div class="col-md-6 col-xl-4">
                        <article class="tarjeta-servicio h-100">
                            <h3>Guardería</h3>
                            <p>Estadías registradas para acompañar y cuidar a la mascota durante su permanencia.</p>
                        </article>
                    </div>
                    <div class="col-md-6 col-xl-4">
                        <article class="tarjeta-servicio h-100">
                            <h3>Acicalamiento</h3>
                            <p>Servicios de higiene y cuidado adaptados a las necesidades de cada mascota.</p>
                        </article>
                    </div>
                    <div class="col-md-6 col-xl-4">
                        <article class="tarjeta-servicio h-100">
                            <h3>Pet shop y farmacia</h3>
                            <p>Alimentos, medicamentos y accesorios seleccionados para su bienestar diario.</p>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <!-- Pasos generales de la atención. -->
        <section class="espacio-seccion seccion-proceso" id="seccion-atencion">
            <div class="container">
                <div class="text-center titulo-seccion-angosto mx-auto mb-5">
                    <span class="subtitulo-seccion">Cómo trabajamos</span>
                    <h2>Una atención clara de principio a fin</h2>
                </div>

                <div class="row g-4 fila-proceso">
                    <div class="col-md-4">
                        <div class="paso-proceso">
                            <span>1</span>
                            <h3>Ingreso y registro</h3>
                            <p>El cliente es recibido por orden de llegada. Se registran sus datos, la mascota y el motivo de la atención.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="paso-proceso">
                            <span>2</span>
                            <h3>Atención de la mascota</h3>
                            <p>El equipo realiza el servicio correspondiente y registra las observaciones importantes de la atención.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="paso-proceso">
                            <span>3</span>
                            <h3>Seguimiento</h3>
                            <p>Se indican los cuidados necesarios y la información queda disponible para futuras consultas o controles.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Dirección, horarios y datos de contacto. -->
        <section class="espacio-seccion seccion-ubicacion" id="seccion-ubicacion">
            <div class="container">
                <div class="tarjeta-ubicacion">
                    <div class="row g-0">
                        <div class="col-lg-7 texto-ubicacion">
                            <span class="subtitulo-seccion subtitulo-seccion-claro">Visítenos</span>
                            <h2>Estamos en el centro de Maldonado</h2>
                            <p>Puede acercarse para conocer nuestros servicios y recibir orientación para el cuidado de su mascota.</p>

                            <div class="row g-4 mt-2">
                                <div class="col-sm-6">
                                    <span class="etiqueta-informacion">Dirección</span>
                                    <strong>Román Guerra 721<br>Maldonado, Uruguay</strong>
                                </div>
                                <div class="col-sm-6">
                                    <span class="etiqueta-informacion">Horarios</span>
                                    <strong>Lunes a viernes<br>8:30–12:30 y 15:00–19:00</strong>
                                    <small>Sábados de 9:00 a 13:00</small>
                                </div>
                            </div>

                            <div class="d-flex flex-column flex-sm-row gap-3 mt-5">
                                <a class="btn btn-light" href="https://www.google.com/maps/search/?api=1&query=Clinica+Veterinaria+Sienra+Roman+Guerra+721+Maldonado+Uruguay" target="_blank" rel="noopener noreferrer">Ver en Google Maps</a>
                                <a class="btn boton-borde-ubicacion" href="https://www.instagram.com/vetsienra/?hl=es" target="_blank" rel="noopener noreferrer">Instagram de Sienra</a>
                            </div>
                        </div>

                        <div class="col-lg-5 imagen-ubicacion">
                            <span class="marcador-mapa">📍</span>
                            <p><strong>Clínica Veterinaria Sienra</strong><br>Román Guerra 721</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Invitación final para ingresar o registrarse. -->
        <section id="seccion-acceso" class="seccion-llamada">
            <div class="container">
                <div class="tarjeta-llamada text-center">
                    <?php if ($sesionActiva): ?>
                        <span class="subtitulo-seccion">Sesión iniciada</span>
                        <h2>Bienvenido, <?= $nombreSesion ?></h2>
                        <p>Desde tu cuenta podés consultar tus datos personales y acceder a las funciones disponibles según tu rol.</p>
                        <div class="d-flex justify-content-center mt-4">
                            <a class="btn boton-borde-sienra btn-lg" href="cerrar_sesion.php">Cerrar sesión</a>
                        </div>
                    <?php else: ?>
                        <span class="subtitulo-seccion">Comience desde aquí</span>
                        <h2>Acceda a su cuenta o registre sus datos</h2>
                        <p>Un acceso personal permitirá reunir la información vinculada a sus futuras gestiones con la clínica.</p>
                        <div class="d-flex justify-content-center flex-column flex-sm-row gap-3 mt-4">
                            <a class="btn boton-sienra btn-lg" href="registro.php">Crear una cuenta</a>
                            <a class="btn boton-borde-sienra btn-lg" href="login.php">Ya tengo una cuenta</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

    <footer class="pie-pagina">
        <div class="container">
            <div class="row align-items-center gy-3">
                <div class="col-md-7">
                    <strong>Clínica Veterinaria Sienra</strong>
                    <p class="mb-0">Salud, cuidado y acompañamiento para cada mascota.</p>
                </div>
                <div class="col-md-5 text-md-end">
                    <small>&copy; Clínica Veterinaria Sienra.</small>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap utiliza este archivo para el menú adaptable de celulares. -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
