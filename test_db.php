<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "PHP started<br>";
require_once "config/db.php";
echo "DB file included<br>";

echo "DB connected ✅";
?>


<?php
require_once "config/db.php";
echo "DB connected successfully!";
?>
