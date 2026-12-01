<?php
session_start();
require_once "auth.php";
tikrintiRole('admin');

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

function pranesimas($tekstas, $tipas = 'success')
{
    $_SESSION['admin_message'] = ['text' => $tekstas, 'type' => $tipas];
}

function nukreipti($date)
{
    header("Location: " . $_SERVER['PHP_SELF'] . "?date=" . urlencode($date));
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

$roles = [
    'user'    => 'Paprastas vartotojas',
    'manager' => 'Vadybininkas',
    'admin'   => 'Administratorius',
    'vipuser' => 'Vip klientas',
];

$sekcijos = [
    'admin'   => 'Administratoriai',
    'manager' => 'Vadybininkai',
    'user'    => 'Paprasti vartotojai',
    'vipuser' => 'Vip klientai',
];

// ---------- POST veiksmai ----------
try {

    // ----- Naujo vartotojo registracija -----
    if (isset($_POST['registruoti'])) {
        $vardas    = trim($_POST['vardas'] ?? '');
        $pavarde   = trim($_POST['pavarde'] ?? '');
        $email     = strtolower(trim($_POST['el_pastas'] ?? ''));
        $pass      = $_POST['slaptazodis'] ?? '';
        $telefonas = trim($_POST['telefonas'] ?? '');
        $role      = $_POST['tipas'] ?? 'user';

        if ($vardas === '' || $pavarde === '') {
            pranesimas("Įveskite vardą ir pavardę.", 'error');
            nukreipti($date);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            pranesimas("Neteisingas el. pašto formatas.", 'error');
            nukreipti($date);
        }

        if (strlen($pass) < 8) {
            pranesimas("Slaptažodis turi būti bent 8 simbolių.", 'error');
            nukreipti($date);
        }

        if (!isset($roles[$role])) {
            pranesimas("Neteisingas vartotojo tipas.", 'error');
            nukreipti($date);
        }

        $stmt = $dbc->prepare("SELECT 1 FROM Vartotojas WHERE El_pastas = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            pranesimas("Vartotojas su el. paštu $email jau užregistruotas.", 'error');
            nukreipti($date);
        }

        $hash = password_hash($pass, PASSWORD_DEFAULT);

        $stmt = $dbc->prepare("
            INSERT INTO Vartotojas (Vardas, Pavarde, El_pastas, Slaptazodis, Tel_numeris, Aktyvus, Role)
            VALUES (?, ?, ?, ?, ?, 1, ?)
        ");
        $stmt->bind_param("ssssss", $vardas, $pavarde, $email, $hash, $telefonas, $role);
        $stmt->execute();

        pranesimas("Naujas vartotojas $vardas $pavarde ($email) sėkmingai užregistruotas kaip: {$roles[$role]}.");
        nukreipti($date);
    }

    // ----- Veiksmai su vartotojais -----
    if (isset($_POST['veiksmas'], $_POST['vartotojo_id'])) {
        $id       = (int)$_POST['vartotojo_id'];
        $veiksmas = $_POST['veiksmas'];

        if (!in_array($veiksmas, ['blokuoti', 'atblokuoti', 'salinti', 'keisti_teises'], true)) {
            pranesimas("Nežinomas veiksmas.", 'error');
            nukreipti($date);
        }

        $stmt = $dbc->prepare("SELECT El_pastas, Role, Aktyvus FROM Vartotojas WHERE id_Vartotojas = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $target = $stmt->get_result()->fetch_assoc();

        if (!$target) {
            pranesimas("Vartotojas nerastas.", 'error');
            nukreipti($date);
        }

        $tikslas   = $target['El_pastas'];
        $naujaRole = $_POST['tipas'] ?? $target['Role'];

        if ($veiksmas === 'keisti_teises') {
            if (!isset($roles[$naujaRole])) {
                pranesimas("Neteisingas vartotojo tipas.", 'error');
                nukreipti($date);
            }

            if ($naujaRole === $target['Role']) {
                pranesimas("Vartotojas $tikslas jau turi šią rolę: {$roles[$naujaRole]}.", 'error');
                nukreipti($date);
            }
        }

        if ($veiksmas === 'blokuoti' && !$target['Aktyvus']) {
            pranesimas("Vartotojas $tikslas jau užblokuotas.", 'error');
            nukreipti($date);
        }

        if ($veiksmas === 'atblokuoti' && $target['Aktyvus']) {
            pranesimas("Vartotojas $tikslas nėra užblokuotas.", 'error');
            nukreipti($date);
        }

        // Apsauga nuo savęs užblokavimo / pašalinimo / rolės pakeitimo
        if ($id === (int)$_SESSION['userid'] && in_array($veiksmas, ['blokuoti', 'salinti', 'keisti_teises'], true)) {
            pranesimas("Negalite užblokuoti, pašalinti ar pakeisti savo paties teisių.", 'error');
            nukreipti($date);
        }

        // Ar veiksmas atima admin/manager galimybę veikti?
        $atimaTeises =
            $veiksmas === 'blokuoti' ||
            $veiksmas === 'salinti' ||
            $veiksmas === 'keisti_teises';

        if ($atimaTeises && $target['Aktyvus'] && in_array($target['Role'], ['admin', 'manager'], true)) {
            $stmt = $dbc->prepare("SELECT COUNT(*) FROM Vartotojas WHERE Role = ? AND Aktyvus = 1");
            $stmt->bind_param("s", $target['Role']);
            $stmt->execute();
            $aktyvusKiekis = (int)$stmt->get_result()->fetch_row()[0];

            if ($aktyvusKiekis <= 1) {
                pranesimas(
                    "Šio veiksmo atlikti negalima, nes tai paskutinis aktyvus administratorius arba vadybininkas.",
                    'error'
                );
                nukreipti($date);
            }
        }

        try {
            if ($veiksmas === 'blokuoti') {
                $stmt = $dbc->prepare("UPDATE Vartotojas SET Aktyvus = 0 WHERE id_Vartotojas = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                pranesimas("Vartotojas $tikslas sėkmingai užblokuotas.");

            } elseif ($veiksmas === 'atblokuoti') {
                $stmt = $dbc->prepare("UPDATE Vartotojas SET Aktyvus = 1 WHERE id_Vartotojas = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                pranesimas("Vartotojas $tikslas sėkmingai atblokuotas.");

            } elseif ($veiksmas === 'salinti') {
                $stmt = $dbc->prepare("DELETE FROM Vartotojas WHERE id_Vartotojas = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                pranesimas("Vartotojas $tikslas sėkmingai pašalintas.");

            } else {
                $stmt = $dbc->prepare("UPDATE Vartotojas SET Role = ? WHERE id_Vartotojas = ?");
                $stmt->bind_param("si", $naujaRole, $id);
                $stmt->execute();
                pranesimas("Vartotojo $tikslas teisės pakeistos į: {$roles[$naujaRole]}.");
            }
        } catch (mysqli_sql_exception $e) {
            // 1451 = ryšys su kita lentele (pvz., vartotojas turi bilietų)
            if ($e->getCode() === 1451) {
                pranesimas(
                    "Vartotojo $tikslas pašalinti nepavyko, nes jis turi susietų įrašų (pvz., bilietų). Geriau jį užblokuokite.",
                    'error'
                );
            } else {
                throw $e;
            }
        }

        nukreipti($date);
    }

    // ----- Kainos pridėjimas / keitimas -----
    if (isset($_POST['prideti_kaina'])) {
        $kaina     = (int)($_POST['kaina'] ?? 0);
        $id_reisas = (int)($_POST['reiso_id'] ?? 0);

        if ($kaina < 1) {
            pranesimas("Kaina turi būti teigiamas skaičius.", 'error');
            nukreipti($date);
        }

        $stmt = $dbc->prepare("
            SELECT rs.Bazine_kaina,
                   rs.Patvirtintas,
                   DATE_FORMAT(rs.Isvykimo_laikas, '%H:%i') AS Isvykimas,
                   DATE_FORMAT(rs.Atvykimo_laikas, '%H:%i') AS Atvykimas,
                   m.Pradine_stotele,
                   m.Galutine_stotele
            FROM Reisas rs
            INNER JOIN Marsrutas m
                ON rs.fk_Marsrutasid_Marsrutas = m.id_Marsrutas
            WHERE rs.id_Reisas = ?
        ");
        $stmt->bind_param("i", $id_reisas);
        $stmt->execute();
        $sena = $stmt->get_result()->fetch_assoc();

        if (!$sena) {
            pranesimas("Reisas nerastas.", 'error');
            nukreipti($date);
        }

        $marsrutas  = $sena['Pradine_stotele'] . " → " . $sena['Galutine_stotele'];
        $laikas     = $sena['Isvykimas'] . "–" . $sena['Atvykimas'];
        $pirmasKartas = ((int)$sena['Patvirtintas'] === 0);

        if (!$pirmasKartas && (int)$sena['Bazine_kaina'] === $kaina) {
            pranesimas("Reiso $marsrutas ($laikas) kaina jau yra $kaina €. Nieko nepakeista.", 'error');
            nukreipti($date);
        }

        $stmt = $dbc->prepare("UPDATE Reisas SET Bazine_kaina = ?, Patvirtintas = 1 WHERE id_Reisas = ?");
        $stmt->bind_param("ii", $kaina, $id_reisas);
        $stmt->execute();

        // Nauja kaina galioja ir ateinantiems šio reiso įvykiams
        $stmt = $dbc->prepare("
            UPDATE Reiso_ivykis
            SET Bazine_kaina = ?
            WHERE fk_Reisasid_Reisas = ?
              AND Isvykimo_data >= CURDATE()
        ");
        $stmt->bind_param("ii", $kaina, $id_reisas);
        $stmt->execute();

        if ($pirmasKartas) {
            // Pirmas patvirtinimas = VIP matys naują reisą
            pranestiVipams($dbc, "Pridėtas naujas reisas: $marsrutas, $laikas, kaina $kaina €");
            pranesimas("Reisas $marsrutas ($laikas) patvirtintas, kaina: $kaina €. VIP vartotojai informuoti.");
        } else {
            pranestiVipams($dbc, "Reiso $marsrutas ($laikas) kaina pakeista: {$sena['Bazine_kaina']} € → $kaina €");
            pranesimas("Reiso $marsrutas ($laikas) kaina pakeista į $kaina €. VIP vartotojai informuoti.");
        }

        nukreipti($date);
    }

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    pranesimas("Įvyko klaida. Bandykite dar kartą.", 'error');
    nukreipti($date);
}

// ---------- Pranešimas rodymui ----------
$zinute = $_SESSION['admin_message'] ?? null;
unset($_SESSION['admin_message']);
?>

<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="UTF-8">
    <title>Administratoriaus paskyra</title>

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
            font-weight: bold;
            margin-bottom: 20px;
        }

        .message.success {
            color: darkgreen;
        }

        .message.error {
            color: red;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        table, th, td {
            border: 1px solid gray;
        }

        th {
            background-color: lightblue;
            padding: 10px;
        }

        td {
            padding: 8px;
            text-align: center;
        }

        td form {
            display: inline-block;
            margin: 2px;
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

        .nepatvirtintas {
            color: red;
        }

        .forma {
            width: 500px;
            margin: auto;
            border: 1px solid gray;
            border-radius: 8px;
            background-color: whitesmoke;
            padding: 20px;
        }

        .forma h2 {
            margin-top: 0;
            background-color: lightblue;
            border-left: 5px solid blue;
            padding: 10px;
        }

        .forma label {
            display: block;
            margin-top: 10px;
        }

        .forma input,
        .forma select {
            width: 95%;
            padding: 8px;
            margin-top: 5px;
        }

        .forma input[type=submit] {
            width: auto;
            margin-top: 20px;
        }
    </style>
</head>
<body>

    <h1>Traukinių bilietų užsakymo sistema</h1>

    <div class="mygtukai">
        <button type="button" onclick="window.location.href='editProfile.php?back=admin.php'">
            Redaguoti prisijungimo duomenis
        </button>
        <button type="button" onclick="window.location.href='logout.php'">
            Atsijungti
        </button>
    </div>

    <?php if ($zinute): ?>
        <p class="message <?= h($zinute['type']) ?>"><?= h($zinute['text']) ?></p>
    <?php endif; ?>

    <hr>

    <h2>Tvarkaraštis <?= date('d.m.Y', strtotime($date)) ?></h2>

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

        while ($marsrutas = mysqli_fetch_assoc($marsrutai)) {
            $marsrutoId = (int)$marsrutas['id_Marsrutas'];

            $stmtReisai->bind_param("i", $marsrutoId);
            $stmtReisai->execute();
            $reisai = $stmtReisai->get_result();
            ?>

            <div class="marsrutas">
                <h3><?= h($marsrutas['Pradine_stotele']) ?> → <?= h($marsrutas['Galutine_stotele']) ?></h3>

                <?php while ($reisas = mysqli_fetch_assoc($reisai)): ?>
                    <div class="reisas">

                        <?php if ($reisas['Patvirtintas'] == 0): ?>
                            <div class="nepatvirtintas">Nepatvirtintas, reikia pridėti kainą</div>
                        <?php endif; ?>

                        <div class="laikas">
                            <?= h($reisas['Isvykimas']) ?> - <?= h($reisas['Atvykimas']) ?>
                        </div>
                        <div class="kaina">
                            Kaina: <?= h($reisas['Bazine_kaina']) ?> €
                        </div>
                        <div>
                            Laisvų vietų: <?= h($reisas['Vietu_skaicius']) ?>
                        </div>

                        <form method="POST">
                            <input type="number" name="kaina" min="1" required>
                            <input type="hidden" name="reiso_id" value="<?= (int)$reisas['id_Reisas'] ?>">
                            <button type="submit" name="prideti_kaina">
                                <?= $reisas['Patvirtintas'] == 0 ? 'Pridėti kainą' : 'Keisti kainą' ?>
                            </button>
                        </form>

                    </div>
                <?php endwhile; ?>
            </div>

        <?php } ?>
    </div>

    <hr>

    <?php foreach ($sekcijos as $rolesKodas => $pavadinimas): ?>
        <h2><?= h($pavadinimas) ?></h2>

        <table>
            <tr>
                <th>Vardas</th>
                <th>Pavardė</th>
                <th>El. paštas</th>
                <th>Tel. nr.</th>
                <th>Būsena</th>
                <th>Veiksmai</th>
            </tr>

            <?php
            $stmt = $dbc->prepare("
                SELECT id_Vartotojas, Vardas, Pavarde, El_pastas, Tel_numeris, Aktyvus
                FROM Vartotojas
                WHERE Role = ?
                ORDER BY id_Vartotojas
            ");
            $stmt->bind_param("s", $rolesKodas);
            $stmt->execute();
            $vartotojai = $stmt->get_result();

            while ($vartotojas = $vartotojai->fetch_assoc()):
            ?>
                <tr>
                    <td><?= h($vartotojas['Vardas']) ?></td>
                    <td><?= h($vartotojas['Pavarde']) ?></td>
                    <td><?= h($vartotojas['El_pastas']) ?></td>
                    <td><?= h($vartotojas['Tel_numeris']) ?></td>
                    <td><?= $vartotojas['Aktyvus'] ? 'Aktyvus' : 'Užblokuotas' ?></td>
                    <td>
                        <?php if ($vartotojas['Aktyvus']): ?>
                            <form method="POST" onsubmit="return confirm('Ar tikrai norite blokuoti šį vartotoją?');">
                                <input type="hidden" name="veiksmas" value="blokuoti">
                                <input type="hidden" name="vartotojo_id" value="<?= (int)$vartotojas['id_Vartotojas'] ?>">
                                <button type="submit">Blokuoti</button>
                            </form>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="veiksmas" value="atblokuoti">
                                <input type="hidden" name="vartotojo_id" value="<?= (int)$vartotojas['id_Vartotojas'] ?>">
                                <button type="submit">Atblokuoti</button>
                            </form>
                        <?php endif; ?>

                        <form method="POST" onsubmit="return confirm('Ar tikrai norite pašalinti šį vartotoją?');">
                            <input type="hidden" name="veiksmas" value="salinti">
                            <input type="hidden" name="vartotojo_id" value="<?= (int)$vartotojas['id_Vartotojas'] ?>">
                            <button type="submit">Šalinti</button>
                        </form>

                        <form method="POST">
                            <input type="hidden" name="veiksmas" value="keisti_teises">
                            <input type="hidden" name="vartotojo_id" value="<?= (int)$vartotojas['id_Vartotojas'] ?>">
                            <select name="tipas">
                                <?php foreach ($roles as $kodas => $pav): ?>
                                    <option value="<?= h($kodas) ?>" <?= $kodas === $rolesKodas ? 'selected' : '' ?>>
                                        <?= h($pav) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Keisti teises</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endforeach; ?>

    <hr>

    <div class="forma">
        <h2>Registruoti naują vartotoją</h2>

        <form method="POST">
            <label>Vardas</label>
            <input type="text" name="vardas" required>

            <label>Pavardė</label>
            <input type="text" name="pavarde" required>

            <label>El. paštas</label>
            <input type="email" name="el_pastas" required>

            <label>Slaptažodis</label>
            <input type="password" name="slaptazodis" required minlength="8">

            <label>Telefono numeris</label>
            <input type="text" name="telefonas">

            <label>Rolė</label>
            <select name="tipas">
                <?php foreach ($roles as $kodas => $pav): ?>
                    <option value="<?= h($kodas) ?>"><?= h($pav) ?></option>
                <?php endforeach; ?>
            </select>

            <input type="submit" name="registruoti" value="Registruoti vartotoją">
        </form>
    </div>

</body>
</html>
