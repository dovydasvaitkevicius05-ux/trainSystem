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
$pass  = $_POST['pass'] ?? '';

// Tikriname, ar įvesti visi duomenys
if ($email === '' || $pass === '') {
    $_SESSION['login_message'] = "Įveskite el. paštą ir slaptažodį.";
    header("Location: login.php");
    exit;
}

try {
    $stmt = $dbc->prepare("
        SELECT id_Vartotojas, El_pastas, Slaptazodis, Aktyvus, Role
        FROM Vartotojas
        WHERE El_pastas = ?
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    // Tikriname el. paštą ir slaptažodį
    if (!$user || !password_verify($pass, $user['Slaptazodis'])) {
        $_SESSION['login_message'] = "Neteisingas el. paštas arba slaptažodis.";
        header("Location: login.php");
        exit;
    }

    // Tikriname, ar paskyra aktyvi
    if (!$user['Aktyvus']) {
        $_SESSION['login_message'] = "Jūsų paskyra užblokuota.";
        header("Location: login.php");
        exit;
    }

    // Apsauga nuo sesijos fiksavimo
    session_regenerate_id(true);

    $_SESSION['userid'] = $user['id_Vartotojas'];
    $_SESSION['email']  = $user['El_pastas'];
    $_SESSION['role']   = $user['Role'];

    // Nukreipiame pagal vartotojo rolę
    if ($user['Role'] === 'admin') {
        header("Location: admin.php");
    } elseif ($user['Role'] === 'manager') {
        header("Location: manager.php");
    } elseif ($user['Role'] === 'user') {
        header("Location: registeredUser.php");
    } else {
        header("Location: vipuser.php");
    }
    exit;

} catch (mysqli_sql_exception $e) {
    die("Prisijungimo klaida: " . $e->getMessage());
}
?>
