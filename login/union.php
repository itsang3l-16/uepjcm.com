<?php
// 1. Configuración de la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$database = "pediorico";

// 2. Conexión
$enlace = mysqli_connect($servername, $username, $password, $database);

if (!$enlace) {
    die("Error de conexión: " . mysqli_connect_error());
}

// 3. Procesamiento del Formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recibimos los datos del formulario (Asegúrate que los 'name' coincidan con el HTML)
    $name  = mysqli_real_escape_string($enlace, $_POST['name']);
    $email = mysqli_real_escape_string($enlace, $_POST['email']);
    $pass  = $_POST['password']; 
    $rol   = mysqli_real_escape_string($enlace, $_POST['role']); // Recibe 'estudiante' o 'admin'

    if (empty($name) || empty($email) || empty($pass)) {
        header("Location: registro.php?error=camposvacios");
        exit();
    }

    // 4. Verificación de Duplicados
    $sql_check = "SELECT Email FROM admin WHERE Email = ?";
    $stmt_check = mysqli_prepare($enlace, $sql_check);
    mysqli_stmt_bind_param($stmt_check, "s", $email);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check);

    if (mysqli_stmt_num_rows($stmt_check) > 0) {
        header("Location: registro.php?error=correoduplicado");
        exit();
    }
    mysqli_stmt_close($stmt_check);

    // 5. Encriptación
    // Nota: El dump muestra claves MD5, pero para tu reingeniería usaremos password_hash (más seguro)
    $pass_encriptada = password_hash($pass, PASSWORD_DEFAULT);

    // 6. Inserción usando tus nombres de columna reales: Email, Clave, Nombre, Rol
    $sql_insert = "INSERT INTO admin (Email, Clave, Nombre, Rol) VALUES (?, ?, ?, ?)";
    $stmt_insert = mysqli_prepare($enlace, $sql_insert);
    
    // Vinculamos: Email -> s, Clave -> s, Nombre -> s, Rol -> s
    mysqli_stmt_bind_param($stmt_insert, "ssss", $email, $pass_encriptada, $name, $rol);

    if (mysqli_stmt_execute($stmt_insert)) {
        // Redirige al login (1index.php) tras el éxito
        header("Location: 1index.php?registro=exitoso");
    } else {
        echo "Error en la inserción: " . mysqli_error($enlace);
    }

    mysqli_stmt_close($stmt_insert);
}

mysqli_close($enlace);
?>