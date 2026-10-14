
<?php
require_once "config.php"; // Same config file from previous response

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Collect data from your form
    $nombre    = $_POST['nombre'];
    $apellido  = $_POST['apellido'];
    $telefono  = $_POST['telefono'];
    $cedula    = $_POST['cedula'];
    $direccion = $_POST['direccion'];
    $email     = $_POST['email'];
    // 2. Hash the password
    $password  = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // 3. Prepare SQL with all your fields
    $sql = "INSERT INTO users (nombre, apellido, telefono, cedula, direccion, email, password) VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        // "sssssss" means 7 strings
        mysqli_stmt_bind_param($stmt, "sssssss", $nombre, $apellido, $telefono, $cedula, $direccion, $email, $password);
       if (mysqli_stmt_execute($stmt)) {
            $message = "<div class='alert alert-success'>¡Registro exitoso!</div>";
        } else {
            // THIS LINE WILL TELL YOU THE REAL PROBLEM:
            $message = "<div class='alert alert-danger'>Error de Base de Datos: " . mysqli_stmt_error($stmt) . "</div>";
        }
       
        mysqli_stmt_close($stmt);
    }
    
}
?>

<!DOCTYPE html>
<html>
<head>
<title>VetSoft-Registrar</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
<link rel="stylesheet" href="IndexVetSoft.css">
</head>
<body>
    
    <!-- Header consistent with Login page -->
    <header class="d-flex justify-content-between align-items-center p-3 border-bottom bg-white shadow-sm">
        <h1 class="m-0 h1 text-primary fw-bold">VetSoft</h1>
        <div class="d-flex">
            <h5 class="m-0 me-3"><a href="PaginaLogin.php"><button class="btn btn-primary">LogIn</button></a></h5>
            <h5 class="m-0 me-3"><a href="PaginaRegistrar.php"><button class="btn btn-outline-primary">Registro</button></a></h5>
        </div>
    </header>

    <main class="container mt-5">
        <div class="row align-items-center">
            
            <!-- Left Side: Registration Form -->
            <section class="col-lg-7">
                <div class="card p-4 shadow-sm border-0">
                    <h2 class="mb-4 fw-bold">Crear Cuenta</h2>
                    
                    <!-- Display success/error messages -->
                    <?php echo $message; ?>

                    <form action="PaginaRegistrar.php" method="POST" class="mt-3">
                        
                        <div class="row">
                            <!-- Row 1: Nombre and Apellido -->
                            <div class="col-md-6 mb-3">
                                <label for="nombre" class="form-label">Nombre</label>
                                <input type="text" id="nombre" name="nombre" class="form-control" placeholder="Ej: Juan" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="apellido" class="form-label">Apellido</label>
                                <input type="text" id="apellido" name="apellido" class="form-control" placeholder="Ej: Pérez" required>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Row 2: Teléfono and Cédula -->
                            <div class="col-md-6 mb-3">
                                <label for="telefono" class="form-label">Número de teléfono</label>
                                <input type="tel" id="telefono" name="telefono" class="form-control" placeholder="09xxxxxxx" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="cedula" class="form-label">Cédula</label>
                                <input type="text" id="cedula" name="cedula" class="form-control" placeholder="12345678" required>
                            </div>
                        </div>

                        <!-- Row 3: Dirección -->
                        <div class="mb-3">
                            <label for="direccion" class="form-label">Dirección</label>
                            <input type="text" id="direccion" name="direccion" class="form-control" placeholder="Calle Falsa 123">
                        </div>

                        <!-- Row 4: Email -->
                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" id="email" name="email" class="form-control" placeholder="correo@ejemplo.com" required>
                        </div>

                        <!-- Row 5: Password -->
                        <div class="mb-4">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="********" required>
                        </div>

                        <!-- Submit Button -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg w-100">Registrar</button>
                        </div>
                    </form>
                </div>
            </section>

            <!-- Right Side: Branding (Logo) -->
            <section class="col-lg-5 text-center d-none d-lg-block">
                <div class="logo-display-container">
                    <img src="Logo(rounded).jpeg" class="img-fluid rounded-circle shadow" style="max-width: 90%;" alt="VetSoft Logo">
                </div>
            </section>

        </div>
    </main>

</body>
</html>