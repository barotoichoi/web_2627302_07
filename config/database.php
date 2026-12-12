
<?php

$host = "localhost";
$port = 3306;
$dbname = "unistationary";
$username = "root";
$password = "";

try {
    // Connect to MySQL server without selecting a database
    $conn = new PDO(
        "mysql:host=$host;port=$port;charset=utf8mb4",
        $username,
        $password
    );

    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("DATABASE CONNECTION ERROR: " . $e->getMessage());
}
