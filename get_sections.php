<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'db_connection.php';

$sections = [];
$sql = "SELECT section_id, title, content FROM sections";
$result = mysqli_query($enlace, $sql);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $sections[] = [
            'section_id' => $row['section_id'],
            'title' => $row['title'],
            'content' => $row['content']
        ];
    }
    echo json_encode(['success' => true, 'sections' => $sections]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al obtener secciones: ' . mysqli_error($enlace)]);
}

mysqli_close($enlace);

