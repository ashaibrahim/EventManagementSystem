<?php
$host = "localhost";
$user = "root";
$password = "";
$dbname = "cems_BI23110282";

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>
