<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "environmentmonitor";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("DB connection failed: " . $conn->connect_error);
}

// Apply filter if dates provided
$where = "";
if (isset($_GET['from_date']) && isset($_GET['to_date']) && $_GET['from_date'] != "" && $_GET['to_date'] != "") {
    $from = $conn->real_escape_string($_GET['from_date']);
    $to   = $conn->real_escape_string($_GET['to_date']);
    $where = "WHERE DATE(created_at) BETWEEN '$from' AND '$to'";
}

$sql = "SELECT * FROM sensor_readings $where ORDER BY created_at DESC";
$result = $conn->query($sql);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=environment_report.csv');
$output = fopen("php://output", "w");

// Write CSV header
fputcsv($output, ['ID', 'Timestamp', 'Air Temp (°C)', 'Humidity (%)', 'Noise Level', 'Water Temp (°C)', 'Turbidity (NTU)']);

// Write data
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
}
fclose($output);
$conn->close();
?>
