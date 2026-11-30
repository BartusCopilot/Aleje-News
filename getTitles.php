<?php
header('Content-Type: application/json; charset=utf-8');

$connection = mysqli_connect('localhost', 'root', '', 'alejenews');
if (!$connection) {
    echo json_encode(['error' => 'Brak polaczenia z baza']);
    exit;
}
$sql = "SELECT tytul FROM news WHERE tytul != 'Sprawdż swoją wiedzę !' ORDER BY id DESC;";
$result = mysqli_query($connection, $sql);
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