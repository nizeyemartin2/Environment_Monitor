<?php
session_start();
if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode([]);
    exit;
}

$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;

$mysqli = new mysqli("localhost", "root", "", "environmentmonitor");

if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode([]);
    exit;
}

// Fetch latest readings
$sql = "SELECT * FROM sensor_readings ORDER BY created_at DESC LIMIT ?";
$stmt = $mysqli->prepare($sql);
$stmt->bind_param("i", $limit);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

// Reverse to have oldest first (for chart labels)
$data = array_reverse($data);

header('Content-Type: application/json');
echo json_encode($data);
?>
