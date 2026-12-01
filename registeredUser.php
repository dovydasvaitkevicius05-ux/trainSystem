<?php
session_start();
require_once "auth.php";
tikrintiRole('user');

$dbc = mysqli_connect("localhost", "stud", "stud", "IT_sys");

if (!$dbc) {
    die("Negaliu prisijungti prie MySQL: " . mysqli_connect_error());
}

// Kad SQL klaidos būtų gaudomos per try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function pranesimas($tekstas)
{
    $_SESSION['pranesimas'] = $tekstas;
}

// Po veiksmo grįžtame į puslapį (kad atnaujinus nesikartotų POST) ir atidarome krepšelį
function nukreipti($date)
{
    header("Location: " . $_SERVER['PHP_SELF'] . "?date=" . urlencode($date) . "&krepselis=1");
    exit;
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

// ---------- Pranešimas rodymui ----------
$popupPranesimas = $_SESSION['pranesimas'] ?? '';
unset($_SESSION['pranesimas']);

// ---------- Pasirinktos dienos reiso įvykių sukūrimas (jei jų dar nėra) ----------
$stmtReisaiVisi = $dbc->prepare("
    SELECT id_Reisas, Vietu_skaicius, Bazine_kaina
    FROM Reisas
    WHERE Patvirtintas = 1
");

$stmtTikrinti = $dbc->prepare("
    SELECT 1
    FROM Reiso_ivykis
    WHERE fk_Reisasid_Reisas = ?
      AND Isvykimo_data = ?
");

$stmtKurti = $dbc->prepare("
    INSERT INTO Reiso_ivykis (Isvykimo_data, Atvykimo_data, Vietu_skaicius, Bazine_kaina, fk_Reisasid_Reisas)
    VALUES (?, ?, ?, ?, ?)
");

$stmtReisaiVisi->execute();
$visiReisai = $stmtReisaiVisi->get_result();

while ($reisas = $visiReisai->fetch_assoc()) {
    $reisoId = (int)$reisas['id_Reisas'];

    $stmtTikrinti->bind_param("is", $reisoId, $date);
    $stmtTikrinti->execute();

    if ($stmtTikrinti->get_result()->num_rows === 0) {
        $vietos = (int)$reisas['Vietu_skaicius'];
        $kaina  = (float)$reisas['Bazine_kaina'];

        $stmtKurti->bind_param("ssidi", $date, $date, $vietos, $kaina, $reisoId);
        $stmtKurti->execute();
    }
}

// Jei sesijoje nėra krepšelio, jis tuščias
if (!isset($_SESSION['krepselis'])) {
    $_SESSION['krepselis'] = [];
}

// Reiso informacija (maršrutas, data, laikas, vietos, kaina) pagal reiso įvykio ID
$stmtInfo = $dbc->prepare("
    SELECT
        ri.id_Reiso_ivykis,
        ri.Isvykimo_data,
        ri.Vietu_skaicius,
        ri.Bazine_kaina,
        rs.Patvirtintas,
        DATE_FORMAT(rs.Isvykimo_laikas, '%H:%i') AS Laikas,
        m.Pradine_stotele,
        m.Galutine_stotele
    FROM Reiso_ivykis ri
    INNER JOIN Reisas rs ON ri.fk_Reisasid_Reisas = rs.id_Reisas
    INNER JOIN Marsrutas m ON rs.fk_Marsrutasid_Marsrutas = m.id_Marsrutas
    WHERE ri.id_Reiso_ivykis = ?
");

function reisoAprasas($info)
{
    return "{$info['Pradine_stotele']} → {$info['Galutine_stotele']} ({$info['Isvykimo_data']} {$info['Laikas']})";
}

// ---------- POST veiksmai ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ----- Pridėjimas į krepšelį -----
    if (($_POST['veiksmas'] ?? '') === 'prideti') {
        $id = (int)($_POST['reiso_id'] ?? 0);

        $stmtInfo->bind_param("i", $id);
        $stmtInfo->execute();
        $info = $stmtInfo->get_result()->fetch_assoc();

        if (!$info || (int)$info['Patvirtintas'] !== 1) {
            pranesimas("Nepavyko įdėti į krepšelį: reisas nerastas.");
        } elseif (strtotime($info['Isvykimo_data'] . ' ' . $info['Laikas']) <= time()) {
            pranesimas("Nepavyko įdėti į krepšelį: reisas " . reisoAprasas($info) . " jau išvyko.");
        } elseif ((int)$info['Vietu_skaicius'] < 1) {
            pranesimas("Nepavyko įdėti į krepšelį: reise " . reisoAprasas($info) . " laisvų vietų nėra.");
        } elseif (isset($_SESSION['krepselis'][$id])) {
            pranesimas("Reisas " . reisoAprasas($info) . " jau yra jūsų krepšelyje.");
        } else {
            $_SESSION['krepselis'][$id] = 1;
            pranesimas("Bilietas " . reisoAprasas($info) . " įdėtas į krepšelį.");
        }

        nukreipti($date);
    }

    // ----- Šalinimas iš krepšelio -----
    if (($_POST['veiksmas'] ?? '') === 'salinti') {
        $id = (int)($_POST['reiso_id'] ?? 0);

        if (isset($_SESSION['krepselis'][$id])) {
            $stmtInfo->bind_param("i", $id);
            $stmtInfo->execute();
            $info = $stmtInfo->get_result()->fetch_assoc();

            unset($_SESSION['krepselis'][$id]);

            pranesimas(
                $info
                    ? "Bilietas " . reisoAprasas($info) . " pašalintas iš krepšelio."
                    : "Bilietas pašalintas iš krepšelio."
            );
        } else {
            pranesimas("Šio bilieto krepšelyje nėra.");
        }

        nukreipti($date);
    }
}

// ---------- Krepšelio turinys ----------
$krepselis = [];
$suma      = 0;

foreach (array_keys($_SESSION['krepselis']) as $id) {
    $stmtInfo->bind_param("i", $id);
    $stmtInfo->execute();
    $info = $stmtInfo->get_result()->fetch_assoc();

    if (!$info) {
        // Reisas nebeegzistuoja: išmetame iš krepšelio
        unset($_SESSION['krepselis'][$id]);
        continue;
    }

    $krepselis[] = $info;
    $suma       += (float)$info['Bazine_kaina'];
}

// ---------- Mano bilietai ----------
$vartotojas = (int)$_SESSION['userid'];

$stmt = $dbc->prepare("
    SELECT
        b.id_Bilietas,
        b.Kaina,
        b.Pirkimo_data,
        b.Busena,
        ri.Isvykimo_data,
        DATE_FORMAT(rs.Isvykimo_laikas, '%H:%i') AS Laikas,
        m.Pradine_stotele,
        m.Galutine_stotele
    FROM Bilietas b
    INNER JOIN Reiso_ivykis ri ON b.fk_Reiso_ivykisid_Reiso_ivykis = ri.id_Reiso_ivykis
    INNER JOIN Reisas rs ON ri.fk_Reisasid_Reisas = rs.id_Reisas
    INNER JOIN Marsrutas m ON rs.fk_Marsrutasid_Marsrutas = m.id_Marsrutas
    WHERE b.fk_Vartotojasid_Vartotojas = ?
    ORDER BY b.id_Bilietas DESC
");
$stmt->bind_param("i", $vartotojas);
$stmt->execute();
$bilietai = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$busenos = [
    'Rezervuotas' => 'Rezervuotas',
    'Uzsakytas'   => 'Užsakytas',
    'Atsauktas'   => 'Atšauktas',
];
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

        .mygtukai {
            text-align: left;
            margin-bottom: 30px;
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
    </style>
</head>
<body>

    <!-- Krepšelio mygtukas -->
    <button class="krepselio-mygtukas" onclick="atidarytiKrepseli()">
        Krepšelis (<?= count($krepselis) ?>)
    </button>

    <!-- Krepšelio langas -->
    <div class="krepselis <?= isset($_GET['krepselis']) ? 'rodoma' : '' ?>" id="krepselis">
        <h3>Mano krepšelis</h3>

        <?php if (empty($krepselis)): ?>
            <p>Jūsų krepšelis yra tuščias.</p>
        <?php else: ?>

            <?php foreach ($krepselis as $bilietas): ?>
                <div class="krepselio-bilietas">
                    <strong>
                        <?= h($bilietas['Pradine_stotele']) ?> → <?= h($bilietas['Galutine_stotele']) ?>
                    </strong>
                    <div><?= h($bilietas['Isvykimo_data']) ?></div>
                    <div><?= h($bilietas['Laikas']) ?></div>
                    <div><?= h($bilietas['Bazine_kaina']) ?> €</div>

                    <form method="POST">
                        <input type="hidden" name="veiksmas" value="salinti">
                        <input type="hidden" name="reiso_id" value="<?= (int)$bilietas['id_Reiso_ivykis'] ?>">
                        <button type="submit">Pašalinti</button>
                    </form>
                </div>
            <?php endforeach; ?>

            <h3>Iš viso: <?= h($suma) ?> €</h3>
        <?php endif; ?>

        <form method="POST" action="apmoketi.php">
            <button class="apmoketi" type="submit" <?= empty($krepselis) ? 'disabled' : '' ?>>
                Apmokėti
            </button>
        </form>
    </div>

    <h1>Mano paskyra</h1>

    <div class="mygtukai">
        <button type="button" onclick="window.location.href='editProfile.php?back=registeredUser.php'">
            Redaguoti prisijungimo duomenis
        </button>
        <button type="button" onclick="window.location.href='logout.php'">
            Atsijungti
        </button>
    </div>

    <hr>

    <h2>Traukinių tvarkaraštis <?= date('d.m.Y', strtotime($date)) ?></h2>

    <!-- Datos pasirinkimas -->
    <div style="text-align: center; margin-bottom: 20px;">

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

    <!-- Maršrutai ir reisai -->
    <div class="tvarkarastis">
        <?php
        $marsrutai = mysqli_query($dbc, "SELECT * FROM Marsrutas");

        // Reisų užklausą paruošiame vieną kartą prieš ciklą
        $stmtReisai = $dbc->prepare("
            SELECT
                ri.id_Reiso_ivykis,
                ri.Vietu_skaicius,
                ri.Bazine_kaina,
                DATE_FORMAT(rs.Isvykimo_laikas, '%H:%i') AS Isvykimas,
                DATE_FORMAT(rs.Atvykimo_laikas, '%H:%i') AS Atvykimas
            FROM Reiso_ivykis ri
            INNER JOIN Reisas rs ON ri.fk_Reisasid_Reisas = rs.id_Reisas
            WHERE rs.fk_Marsrutasid_Marsrutas = ?
              AND ri.Isvykimo_data = ?
              AND rs.Patvirtintas = 1
            ORDER BY rs.Isvykimo_laikas
        ");

        while ($marsrutas = mysqli_fetch_assoc($marsrutai)) {
            $marsrutoId = (int)$marsrutas['id_Marsrutas'];

            $stmtReisai->bind_param("is", $marsrutoId, $date);
            $stmtReisai->execute();
            $reisai = $stmtReisai->get_result();
            ?>

            <div class="marsrutas">
                <h3><?= h($marsrutas['Pradine_stotele']) ?> → <?= h($marsrutas['Galutine_stotele']) ?></h3>

                <?php if ($reisai->num_rows === 0): ?>
                    <p>Reisų šiam maršrutui nėra</p>
                <?php endif; ?>

                <?php while ($reisas = $reisai->fetch_assoc()): ?>
                    <?php
                    $jauIsvyko = strtotime($date . ' ' . $reisas['Isvykimas']) <= time();
                    $neraVietu = (int)$reisas['Vietu_skaicius'] <= 0;
                    $krepselyje = isset($_SESSION['krepselis'][(int)$reisas['id_Reiso_ivykis']]);
                    ?>

                    <div class="reisas">
                        <div class="laikas">
                            <?= h($reisas['Isvykimas']) ?> - <?= h($reisas['Atvykimas']) ?>
                        </div>
                        <div class="kaina">
                            Kaina: <?= h($reisas['Bazine_kaina']) ?> €
                        </div>
                        <div>
                            Laisvų vietų: <?= h($reisas['Vietu_skaicius']) ?>
                        </div>

                        <?php if ($jauIsvyko): ?>
                            <div>Reisas jau išvyko</div>
                        <?php elseif ($krepselyje): ?>
                            <div>Jau krepšelyje</div>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="veiksmas" value="prideti">
                                <input type="hidden" name="reiso_id" value="<?= (int)$reisas['id_Reiso_ivykis'] ?>">
                                <button type="submit" <?= $neraVietu ? 'disabled' : '' ?>>
                                    <?= $neraVietu ? 'Vietų nėra' : 'Įdėti į krepšelį' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>

            <?php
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
            <th>Būsena</th>
            <th>Veiksmai</th>
        </tr>

        <?php if (empty($bilietai)): ?>
            <tr>
                <td colspan="7">Bilietų dar neturite.</td>
            </tr>
        <?php endif; ?>

        <?php foreach ($bilietai as $b): ?>
            <?php $likoLaiko = strtotime($b['Isvykimo_data'] . ' ' . $b['Laikas']) - time(); ?>

            <tr>
                <td><?= h($b['Pradine_stotele']) ?> - <?= h($b['Galutine_stotele']) ?></td>
                <td><?= h($b['Isvykimo_data']) ?></td>
                <td><?= h($b['Laikas']) ?></td>
                <td><?= h($b['Kaina']) ?> €</td>
                <td><?= h($b['Pirkimo_data']) ?></td>
                <td><?= h($busenos[$b['Busena']] ?? $b['Busena']) ?></td>
                <td>
                    <?php if ($b['Busena'] === 'Atsauktas'): ?>
                        Atšauktas bilietas
                    <?php elseif ($likoLaiko >= 24 * 60 * 60): ?>
                        <form action="atsaukti.php" method="POST">
                            <input type="hidden" name="bilieto_id" value="<?= (int)$b['id_Bilietas'] ?>">
                            <input type="submit" value="Atšaukti">
                        </form>
                    <?php else: ?>
                        Atšaukti nebegalima
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <script>
        function atidarytiKrepseli() {
            document.getElementById('krepselis').classList.toggle('rodoma');
        }
    </script>

    <?php if ($popupPranesimas !== ''): ?>
        <script>
            alert(<?= json_encode($popupPranesimas) ?>);
        </script>
    <?php endif; ?>

</body>
</html>
