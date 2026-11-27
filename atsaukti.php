<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['userid'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: registeredUser.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$bilietoId = (int)$_POST['bilieto_id'];
$vartotojoId = (int)$_SESSION['userid'];

try {

    mysqli_begin_transaction($db);

    // Gauname bilieto informaciją
    $sql = "SELECT fk_Reiso_ivykisid_Reiso_ivykis
            FROM Bilietas
            WHERE id_Bilietas = $bilietoId
            AND fk_Prisijunges_vartotojasid_Vartotojas = $vartotojoId
            AND Busena = 'Uzsakytas'";

    $result = mysqli_query($db, $sql);
    $bilietas = mysqli_fetch_assoc($result);

    if (!$bilietas) {
        throw new Exception("Bilietas nerastas arba jau atšauktas.");
    }

    $reisoIvykioId = (int)$bilietas['fk_Reiso_ivykisid_Reiso_ivykis'];

    // Pridedame vieną laisvą vietą
    $sql = "UPDATE Reiso_ivykis
            SET Vietu_skaicius = Vietu_skaicius + 1
            WHERE id_Reiso_ivykis = $reisoIvykioId";

    mysqli_query($db, $sql);

    // Ištriname bilietą
    // Pakeičiame bilieto būseną
    $sql = "UPDATE Bilietas
        SET Busena = 'Atsauktas'
        WHERE id_Bilietas = $bilietoId
        AND fk_Prisijunges_vartotojasid_Vartotojas = $vartotojoId";

    mysqli_query($db, $sql);

    mysqli_commit($db);

    echo "Bilietas sėkmingai atšauktas!";
    echo "<br><a href='registeredUser.php'>Grįžti į paskyrą</a>";

} catch (Exception $e) {

    mysqli_rollback($db);

    echo "Klaida: " . htmlspecialchars($e->getMessage());
    echo "<br><a href='registeredUser.php'>Grįžti atgal</a>";
}
?>
