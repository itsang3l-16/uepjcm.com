<?php
// 1. Lógica de Procesamiento (Integrada en el mismo archivo)
$message = '';
$message_type = 'text-danger';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $servername = "localhost";
    $username = "root";
    $password = "";
    $database = "pediorico";

    $enlace = mysqli_connect($servername, $username, $password, $database);

    if (!$enlace) {
        $message = "Error de conexión con la base de datos.";
    } else {
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password_plano = isset($_POST['password']) ? $_POST['password'] : '';
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $rol = isset($_POST['role']) ? $_POST['role'] : 'usuario'; // Captura el rol del formulario

        if (empty($email) || empty($password_plano) || empty($name)) {
            $message = "Todos los campos son obligatorios.";
        } else {
            // Usamos password_hash para reingeniería de seguridad en lugar de MD5
            $password_hash = password_hash($password_plano, PASSWORD_DEFAULT);

            // Ajustado a tu tabla: Email, Clave, Nombre, Rol
            $sql = "INSERT INTO admin (Email, Clave, Nombre, Rol) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($enlace, $sql);
            
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "ssss", $email, $password_hash, $name, $rol);

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    mysqli_close($enlace);
                    header("Location: 1index.php?success=1");
                    exit;
                } else {
                    if (mysqli_errno($enlace) == 1062) {
                        $message = "El correo electrónico ya está registrado.";
                    } else {
                        $message = "Error: " . mysqli_stmt_error($stmt);
                    }
                }
                mysqli_stmt_close($stmt);
            }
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
    <title>Registro | Liquid Glass</title>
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
            overflow-x: hidden;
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
            max-width: 420px;
        }

        .brand img {
            width: 90px; height: 90px;
            border-radius: 22px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            background: white; padding: 5px;
            margin-bottom: 20px;
        }

        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.5) !important;
            border: 1px solid rgba(30, 63, 102, 0.1) !important;
            border-radius: 14px !important;
            padding: 12px !important;
        }

        .btn-primary {
            background: #1E3F66; border: none;
            border-radius: 16px; padding: 12px;
            font-weight: 700;
        }

        .footer { margin-top: 30px; font-size: 0.8rem; color: #888; text-align: center; }
    </style>
</head>
<body>
    <div class="container d-flex flex-column align-items-center">
        <div class="brand text-center">
            <img src="../imagenes/escudo.jpg" alt="Logo">
        </div>

        <div class="glass-panel">
            <h4 class="text-center fw-bold mb-4">Registro Institucional</h4>
            
            <form id="registration-form" method="post" action="register.php" novalidate>
                <div class="mb-3">
                    <label class="form-label fw-bold small">Nombre Completo</label>
                    <input type="text" class="form-control" name="name" required autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Dirección de E-Mail</label>
                    <input type="email" class="form-control" name="email" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small">Contraseña</label>
                    <input type="password" class="form-control" name="password" required>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold small">Rol de Usuario</label>
                    <select id="role" class="form-select" name="role" required>
                        <option value="usuario" selected>Estudiante / Representante</option>
                        <option value="admin">Administrador (Control de Estudios)</option>
                    </select>
                </div>

                <?php if($message): ?>
                <div class="alert alert-sm p-2 text-center small <?php echo $message_type; ?> bg-light border-0 mb-3">
                    <?php echo $message; ?>
                </div>
                <?php endif; ?>

                <button type="button" class="btn btn-primary w-100 shadow-sm" onclick="checkAdmin()">
                    Crear Cuenta
                </button>

                <div class="mt-4 text-center small">
                    ¿Ya tienes una cuenta? <a href="1index.php" class="fw-bold text-decoration-none">Inicia Sesión</a>
                </div>
            </form>
        </div>
        
        <div class="footer">
            Copyright &copy; 2026 &mdash; U.E. Pedro José Carrillo Márquez
        </div>
    </div>

    <script>
        function checkAdmin() {
            const role = document.getElementById("role").value;
            const form = document.getElementById("registration-form");

            if (role === "admin") {
                const key = prompt("Introduce la clave de seguridad para Administradores:");
                if (key === "1234") {
                    form.submit();
                } else {
                    alert("Clave incorrecta. No tienes permisos para registrar un administrador.");
                }
            } else {
                form.submit();
            }
        }
    </script>
</body>
</html>