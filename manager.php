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
<?php
    $sql = "SELECT * FROM Marsrutas";
    $result = mysqli_query($dbc, $sql);


    while ($row = mysqli_fetch_assoc($result)) {
    $sql_reisai = "SELECT 
        id_Reisas,
        DATE_FORMAT(Isvykimo_laikas, '%H:%i') AS Isvykimas,
        DATE_FORMAT(Atvykimo_laikas, '%H:%i') AS Atvykimas,
        Bazine_kaina,
        Vietu_skaicius
    FROM Reisas
    WHERE fk_Marsrutasid_Marsrutas = " . $row['id_Marsrutas'];
        $result_reisai = mysqli_query($dbc, $sql_reisai);
        echo "<div class='marsrutas'>
            <h3>{$row['Pradine_stotele']} → {$row['Galutine_stotele']}</h3>";
            while($reisas = mysqli_fetch_assoc($result_reisai)){
                echo "
                    <div class='reisas'>
                            <div class='laikas'>
                                {$reisas['Isvykimas']} - {$reisas['Atvykimas']}
                            </div>
                            <div class='kaina'>
                                Kaina: {$reisas['Bazine_kaina']} €
                            </div>
                            <div>
                                Laisvų vietų: {$reisas['Vietu_skaicius']}
                            </div>
                            <input type='button' value='Redaguoti reisą'>
                     </div>";
            }
        echo "
                <input type='button' value='Pridėti reisą'>
            </div>";
    }
?>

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

