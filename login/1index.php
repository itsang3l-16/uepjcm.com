<?php
// 1. Iniciar sesión y buffer
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Si ya está logueado, mandarlo al index principal
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header("Location: ../index.php");
    exit;
}

$error_message = '';

// 3. Procesar el Login
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $servername = "localhost";
    $username = "root";
    $password = "";
    $database = "pediorico";

    $enlace = mysqli_connect($servername, $username, $password, $database);

    if (!$enlace) {
        $error_message = "Error de conexión.";
    } else {
        $email = mysqli_real_escape_string($enlace, $_POST['email']);
        $pass_ingresada = $_POST['password'];

        // Buscamos al usuario por Email
        $sql = "SELECT Email, Clave, Nombre, Rol FROM admin WHERE Email = ?";
        $stmt = mysqli_prepare($enlace, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        if ($fila = mysqli_fetch_assoc($resultado)) {
            // Verificamos la contraseña (Compatible con password_hash)
            if (password_verify($pass_ingresada, $fila['Clave'])) {
                // Login exitoso
                $_SESSION['loggedin'] = true;
                $_SESSION['user_email'] = $fila['Email'];
                $_SESSION['user_name'] = $fila['Nombre'];
                $_SESSION['user_role'] = $fila['Rol']; // 'admin' o 'usuario'[cite: 1]
                $_SESSION['last_activity'] = time();

                header("Location: ../index.php");
                exit;
            } else {
                $error_message = "Contraseña incorrecta.";
            }
        } else {
            $error_message = "El correo no está registrado.";
        }
        mysqli_close($enlace);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login | UEPJCM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        /* --- ESTILO iOS LIQUID GLASS --- */
        body { 
            background-color: #F4F5F7;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #1E3F66;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        body::before {
            content: ''; position: fixed; top: -10%; left: -10%; width: 50vw; height: 50vw;
            background: radial-gradient(circle, rgba(255,195,0,0.15) 0%, rgba(255,255,255,0) 70%);
            z-index: -1;
        }

        .glass-panel {
            background: rgba(255, 255, 255, 0.65); 
            backdrop-filter: blur(25px); 
            -webkit-backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.8); 
            box-shadow: 0 15px 35px rgba(30, 63, 102, 0.1); 
            border-radius: 30px; 
            padding: 40px;
            width: 100%;
            max-width: 400px;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .brand img {
            width: 90px; height: 90px;
            border-radius: 22px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            background: white; padding: 5px;
            margin-bottom: 20px;
        }

        .form-control {
            background: rgba(255, 255, 255, 0.5) !important;
            border: 1px solid rgba(30, 63, 102, 0.1) !important;
            border-radius: 14px !important;
            padding: 12px 15px !important;
            color: #1E3F66 !important;
        }

        .btn-primary {
            background: #1E3F66; border: none;
            border-radius: 16px; padding: 12px;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: #142a45;
            transform: scale(1.02);
        }

        .footer { margin-top: 30px; font-size: 0.8rem; color: #888; text-align: center; }
        a { color: #1E3F66; text-decoration: none; font-weight: 700; }
    </style>
</head>
<body>
    <div class="container d-flex flex-column align-items-center">
        <div class="brand">
            <img src="../imagenes/escudo.jpg" alt="Logo">

        </div>

        <div class="glass-panel">
            <h4 class="text-center fw-bold mb-4">Iniciar Sesión</h4>
            
            <form method="post" action="1index.php" novalidate>
                <div class="mb-3">
                    <label class="form-label fw-bold small">Correo Electrónico</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-0"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control" name="email" placeholder="ejemplo@correo.com" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold small">Contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-0"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" name="password" placeholder="••••••••" required>
                    </div>
                </div>

                <?php if($error_message): ?>
                <div class="alert alert-danger p-2 text-center small border-0 mb-3" style="border-radius: 12px; background: rgba(220, 53, 69, 0.1);">
                    <?php echo $error_message; ?>
                </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary w-100 shadow-sm">
                    Ingresar al Portal
                </button>

                <div class="mt-4 text-center small">
                    ¿No tienes cuenta? <a href="register.php">Regístrate aquí</a>
                </div>
            </form>
        </div>
        
        <div class="footer">
            © 2026 U.E. Pedro José Carrillo Márquez <br>
            Trujillo, Venezuela
        </div>
    </div>
</body>
</html>