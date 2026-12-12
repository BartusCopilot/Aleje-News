<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
sprawdzLogowanie(true);

function zwrocBlad($komunikat) {
    echo json_encode(['sukces' => false, 'komunikat' => $komunikat]);
    exit;
}

if (!isset($_POST['id'])) 
    zwrocBlad("Nie przeslano id");
$id = $_POST['id'];
if ($id < 1) 
    zwrocBlad("Id ma zla wartosc (mniejsza od 1)");

$zapytanieNews = $conn->prepare("DELETE FROM `news` WHERE id=?");
$zapytanieNews->bind_param("i", $id);
if ($zapytanieNews->execute()) {
    $zapytaniePytanie = $conn->prepare("DELETE FROM `pytania_testowe` WHERE news_id=?");
    $zapytaniePytanie->bind_param("i", $id);
    if ($zapytaniePytanie->execute()) {
        echo json_encode(['sukces' => true, 'komunikat' => "Udalo sie usunac rekord o id: " . $id]);
        exit;
    }
    else
        zwrocBlad("Nie udalo sie wykonac zapytania");
}
else
    zwrocBlad("Nie udalo sie wykonac zapytania");
?>