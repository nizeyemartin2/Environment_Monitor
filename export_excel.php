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

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=environment_report.xls");

// Print header row
echo "ID\tTimestamp\tAir Temp (°C)\tHumidity (%)\tNoise Level\tWater Temp (°C)\tTurbidity (NTU)\n";

// Print data rows
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo $row['id'] . "\t" .
             $row['created_at'] . "\t" .
             $row['temperature_air'] . "\t" .
             $row['humidity_air'] . "\t" .
             $row['noise_level'] . "\t" .
             $row['water_temp'] . "\t" .
             $row['turbidity'] . "\n";
    }
}

$conn->close();
?>
