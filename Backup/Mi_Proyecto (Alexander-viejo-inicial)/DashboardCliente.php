<?php
session_start();

// 1. Security Check: If user is not logged in, kick them back to login page
if (!isset($_SESSION["user_id"])) {
    header("location: PaginaLogin.php");
    exit;
}

// Get the user's name from the session (saved during login)
$nombreUsuario = $_SESSION["nombre"];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>VetSoft - Panel de Control</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --vet-green: #0c4cc4; /* The green from your image */
            --vet-orange: #0c4cc4; /* The orange from your image */
            --vet-dark: #212121;
        }

        /* Top Bar */
        .top-bar {
            background-color: var(--vet-green);
            color: white;
            font-size: 0.9rem;
            padding: 5px 0;
        }

        /* Main Header */
        .main-header {
            padding: 20px 0;
        }
        .info-box i {
            color: var(--vet-green);
            font-size: 1.5rem;
            margin-right: 10px;
        }

        /* Navigation */
        .navbar-dark {
            background-color: var(--vet-dark) !important;
        }
        .nav-link {
            text-transform: uppercase;
            font-weight: 500;
            padding: 15px 20px !important;
        }
        .nav-link.active {
            background-color: var(--vet-orange);
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), 
                        url('https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?ixlib=rb-4.0.3&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            height: 70vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
        }
        .hero h1 {
            font-size: 4rem;
            font-weight: 800;
        }
        .btn-orange {
            background-color: var(--vet-orange);
            color: white;
            border-radius: 0;
            padding: 12px 30px;
        }
        .btn-green {
            background-color: var(--vet-green);
            color: white;
            border-radius: 0;
            padding: 12px 30px;
        }
        .btn-logout {
            background-color: var(--vet-orange);
            color: white;
            border: none;
            padding: 10px 20px;
        }
    </style>
</head>
<body>

    <!-- 2. MAIN HEADER -->
    <div class="container main-header d-none d-lg-block">
        <div class="row align-items-center">
            <div class="col-lg-4">
                <h1 class="m-0 display-5 fw-bold"><span style="color:var(--vet-orange)">Vet</span>Soft</h1>
            </div>
            <div class="col-lg-8">
                <div class="d-flex justify-content-end">
                    <div class="info-box d-flex align-items-center me-4">
                        <i class="fa fa-clock"></i>
                        <div>
                            <strong>Horarios</strong><br>
                            <small>8.00AM - 9.00PM</small>
                        </div>
                    </div>
                    <div class="info-box d-flex align-items-center me-4">
                        <i class="fa fa-envelope"></i>
                        <div>
                            <strong>Email</strong><br>
                            <small>info@vetsoft.com</small>
                        </div>
                    </div>
                    <div class="info-box d-flex align-items-center">
                        <i class="fa fa-phone"></i>
                        <div>
                            <strong>Llámanos</strong><br>
                            <small>+012 345 6789</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. NAVBAR -->
    <nav class="navbar navbar-expand-lg navbar-dark p-0">
        <div class="container">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link active" href="#">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="#">Nosotros</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="#">Servicios</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="#">Precios</a></li>
                    <li class="nav-item"><a class="nav-link text-white" href="#">Contacto</a></li>
                </ul>
                <div class="d-flex align-items-center">
                    <span class="text-white me-3">Hola, <strong><?php echo $nombreUsuario; ?></strong></span>
                    <a href="logout.php" class="btn-logout text-decoration-none">Cerrar Sesión</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- 4. HERO SECTION -->
    <header class="hero">
        <div class="container">
            <h5 class="text-uppercase fw-bold mb-3" style="letter-spacing: 3px;">Los Mejores Servicios Veterinarios</h5>
            <h1>¡Mascota Feliz!</h1>
            <p class="fs-5 mb-4">Cuidamos a tus mejores amigos con el amor y la profesionalidad que merecen.</p>
            <div>
                <a href="#" class="btn btn-orange me-2">Reservar Cita</a>
                <a href="#" class="btn btn-green">Saber Más</a>
            </div>
        </div>
    </header>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>