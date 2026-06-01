<?php
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

$servername = "localhost";
$username = "root";
$password = "";
$database = "pediorico";

$año = isset($_GET['año']) ? intval($_GET['año']) : 0;

if ($año <= 0) {
    echo json_encode(['success' => false, 'message' => 'Año no válido']);
    exit;
}

$conn = mysqli_connect($servername, $username, $password, $database);

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión']);
    exit;
}

$sql = "SELECT id, materia_id, materia_nombre FROM materias_por_año WHERE año = ? AND activo = 1 ORDER BY materia_nombre";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $año);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$materias = [];
while ($row = mysqli_fetch_assoc($result)) {
    $materias[] = $row;
}

echo json_encode(['success' => true, 'materias' => $materias]);
mysqli_close($conn);
?>