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
    <title>Vadybininko paskyra</title>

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

        .tvarkarastis {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .marsrutas {
            width: 300px;
            border: 1px solid gray;
            border-radius: 8px;
            background-color: whitesmoke;
            padding: 10px;
        }

        .marsrutas h3 {
            background-color: lightblue;
            border-left: 5px solid blue;
            padding: 10px;
            margin-top: 0;
        }

        .reisas {
            padding: 8px;
            border-bottom: 1px solid lightgray;
            margin-bottom: 10px;
        }

        .laikas {
            color: blue;
            font-weight: bold;
        }

        .kaina {
            color: darkgreen;
        }

        .forma label {
            display: block;
            margin-top: 10px;
        }

        .forma input[type=text],
        .forma input[type=time],
        .forma input[type=number] {
            width: 95%;
            padding: 5px;
        }

        .forma input[type=submit] {
            margin-top: 15px;
            padding: 8px;
        }

    </style>
</head>

<body>

<h1>Traukinių bilietų užsakymo sistema</h1>

<div class="mygtukai">
        <button type="button"
                onclick="window.location.href='editProfile.php?back=manager.php'">
            Redaguoti prisijungimo duomenis
        </button>
        <button type="button"
                onclick="window.location.href='logout.php'">
            Atsijungti
        </button>
</div>

<hr>

<h2>Tvarkaraštis <?php echo date('d.m.Y', strtotime($date)); ?></h2>

<div style="text-align:center; margin-bottom:20px;">

    <a href="?date=<?php echo $prevDate; ?>">
        <button>&lt;-</button>
    </a>

    <input
        type="date"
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
            <div>Vietų skaičius: 54</div>
            <br>
            <input type="button" value="Redaguoti reisą">
        </div>

        <div class="reisas">
            <div class="laikas">09:00 - 10:15</div>
            <div class="kaina">Kaina: 10 €</div>
            <div>Vietų skaičius: 32</div>
            <br>
            <input type="button" value="Redaguoti reisą">
        </div>

        <input type="button" value="Pridėti reisą">

    </div>

    <div class="marsrutas">

        <h3>Kaunas → Klaipėda</h3>

        <div class="reisas">
            <div class="laikas">07:10 - 10:05</div>
            <div class="kaina">Kaina: 18 €</div>
            <div>Vietų skaičius: 21</div>
            <br>
            <input type="button" value="Redaguoti reisą">
        </div>

        <input type="button" value="Pridėti reisą">

    </div>

    <div class="marsrutas">

        <h3>Vilnius → Šiauliai</h3>

        <div class="reisas">
            <div class="laikas">08:15 - 11:00</div>
            <div class="kaina">Kaina: 15 €</div>
            <div>Vietų skaičius: 42</div>
            <br>
            <input type="button" value="Redaguoti reisą">
        </div>

        <input type="button" value="Pridėti reisą">

    </div>

    <div class="marsrutas">

        <h3>Panevėžys → Vilnius</h3>

        <div class="reisas">
            <div class="laikas">07:20 - 08:50</div>
            <div class="kaina">Kaina: 9 €</div>
            <div>Vietų skaičius: 38</div>
            <br>
            <input type="button" value="Redaguoti reisą">
        </div>

        <input type="button" value="Pridėti reisą">

    </div>

    <div class="marsrutas">

        <h3>Šiauliai → Panevėžys</h3>

        <div class="reisas">
            <div class="laikas">11:30 - 12:55</div>
            <div class="kaina">Kaina: 8 €</div>
            <div>Vietų skaičius: 29</div>
            <br>
            <input type="button" value="Redaguoti reisą">
        </div>

        <input type="button" value="Pridėti reisą">

    </div>

    <div class="marsrutas">

        <h3>Klaipėda → Vilnius</h3>

        <div class="reisas">
            <div class="laikas">10:30 - 14:25</div>
            <div class="kaina">Kaina: 22 €</div>
            <div>Vietų skaičius: 12</div>
            <br>
            <input type="button" value="Redaguoti reisą">
        </div>

        <input type="button" value="Pridėti reisą">

    </div>

    <div class="marsrutas forma">

        <h3>Sukurti naują maršrutą</h3>

        <label>Iš miesto</label>
        <input type="text">

        <label>Į miestą</label>
        <input type="text">

        <input type="submit" value="Sukurti maršrutą">

    </div>

</div>

</body>
</html>

