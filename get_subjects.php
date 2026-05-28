<?php
require_once 'config.php';
header('Content-Type: application/json');

$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

if ($category_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Kategori tidak valid', 'subjects' => []]);
    exit;
}

$stmt = $conn->prepare("SELECT id, name FROM subjects WHERE category_id = ? ORDER BY name");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$result = $stmt->get_result();
$subjects = [];
while ($row = $result->fetch_assoc()) {
    $subjects[] = $row;
}
$stmt->close();

echo json_encode(['success' => true, 'subjects' => $subjects]);
exit;
