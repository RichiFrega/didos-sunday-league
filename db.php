<?php
// db.php
$host = "localhost";
$user = "root";
$password = "";
$database = "dido_sunday_league";
$conn = new mysqli(
  $host,
  $user,
  $password,
  $database
);
$conn->set_charset("utf8mb4");