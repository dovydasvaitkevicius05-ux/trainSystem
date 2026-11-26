<?php
session_start();

$back = "index.php";

if (isset($_GET['back'])) {
    $back = $_GET['back'];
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

    <form action="#" method="post">

        <label>Vartotojo vardas</label>
        <input type="text" value="Vardas">

        <label>Vartotojo pavardė</label>
        <input type="text" value="Pavardė">

        <label>El. paštas</label>
        <input type="email" value="vardas@gmail.com">

        <label>El. paštas</label>
        <input type="text" value="+3706...">

        <label>Dabartinis slaptažodis</label>
        <input type="password">

        <label>Naujas slaptažodis</label>
        <input type="password">

        <label>Pakartokite naują slaptažodį</label>
        <input type="password">

        <div class="mygtukai">
            <input type="submit" value="Išsaugoti pakeitimus">

        <button type="button"
                onclick="window.location.href='<?php echo $back; ?>'">
            Grįžti į paskyrą
        </button>
        </div>

    </form>

</div>

</body>
</html>
