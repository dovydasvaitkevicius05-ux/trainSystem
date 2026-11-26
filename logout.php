<?php
session_start();

// Išvalome visus sesijos duomenis
session_unset();

// Sunaikiname sesiją
session_destroy();

// Grąžiname į pradžios puslapį
header("Location: index.php");
exit;
?>
