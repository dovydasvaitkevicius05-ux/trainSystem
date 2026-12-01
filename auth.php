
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

// Išsiunčia pranešimą visiems aktyviems VIP klientams
function pranestiVipams($dbc, $tekstas) {
    $tekstas = mb_substr($tekstas, 0, 255);

    $stmt = $dbc->prepare("
        INSERT INTO Pranesimas (Tekstas, Data, fk_Vartotojasid_Vartotojas)
        SELECT ?, NOW(), id_Vartotojas
        FROM Vartotojas
        WHERE Role = 'vipuser' AND Aktyvus = 1
    ");
    $stmt->bind_param("s", $tekstas);
    $stmt->execute();
}

?>

