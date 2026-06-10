<?php
session_start();
require_once("config.php");
if (!isset($_SESSION['joueur'])) { header("Location: connexion.php"); exit; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once("head.php"); ?>
    <link rel="stylesheet" href="styles/fin_partie.css">
</head>
<body id="defaite">
    <main class="result-box">
        <h1 class="titre-statut">DÉFAITE</h1>

        <p class="message-statut">
            Le destin a été cruel... <br>
            Mais un vrai guerrier se relève toujours.
        </p>

        <div class="reward-container lost">
            <p>GAIN : 0 PIÈCE</p>
        </div>

        <div class="groupe-cta">
            <button class="btn-primary" onclick="location.href='bot_selection.php'">PRENDRE TA REVANCHE</button>
            <a class="btn-secondary" href="index.php">ACCUEIL</a>
        </div>
    </main>
</body>
</html>