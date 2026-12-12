<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
sprawdzLogowanie(true);

function zwrocBlad($komunikat) {
    echo json_encode(['sukces' => false, 'komunikat' => $komunikat]);
    exit;
}

if (!isset($_POST['id']))
    zwrocBlad("ID nie zostalo przekazane");
$id = (int)$_POST['id'];
if ($id < 1)
    zwrocBlad("ID ma zla wartosc (mniejsza od 1)");

$result = mysqli_query($conn, "SELECT `czy_ukryty` FROM `news` WHERE id=" . $id . ";");
$row = mysqli_fetch_assoc($result);
if ($row['czy_ukryty'] == 1)
    $nowaWartosc = 0;
else
    $nowaWartosc = 1;

$zapytanie = $conn->prepare("UPDATE `news` SET `czy_ukryty`=? WHERE id=?;");
$zapytanie->bind_param("ii", $nowaWartosc, $id);
if ($zapytanie->execute()) {
    echo json_encode(['sukces' => true, 'nowWartosc'=> $nowaWartosc, 'komunikat' => "Pomyslnie zmieniono widocznosc newsa o ID: " . $id]);
    exit;
}
else
    zwrocBlad("Nie udalo sie wykonac zapytania");

?>