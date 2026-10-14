<?php
session_start();
require_once "config.php";

// Security: Redirect to login if not authenticated
if (!isset($_SESSION["user_id"])) {
    header("location: PaginaLogin.php");
    exit;
}

$nombreUsuario = $_SESSION["nombre"];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VetSoft - Dashboard</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; }
        
        /* Sidebar Design from your provided code */
        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            background: #ffffff;
            border-right: 1px solid #e5e7eb;
            display: flex;
            flex-direction: column;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid #f3f4f6;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-box {
            background: #7AB730; /* Your green */
            color: white;
            padding: 8px;
            border-radius: 8px;
        }

        .nav-link {
            color: #4b5563;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            transition: 0.2s;
        }

        .nav-link:hover, .nav-link.active {
            background: #f3f4f6;
            color: #7AB730;
        }

        /* Main Content area */
        .main-wrapper {
            margin-left: 250px;
            width: calc(100% - 250px);
        }

        .top-nav {
            height: 60px;
            background: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .search-bar {
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 5px 15px;
            width: 300px;
        }

        /* Stats Cards */
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }

        .icon-circle {
            width: 40px;
            height: 40px;
            background: #7AB73022;
            color: #7AB730;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>
<body>

    <!-- SIDEBAR (Reconstructed from OpenVPM source) -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo-box">
                <i class="fa-solid fa-paw"></i>
            </div>
            <span class="fw-bold fs-5">VetSoft</span>
        </div>
        
        <nav class="flex-grow-1 mt-3">
            <a href="#" class="nav-link active"><i class="fa-solid fa-house"></i> Dashboard</a>
            <a href="#" class="nav-link"><i class="fa-solid fa-calendar-check"></i> Citas</a>
            <a href="#" class="nav-link"><i class="fa-solid fa-dog"></i> Pacientes</a>
            <a href="#" class="nav-link"><i class="fa-solid fa-users"></i> Clientes</a>
            <a href="#" class="nav-link"><i class="fa-solid fa-file-invoice-dollar"></i> Facturación</a>
        </nav>

        <div class="p-3 border-top">
            <a href="logout.php" class="btn btn-outline-danger w-100">
                <i class="fa-solid fa-right-from-bracket"></i> Salir
            </a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-wrapper">
        
        <!-- Top Navigation -->
        <header class="top-nav">
            <div class="search-bar">
                <i class="fa fa-search text-muted"></i>
                <input type="text" border="0" class="bg-transparent border-0 ms-2" placeholder="Buscar pacientes...">
            </div>
            <div class="d-flex align-items-center gap-3">
                <i class="fa-regular fa-bell fs-5 text-muted"></i>
                <div class="fw-medium text-dark"><?php echo $nombreUsuario; ?></div>
                <img src="https://ui-avatars.com/api/?name=<?php echo $nombreUsuario; ?>&background=7AB730&color=fff" class="rounded-circle" width="35">
            </div>
        </header>

        <!-- Page Body -->
        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="fw-bold h4">Resumen del Sistema</h2>
                <button class="btn btn-primary bg-success border-0 px-4">+ Nueva Cita</button>
            </div>

            <!-- Stats Grid -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex align-items-center gap-3">
                            <div class="icon-circle"><i class="fa fa-calendar"></i></div>
                            <div>
                                <div class="text-muted small">Citas Hoy</div>
                                <div class="fw-bold fs-4">12</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex align-items-center gap-3">
                            <div class="icon-circle text-primary" style="background:#e0e7ff"><i class="fa fa-dog"></i></div>
                            <div>
                                <div class="text-muted small">Pacientes</div>
                                <div class="fw-bold fs-4">1,240</div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Add more cards like these for billing, etc. -->
            </div>

            <!-- Follow-up Queue (The section from your code) -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="m-0 fw-bold">Cola de trabajo pendiente</h5>
                    <small class="text-muted">Obligaciones de visitas firmadas que aún necesitan un dueño.</small>
                </div>
                <div class="card-body">
                    <table class="table align-middle">
                        <thead class="text-muted small text-uppercase">
                            <tr>
                                <th>Fecha</th>
                                <th>Paciente</th>
                                <th>Servicio</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Hace 2h</td>
                                <td class="fw-medium">Firulais (Canino)</td>
                                <td>Vacuna Rabia</td>
                                <td><span class="badge bg-warning text-dark rounded-pill">Pendiente</span></td>
                            </tr>
                            <tr>
                                <td>Hace 5h</td>
                                <td class="fw-medium">Michi (Felino)</td>
                                <td>Control General</td>
                                <td><span class="badge bg-warning text-dark rounded-pill">Pendiente</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>