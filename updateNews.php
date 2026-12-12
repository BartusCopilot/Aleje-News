<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';
sprawdzLogowanie(true);

$rodzaj = $_POST['rodzaj'] ?? '';
if ($rodzaj === '') {
    echo json_encode(['sukces' => false, 'komunikat' => 'Nie podano rodzaju newsa.']);
    exit;
}
$id = $_POST['id'] ?? '';
if ($id === '' || !is_numeric($id)) {
    echo json_encode(['sukces' => false, 'komunikat' => 'Nieprawidłowy identyfikator newsa.']);
    exit;
}

$czas = $_POST['czasTrwania'] ?? '';
if ($rodzaj === 'zdjecie' || $rodzaj === 'wideo') {
    $tytul = $_POST['tytul'] ?? '';
    $opis = $_POST['opis'] ?? '';
    $plik = $_FILES['plik'] ?? null;
    $nazwaPliku = '';
    
    if ($plik && $plik['error'] === UPLOAD_ERR_OK) {
        $nazwaPliku = basename($plik['name']);
        $sciezkaDocelowa = "visuals/{$nazwaPliku}";

        if (!move_uploaded_file($plik['tmp_name'], $sciezkaDocelowa)) {
            echo json_encode(['sukces' => false, 'komunikat' => 'Nie udało się zapisać pliku w folderze visuals.']);
            exit;
        }
    }

    if ($nazwaPliku === '') {
        $stmt = $conn->prepare("UPDATE `news` SET `tytul`=?,`opis`=?,`czas_trwania`=?,`rodzaj`=? WHERE id = ?");
        $stmt->bind_param("ssisi", $tytul, $opis, $czas, $rodzaj, $id);
    }
    else {
        $stmt = $conn->prepare("UPDATE `news` SET `plik`=?,`tytul`=?,`opis`=?,`czas_trwania`=?,`rodzaj`=? WHERE id = ?");
        $stmt->bind_param("sssisi", $nazwaPliku, $tytul, $opis, $czas, $rodzaj, $id);
    }
    if ($stmt->execute()) {
        echo json_encode(['sukces' => true, 'komunikat' => 'News został zaktualizowany.']);
    } else {
        echo json_encode(['sukces' => false, 'komunikat' => 'Nie udało się zaktualizować newsa.']);
    }
}
else if ($rodzaj === 'pytanie_testowe') {
    $trescPytania = $_POST['trescPytania'] ?? '';
    $odpA = $_POST['odpA'] ?? '';
    $odpB = $_POST['odpB'] ?? '';
    $odpC = $_POST['odpC'] ?? '';
    $odpD = $_POST['odpD'] ?? '';
    $poprawnaOdp = $_POST['poprawnaOdp'] ?? '';

    $stmt = $conn->prepare("UPDATE `pytania_testowe` SET `tresc_pytania`=?,`odp_a`=?,`odp_b`=?,`odp_c`=?,`odp_d`=?,`poprawna_odp`=?, czas_trwania=?, rodzaj=? WHERE news_id=?");
    $stmt->bind_param("ssssssisi", $trescPytania, $odpA, $odpB, $odpC, $odpD, $poprawnaOdp, $czas, $rodzaj, $id);
    if ($stmt->execute()) {
        echo json_encode(['sukces' => true, 'komunikat' => 'Pytanie testowe zostało zaktualizowane.']);
    } else {
        echo json_encode(['sukces' => false, 'komunikat' => 'Nie udało się zaktualizować pytania testowego.']);
    }
}
else {
    echo json_encode(['sukces' => false, 'komunikat' => 'Nieprawidłowy rodzaj newsa.']);
    exit;
}
?>