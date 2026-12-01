<?php
session_start();
require_once "auth.php";
tikrintiRole('user');

// Kad SQL klaidos būtų gaudomos per try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Klaida, kurios tekstą galima rodyti vartotojui
class VartotojoKlaida extends Exception
{
}

function baigti($tekstas)
{
    $_SESSION['pranesimas'] = $tekstas;
    header("Location: registeredUser.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: registeredUser.php");
    exit;
}

if (empty($_SESSION['krepselis'])) {
    baigti("Užsakyti nepavyko: krepšelis tuščias.");
}

$dbc = null;

try {
    $dbc = mysqli_connect("localhost", "stud", "stud", "IT_sys");

    $vartotojas = (int)$_SESSION['userid'];

    $dbc->begin_transaction();

    $stmtReisas = $dbc->prepare("
        SELECT ri.Vietu_skaicius,
               ri.Bazine_kaina,
               ri.Isvykimo_data,
               rs.Isvykimo_laikas,
               m.Pradine_stotele,
               m.Galutine_stotele
        FROM Reiso_ivykis ri
        INNER JOIN Reisas rs ON ri.fk_Reisasid_Reisas = rs.id_Reisas
        INNER JOIN Marsrutas m ON rs.fk_Marsrutasid_Marsrutas = m.id_Marsrutas
        WHERE ri.id_Reiso_ivykis = ?
        FOR UPDATE
    ");

    $stmtBilietas = $dbc->prepare("
        INSERT INTO Bilietas (Pirkimo_data, Kaina, Busena, fk_Reiso_ivykisid_Reiso_ivykis, fk_Vartotojasid_Vartotojas)
        VALUES (NOW(), ?, 'Uzsakytas', ?, ?)
    ");

    $stmtVietos = $dbc->prepare("
        UPDATE Reiso_ivykis
        SET Vietu_skaicius = Vietu_skaicius - 1
        WHERE id_Reiso_ivykis = ?
    ");

    $kiekis = 0;
    $suma   = 0;

    foreach (array_keys($_SESSION['krepselis']) as $id) {
        $id = (int)$id;

        $stmtReisas->bind_param("i", $id);
        $stmtReisas->execute();
        $reisas = $stmtReisas->get_result()->fetch_assoc();

        if (!$reisas) {
            throw new VartotojoKlaida("vienas iš reisų krepšelyje nebeegzistuoja.");
        }

        $aprasas = "{$reisas['Pradine_stotele']} → {$reisas['Galutine_stotele']} "
                 . "({$reisas['Isvykimo_data']} " . substr($reisas['Isvykimo_laikas'], 0, 5) . ")";

        if ((int)$reisas['Vietu_skaicius'] < 1) {
            throw new VartotojoKlaida("reise $aprasas nebėra laisvų vietų.");
        }

        $isvykimas = strtotime($reisas['Isvykimo_data'] . ' ' . $reisas['Isvykimo_laikas']);
        if ($isvykimas <= time()) {
            throw new VartotojoKlaida("reisas $aprasas jau išvyko.");
        }

        $kaina = (float)$reisas['Bazine_kaina'];

        $stmtBilietas->bind_param("dii", $kaina, $id, $vartotojas);
        $stmtBilietas->execute();

        $stmtVietos->bind_param("i", $id);
        $stmtVietos->execute();

        $kiekis++;
        $suma += $kaina;
    }

    $dbc->commit();

    unset($_SESSION['krepselis']);

    baigti("Bilietai sėkmingai užsakyti. Bilietų skaičius: $kiekis, bendra suma: $suma €.");

} catch (VartotojoKlaida $e) {
    if ($dbc) {
        $dbc->rollback();
    }
    baigti("Užsakymas nepavyko, nė vienas bilietas neužsakytas: " . $e->getMessage());

} catch (Exception $e) {
    if ($dbc) {
        $dbc->rollback();
    }
    error_log($e->getMessage());
    baigti("Įvyko klaida, užsakymas neįvykdytas. Bandykite dar kartą.");
}
