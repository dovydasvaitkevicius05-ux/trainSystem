<?php
session_start();

if (isset($_SESSION['userid'])) {
    header("Location: index.php");
    exit;
}

$message = $_SESSION['register_message'] ?? "";
unset($_SESSION['register_message']);
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Registracija</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            margin: 40px;
        }

        .forma {
            width: 500px;
            margin: auto;
            border: 1px solid gray;
            border-radius: 8px;
            background-color: whitesmoke;
            padding: 20px;
        }

        .forma h2 {
            background-color: lightblue;
            border-left: 5px solid blue;
            padding: 10px;
            margin-top: 0;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input[type=text],
        input[type=email],
        input[type=password] {
            width: 95%;
            padding: 8px;
            margin-top: 5px;
        }

        button {
            padding: 8px 15px;
            margin-top: 20px;
        }

        .message {
            color: red;
            font-weight: bold;
        }

    </style>

</head>
<body>

<div class="forma">

    <h2>Vartotojo registracija</h2>

    <?php if ($message): ?>
        <p class="message"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form action="procregister.php" method="POST">

        <label>Vardas</label>
        <input type="text" name="vardas" required>

        <label>Pavardė</label>
        <input type="text" name="pavarde" required>

        <label>El. paštas</label>
        <input type="email" name="email" required>

        <label>Telefono numeris</label>
        <input type="text" name="telefonas">

        <label>Slaptažodis</label>
        <input type="password" name="pass" required minlength="8">

        <label>Pakartokite slaptažodį</label>
        <input type="password" name="pass2" required minlength="8">

        <button type="submit">Registruotis</button>

    </form>

    <p>
        Jau turite paskyrą?
        <a href="login.php">Prisijungti</a>
    </p>

    <a href="index.php">Grįžti į pradžią</a>

</div>

</body>
</html>
