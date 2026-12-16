
<?php
session_start();
require_once "db.php";

// Tikriname, ar forma buvo pateikta POST metodu
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: register.php");
    exit;
}

// Paimame duomenis iš registracijos formos
$vardas = trim($_POST['vardas'] ?? '');
$pavarde = trim($_POST['pavarde'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$telefonas = trim($_POST['telefonas'] ?? '');
$pass = $_POST['pass'] ?? '';
$pass2 = $_POST['pass2'] ?? '';

// Tikriname įvestus duomenis
if ($vardas === '' || $pavarde === '' ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)) {

    $_SESSION['register_message'] = "Patikrinkite įvestus duomenis.";
    header("Location: register.php");
    exit;
}

// Tikriname, ar slaptažodžiai sutampa
if ($pass !== $pass2) {
    $_SESSION['register_message'] = "Slaptažodžiai nesutampa.";
    header("Location: register.php");
    exit;
}

// Nustatome, kad MySQLi klaidas pateiktų kaip išimtis
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $stmt = $dbc->prepare("SELECT 1 FROM Vartotojas WHERE El_pastas = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        $_SESSION['register_message'] = "Toks el. paštas jau užregistruotas.";
        header("Location: register.php");
        exit;
    }

    $hash = password_hash($pass, PASSWORD_DEFAULT);

    $stmt = $dbc->prepare("
        INSERT INTO Vartotojas (Vardas, Pavarde, El_pastas, Slaptazodis, Tel_numeris, Aktyvus)
        VALUES (?, ?, ?, ?, ?, 1)
    ");
    $stmt->bind_param("sssss", $vardas, $pavarde, $email, $hash, $telefonas);
    $stmt->execute();

    $_SESSION['register_message'] = "Registracija sėkminga! Galite prisijungti.";
    header("Location: login.php");
    exit;

} catch (mysqli_sql_exception $e) {
    die("Registracijos klaida: " . $e->getMessage());
}
