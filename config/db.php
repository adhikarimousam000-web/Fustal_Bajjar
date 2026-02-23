<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "db_fustal_bajjar";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
  die("DB Connection failed: " . $conn->connect_error);
}
?>
