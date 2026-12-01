<?php
session_start();

if (isset($_SESSION['userid'])) {
    header("Location: index.php");
    exit;
}

$message = $_SESSION['login_message'] ?? "";
unset($_SESSION['login_message']);
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Prisijungimas</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
        }

        .forma {
            width: 450px;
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

        <h2>Prisijungimas</h2>

        <?php if ($message): ?>
            <p class="message"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <form action="proclogin.php" method="POST">

            <label>El. paštas</label>
            <input type="email" name="email" required>

            <label>Slaptažodis</label>
            <input type="password" name="pass" required>

            <button type="submit">Prisijungti</button>

        </form>

        <p>
            Neturite paskyros?
            <a href="register.php">Registruotis</a>
        </p>

        <a href="index.php">Grįžti į pradžią</a>

    </div>

</body>
</html>
