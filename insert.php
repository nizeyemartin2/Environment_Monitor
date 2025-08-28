<?php
$servername = "localhost";  
$username   = "root";        
$password   = "";            
$dbname     = "environmentmonitor";  

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

if (isset($_GET['temp_air']) && isset($_GET['hum_air']) && isset($_GET['noise']) 
    && isset($_GET['turbidity']) && isset($_GET['water_temp'])) {

    $temp_air   = $_GET['temp_air'];
    $hum_air    = $_GET['hum_air'];
    $noise      = $_GET['noise'];
    $turbidity  = $_GET['turbidity'];
    $water_temp = $_GET['water_temp'];

    $stmt = $conn->prepare("INSERT INTO sensor_readings (temperature_air, humidity_air, noise_level, turbidity, water_temp) VALUES (?,?,?,?,?)");
    $stmt->bind_param("sddds", $temp_air, $hum_air, $noise, $turbidity, $water_temp);

    if ($stmt->execute()) {
        echo "OK";
    } else {
        echo "ERROR: " . $stmt->error;
    }

    $stmt->close();
} else {
    echo "Missing parameters!";
}

$conn->close();
?>
