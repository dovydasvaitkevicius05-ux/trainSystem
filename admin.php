<?php
session_start();
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Administratoriaus paskyra</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            margin: 40px;
        }

        .mygtukai {
            text-align: left;
            margin-bottom: 30px;
        }

        .mygtukai input {
            padding: 8px 12px;
            margin: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        table, th, td {
            border: 1px solid gray;
        }

        th {
            background-color: lightblue;
            padding: 10px;
        }

        td {
            padding: 8px;
            text-align: center;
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
            margin-top: 0;
            background-color: lightblue;
            border-left: 5px solid blue;
            padding: 10px;
        }

        .forma label {
            display: block;
            margin-top: 10px;
        }

        .forma input,
        .forma select {
            width: 95%;
            padding: 8px;
            margin-top: 5px;
        }

        .forma input[type=submit] {
            width: auto;
            margin-top: 20px;
        }

    </style>
</head>

<body>

<h1>Traukinių bilietų užsakymo sistema</h1>

<div class="mygtukai">
        <button type="button"
                onclick="window.location.href='editProfile.php?back=admin.php'">
            Redaguoti prisijungimo duomenis
        </button>
        <button type="button"
                onclick="window.location.href='logout.php'">
            Atsijungti
        </button>
</div>

<hr>

<h2>Administratoriai</h2>

<table>

    <tr>
        <th>Vardas</th>
        <th>Pavardė</th>
        <th>El. paštas</th>
        <th>Būsena</th>
        <th>Veiksmai</th>
    </tr>

    <tr>
        <td>admin1</td>
        <td>admin1</td>
        <td>admin1@gmail.com</td>
        <td>Aktyvus</td>
        <td>
            <input type="button" value="Blokuoti">
            <input type="button" value="Šalinti">
            <input type="button" value="Keisti teises">
        </td>
    </tr>

    <tr>
        <td>admin2</td>
        <td>admin2</td>
        <td>admin2@gmail.com</td>
        <td>Aktyvus</td>
        <td>
            <input type="button" value="Blokuoti">
            <input type="button" value="Šalinti">
            <input type="button" value="Keisti teises">
        </td>
    </tr>

</table>

<h2>Vadybininkai</h2>

<table>

    <tr>
        <th>Vardas</th>
        <th>Pavardė</th>
        <th>El. paštas</th>
        <th>Būsena</th>
        <th>Veiksmai</th>
    </tr>

    <tr>
        <td>vadybininkas1</td>
        <td>vadybininkas1</td>
        <td>manager1@gmail.com</td>
        <td>Aktyvus</td>
        <td>
            <input type="button" value="Blokuoti">
            <input type="button" value="Šalinti">
            <input type="button" value="Keisti teises">
        </td>
    </tr>

    <tr>
        <td>vadybininkas2</td>
        <td>vadybininkas2</td>
        <td>manager2@gmail.com</td>
        <td>Užblokuotas</td>
        <td>
            <input type="button" value="Atblokuoti">
            <input type="button" value="Šalinti">
            <input type="button" value="Keisti teises">
        </td>
    </tr>

</table>

<h2>Paprasti vartotojai</h2>

<table>

    <tr>
        <th>Vardas</th>
        <th>Pavardė</th>
        <th>El. paštas</th>
        <th>Būsena</th>
        <th>Veiksmai</th>
    </tr>

    <tr>
        <td>vartotojas1</td>
        <td>vartotojas1</td>
        <td>vartotojas1@gmail.com</td>
        <td>Aktyvus</td>
        <td>
            <input type="button" value="Blokuoti">
            <input type="button" value="Šalinti">
            <input type="button" value="Keisti teises">
        </td>
    </tr>

    <tr>
        <td>vartotojas2</td>
        <td>vartotojas2</td>
        <td>vartotojas2@gmail.com</td>
        <td>Aktyvus</td>
        <td>
            <input type="button" value="Blokuoti">
            <input type="button" value="Šalinti">
            <input type="button" value="Keisti teises">
        </td>
    </tr>

    <tr>
        <td>vartotojas3</td>
        <td>vartotojas3</td>
        <td>vartotojas3@gmail.com</td>
        <td>Užblokuotas</td>
        <td>
            <input type="button" value="Atblokuoti">
            <input type="button" value="Šalinti">
            <input type="button" value="Keisti teises">
        </td>
    </tr>

</table>

<hr>

<div class="forma">

    <h2>Registruoti naują vartotoją</h2>

    <form>

        <label>Vardas</label>
        <input type="text">

        <label>Pavardė</label>
        <input type="text">

        <label>El. paštas</label>
        <input type="email">

        <label>Slaptažodis</label>
        <input type="password">

        <label>Rolė</label>
        <select>
            <option>Paprastas vartotojas</option>
            <option>Vadybininkas</option>
            <option>Administratorius</option>
        </select>

        <input type="submit" value="Registruoti vartotoją">

    </form>

</div>

</body>
</html>
