
<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
?>
<?php


$servername = "localhost";
$username = "root";
$password = "";
$dbname = "environmentmonitor";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("DB connection failed: " . $conn->connect_error);
}

// Default query
$where = "";
if (isset($_GET['from_date']) && isset($_GET['to_date']) && $_GET['from_date'] != "" && $_GET['to_date'] != "") {
    $from = $conn->real_escape_string($_GET['from_date']);
    $to   = $conn->real_escape_string($_GET['to_date']);
    $where = "WHERE DATE(created_at) BETWEEN '$from' AND '$to'";
}

$sql = "SELECT * FROM sensor_readings $where ORDER BY created_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Environment Monitoring Report</title>
    <style>
        body {font-family: Arial, sans-serif;background: #f4f6f9;margin: 20px;}
        .header {text-align: center;margin-bottom: 20px;}
        .header h2 {font-size: 24px;font-weight: bold;color: #2c3e50;}
        .menu {text-align: center;margin-bottom: 20px;}
        .menu a {
            display: inline-block;margin: 5px;padding: 10px 18px;
            background: #3498db;color: white;text-decoration: none;
            border-radius: 6px;font-weight: bold;transition: background 0.3s;
        }
        .menu a:hover {background: #2980b9;}
        .filter-box {
            text-align: center;margin-bottom: 15px;
            background: #fff;padding: 12px;border-radius: 6px;
            box-shadow: 0px 2px 6px rgba(0,0,0,0.1);display: inline-block;
        }
        .filter-box input[type="date"] {
            padding: 6px;border: 1px solid #ccc;border-radius: 4px;
        }
        .filter-box input[type="submit"] {
            padding: 7px 14px;background: #27ae60;color: white;
            border: none;border-radius: 4px;cursor: pointer;font-weight: bold;
        }
        .filter-box input[type="submit"]:hover {background: #219150;}
        table {
            width: 100%;border-collapse: collapse;margin-top: 15px;background: #fff;
            box-shadow: 0px 2px 6px rgba(0,0,0,0.1);
        }
        th, td {border: 1px solid #ddd;padding: 10px;text-align: center;}
        th {background: #2c3e50;color: white;}
        tr:nth-child(even) {background: #f9f9f9;}
        tr:hover {background: #f1f1f1;}
    </style>
</head>
<body>

    <div class="header">
        <h2>📄 Environment Monitoring Report</h2>
    </div>

    <div class="menu">
    <a href="dashboard.php">Dashboard</a>
    <a href="export_csv.php?from_date=<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : ''; ?>&to_date=<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : ''; ?>">Export CSV</a>

    <a href="export_excel.php?from_date=<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : ''; ?>&to_date=<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : ''; ?>">Export Excel</a>

    <a href="logout.php">Logout</a>
    </div>

    <!-- 🔍 Filter Form -->
    <div class="filter-box">
        <form method="GET" action="report.php">
            From: <input type="date" name="from_date" value="<?php echo isset($_GET['from_date']) ? $_GET['from_date'] : ''; ?>">
            To: <input type="date" name="to_date" value="<?php echo isset($_GET['to_date']) ? $_GET['to_date'] : ''; ?>">
            <input type="submit" value="Filter">
        </form>
    </div>

    <table>
        <tr>
            <th>ID</th>
            <th>Timestamp</th>
            <th>Air Temp (°C)</th>
            <th>Humidity (%)</th>
            <th>Noise Level</th>
            <th>Water Temp (°C)</th>
            <th>Turbidity (NTU)</th>
        </tr>
        <?php
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>
                        <td>{$row['id']}</td>
                        <td>{$row['created_at']}</td>
                        <td>{$row['temperature_air']}</td>
                        <td>{$row['humidity_air']}</td>
                        <td>{$row['noise_level']}</td>
                        <td>{$row['water_temp']}</td>
                        <td>{$row['turbidity']}</td>
                      </tr>";
            }
        } else {
            echo "<tr><td colspan='7'>No data available</td></tr>";
        }
        $conn->close();
        ?>
    </table>

</body>
</html>
