<?php
session_start();

$dbc = mysqli_connect("localhost", "stud", "stud", "IT_sys");

if (!$dbc) {
    die("Negaliu prisijungti prie MySQL: " . mysqli_connect_error());
}

function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// ---------- Data (su patikra) ----------
$date = date('Y-m-d');

if (isset($_GET['date'])) {
    $d = DateTime::createFromFormat('Y-m-d', $_GET['date']);
    if ($d && $d->format('Y-m-d') === $_GET['date']) {
        $date = $_GET['date'];
    }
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

        <button type="button" onclick="window.location.href='login.php'">
            Prisijungti
        </button><br><br>
        <button type="button" onclick="window.location.href='register.php'">
            Registruotis
        </button>

    <?php endif; ?>

    <hr>

    <h2>Traukinių tvarkaraštis <?= date('d.m.Y', strtotime($date)) ?></h2>

    <div style="text-align:center; margin-bottom:20px;">

        <a href="?date=<?= h($prevDate) ?>">
            <button>&lt;-</button>
        </a>

        <input type="date"
               value="<?= h($date) ?>"
               onchange="window.location='?date=' + this.value;">

        <a href="?date=<?= h($nextDate) ?>">
            <button>-&gt;</button>
        </a>

    </div>

    <div class="tvarkarastis">
        <?php
        $marsrutai = mysqli_query($dbc, "SELECT * FROM Marsrutas");

        // Reisų užklausą paruošiame vieną kartą prieš ciklą
        $stmtReisai = $dbc->prepare("
            SELECT
                DATE_FORMAT(Isvykimo_laikas, '%H:%i') AS Isvykimas,
                DATE_FORMAT(Atvykimo_laikas, '%H:%i') AS Atvykimas
            FROM Reisas
            WHERE fk_Marsrutasid_Marsrutas = ?
              AND Patvirtintas = 1
            ORDER BY Isvykimo_laikas
        ");

        while ($marsrutas = mysqli_fetch_assoc($marsrutai)) {
            $marsrutoId = (int)$marsrutas['id_Marsrutas'];

            $stmtReisai->bind_param("i", $marsrutoId);
            $stmtReisai->execute();
            $reisai = $stmtReisai->get_result();
            ?>

            <div class="marsrutas">
                <h3><?= h($marsrutas['Pradine_stotele']) ?> → <?= h($marsrutas['Galutine_stotele']) ?></h3>

                <?php if ($reisai->num_rows === 0): ?>
                    <p>Reisų šiam maršrutui nėra</p>
                <?php endif; ?>

                <?php while ($reisas = $reisai->fetch_assoc()): ?>
                    <div class="reisai">
                        <div class="reisas">
                            <span class="laikas"><?= h($reisas['Isvykimas']) ?></span>
                            - <?= h($reisas['Atvykimas']) ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <?php
        }
        ?>
    </div>

</body>
</html>
