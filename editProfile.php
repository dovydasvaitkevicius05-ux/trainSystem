
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit;
}

$back = "registeredUser.php";

if (isset($_GET['back'])) {
    $back = $_GET['back'];
}

$id = (int)$_SESSION['userid'];

$sql = "SELECT * FROM Vartotojas
        WHERE id_Vartotojas = $id";

$result = mysqli_query($db, $sql);
$vartotojas = mysqli_fetch_assoc($result);

if (!$vartotojas) {
    die("Vartotojas nerastas.");
}
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Redaguoti profilį</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
        }

        .duomenys {
            width: 500px;
            margin: auto;
            border: 1px solid gray;
            border-radius: 8px;
            background-color: whitesmoke;
            padding: 20px;
        }

        .duomenys h2 {
            background-color: lightblue;
            border-left: 5px solid blue;
            padding: 10px;
            margin-top: 0;
        }

        label {
            display: block;
            margin-top: 15px;
            margin-bottom: 5px;
            font-weight: bold;
        }

        input[type=text],
        input[type=email],
        input[type=password] {
            width: 95%;
            padding: 8px;
            border: 1px solid gray;
            border-radius: 4px;
        }

        .mygtukai {
            margin-top: 20px;
            text-align: center;
        }

        .mygtukai input,
        .mygtukai button {
            padding: 8px 15px;
            margin: 5px;
        }
    </style>
</head>

<body>

<div class="duomenys">

    <h2>Redaguoti prisijungimo duomenis</h2>

    <form action="issaugoti.php" method="post">

        <label>Vartotojo vardas</label>
        <input type="text" name="vardas"
               value="<?php echo htmlspecialchars($vartotojas['Vardas']); ?>" required>

        <label>Vartotojo pavardė</label>
        <input type="text" name="pavarde"
               value="<?php echo htmlspecialchars($vartotojas['Pavarde']); ?>" required>

        <label>El. paštas</label>
        <input type="email" name="email"
               value="<?php echo htmlspecialchars($vartotojas['El_pastas']); ?>" required>

        <label>Telefono numeris</label>
        <input type="text" name="telefonas"
               value="<?php echo htmlspecialchars($vartotojas['Tel_numeris']); ?>">

        <label>Dabartinis slaptažodis</label>
        <input type="password" name="dabartinis_slaptazodis" required>

        <label>Naujas slaptažodis</label>
        <input type="password" name="naujas_slaptazodis">

        <label>Pakartokite naują slaptažodį</label>
        <input type="password" name="pakartotas_slaptazodis">

        <div class="mygtukai">
            <input type="submit" value="Išsaugoti pakeitimus">

            <button type="button"
                onclick="window.location.href='<?php echo htmlspecialchars($back, ENT_QUOTES); ?>'">
                Grįžti į paskyrą
            </button>
        </div>

    </form>

</div>

</body>
</html>

