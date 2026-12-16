
<?php
$server = "localhost";
$db_name = "IT_sys";
$user = "root";
$password = "";

$dbc = mysqli_connect($server, $user, $password, $db_name);

if (!$dbc) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($dbc, "utf8mb4");
?>
