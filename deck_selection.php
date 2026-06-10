<?php
require_once("config.php");
require_once("fonctions.php");

if (isset($pdo)) {
    $pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once("head.php"); ?>
    <link rel="stylesheet" href="styles/deck_selection.css">
</head>

<body id="deck-selection">
    <?php require_once("header.php"); ?>

    <main class="container">
        <div class="nav-header-deck">
            <a href="bot_selection.php" class="btn-quit">RETOUR</a>
        </div>
        <h1 class="titre-page">CHOIX DU DECK</h1>
        <div class="deck-grid">
            <button class="deck-sq blue" onclick="selectDeckOption(this, 'create_deck.php')">
                <div class="inner-content">
                    <span class="label">CRÉER UN DECK</span>
                </div>
            </button>

            <button class="deck-sq blue" onclick="selectDeckOption(this, 'choose_prerecorded_deck.php')">
                <div class="inner-content">
                    <span class="label">MES DECKS PRÉ-ENREGISTRÉS</span>
                </div>
            </button>

            <button class="deck-sq gold" onclick="selectDeckOption(this, 'partie.php?modalite=random')">
                <div class="inner-content">
                    <span class="label">DECK ALÉAROIRE</span>
                </div>
            </button>
        </div>
    </main>

    <?php require_once("footer.php"); ?>
    
    <script>
        function selectDeckOption(button, url) {
            let optionText = button.textContent.trim();
            localStorage.setItem("deck_choice", optionText);

            const bot = localStorage.getItem('bot_difficulty') || '1';
            const separator = url.includes('?') ? '&' : '?';
            const target = url + separator + 'idbot=' + encodeURIComponent(bot);
            window.location.href = target;
        }
    </script>
</body>
</html>