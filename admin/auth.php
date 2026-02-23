<?php
// ✅ Ensure session exists
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// ✅ If user not logged in, go to login
if (!isset($_SESSION["user_id"]) || empty($_SESSION["user_id"])) {
  header("Location: login.php");
  exit;
}
