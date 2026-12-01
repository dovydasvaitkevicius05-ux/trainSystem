
<?php
$server = "localhost";
$db_name = "IT_sys";
$user = "stud";
$password = "stud";

$db = mysqli_connect($server, $user, $password, $db_name);
mysqli_set_charset($db, "utf8mb4");
?>

