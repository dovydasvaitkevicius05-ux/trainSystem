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
    <title>Traukinių bilietų užsakymo sistema</title>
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
            width: 300px;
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

        .reisai {
            margin-left: 20px;
        }

        .reisas {
            padding: 8px;
            border-bottom: 1px solid lightgray;
        }

        .laikas {
            font-weight: bold;
            color: blue;
        }
    </style>
</head>
<body>

<h1>Traukinių bilietų užsakymo sistema. Autorius: Dovydas Vaitkevičius</h1>

<?php if (isset($_SESSION['userid'])): ?>

    <p>Sveiki sugrįžę!</p>

    <a href="redirect.php">Mano paskyra</a><br><br>
    <a href="logout.php">Atsijungti</a>

<?php else: ?>

        <button type="button"
                onclick="window.location.href='login.php'">
            Prisijungti
        </button><br><br>
        <button type="button"
                onclick="window.location.href='register.php'">
            Registruotis
        </button>

<?php endif; ?>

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
        <div class="reisai">
            <div class="reisas"><span class="laikas">06:30</span> - 07:45</div>
            <div class="reisas"><span class="laikas">09:00</span> - 10:15</div>
            <div class="reisas"><span class="laikas">15:20</span> - 16:35</div>
        </div>
    </div>

    <div class="marsrutas">
        <h3>Kaunas → Klaipėda</h3>
        <div class="reisai">
            <div class="reisas"><span class="laikas">07:10</span> - 10:05</div>
            <div class="reisas"><span class="laikas">12:00</span> - 14:55</div>
            <div class="reisas"><span class="laikas">17:30</span> - 20:25</div>
        </div>
    </div>

    <div class="marsrutas">
        <h3>Vilnius → Šiauliai</h3>
        <div class="reisai">
            <div class="reisas"><span class="laikas">08:15</span> - 11:00</div>
            <div class="reisas"><span class="laikas">14:45</span> - 17:30</div>
            <div class="reisas"><span class="laikas">19:15</span> - 22:00</div>
        </div>
    </div>

    <div class="marsrutas">
        <h3>Šiauliai → Panevėžys</h3>
        <div class="reisai">
            <div class="reisas"><span class="laikas">06:45</span> - 08:10</div>
            <div class="reisas"><span class="laikas">11:30</span> - 12:55</div>
            <div class="reisas"><span class="laikas">16:40</span> - 18:05</div>
        </div>
    </div>

    <div class="marsrutas">
        <h3>Panevėžys → Vilnius</h3>
        <div class="reisai">
            <div class="reisas"><span class="laikas">07:20</span> - 08:50</div>
            <div class="reisas"><span class="laikas">13:10</span> - 14:40</div>
            <div class="reisas"><span class="laikas">18:00</span> - 19:30</div>
        </div>
    </div>

    <div class="marsrutas">
        <h3>Klaipėda → Vilnius</h3>
        <div class="reisai">
            <div class="reisas"><span class="laikas">05:50</span> - 09:45</div>
            <div class="reisas"><span class="laikas">10:30</span> - 14:25</div>
            <div class="reisas"><span class="laikas">16:15</span> - 20:10</div>
        </div>
    </div>

</div>

</body>
</html>
