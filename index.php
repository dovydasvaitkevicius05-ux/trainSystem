<?php
session_start();
if (!isset($_GET['date'])) {
    $date = date('Y-m-d');
} else {
    $date = $_GET['date'];
}

$prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
$nextDate = date('Y-m-d', strtotime($date . ' +1 day'));

$server = "localhost";
$db = "IT_sys";
$user = "stud";
$password = "stud";
// prisijungimas prie DB
$dbc=mysqli_connect($server,$user,$password, $db);
if(!$dbc){ die ("Negaliu prisijungti prie MySQL:"	.mysqli_error($dbc)); }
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
<?php
    $sql = "SELECT * FROM Marsrutas";
    $result = mysqli_query($dbc, $sql);

    while ($row = mysqli_fetch_assoc($result)) {
    $sql_reisai = "SELECT 
        DATE_FORMAT(Isvykimo_laikas, '%H:%i') AS Isvykimas,
        DATE_FORMAT(Atvykimo_laikas, '%H:%i') AS Atvykimas
    FROM Reisas
    WHERE fk_Marsrutasid_Marsrutas = " . $row['id_Marsrutas'];
        $result_reisai = mysqli_query($dbc, $sql_reisai);
        echo "<div class='marsrutas'>
            <h3>{$row['Pradine_stotele']} → {$row['Galutine_stotele']}</h3>";
            while($reisas = mysqli_fetch_assoc($result_reisai)){
                echo "
                    <div class='reisai'>
                            <div class='reisas'><span class='laikas'>
                                {$reisas['Isvykimas']}</span>  - {$reisas['Atvykimas']}
                            </div>
                     </div>";
            }
        echo "</div>";
    }
?>

</div>

</body>
</html>
