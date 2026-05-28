<?php
header('Content-Type: application/json; charset=utf-8');
include 'db_connection.php'; // Incluir la conexión a la DB

// 1. Verificar datos GET
if (!isset($_GET['section_id'])) {
    http_response_code(400); 
    die(json_encode(['success' => false, 'message' => 'Falta el section_id.']));
}

$section_id = mysqli_real_escape_string($enlace, $_GET['section_id']);

// 2. Consultar la base de datos
// Seleccionamos el nombre_original (nombre) y el nombre_en_servidor (archivo)
$sql = "SELECT nombre, archivo FROM materia WHERE id_materia = ?";
$stmt = mysqli_prepare($enlace, $sql);
mysqli_stmt_bind_param($stmt, "s", $section_id); 
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$files = [];
while ($row = mysqli_fetch_assoc($result)) {
    $files[] = [
        'original_name' => $row['nombre'], 
        'server_name' => $row['archivo']
    ];
}

http_response_code(200);
echo json_encode(['success' => true, 'files' => $files]);

mysqli_stmt_close($stmt);
mysqli_close($enlace);
?>