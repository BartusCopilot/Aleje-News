<?php
$conn = mysqli_connect('localhost', 'root', '', 'alejenews');
if (!$conn) {
    http_response_code(500);
    echo json_encode(['sukces' => false, 'komunikat' => 'Nie udało się połączyć z bazą danych.']);
    exit;
}
$conn->set_charset('utf8mb4');
?>