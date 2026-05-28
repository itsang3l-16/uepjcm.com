<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db_connection.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Acceso no autorizado.']);
    exit;
}

$section_id = isset($_POST['section_id']) ? trim($_POST['section_id']) : '';
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$content = isset($_POST['content']) ? trim($_POST['content']) : '';

if ($section_id === '' || $title === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Los campos sección y título son obligatorios.']);
    exit;
}

$sql = "INSERT INTO sections (section_id, title, content) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE title = VALUES(title), content = VALUES(content), updated_at = CURRENT_TIMESTAMP";

$stmt = mysqli_prepare($enlace, $sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al preparar la consulta.']);
    exit;
}

mysqli_stmt_bind_param($stmt, "sss", $section_id, $title, $content);
$success = mysqli_stmt_execute($stmt);

if ($success) {
    echo json_encode(['success' => true, 'message' => 'Sección actualizada correctamente.']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al guardar la sección: ' . mysqli_error($enlace)]);
}

mysqli_stmt_close($stmt);
mysqli_close($enlace);

