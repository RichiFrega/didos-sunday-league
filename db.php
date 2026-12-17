<?php
// db.php
$host = "localhost";
$user = "root";
$password = "";
$database = "dido_sunday_league";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli(
  $host,
  $user,
  $password,
  $database
);
$conn->set_charset("utf8mb4");