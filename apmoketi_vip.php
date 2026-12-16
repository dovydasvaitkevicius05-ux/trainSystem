<?php
session_start();
require_once "db.php";
require_once "auth.php";
tikrintiRole('vipuser');

// Kad SQL klaidos būtų gaudomos per try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Klaida, kurios tekstą galima rodyti vartotojui
class VartotojoKlaida extends Exception
{
}

function baigti($tekstas)
{
    $_SESSION['pranesimas'] = $tekstas;
    header("Location: vipuser.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: vipuser.php");
    exit;
}

$vartotojas = (int)$_SESSION['userid'];

try {
    $dbcc->begin_transaction();

    // Užrakiname visus mano rezervuotus bilietus
    $stmt = $dbcc->prepare("
        SELECT b.id_Bilietas,
               b.Kaina,
               ri.Isvykimo_data,
               rs.Isvykimo_laikas,
               m.Pradine_stotele,
               m.Galutine_stotele
        FROM Bilietas b
        INNER JOIN Reiso_ivykis ri ON b.fk_Reiso_ivykisid_Reiso_ivykis = ri.id_Reiso_ivykis
        INNER JOIN Reisas rs ON ri.fk_Reisasid_Reisas = rs.id_Reisas
        INNER JOIN Marsrutas m ON rs.fk_Marsrutasid_Marsrutas = m.id_Marsrutas
        WHERE b.fk_Vartotojasid_Vartotojas = ?
          AND b.Busena = 'Rezervuotas'
        FOR UPDATE
    ");
    $stmt->bind_param("i", $vartotojas);
    $stmt->execute();
    $bilietai = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    if (empty($bilietai)) {
        throw new VartotojoKlaida("krepšelis tuščias.");
    }

    $suma = 0;

    foreach ($bilietai as $bilietas) {
        $isvykimas = strtotime($bilietas['Isvykimo_data'] . ' ' . $bilietas['Isvykimo_laikas']);

        if ($isvykimas <= time()) {
            throw new VartotojoKlaida(
                "reisas {$bilietas['Pradine_stotele']} → {$bilietas['Galutine_stotele']} "
                . "({$bilietas['Isvykimo_data']}) jau išvyko. Pašalinkite jį iš krepšelio."
            );
        }

        $suma += (float)$bilietas['Kaina'];
    }

    // Vietos jau rezervuotos, tad tik keičiame būseną
    $stmt = $dbc->prepare("
        UPDATE Bilietas
        SET Busena = 'Uzsakytas',
            Pirkimo_data = NOW()
        WHERE fk_Vartotojasid_Vartotojas = ?
          AND Busena = 'Rezervuotas'
    ");
    $stmt->bind_param("i", $vartotojas);
    $stmt->execute();

    $dbc->commit();

    baigti("Bilietai sėkmingai užsakyti. Bilietų skaičius: " . count($bilietai) . ", bendra suma: $suma €.");

} catch (VartotojoKlaida $e) {
    $dbc->rollback();
    baigti("Užsakymas nepavyko: " . $e->getMessage());

} catch (Exception $e) {
    $dbc->rollback();
    error_log($e->getMessage());
    baigti("Įvyko klaida, užsakymas neįvykdytas. Bandykite dar kartą.");
}
