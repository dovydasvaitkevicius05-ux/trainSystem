<?php
session_start();
require_once "db.php";

// Tikriname, ar forma buvo pateikta POST metodu
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

// Paimame duomenis iš prisijungimo formos
$email = strtolower(trim($_POST['email'] ?? ''));
$pass = $_POST['pass'] ?? '';

// Tikriname, ar įvesti visi duomenys
if ($email === '' || $pass === '') {
    $_SESSION['login_message'] = "Įveskite el. paštą ir slaptažodį.";
    header("Location: login.php");
    exit;
}

try {

    // Apsaugome el. paštą
    $email = mysqli_real_escape_string($db, $email);

    // Ieškome vartotojo ir nustatome jo rolę
    $sql = "SELECT
                v.id_Vartotojas,
                v.El_pastas,
                v.Slaptazodis,
                v.Aktyvus,
                CASE
                    WHEN a.id_Vartotojas IS NOT NULL THEN 'admin'
                    WHEN m.id_Vartotojas IS NOT NULL THEN 'manager'
                    WHEN p.id_Vartotojas IS NOT NULL THEN 'user'
                    ELSE NULL
                END AS role
            FROM Vartotojas v
            LEFT JOIN Administratorius a
                ON v.id_Vartotojas = a.id_Vartotojas
            LEFT JOIN Reisu_vadybininkas m
                ON v.id_Vartotojas = m.id_Vartotojas
            LEFT JOIN Prisijunges_vartotojas p
                ON v.id_Vartotojas = p.id_Vartotojas
            WHERE v.El_pastas = '$email'";

    $result = mysqli_query($db, $sql);

    // Gauname vartotojo duomenis
    $user = mysqli_fetch_assoc($result);

    // Tikriname, ar vartotojas egzistuoja ir ar slaptažodis teisingas
    if (!$user || !password_verify($pass, $user['Slaptazodis'])) {

        $_SESSION['login_message'] =
            "Neteisingas el. paštas arba slaptažodis.";

        header("Location: login.php");
        exit;
    }

    // Tikriname, ar paskyra aktyvi
    if (!$user['Aktyvus']) {

        $_SESSION['login_message'] =
            "Jūsų paskyra užblokuota.";

        header("Location: login.php");
        exit;
    }

    // Tikriname, ar vartotojui priskirta rolė
    if ($user['role'] === null) {

        $_SESSION['login_message'] =
            "Vartotojui nepriskirta rolė.";

        header("Location: login.php");
        exit;
    }

    // Atnaujiname sesijos ID saugumo sumetimais
    session_regenerate_id(true);

    // Išsaugome vartotojo duomenis sesijoje
    $_SESSION['userid'] = $user['id_Vartotojas'];
    $_SESSION['email'] = $user['El_pastas'];
    $_SESSION['role'] = $user['role'];

    // Nukreipiame vartotoją pagal jo rolę
    if ($user['role'] === 'admin') {
        header("Location: admin.php");
    }
    elseif ($user['role'] === 'manager') {
        header("Location: manager.php");
    }
    else {
        header("Location: registeredUser.php");
    }

    exit;

} catch (mysqli_sql_exception $e) {

    die("Prisijungimo klaida: " . $e->getMessage());
}
?>
