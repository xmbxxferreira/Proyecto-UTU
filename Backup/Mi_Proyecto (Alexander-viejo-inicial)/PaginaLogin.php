<?php
// 1. Start the session to "remember" the user
session_start();

// 2. Include the database connection
require_once "config.php";

$error_message = "";

// 3. Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Get data from the form
    $email = $_POST['email'];
    $password = $_POST['password'];
    $cedula = $_POST['cedula'];

    // 4. Prepare SQL to find the user by Email AND Cédula
    $sql = "SELECT id, nombre, password FROM users WHERE email = ? AND cedula = ?";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ss", $email, $cedula);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        // 5. If user is found, check password
        if ($user = mysqli_fetch_assoc($result)) {
            // Verify password against the hashed version in DB
            if (password_verify($password, $user['password'])) {
                
                // Password is correct! Store info in session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nombre'] = $user['nombre'];
                
                // Redirect to your welcome page or dashboard
                header("Location: Dashboard.php");
                exit();
            } else {
                $error_message = "La contraseña es incorrecta.";
            }
        } else {
            $error_message = "No existe una cuenta con ese correo y cédula.";
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>VetSoft-Login</title>
    <!-- Corrected Bootstrap Link -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="IndexVetSoft.css">
</head>
<body>
   <header class="d-flex justify-content-between align-items-center p-3 border-bottom">
    <h1 class="m-0 h1 text-primary fw-bold">VetSoft</h1>
    <div class="d-flex">
        <!-- Changed to relative paths for better portability -->
        <h5 class="m-0 me-3"><a href="PaginaLogin.php"><button class="btn btn-outline-primary">LogIn</button></a></h5>
        <h5 class="m-0 me-3"><a href="PaginaRegistrar.php"><button class="btn btn-primary">Registro</button></a></h5>
    </div>
</header>

    <main class="main-container container mt-5">
        <div class="row align-items-center">
            
            <!-- Left Side: Login Form -->
            <section class="col-md-6">
                <div class="card p-4 shadow-sm">
                    <h2 class="mb-4 text-center">Bienvenido</h2>
                    
                    <!-- Show error message if login fails -->
                    <?php if($error_message): ?>
                        <div class="alert alert-danger"><?php echo $error_message; ?></div>
                    <?php endif; ?>

                    <form action="PaginaLogin.php" method="POST">
                        
                         <div class="mb-3">
                            <label for="cedula" class="form-label">Cédula</label>
                            <input type="text" id="cedula" name="cedula" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Correo Electrónico</label>
                            <input type="email" id="email" name="email" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" id="password" name="password" class="form-control" required>
                        </div>

                        <!-- Robot Verification Box -->
                        <div class="mb-3 form-check border p-3 rounded">
                            <input type="checkbox" class="form-check-input ms-0" id="robot-check" name="robot-check" required>
                            <label class="form-check-label ms-2" for="robot-check">VERIFIQUE SI ES UN ROBOT</label>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-success w-100">INGRESE</button>

                    </form>
                </div>
            </section>

            <!-- Right Side: Brand Logo Placement -->
            <section class="col-md-6 text-center">
                <div class="logo-display-container">
                    <img src="Logo(rounded).jpeg" class="img-fluid rounded-circle shadow" style="max-width: 80%; height: auto;" alt="Logo">
                </div>
            </section>
        </div>
    </main>

</body>
</html>