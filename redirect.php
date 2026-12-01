<?php
session_start();

// Tikriname, ar vartotojas prisijungęs
if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit;
}

// Nukreipiame pagal vartotojo rolę
if ($_SESSION['role'] === 'admin') {
    header("Location: admin.php");
}
elseif ($_SESSION['role'] === 'manager') {
    header("Location: manager.php");
}
elseif ($_SESSION['role'] === 'user') {
    header("Location: registeredUser.php");
}
elseif($_SESSION['role'] === 'vipuser'){
    header("Location: vipuser.php");
}
else {
    header("Location: index.php");
}

exit;
?>
