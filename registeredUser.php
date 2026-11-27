<?php
session_start();

// Pranesimas, jei pavyko arba nepavyko atlikti uzsakyma
$popupPranesimas = '';
$popupTipas = '';

if (isset($_SESSION['pranesimas'])) {
    $popupPranesimas = $_SESSION['pranesimas'];
    $popupTipas = $_SESSION['pranesimo_tipas'] ?? '';

    unset($_SESSION['pranesimas']);
    unset($_SESSION['pranesimo_tipas']);
}

if (!isset($_GET['date'])) {
    $date = date('Y-m-d');
} else {
    $date = $_GET['date'];
}

// Praejusios dienos bei busimos dienos datos
$prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
$nextDate = date('Y-m-d', strtotime($date . ' +1 day'));

// prisijungimas prie DB
$server   = "localhost";
$db       = "IT_sys";
$user     = "stud";
$password = "stud";
$dbc = mysqli_connect($server, $user, $password, $db);
if (!$dbc) {
    die("Negaliu prisijungti prie MySQL:" . mysqli_error($dbc));
}

// Atliekame reiso ivykio iniciavima, jei pirma kart atidarome diena
// Gauname visus reisus
$sql    = "SELECT * FROM Reisas";
$result = mysqli_query($dbc, $sql);

while ($reisas = mysqli_fetch_assoc($result)) {

    $reisoId = $reisas['id_Reisas'];

    // Patikriname, ar šios dienos reiso įvykis jau egzistuoja
    $stmt = $dbc->prepare("
        SELECT id_Reiso_ivykis
        FROM Reiso_ivykis
        WHERE fk_Reisasid_Reisas = ?
          AND Isvykimo_data = ?
    ");

    $stmt->bind_param("is", $reisoId, $date);
    $stmt->execute();

    $tikrinimas = $stmt->get_result();

    // Jeigu tokio įrašo nėra, sukuriame
    if ($tikrinimas->num_rows == 0) {

        $stmt2 = $dbc->prepare("
            INSERT INTO Reiso_ivykis (
                Isvykimo_data,
                Atvykimo_data,
                Vietu_skaicius,
                Bazine_kaina,
                fk_Reisasid_Reisas
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        $atvykimoData = $date;
        $vietos       = $reisas['Vietu_skaicius'];
        $kaina        = $reisas['Bazine_kaina'];

        $stmt2->bind_param(
            "ssidi",
            $date,
            $atvykimoData,
            $vietos,
            $kaina,
            $reisoId
        );

        $stmt2->execute();
        $stmt2->close();
    }

    $stmt->close();
}

// Jei sesijoje nera krepselio - jis yra tuscias
if (!isset($_SESSION['krepselis'])) {
    $_SESSION['krepselis'] = [];
}

$pranesimas = "";

// Pridėjimas arba pašalinimas is krepselio
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (isset($_POST['veiksmas']) && $_POST['veiksmas'] == 'prideti') {

        $id = (int)$_POST['reiso_id'];

        $stmt = $dbc->prepare("
            SELECT Vietu_skaicius
            FROM Reiso_ivykis
            WHERE id_Reiso_ivykis = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        $rez      = $stmt->get_result();
        $duomenys = $rez->fetch_assoc();

        if ($duomenys && $duomenys['Vietu_skaicius'] > 0) {
            $_SESSION['krepselis'][$id] = 1;
            $pranesimas = "Bilietas pridėtas į krepšelį!";
        } else {
            $pranesimas = "Laisvų vietų nėra!";
        }
    }

    if (isset($_POST['veiksmas']) && $_POST['veiksmas'] == 'salinti') {
        $id = (int)$_POST['reiso_id'];
        unset($_SESSION['krepselis'][$id]);
    }
}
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

        /* ---------- Krepšelis ---------- */
        .krepselio-mygtukas {
            position: fixed;
            top: 20px;
            right: 30px;
            z-index: 1000;
        }

        .krepselis {
            display: none;
            position: fixed;
            top: 65px;
            right: 20px;
            width: 250px;
            max-height: 450px;
            overflow-y: auto;
            background: white;
            border: 1px solid gray;
            border-radius: 8px;
            padding: 15px;
            z-index: 1000;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
        }

        .krepselis.rodoma {
            display: block;
        }

        .krepselio-bilietas {
            border-bottom: 1px solid lightgray;
            padding: 10px 0;
        }

        .apmoketi {
            width: 100%;
            padding: 10px;
            background: blue;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .apmoketi:disabled {
            background: gray;
            cursor: not-allowed;
        }

        /* ---------- Tvarkaraštis ---------- */
        .tvarkarastis {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .marsrutas {
            width: 230px;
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

        /* ---------- Lentelė ---------- */
        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 30px;
        }

        table,
        th,
        td {
            border: 1px solid gray;
        }

        th,
        td {
            padding: 10px;
            text-align: center;
        }

        th {
            background-color: lightblue;
        }

        .mygtukai {
            text-align: left;
            margin-bottom: 30px;
        }
    </style>
</head>

<?php if (!empty($popupPranesimas)) : ?>
    <script>
        alert("<?php echo addslashes($popupPranesimas); ?>");
    </script>
<?php endif; ?>

<body>

    <!-- Krepšelio mygtukas -->
    <button class="krepselio-mygtukas" onclick="atidarytiKrepseli()">
        Krepšelis (<?php echo count($_SESSION['krepselis']); ?>)
    </button>

    <!-- Krepšelio langas -->
    <div class="krepselis" id="krepselis">
        <h3>Mano krepšelis</h3>

        <?php
        $suma = 0;

        if (empty($_SESSION['krepselis'])) {
            echo "Jūsų krepšelis yra tuščias.";
        } else {

            foreach ($_SESSION['krepselis'] as $id => $kiekis) {

                $stmt = $dbc->prepare("
                    SELECT
                        ri.id_Reiso_ivykis,
                        ri.Isvykimo_data,
                        ri.Bazine_kaina,
                        DATE_FORMAT(rs.Isvykimo_laikas, '%H:%i') AS Laikas,
                        m.Pradine_stotele,
                        m.Galutine_stotele
                    FROM Reiso_ivykis ri
                    INNER JOIN Reisas rs
                        ON ri.fk_Reisasid_Reisas = rs.id_Reisas
                    INNER JOIN Marsrutas m
                        ON rs.fk_Marsrutasid_Marsrutas = m.id_Marsrutas
                    WHERE ri.id_Reiso_ivykis = ?
                ");

                $stmt->bind_param("i", $id);
                $stmt->execute();

                $rez     = $stmt->get_result();
                $bilietas = $rez->fetch_assoc();

                if (!$bilietas) {
                    continue;
                }

                $suma += $bilietas['Bazine_kaina'];

                echo "
                <div class='krepselio-bilietas'>
                    <strong>
                        {$bilietas['Pradine_stotele']} →
                        {$bilietas['Galutine_stotele']}
                    </strong>
                    <div>{$bilietas['Isvykimo_data']}</div>
                    <div>{$bilietas['Laikas']}</div>
                    <div>{$bilietas['Bazine_kaina']} €</div>

                    <form method='POST'>
                        <input type='hidden' name='veiksmas' value='salinti'>
                        <input type='hidden' name='reiso_id' value='{$id}'>
                        <button type='submit'>Pašalinti</button>
                    </form>
                </div>";
            }

            echo "<h3>Iš viso: $suma €</h3>";
        }
        ?>

        <form method="POST" action="apmoketi.php">
            <button class="apmoketi"
                    type="submit"
                    <?php echo empty($_SESSION['krepselis']) ? 'disabled' : ''; ?>>
                Apmokėti
            </button>
        </form>
    </div>

    <script>
        function atidarytiKrepseli() {
            document.getElementById('krepselis').classList.toggle('rodoma');
        }
    </script>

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

    <!-- Datos pasirinkimas -->
    <div style="text-align: center; margin-bottom: 20px;">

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

    <!-- Maršrutai ir reisai -->
    <div class="tvarkarastis">
        <?php
        $sql    = "SELECT * FROM Marsrutas";
        $result = mysqli_query($dbc, $sql);

        while ($row = mysqli_fetch_assoc($result)) {

            $sql_reisai = "
                SELECT
                    ri.id_Reiso_ivykis,
                    ri.Isvykimo_data,
                    ri.Vietu_skaicius,
                    ri.Bazine_kaina,
                    DATE_FORMAT(rs.Isvykimo_laikas, '%H:%i') AS Isvykimas,
                    DATE_FORMAT(rs.Atvykimo_laikas, '%H:%i') AS Atvykimas
                FROM Reiso_ivykis ri
                INNER JOIN Reisas rs
                    ON ri.fk_Reisasid_Reisas = rs.id_Reisas
                WHERE rs.fk_Marsrutasid_Marsrutas = " . $row['id_Marsrutas'] . "
                  AND ri.Isvykimo_data = '" . $date . "'
            ";

            $result_reisai = mysqli_query($dbc, $sql_reisai);

            echo "
            <div class='marsrutas'>
                <h3>{$row['Pradine_stotele']} → {$row['Galutine_stotele']}</h3>";

            while ($reisas = mysqli_fetch_assoc($result_reisai)) {

                $mygtukoBusena = ($reisas['Vietu_skaicius'] <= 0) ? 'disabled' : '';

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

                    <form method='POST'>
                        <input type='hidden' name='veiksmas' value='prideti'>
                        <input type='hidden' name='reiso_id' value='{$reisas['id_Reiso_ivykis']}'>

                        <button type='submit' {$mygtukoBusena}>
                            Įdėti į krepšelį
                        </button>
                    </form>
                </div>";
            }

            echo "</div>";
        }
        ?>
    </div>

    <hr>

    <h2>Mano bilietai</h2>

    <table>
        <tr>
            <th>Maršrutas</th>
            <th>Data</th>
            <th>Laikas</th>
            <th>Kaina</th>
            <th>Pirkimo data</th>
            <th>Atšaukimas</th>
        </tr>
        <?php
        $sql = "
            SELECT *,
                   DATE_FORMAT(rs.Isvykimo_laikas, '%H:%i') AS Isvykimo_laikas
            FROM Bilietas b
            INNER JOIN Reiso_ivykis r
                ON b.fk_Reiso_ivykisid_Reiso_ivykis = r.id_Reiso_ivykis
            INNER JOIN Reisas rs
                ON r.fk_Reisasid_Reisas = rs.id_Reisas
            INNER JOIN Marsrutas m
                ON rs.fk_Marsrutasid_Marsrutas = m.id_Marsrutas
            WHERE b.fk_Prisijunges_vartotojasid_Vartotojas = " . $_SESSION['userid'];

        $result = mysqli_query($dbc, $sql);

        while ($row = mysqli_fetch_assoc($result)) {

            echo "
            <tr>
                <td>{$row['Pradine_stotele']} - {$row['Galutine_stotele']}</td>
                <td>{$row['Isvykimo_data']}</td>
                <td>{$row['Isvykimo_laikas']}</td>
                <td>{$row['Kaina']} €</td>
                <td>{$row['Pirkimo_data']}</td>
                <td>";

            $iskrovimoLaikas = strtotime($row['Isvykimo_data'] . ' ' . $row['Isvykimo_laikas']);
            $dabar           = time();
            $likoLaiko       = $iskrovimoLaikas - $dabar;
            if($row['Busena'] == 'Atsauktas'){
                echo "Atšauktas bilietas";
            }elseif ($likoLaiko >= 24 * 60 * 60) {
                echo "
                <form action='atsaukti.php' method='POST'>
                    <input type='hidden' name='bilieto_id' value='{$row['id_Bilietas']}'>
                    <input type='submit' value='Atšaukti'>
                </form>";
            } else {
                echo "Atšaukti nebegalima";
            }

            echo "
                </td>
            </tr>";
        }
        ?>
    </table>

</body>
</html>
