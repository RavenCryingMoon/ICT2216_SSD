<?php
$config = parse_ini_file('/var/www/private/db-config.ini');
$conn = new mysqli(
    $config['servername'],
    $config['username'],
    $config['password'],
    $config['dbname'],
    intval($config['port'])
);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Query to get the current database name
$result = $conn->query("SELECT DATABASE() AS db_name");

if ($result) {
    $row = $result->fetch_assoc();
    echo "Connected successfully to database: " . $row['db_name'];
} else {
    echo "Error retrieving database name: " . $conn->error;
}

$conn->close();
?>