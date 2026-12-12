<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

$sql = "SELECT tytul FROM news WHERE tytul != 'Sprawdż swoją wiedzę !' AND czy_ukryty = 0 ORDER BY id DESC;";
$result = mysqli_query($conn, $sql);
if (!$result) {
    echo json_encode(['error' => 'Blad zapytania']);
    exit;
}
$titles = [];
while ($row = mysqli_fetch_assoc($result)) {
    $titles[] = $row['tytul'];
}
echo json_encode(['titles' => $titles]);
?>