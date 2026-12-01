<?php
session_start();
require_once "auth.php";
tikrintiRole('manager');

$dbc = mysqli_connect("localhost", "stud", "stud", "IT_sys");

if (!$dbc) {
    die("Negaliu prisijungti prie MySQL: " . mysqli_connect_error());
}

function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// ---------- Data----------
$date = date('Y-m-d');

if (isset($_GET['date'])) {
    $d = DateTime::createFromFormat('Y-m-d', $_GET['date']);
    if ($d && $d->format('Y-m-d') === $_GET['date']) {
        $date = $_GET['date'];
    }
}

$prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
$nextDate = date('Y-m-d', strtotime($date . ' +1 day'));

// ---------- Pagalbinės funkcijos ----------
function pranesimas($tekstas, $tipas = 'success')
{
    $_SESSION['manager_message'] = ['text' => $tekstas, 'type' => $tipas];
}

function nukreipti($date)
{
    header("Location: " . $_SERVER['PHP_SELF'] . "?date=" . urlencode($date));
    exit;
}

$laikoRegex = '/^([01][0-9]|2[0-3]):[0-5][0-9]$/';

// ---------- POST veiksmai ----------
try {

    // ----- Naujas maršrutas -----
    if (isset($_POST['sukurti'])) {
        $is = trim($_POST['is_miesto'] ?? '');
        $i  = trim($_POST['i_miesta'] ?? '');

        if ($is === '' || $i === '') {
            pranesimas("Užpildykite abu laukus: iš miesto ir į miestą.", 'error');
            nukreipti($date);
        }

        $stmt = $dbc->prepare("INSERT INTO Marsrutas (Pradine_stotele, Galutine_stotele) VALUES (?, ?)");
        $stmt->bind_param("ss", $is, $i);
        $stmt->execute();

        pranestiVipams($dbc, "Sukurtas naujas maršrutas: $is → $i");

        pranesimas("Maršrutas $is → $i sėkmingai sukurtas. VIP vartotojai informuoti.");
        nukreipti($date);
    }

    // ----- Naujas reisas (laukia administratoriaus patvirtinimo) -----
    if (isset($_POST['prideti_reisa'])) {
        $isvykimas = $_POST['isvykimas'] ?? '';
        $atvykimas = $_POST['atvykimas'] ?? '';
        $vietos    = (int)($_POST['vietos'] ?? 0);
        $marsrutas = (int)($_POST['marsruto_id'] ?? 0);

        if (!preg_match($laikoRegex, $isvykimas) || !preg_match($laikoRegex, $atvykimas)) {
            pranesimas("Neteisingas laiko formatas. Naudokite HH:MM.", 'error');
            nukreipti($date);
        }

        if ($vietos < 1) {
            pranesimas("Vietų skaičius turi būti bent 1.", 'error');
            nukreipti($date);
        }

        $stmt = $dbc->prepare("
            INSERT INTO Reisas (Isvykimo_laikas, Atvykimo_laikas, Vietu_skaicius, fk_Marsrutasid_Marsrutas, Patvirtintas)
            VALUES (?, ?, ?, ?, 0)
        ");
        $stmt->bind_param("ssii", $isvykimas, $atvykimas, $vietos, $marsrutas);
        $stmt->execute();

        pranesimas("Reisas pridėtas ir laukia administratoriaus patvirtinimo.");
        nukreipti($date);
    }

    // ----- Reiso redagavimas -----
    if (isset($_POST['keisti_reisa'])) {
        $id        = (int)($_POST['reiso_id'] ?? 0);
        $isvykimas = $_POST['isvykimas'] ?? '';
        $atvykimas = $_POST['atvykimas'] ?? '';
        $vietos    = (int)($_POST['vietos'] ?? 0);

        if (!preg_match($laikoRegex, $isvykimas) || !preg_match($laikoRegex, $atvykimas)) {
            pranesimas("Neteisingas laiko formatas. Naudokite HH:MM.", 'error');
            nukreipti($date);
        }

        if ($vietos < 1) {
            pranesimas("Vietų skaičius turi būti bent 1.", 'error');
            nukreipti($date);
        }

        // Senos reikšmės
        $stmt = $dbc->prepare("
            SELECT DATE_FORMAT(rs.Isvykimo_laikas, '%H:%i') AS Isvykimas,
                   DATE_FORMAT(rs.Atvykimo_laikas, '%H:%i') AS Atvykimas,
                   rs.Vietu_skaicius,
                   rs.Patvirtintas,
                   m.Pradine_stotele,
                   m.Galutine_stotele
            FROM Reisas rs
            INNER JOIN Marsrutas m
                ON rs.fk_Marsrutasid_Marsrutas = m.id_Marsrutas
            WHERE rs.id_Reisas = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $sena = $stmt->get_result()->fetch_assoc();

        if (!$sena) {
            pranesimas("Reisas nerastas.", 'error');
            nukreipti($date);
        }

        $stmt = $dbc->prepare("
            UPDATE Reisas
            SET Isvykimo_laikas = ?, Atvykimo_laikas = ?, Vietu_skaicius = ?
            WHERE id_Reisas = ?
        ");
        $stmt->bind_param("ssii", $isvykimas, $atvykimas, $vietos, $id);
        $stmt->execute();

        // Vietų skirtumą pritaikome ir ateinantiems šio reiso įvykiams
        $skirtumas = $vietos - (int)$sena['Vietu_skaicius'];

        if ($skirtumas != 0) {
            $stmt = $dbc->prepare("
                UPDATE Reiso_ivykis
                SET Vietu_skaicius = GREATEST(0, Vietu_skaicius + ?)
                WHERE fk_Reisasid_Reisas = ?
                  AND Isvykimo_data >= CURDATE()
            ");
            $stmt->bind_param("ii", $skirtumas, $id);
            $stmt->execute();
        }

        // VIP informuojame tik apie patvirtintus reisus
        $vipInformuoti = false;

        if ((int)$sena['Patvirtintas'] === 1) {
            $marsrutas   = $sena['Pradine_stotele'] . " → " . $sena['Galutine_stotele'];
            $laikasPakeistas = ($sena['Isvykimas'] !== $isvykimas || $sena['Atvykimas'] !== $atvykimas);

            if ($laikasPakeistas) {
                pranestiVipams(
                    $dbc,
                    "Reiso $marsrutas laikas pakeistas: {$sena['Isvykimas']}–{$sena['Atvykimas']} -> {$isvykimas}–{$atvykimas}"
                );
                $vipInformuoti = true;
            }

            if ($skirtumas != 0) {
                pranestiVipams(
                    $dbc,
                    "Reiso $marsrutas ($isvykimas–$atvykimas) vietų skaičius pakeistas: {$sena['Vietu_skaicius']} → $vietos"
                );
                $vipInformuoti = true;
            }
        }

        pranesimas(
            $vipInformuoti
                ? "Reisas sėkmingai atnaujintas. VIP vartotojai informuoti."
                : "Reisas sėkmingai atnaujintas."
        );
        nukreipti($date);
    }

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    pranesimas("Įvyko klaida. Bandykite dar kartą.", 'error');
    nukreipti($date);
}

// ---------- Pranešimas rodymui ----------
$zinute = $_SESSION['manager_message'] ?? null;
unset($_SESSION['manager_message']);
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

        .mygtukai button {
            padding: 8px 12px;
            margin: 5px;
        }

        .message {
            padding: 10px 15px;
            border-radius: 6px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .message.success {
            color: darkgreen;
        }

        .message.error {
            color: darkred;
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

        .reisas label {
            display: block;
            margin-top: 8px;
        }

        .reisas input[type=text],
        .reisas input[type=number] {
            width: 95%;
            padding: 5px;
        }

        .laikas {
            color: blue;
            font-weight: bold;
        }

        .kaina {
            color: darkgreen;
        }

        .nepatvirtintas {
            color: red;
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
        <button type="button" onclick="window.location.href='editProfile.php?back=manager.php'">
            Redaguoti prisijungimo duomenis
        </button>
        <button type="button" onclick="window.location.href='logout.php'">
            Atsijungti
        </button>
    </div>

    <?php if ($zinute): ?>
        <div class="message <?php echo h($zinute['type']); ?>">
            <?php echo h($zinute['text']); ?>
        </div>
    <?php endif; ?>

    <hr>

    <h2>Tvarkaraštis <?php echo date('d.m.Y', strtotime($date)); ?></h2>

    <div style="text-align:center; margin-bottom:20px;">

        <a href="?date=<?php echo h($prevDate); ?>">
            <button>&lt;-</button>
        </a>

        <input type="date"
               value="<?php echo h($date); ?>"
               onchange="window.location='?date=' + this.value;">

        <a href="?date=<?php echo h($nextDate); ?>">
            <button>-&gt;</button>
        </a>

    </div>

    <div class="tvarkarastis">
        <?php
        $result = mysqli_query($dbc, "SELECT * FROM Marsrutas");

        // Reisų užklausą paruošiame vieną kartą prieš ciklą
        $stmtReisai = $dbc->prepare("
            SELECT
                id_Reisas,
                DATE_FORMAT(Isvykimo_laikas, '%H:%i') AS Isvykimas,
                DATE_FORMAT(Atvykimo_laikas, '%H:%i') AS Atvykimas,
                Bazine_kaina,
                Vietu_skaicius,
                Patvirtintas
            FROM Reisas
            WHERE fk_Marsrutasid_Marsrutas = ?
            ORDER BY Isvykimo_laikas
        ");

        while ($row = mysqli_fetch_assoc($result)) {
            $marsrutoId = (int)$row['id_Marsrutas'];

            $stmtReisai->bind_param("i", $marsrutoId);
            $stmtReisai->execute();
            $result_reisai = $stmtReisai->get_result();
            ?>

            <div class="marsrutas">
                <h3><?php echo h($row['Pradine_stotele']); ?> → <?php echo h($row['Galutine_stotele']); ?></h3>

                <?php while ($reisas = mysqli_fetch_assoc($result_reisai)): ?>
                    <div class="reisas">

                        <?php if ($reisas['Patvirtintas'] == 0): ?>
                            <div class="nepatvirtintas">Nepatvirtintas</div>
                        <?php endif; ?>

                        <div class="laikas">
                            <?php echo h($reisas['Isvykimas']); ?> - <?php echo h($reisas['Atvykimas']); ?>
                        </div>
                        <div class="kaina">
                            Kaina: <?php echo h($reisas['Bazine_kaina']); ?> €
                        </div>
                        <div>
                            Laisvų vietų: <?php echo h($reisas['Vietu_skaicius']); ?>
                        </div>

                        <details>
                            <summary>Redaguoti reisą</summary>
                            <form method="POST">
                                <label>Išvykimas:</label>
                                <input type="text" name="isvykimas"
                                       value="<?php echo h($reisas['Isvykimas']); ?>"
                                       pattern="([01][0-9]|2[0-3]):[0-5][0-9]" maxlength="5" required>

                                <label>Atvykimas:</label>
                                <input type="text" name="atvykimas"
                                       value="<?php echo h($reisas['Atvykimas']); ?>"
                                       pattern="([01][0-9]|2[0-3]):[0-5][0-9]" maxlength="5" required>

                                <label>Vietų skaičius:</label>
                                <input type="number" name="vietos" min="1"
                                       value="<?php echo h($reisas['Vietu_skaicius']); ?>" required>

                                <input type="hidden" name="reiso_id" value="<?php echo (int)$reisas['id_Reisas']; ?>">
                                <button type="submit" name="keisti_reisa">Išsaugoti</button>
                            </form>
                        </details>

                    </div>
                <?php endwhile; ?>

                <form method="POST">
                    <label>Išvykimas:</label>
                    <input type="text" name="isvykimas" placeholder="HH:MM"
                           pattern="([01][0-9]|2[0-3]):[0-5][0-9]" maxlength="5" required><br>

                    <label>Atvykimas:</label>
                    <input type="text" name="atvykimas" placeholder="HH:MM"
                           pattern="([01][0-9]|2[0-3]):[0-5][0-9]" maxlength="5" required><br>

                    <label>Vietų skaičius:</label>
                    <input type="number" name="vietos" min="1" required>

                    <input type="hidden" name="marsruto_id" value="<?php echo $marsrutoId; ?>">

                    <button type="submit" name="prideti_reisa">Pridėti reisą</button>
                </form>
            </div>

        <?php } ?>

        <div class="marsrutas forma">
            <h3>Sukurti naują maršrutą</h3>

            <form method="POST">
                <label>Iš miesto</label>
                <input type="text" name="is_miesto" required>

                <label>Į miestą</label>
                <input type="text" name="i_miesta" required>

                <input type="submit" name="sukurti" value="Sukurti maršrutą">
            </form>
        </div>

    </div>

</body>
</html>
