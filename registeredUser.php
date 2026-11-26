<?php
session_start();
if (!isset($_GET['date'])) {
    $date = date('Y-m-d');
} else {
    $date = $_GET['date'];
}

$prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
$nextDate = date('Y-m-d', strtotime($date . ' +1 day'));
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Vartotojo paskyra</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 40px;
        }

        .tvarkarastis {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .marsrutas {
            width: 280px;
            border: 1px solid gray;
            padding: 10px;
            background-color: whitesmoke;
            border-radius: 8px;
        }

        .marsrutas h3 {
            background-color: lightblue;
            padding: 10px;
            border-left: 5px solid blue;
            margin-top: 0;
        }

        .reisas {
            padding: 8px;
            border-bottom: 1px solid lightgray;
        }

        .laikas {
            font-weight: bold;
            color: blue;
        }

        .kaina {
            color: darkgreen;
        }

        input[type=submit] {
            padding: 5px 10px;
            margin-top: 5px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 30px;
        }

        table, th, td {
            border: 1px solid gray;
        }

        th, td {
            padding: 10px;
            text-align: center;
        }

        th {
            background-color: lightblue;
        }

        .mygtukai {
            text-align:left;
            margin-bottom:30px;
        }
    </style>
</head>
<body>

<h1>Mano paskyra</h1>

<div class="mygtukai">
        <button type="button"
                onclick="window.location.href='editProfile.php?back=registeredUser.php'">
            Redaguoti prisijungimo duomenis
        </button>
        <button type="button"
                onclick="window.location.href='logout.php'">
            Atsijungti
        </button>
</div>

<hr>

<h2>Traukinių tvarkaraštis</h2>

<div style="text-align:center; margin-bottom:20px;">

    <a href="?date=<?php echo $prevDate; ?>">
        <button>&lt;-</button>
    </a>

    <input type="date"
           value="<?php echo $date; ?>"
           onchange="window.location='?date=' + this.value;">

    <a href="?date=<?php echo $nextDate; ?>">
        <button>-&gt;</button>
    </a>

</div>

<div class="tvarkarastis">

    <div class="marsrutas">
        <h3>Vilnius → Kaunas</h3>

        <div class="reisas">
            <div class="laikas">06:30 - 07:45</div>
            <div class="kaina">Kaina: 12 €</div>
            <div>Laisvų vietų: 54</div>
            <input type="submit" value="Rezervuoti">
        </div>

        <div class="reisas">
            <div class="laikas">09:00 - 10:15</div>
            <div class="kaina">Kaina: 10 €</div>
            <div>Laisvų vietų: 32</div>
            <input type="submit" value="Rezervuoti">
        </div>
    </div>

    <div class="marsrutas">
        <h3>Kaunas → Klaipėda</h3>

        <div class="reisas">
            <div class="laikas">07:10 - 10:05</div>
            <div class="kaina">Kaina: 18 €</div>
            <div>Laisvų vietų: 21</div>
            <input type="submit" value="Rezervuoti">
        </div>

        <div class="reisas">
            <div class="laikas">12:00 - 14:55</div>
            <div class="kaina">Kaina: 18 €</div>
            <div>Laisvų vietų: 17</div>
            <input type="submit" value="Rezervuoti">
        </div>
    </div>

    <div class="marsrutas">
        <h3>Vilnius → Šiauliai</h3>

        <div class="reisas">
            <div class="laikas">08:15 - 11:00</div>
            <div class="kaina">Kaina: 15 €</div>
            <div>Laisvų vietų: 42</div>
            <input type="submit" value="Rezervuoti">
        </div>
    </div>

    <div class="marsrutas">
        <h3>Šiauliai → Panevėžys</h3>

        <div class="reisas">
            <div class="laikas">06:45 - 08:10</div>
            <div class="kaina">Kaina: 8 €</div>
            <div>Laisvų vietų: 29</div>
            <input type="submit" value="Rezervuoti">
        </div>
    </div>

    <div class="marsrutas">
        <h3>Panevėžys → Vilnius</h3>

        <div class="reisas">
            <div class="laikas">13:10 - 14:40</div>
            <div class="kaina">Kaina: 9 €</div>
            <div>Laisvų vietų: 38</div>
            <input type="submit" value="Rezervuoti">
        </div>
    </div>

    <div class="marsrutas">
        <h3>Klaipėda → Vilnius</h3>

        <div class="reisas">
            <div class="laikas">10:30 - 14:25</div>
            <div class="kaina">Kaina: 22 €</div>
            <div>Laisvų vietų: 12</div>
            <input type="submit" value="Rezervuoti">
        </div>
    </div>

</div>

<hr>

<h2>Mano bilietai</h2>

<table>
    <tr>
        <th>Maršrutas</th>
        <th>Data</th>
        <th>Laikas</th>
        <th>Kaina</th>
        <th>Būsena</th>
    </tr>

    <tr>
        <td>Vilnius → Kaunas</td>
        <td>2026-11-05</td>
        <td>06:30</td>
        <td>12 €</td>
        <td>
            <input type="submit" value="Atšaukti">
        </td>
    </tr>

    <tr>
        <td>Kaunas → Klaipėda</td>
        <td>2026-11-03</td>
        <td>07:10</td>
        <td>18 €</td>
        <td>Atšaukti nebegalima (&lt;24h)</td>
    </tr>
</table>

</body>
</html>
