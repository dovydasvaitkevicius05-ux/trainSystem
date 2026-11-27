
<?php
session_start();

if (!isset($_SESSION['userid'])) {
    die("Turite prisijungti.");
}

$dbc = mysqli_connect("localhost", "stud", "stud", "IT_sys");

if (!$dbc) {
    die("Nepavyko prisijungti prie duomenų bazės.");
}

if (empty($_SESSION['krepselis'])) {
    die("Krepšelis tuščias.");
}

try {

    $dbc->begin_transaction();

    foreach ($_SESSION['krepselis'] as $id => $kiekis) {

        $id = (int)$id;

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

        $rez = $stmt->get_result();
        $reisas = $rez->fetch_assoc();

        if (!$reisas || $reisas['Vietu_skaicius'] < 1) {
            throw new Exception("Nebėra laisvų vietų.");
        }

        // Patikriname išvykimo laiką
        $isvykimas = strtotime(
            $reisas['Isvykimo_data'] . ' ' .
            $reisas['Isvykimo_laikas']
        );

        if ($isvykimas <= time()) {
            throw new Exception("Šis reisas jau išvyko.");
        }

        // Sukuriame bilietą
        $stmt = $dbc->prepare("
            INSERT INTO Bilietas
            (
                Pirkimo_data,
                Kaina,
                Busena,
                fk_Reiso_ivykisid_Reiso_ivykis,
                fk_Prisijunges_vartotojasid_Vartotojas
            )
            VALUES (NOW(), ?, 'Uzsakytas', ?, ?)
        ");

        $kaina = $reisas['Bazine_kaina'];
        $vartotojas = $_SESSION['userid'];

        $stmt->bind_param(
            "dii",
            $kaina,
            $id,
            $vartotojas
        );

        $stmt->execute();

        // Sumažiname laisvų vietų skaičių
        $stmt = $dbc->prepare("
            UPDATE Reiso_ivykis
            SET Vietu_skaicius = Vietu_skaicius - 1
            WHERE id_Reiso_ivykis = ?
        ");

        $stmt->bind_param("i", $id);
        $stmt->execute();
    }

    $dbc->commit();

    unset($_SESSION['krepselis']);

    $_SESSION['pranesimas'] = "Bilietai sėkmingai užsakyti!";
    $_SESSION['pranesimo_tipas'] = "success";

    header("Location: registeredUser.php");
    exit;

} catch (Exception $e) {

    $dbc->rollback();

    $_SESSION['pranesimas'] = "Užsakymas nepavyko: " . htmlspecialchars($e->getMessage());
    $_SESSION['pranesimo_tipas'] = "error";

    header("Location: registeredUser.php");
exit;
}
?>

