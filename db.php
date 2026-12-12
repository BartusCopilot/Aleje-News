<?php
$haslo = "TajneHaslo";
function sprawdzLogowanie($czyFetch = false) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['zalogowany']) || $_SESSION['zalogowany'] === false) {
        if ($czyFetch) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['suckes' => false, 'komunikat' => "Uzytkownik nie jest zalogowany"]);
        }
        else
            header('Location: logowanie.php');
        exit;
    }
}
$conn = mysqli_connect('localhost', 'root', '', 'alejenews');
if (!$conn) {
    http_response_code(500);
    echo json_encode(['sukces' => false, 'komunikat' => 'Nie udało się połączyć z bazą danych.']);
    exit;
}
$conn->set_charset('utf8mb4');

?>