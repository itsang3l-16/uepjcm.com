<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
include 'db_connection.php'; // Incluir la conexión a la DB

// 1. Verificar sesión y permisos
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401); 
    die(json_encode(['success' => false, 'message' => 'Acceso no autorizado. Debe iniciar sesión.']));
}

// 2. Verificar datos POST
if (!isset($_POST['server_file_name']) || !isset($_POST['section_id'])) {
    http_response_code(400); 
    die(json_encode(['success' => false, 'message' => 'Faltan datos requeridos (server_file_name o section_id).']));
}

$server_file_name = mysqli_real_escape_string($enlace, $_POST['server_file_name']);
$section_id = mysqli_real_escape_string($enlace, $_POST['section_id']);
$upload_dir = 'uploads/';
$file_path = $upload_dir . $server_file_name;

// 3. Eliminar el archivo físico del servidor
if (file_exists($file_path)) {
    if (!unlink($file_path)) {
        http_response_code(500);
        die(json_encode(['success' => false, 'message' => 'Error al eliminar el archivo del servidor.']));
    }
} else {
    // Si el archivo no existe en el servidor, al menos se intentará eliminar el registro de la DB.
    // Opcional: loggear que el archivo no fue encontrado.
}

// 4. Eliminar el registro de la base de datos
$sql = "DELETE FROM materia WHERE archivo = ? AND id_materia = ?";
$stmt = mysqli_prepare($enlace, $sql);
mysqli_stmt_bind_param($stmt, "ss", $server_file_name, $section_id); 

if (mysqli_stmt_execute($stmt)) {
    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Archivo eliminado exitosamente.']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al eliminar el registro de la base de datos: ' . mysqli_error($enlace)]);
}

mysqli_stmt_close($stmt);
mysqli_close($enlace);
?>