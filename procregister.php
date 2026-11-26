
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

    $email = mysqli_real_escape_string($db, $email);

    // Tikriname, ar el. paštas jau užregistruotas
    $sql = "SELECT id_Vartotojas
            FROM Vartotojas
            WHERE El_pastas = '$email'";

    $result = mysqli_query($db, $sql);

    if (!$result) {
        die("Klaida skaitant vartotojų lentelę: " . mysqli_error($conn));
    }

    if (mysqli_num_rows($result) > 0) {
    $_SESSION['register_message'] =
        "Toks el. paštas jau užregistruotas.";

    header("Location: register.php");
    exit;
}

 // Užšifruojame slaptažodį
$hash = password_hash($pass, PASSWORD_DEFAULT);

// Apsaugome įvedamus duomenis
$vardas = mysqli_real_escape_string($db, $vardas);
$pavarde = mysqli_real_escape_string($db, $pavarde);
$email = mysqli_real_escape_string($db, $email);
$telefonas = mysqli_real_escape_string($db, $telefonas);
$hash = mysqli_real_escape_string($db, $hash);

// Įrašome vartotoją į Vartotojas lentelę
$sql = "INSERT INTO Vartotojas
        (Vardas, Pavarde, El_pastas, Slaptazodis, Tel_numeris, Aktyvus)
        VALUES ('$vardas', '$pavarde', '$email', '$hash', '$telefonas', 1)";

$result = mysqli_query($db, $sql);

if (!$result) {
    die("Klaida įrašant vartotoją: " . mysqli_error($db));
}

// Gauname naujo vartotojo ID
$userId = mysqli_insert_id($db);

// Priskiriame paprasto vartotojo rolę
$sql = "INSERT INTO Prisijunges_vartotojas (id_Vartotojas)
        VALUES ($userId)";

$result = mysqli_query($db, $sql);

if (!$result) {
    die("Klaida priskiriant vartotojo rolę: " . mysqli_error($db));
}

// Pranešame apie sėkmingą registraciją
$_SESSION['register_message'] = "Registracija sėkminga! Galite prisijungti.";

header("Location: login.php");
} catch (mysqli_sql_exception $e) {
    die("Registracijos klaida: " . $e->getMessage());

}
