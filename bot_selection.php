<?php
session_start();
require_once("config.php");
require_once("fonctions.php");

if (isset($pdo) && $pdo instanceof PDO) {
    $pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once("head.php"); ?>
    <link rel="stylesheet" href="styles/bot_selection.css">
</head>

<body id="bot-selection">
    <?php require_once("header.php"); ?>

    <main class="container">
        <div class="nav-header-deck">
            <a href="index.php" class="btn-quit">RETOUR</a>
        </div>
        <h1 class="titre-page">Choix de la difficulté</h1>
        
        <div class="difficulty-grid">
            <button class="difficulty-sq easy" onclick="selectDifficulty(1)">
                <div class="inner-content">
                    <span class="label">FACILE</span>
                </div>
            </button>

            <button class="difficulty-sq intermediate" onclick="selectDifficulty(2)">
                <div class="inner-content">
                    <span class="label">MOYEN</span>
                </div>
            </button>

            <button class="difficulty-sq difficult" onclick="selectDifficulty(3)">
                <div class="inner-content">
                    <span class="label">DIFFICILE</span>
                </div>
            </button>
        </div>
    </main>

    <?php require_once("footer.php"); ?>

    <script>
        function selectDifficulty(diff) {
            localStorage.setItem("bot_difficulty", diff);
            window.location.href = "deck_selection.php";
        }
    </script>
</body>
</html>