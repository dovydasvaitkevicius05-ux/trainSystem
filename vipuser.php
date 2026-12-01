<?php
session_start();
require_once "auth.php";
tikrintiRole('vipuser');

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

// Klaida, kurios tekstą galima rodyti vartotojui
class VartotojoKlaida extends Exception
{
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

$vartotojas = (int)$_SESSION['userid'];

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

// ---------- POST veiksmai ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ----- Bilieto rezervavimas -----
    if (($_POST['veiksmas'] ?? '') === 'rezervuoti') {
        $id = (int)($_POST['reiso_id'] ?? 0);

        try {
            $dbc->begin_transaction();

            // Užrakiname reiso įvykio įrašą
            $stmt = $dbc->prepare("
                SELECT ri.Vietu_skaicius,
                       ri.Bazine_kaina,
                       ri.Isvykimo_data,
                       rs.Isvykimo_laikas
                FROM Reiso_ivykis ri
                INNER JOIN Reisas rs
                    ON ri.fk_Reisasid_Reisas = rs.id_Reisas
                WHERE ri.id_Reiso_ivykis = ?
                FOR UPDATE
            ");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $reisas = $stmt->get_result()->fetch_assoc();

            if (!$reisas) {
                throw new VartotojoKlaida("Reisas nerastas.");
            }

            if ((int)$reisas['Vietu_skaicius'] < 1) {
                throw new VartotojoKlaida("Laisvų vietų nėra.");
            }

            $isvykimas = strtotime($reisas['Isvykimo_data'] . ' ' . $reisas['Isvykimo_laikas']);
            if ($isvykimas <= time()) {
                throw new VartotojoKlaida("Šis reisas jau išvyko.");
            }

            // Ar šio reiso jau nerezervavome
            $stmt = $dbc->prepare("
                SELECT 1
                FROM Bilietas
                WHERE fk_Reiso_ivykisid_Reiso_ivykis = ?
                  AND fk_Vartotojasid_Vartotojas = ?
                  AND Busena = 'Rezervuotas'
            ");
            $stmt->bind_param("ii", $id, $vartotojas);
            $stmt->execute();

            if ($stmt->get_result()->num_rows > 0) {
                throw new VartotojoKlaida("Šį reisą jau esate rezervavę.");
            }

            // Maršruto pavadinimas pranešimui
            $stmt = $dbc->prepare("
                SELECT m.Pradine_stotele, m.Galutine_stotele,
                       DATE_FORMAT(rs.Isvykimo_laikas, '%H:%i') AS Laikas
                FROM Reiso_ivykis ri
                INNER JOIN Reisas rs ON ri.fk_Reisasid_Reisas = rs.id_Reisas
                INNER JOIN Marsrutas m ON rs.fk_Marsrutasid_Marsrutas = m.id_Marsrutas
                WHERE ri.id_Reiso_ivykis = ?
            ");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $info = $stmt->get_result()->fetch_assoc();

            // Sukuriame rezervuotą bilietą
            $kaina = (float)$reisas['Bazine_kaina'];

            $stmt = $dbc->prepare("
                INSERT INTO Bilietas (Pirkimo_data, Kaina, Busena, fk_Reiso_ivykisid_Reiso_ivykis, fk_Vartotojasid_Vartotojas)
                VALUES (NOW(), ?, 'Rezervuotas', ?, ?)
            ");
            $stmt->bind_param("dii", $kaina, $id, $vartotojas);
            $stmt->execute();

            // Rezervuojame vietą
            $stmt = $dbc->prepare("
                UPDATE Reiso_ivykis
                SET Vietu_skaicius = Vietu_skaicius - 1
                WHERE id_Reiso_ivykis = ?
            ");
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $dbc->commit();

            pranesimas(
                "Bilietas {$info['Pradine_stotele']} → {$info['Galutine_stotele']} "
                . "({$reisas['Isvykimo_data']} {$info['Laikas']}) rezervuotas ir įdėtas į krepšelį."
            );

        } catch (VartotojoKlaida $e) {
            $dbc->rollback();
            pranesimas("Rezervacija nepavyko: " . $e->getMessage());

        } catch (Exception $e) {
            $dbc->rollback();
            error_log($e->getMessage());
            pranesimas("Įvyko klaida. Bandykite dar kartą.");
        }

        nukreipti($date);
    }

    // ----- Bilieto išmetimas iš krepšelio (rezervacijos atšaukimas) -----
    if (($_POST['veiksmas'] ?? '') === 'salinti') {
        $bilietoId = (int)($_POST['bilieto_id'] ?? 0);

        try {
            $dbc->begin_transaction();

            $stmt = $dbc->prepare("
                SELECT b.fk_Reiso_ivykisid_Reiso_ivykis AS ivykis_id,
                       ri.Isvykimo_data,
                       DATE_FORMAT(rs.Isvykimo_laikas, '%H:%i') AS Laikas,
                       m.Pradine_stotele,
                       m.Galutine_stotele
                FROM Bilietas b
                INNER JOIN Reiso_ivykis ri ON b.fk_Reiso_ivykisid_Reiso_ivykis = ri.id_Reiso_ivykis
                INNER JOIN Reisas rs ON ri.fk_Reisasid_Reisas = rs.id_Reisas
                INNER JOIN Marsrutas m ON rs.fk_Marsrutasid_Marsrutas = m.id_Marsrutas
                WHERE b.id_Bilietas = ?
                  AND b.fk_Vartotojasid_Vartotojas = ?
                  AND b.Busena = 'Rezervuotas'
            ");
            $stmt->bind_param("ii", $bilietoId, $vartotojas);
            $stmt->execute();
            $bilietas = $stmt->get_result()->fetch_assoc();

            if (!$bilietas) {
                throw new VartotojoKlaida("Rezervacija nerasta.");
            }

            // Grąžiname vietą
            $stmt = $dbc->prepare("
                UPDATE Reiso_ivykis
                SET Vietu_skaicius = Vietu_skaicius + 1
                WHERE id_Reiso_ivykis = ?
            ");
            $stmt->bind_param("i", $bilietas['ivykis_id']);
            $stmt->execute();

            $stmt = $dbc->prepare("UPDATE Bilietas SET Busena = 'Atsauktas' WHERE id_Bilietas = ?");
            $stmt->bind_param("i", $bilietoId);
            $stmt->execute();

            $dbc->commit();

            pranesimas(
                "Bilietas {$bilietas['Pradine_stotele']} → {$bilietas['Galutine_stotele']} "
                . "({$bilietas['Isvykimo_data']} {$bilietas['Laikas']}) pašalintas iš krepšelio."
            );

        } catch (VartotojoKlaida $e) {
            $dbc->rollback();
            pranesimas("Nepavyko pašalinti: " . $e->getMessage());

        } catch (Exception $e) {
            $dbc->rollback();
            error_log($e->getMessage());
            pranesimas("Įvyko klaida. Bandykite dar kartą.");
        }

        nukreipti($date);
    }
}

// ---------- Krepšelis = mano rezervuoti bilietai ----------
$stmt = $dbc->prepare("
    SELECT
        b.id_Bilietas,
        b.Kaina,
        ri.Isvykimo_data,
        DATE_FORMAT(rs.Isvykimo_laikas, '%H:%i') AS Laikas,
        m.Pradine_stotele,
        m.Galutine_stotele
    FROM Bilietas b
    INNER JOIN Reiso_ivykis ri ON b.fk_Reiso_ivykisid_Reiso_ivykis = ri.id_Reiso_ivykis
    INNER JOIN Reisas rs ON ri.fk_Reisasid_Reisas = rs.id_Reisas
    INNER JOIN Marsrutas m ON rs.fk_Marsrutasid_Marsrutas = m.id_Marsrutas
    WHERE b.fk_Vartotojasid_Vartotojas = ?
      AND b.Busena = 'Rezervuotas'
    ORDER BY ri.Isvykimo_data, rs.Isvykimo_laikas
");
$stmt->bind_param("i", $vartotojas);
$stmt->execute();
$krepselis = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ---------- Pranešimai (iš DB) ----------
$stmt = $dbc->prepare("
    SELECT Tekstas, Data
    FROM Pranesimas
    WHERE fk_Vartotojasid_Vartotojas = ?
    ORDER BY id_Pranesimas DESC
    LIMIT 20
");
$stmt->bind_param("i", $vartotojas);
$stmt->execute();
$pranesimai = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ---------- Mano bilietai ----------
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

        /* ---------- Pranešimai ---------- */
        .pranesimu-blokas {
            position: fixed;
            top: 20px;
            right: 150px;
            z-index: 1000;
        }

        .pranesimu-blokas summary {
            list-style: none;
            cursor: pointer;
            padding: 1px 6px;
            border: 1px solid gray;
            border-radius: 3px;
            background-color: buttonface;
            font-size: 13px;
        }

        .pranesimai {
            position: fixed;
            top: 65px;
            right: 320px;
            width: 300px;
            max-height: 450px;
            overflow-y: auto;
            background: white;
            border: 1px solid gray;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
        }

        .pranesimas {
            border-bottom: 1px solid lightgray;
            padding: 10px 0;
        }

        .pranesimas small {
            color: gray;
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
            <?php $suma = 0; ?>

            <?php foreach ($krepselis as $bilietas): ?>
                <?php $suma += $bilietas['Kaina']; ?>

                <div class="krepselio-bilietas">
                    <strong>
                        <?= h($bilietas['Pradine_stotele']) ?> → <?= h($bilietas['Galutine_stotele']) ?>
                    </strong>
                    <div><?= h($bilietas['Isvykimo_data']) ?></div>
                    <div><?= h($bilietas['Laikas']) ?></div>
                    <div><?= h($bilietas['Kaina']) ?> €</div>

                    <form method="POST">
                        <input type="hidden" name="veiksmas" value="salinti">
                        <input type="hidden" name="bilieto_id" value="<?= (int)$bilietas['id_Bilietas'] ?>">
                        <button type="submit">Pašalinti</button>
                    </form>
                </div>
            <?php endforeach; ?>

            <h3>Iš viso: <?= h($suma) ?> €</h3>
        <?php endif; ?>

        <form method="POST" action="apmoketi_vip.php">
            <button class="apmoketi" type="submit" <?= empty($krepselis) ? 'disabled' : '' ?>>
                Apmokėti
            </button>
        </form>
    </div>

    <!-- Pranešimų mygtukas ir langas -->
    <details class="pranesimu-blokas">
        <summary>Pranešimai (<?= count($pranesimai) ?>)</summary>

        <div class="pranesimai">
            <h3>Mano pranešimai</h3>

            <?php if (empty($pranesimai)): ?>
                <p>Naujų pranešimų nėra.</p>
            <?php endif; ?>

            <?php foreach ($pranesimai as $p): ?>
                <div class="pranesimas">
                    <small><?= h($p['Data']) ?></small><br>
                    <?= h($p['Tekstas']) ?>
                </div>
            <?php endforeach; ?>
        </div>
    </details>

    <h1>Mano paskyra</h1>

    <div class="mygtukai">
        <button type="button" onclick="window.location.href='editProfile.php?back=vipuser.php'">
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
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="veiksmas" value="rezervuoti">
                                <input type="hidden" name="reiso_id" value="<?= (int)$reisas['id_Reiso_ivykis'] ?>">
                                <button type="submit" <?= $neraVietu ? 'disabled' : '' ?>>
                                    <?= $neraVietu ? 'Vietų nėra' : 'Rezervuoti' ?>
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
                    <?php elseif ($b['Busena'] === 'Rezervuotas'): ?>
                        Apmokėkite arba pašalinkite krepšelyje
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
