<?php
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

$servername = "localhost";
$username = "root";
$password = "";
$database = "pediorico";

$materia_id = $_GET['materia_id'] ?? '';
$año = isset($_GET['año']) ? intval($_GET['año']) : 0;

if (empty($materia_id) || $año <= 0) {
    echo json_encode(['success' => false, 'message' => 'Parámetros inválidos']);
    exit;
}

$conn = mysqli_connect($servername, $username, $password, $database);

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión']);
    exit;
}

$sql = "SELECT archivo as server_name, nombre as original_name 
        FROM materia 
        WHERE id_materia = ? AND año = ? 
        ORDER BY fecha_subida DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "si", $materia_id, $año);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$files = [];
while ($row = mysqli_fetch_assoc($result)) {
    $files[] = $row;
}

echo json_encode(['success' => true, 'files' => $files]);
mysqli_close($conn);
?>