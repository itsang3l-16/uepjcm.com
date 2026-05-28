<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db_connection.php'; // Incluir la conexión a la DB

// 1. Verificar sesión y permisos
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401); // Unauthorized
    die(json_encode(['success' => false, 'message' => 'Acceso no autorizado. Debe iniciar sesión.']));
}

// Asumo que tienes el id del admin en la sesión. SI NO LO TIENES, DEBES OBTENERLO.
$id_admin = isset($_SESSION['id_admin']) ? $_SESSION['id_admin'] : 1; // Asumo '1' si no está en sesión

// 2. Verificar datos POST y archivo
if (!isset($_POST['section_id']) || !isset($_FILES['pdf_file'])) {
    http_response_code(400); // Bad Request
    die(json_encode(['success' => false, 'message' => 'Faltan datos requeridos (section_id o archivo).']));
}

$section_id = mysqli_real_escape_string($enlace, $_POST['section_id']);
$file = $_FILES['pdf_file'];
$file_name = $file['name'];
$file_tmp_name = $file['tmp_name'];
$file_error = $file['error'];
$file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

// 3. Validaciones de Archivo
if ($file_error !== 0) {
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Error al subir el archivo. Código de error: ' . $file_error]));
}

if ($file_ext !== 'pdf') {
    http_response_code(400);
    die(json_encode(['success' => false, 'message' => 'Solo se permiten archivos PDF.']));
}

// 4. Mover el archivo al directorio de subidas
$upload_dir = 'uploads/';
// Asegúrate de que la carpeta 'uploads/' exista y tenga permisos de escritura.
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Generar un nombre único para evitar colisiones
$new_file_name = uniqid('', true) . "." . $file_ext;
$file_destination = $upload_dir . $new_file_name;

if (move_uploaded_file($file_tmp_name, $file_destination)) {
    
    // 5. Insertar datos en la base de datos
    // id_materia es el 'section_id', nombre es el nombre original del archivo, archivo es la ruta/nombre en el servidor
    $sql = "INSERT INTO materia (id_admin, id_materia, nombre, archivo) VALUES (?, ?, ?, ?)";
    
    $stmt = mysqli_prepare($enlace, $sql);
    // Bind parameters: 'i' for integer, 's' for string
    // Ojo: Si id_admin no es un entero, cambia 'i' por 's'
    mysqli_stmt_bind_param($stmt, "isss", $id_admin, $section_id, $file_name, $new_file_name); 

    if (mysqli_stmt_execute($stmt)) {
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Archivo subido y registrado exitosamente.', 'file_name' => $file_name]);
    } else {
        // Eliminar el archivo del servidor si la DB falla
        unlink($file_destination); 
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al registrar en la base de datos: ' . mysqli_error($enlace)]);
    }
    
    mysqli_stmt_close($stmt);

} else {
    http_response_code(500);
    die(json_encode(['success' => false, 'message' => 'Error al mover el archivo al servidor.']));
}

mysqli_close($enlace);
?>