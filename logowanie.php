<?php
    session_start();
    $blad = "";
    if (isset($_SESSION['zalogowany']) && $_SESSION['zalogowany'] === true) {
        header('Location: adminPanel.php');
        exit;
    }
    if (!isset($_SESSION['proby']))
        $_SESSION['proby'] = 0;
    if (!isset($_SESSION['blokadaDo']))
        $_SESSION['blokadaDo'] = 0;

    if ($_SERVER['REQUEST_METHOD'] == "POST") {
        require_once 'db.php';
        if (isset($_POST['haslo'])) {
            if ($_SESSION['blokadaDo'] > time()) {
                $pozostalo = $_SESSION['blokadaDo'] - time();
                $blad = "Zbyt wiele prob. Sprobuj ponownie za {$pozostalo}s";
            } else {
                if ($_POST['haslo'] === $haslo) {
                    unset($_SESSION['proby'], $_SESSION['blokadaDo']);
                    session_regenerate_id(true);
                    $_SESSION['zalogowany'] = true;
                    header('Location: adminPanel.php');
                    exit;
                }
                else {
                    $_SESSION['proby'] += 1;
                    if ($_SESSION['proby'] > 2) {
                        $_SESSION['blokadaDo'] = time() + 10;
                        $_SESSION['proby'] = 0;
                        $pozostalo = $_SESSION['blokadaDo'] - time();
                        $blad = "Zbyt wiele prob. Sprobuj ponownie za {$pozostalo}s";
                    } else {
                        $blad = "Bledne haslo";
                    }
                }
            }
        }
    }
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="adminPanelStyle.css">
    <title>Logowanie</title>
    <style>
        body {
            text-align: center;
        }
        main {
            display: flex;
            flex-direction: column;
        }
    </style>
</head>
<body>
    <main>
        <h1>Wpisz haslo dostepu</h1>
        <form method="post" action="logowanie.php">
            <input type="password" name="haslo">
            <button type="submit"> Zaloguj</button>
        </form>
        <?php
            if ($blad !== "") {
                echo "<p style='color:red;'>" . $blad . "</p>";
            }
        ?>
    </main>
</body>
</html>