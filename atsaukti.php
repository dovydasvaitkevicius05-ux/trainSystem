<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit;
}

// Grįžtame į puslapį pagal rolę
$grizti = (($_SESSION['role'] ?? '') === 'vipuser') ? 'vipuser.php' : 'registeredUser.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . $grizti);
    exit;
}

// Kad SQL klaidos būtų gaudomos per try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Klaida, kurios tekstą galima rodyti vartotojui
class VartotojoKlaida extends Exception
{
}

function baigti($tekstas, $grizti)
{
    $_SESSION['pranesimas'] = $tekstas;
    header("Location: " . $grizti);
    exit;
}

$bilietoId   = (int)($_POST['bilieto_id'] ?? 0);
$vartotojoId = (int)$_SESSION['userid'];

try {
    $dbc->begin_transaction();

    // Gauname bilieto informaciją ir užrakiname jį
    $stmt = $dbc->prepare("
        SELECT b.fk_Reiso_ivykisid_Reiso_ivykis AS ivykis_id,
               ri.Isvykimo_data,
               rs.Isvykimo_laikas,
               m.Pradine_stotele,
               m.Galutine_stotele
        FROM Bilietas b
        INNER JOIN Reiso_ivykis ri ON b.fk_Reiso_ivykisid_Reiso_ivykis = ri.id_Reiso_ivykis
        INNER JOIN Reisas rs ON ri.fk_Reisasid_Reisas = rs.id_Reisas
        INNER JOIN Marsrutas m ON rs.fk_Marsrutasid_Marsrutas = m.id_Marsrutas
        WHERE b.id_Bilietas = ?
          AND b.fk_Vartotojasid_Vartotojas = ?
          AND b.Busena = 'Uzsakytas'
        FOR UPDATE
    ");
    $stmt->bind_param("ii", $bilietoId, $vartotojoId);
    $stmt->execute();
    $bilietas = $stmt->get_result()->fetch_assoc();

    if (!$bilietas) {
        throw new VartotojoKlaida("bilietas nerastas arba jau atšauktas.");
    }

    $laikas = substr($bilietas['Isvykimo_laikas'], 0, 5);

    $aprasas = "{$bilietas['Pradine_stotele']} → {$bilietas['Galutine_stotele']} "
             . "({$bilietas['Isvykimo_data']} $laikas)";

    // Atšaukti galima likus bent 24 val. iki išvykimo
    $isvykimas = strtotime($bilietas['Isvykimo_data'] . ' ' . $bilietas['Isvykimo_laikas']);

    if ($isvykimas - time() < 24 * 60 * 60) {
        throw new VartotojoKlaida("bilieto $aprasas atšaukti nebegalima, nes iki išvykimo liko mažiau nei 24 val.");
    }

    // Grąžiname laisvą vietą
    $stmt = $dbc->prepare("
        UPDATE Reiso_ivykis
        SET Vietu_skaicius = Vietu_skaicius + 1
        WHERE id_Reiso_ivykis = ?
    ");
    $stmt->bind_param("i", $bilietas['ivykis_id']);
    $stmt->execute();

    // Pakeičiame bilieto būseną
    $stmt = $dbc->prepare("
        UPDATE Bilietas
        SET Busena = 'Atsauktas'
        WHERE id_Bilietas = ?
          AND fk_Vartotojasid_Vartotojas = ?
    ");
    $stmt->bind_param("ii", $bilietoId, $vartotojoId);
    $stmt->execute();

    $dbc->commit();

    baigti("Bilietas $aprasas sėkmingai atšauktas.", $grizti);

} catch (VartotojoKlaida $e) {
    $dbc->rollback();
    baigti("Atšaukti nepavyko: " . $e->getMessage(), $grizti);

} catch (Exception $e) {
    $dbc->rollback();
    error_log($e->getMessage());
    baigti("Įvyko klaida, bilietas neatšauktas. Bandykite dar kartą.", $grizti);
}
