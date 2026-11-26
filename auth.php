
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Patikriname, ar vartotojas prisijungęs
function arPrisijunges() {
    return isset($_SESSION['userid']);
}

// Reikalaujame prisijungimo
function reikalautiPrisijungimo() {
    if (!arPrisijunges()) {
        header("Location: login.php");
        exit;
    }
}

// Tikriname vartotojo rolę
function tikrintiRole($role) {
    reikalautiPrisijungimo();

    if ($_SESSION['role'] !== $role) {
        header("Location: index.php");
        exit;
    }
}

?>

