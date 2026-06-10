<?php
session_start();
require_once("config.php");

if (!isset($_SESSION['joueur'])) { 
    header("Location: connexion.php"); 
    exit; 
}

$idJoueur = $_SESSION['joueur']['no_joueur'];

$gain = rand(50, 120);

try {
    $stmt = $pdo->prepare("UPDATE JOUEUR SET solde_monnaie = solde_monnaie + :gain WHERE no_joueur = :id");
    $stmt->execute([
        ':gain' => $gain,
        ':id'   => $idJoueur
    ]);

    $stmtSolde = $pdo->prepare("SELECT solde_monnaie FROM JOUEUR WHERE no_joueur = :id");
    $stmtSolde->execute([':id' => $idJoueur]);
    $nouveauSolde = $stmtSolde->fetchColumn();
    
    $_SESSION['joueur']['solde_monnaie'] = $nouveauSolde;

} catch (Exception $e) {
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once("head.php"); ?>
    <link rel="stylesheet" href="styles/fin_partie.css">
</head>
<body id="victoire">
    <div class="overlay-effet"></div>

    <main class="result-box">
        <h1 class="titre-statut">VICTOIRE ÉPIQUE</h1>

        <p class="message-statut">
            Bravo <span><?= htmlspecialchars($_SESSION['joueur']['nom_joueur']) ?></span> !<br>
            Ton nouveau solde est de : <strong><?= $_SESSION['joueur']['solde_monnaie'] ?></strong> 💰
        </p>

        <div class="reward-container">
            <p>BUTIN RÉCUPÉRÉ</p>
            <div class="coin-row">
                <span class="coin-icon">💰</span>
                <span id="coin-count" data-target="<?= $gain ?>">0</span>
            </div>
        </div>

        <div class="groupe-cta">
            <button class="btn-primary" onclick="location.href='bot_selection.php'">REJOUER</button>
            <a class="btn-secondary" href="index.php">ACCUEIL</a>
        </div>
    </main>

    <script>
        const counter = document.getElementById('coin-count');
        const target = parseInt(counter.getAttribute('data-target'));
        let current = 0;
        
        const duration = 1500; 
        const increment = target / (duration / 16); 

        const updateCount = () => {
            current += increment;
            if(current < target) {
                counter.innerText = Math.floor(current);
                requestAnimationFrame(updateCount);
            } else {
                counter.innerText = target;
            }
        };
        setTimeout(updateCount, 500);
    </script>
</body>
</html>