
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$id = (int)$_SESSION['userid'];

$vardas = trim($_POST['vardas'] ?? '');
$pavarde = trim($_POST['pavarde'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$telefonas = trim($_POST['telefonas'] ?? '');

$dabartinis = $_POST['dabartinis_slaptazodis'] ?? '';
$naujas = $_POST['naujas_slaptazodis'] ?? '';
$pakartotas = $_POST['pakartotas_slaptazodis'] ?? '';

if ($vardas === '' || $pavarde === '') {
    die("Patikrinkite įvestus duomenis.");
}

try {

    // Gauname esamą vartotoją
    $sql = "SELECT Slaptazodis
            FROM Vartotojas
            WHERE id_Vartotojas = $id";

    $result = mysqli_query($dbc, $sql);
    $vartotojas = mysqli_fetch_assoc($result);

    if (!$vartotojas) {
        die("Vartotojas nerastas.");
    }

    // Tikriname dabartinį slaptažodį
    if (!password_verify($dabartinis, $vartotojas['Slaptazodis'])) {
        die("Neteisingas dabartinis slaptažodis.");
    }

    // Tikriname, ar el. paštas nepriklauso kitam vartotojui
    $email_saugus = mysqli_real_escape_string($dbc, $email);

    $sql = "SELECT id_Vartotojas
            FROM Vartotojas
            WHERE El_pastas = '$email_saugus'
            AND id_Vartotojas != $id";

    $result = mysqli_query($dbc, $sql);

    if (mysqli_num_rows($result) > 0) {
        die("Toks el. paštas jau naudojamas.");
    }

    // Apsaugome duomenis
    $vardas = mysqli_real_escape_string($dbc, $vardas);
    $pavarde = mysqli_real_escape_string($dbc, $pavarde);
    $telefonas = mysqli_real_escape_string($dbc, $telefonas);

    // Jei vartotojas nori pakeisti slaptažodį
    if ($naujas !== '') {

        if ($naujas !== $pakartotas) {
            die("Nauji slaptažodžiai nesutampa.");
        }

        $hash = password_hash($naujas, PASSWORD_DEFAULT);
        $hash = mysqli_real_escape_string($dbc, $hash);

        $sql = "UPDATE Vartotojas SET
                    Vardas = '$vardas',
                    Pavarde = '$pavarde',
                    El_pastas = '$email_saugus',
                    Tel_numeris = '$telefonas',
                    Slaptazodis = '$hash'
                WHERE id_Vartotojas = $id";

    } else {

        $sql = "UPDATE Vartotojas SET
                    Vardas = '$vardas',
                    Pavarde = '$pavarde',
                    El_pastas = '$email_saugus',
                    Tel_numeris = '$telefonas'
                WHERE id_Vartotojas = $id";
    }

    mysqli_query($dbc, $sql);

    echo "Duomenys sėkmingai atnaujinti!";
    if ($_SESSION['role'] == 'manager') {
        $header = "manager.php";
    } 
    elseif ($_SESSION['role'] == 'admin'){
        $header = "admin.php";
    }elseif ($_SESSION['role'] == 'user'){
        $header = "registeredUser.php";
    }else{
        $header = "vipuser.php";
    }
    echo "<br><a href='{$header}'>Grįžti į paskyrą</a>";

} catch (mysqli_sql_exception $e) {
    die("Klaida atnaujinant duomenis: " . $e->getMessage());
}
?>
