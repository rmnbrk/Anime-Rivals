<?php
session_start();
require_once("config.php");
require_once("gestion_partie.php");

if (isset($pdo)) {
    $pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);
}

if (!isset($_SESSION['joueur'])) {
    header("Location: connexion.php");
    exit;
}

$joueur = $_SESSION['joueur'];
$nomJoueur = $joueur['nom_joueur'] ?? 'Combattant';

$stmt = $pdo->prepare("SELECT solde_monnaie, (SELECT COUNT(*) FROM POSSEDE WHERE no_joueur = ?) as nb_cartes FROM JOUEUR WHERE no_joueur = ?");
$stmt->execute([$joueur['no_joueur'], $joueur['no_joueur']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$stmtTotal = $pdo->query("SELECT COUNT(*) FROM CARTE");
$totalCartesExistantes = $stmtTotal->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once("head.php"); ?>
    <link rel="stylesheet" href="styles/index.css">
</head>
<body id="index">
    <?php require_once("header.php"); ?>

    <main class="conteneur-principal">
        <header class="hero-banner-small">
            <h1>BIENVENUE, <?= htmlspecialchars($nomJoueur) ?></h1>
            <p>
                Solde : <strong><?= number_format($stats['solde_monnaie'], 0, '.', ' ') ?> 💰</strong> 
                | 
                Collection : <strong><?= $stats['nb_cartes'] ?>/<?= $totalCartesExistantes ?> cartes</strong>
            </p>
        </header>

        <div class="game-hub-row">
            <a href="bot_selection.php" class="hub-card-compact combat">
                <div class="hub-content-small">
                    <h2 class="hub-title-small">JOUER</h2>
                    <p class="hub-desc-small">Combat et remporte des pièces.</p>
                </div>
            </a>
            <a href="cartodex.php" class="hub-card-compact collection">
                <div class="hub-content-small">
                    <h2 class="hub-title-small">MON CARTODEX</h2>
                    <p class="hub-desc-small">Gère tes combattants !</p>
                </div>
            </a>
            <a href="pageBoutique.php" class="hub-card-compact boutique">
                <div class="hub-content-small">
                    <h2 class="hub-title-small">LA BOUTIQUE</h2>
                    <p class="hub-desc-small">Achète de nouveaux combattants.</p>
                </div>
            </a>
        </div>

        <footer class="mini-rules">
            <span class="rules-label">ATTRIBUTS :</span>
            <div class="pastille-small">⚔️ ATTAQUE</div>
            <div class="pastille-small">🏃 AGILITÉ</div>
            <div class="pastille-small">🧠 INTELLIGENCE</div>
            <div class="pastille-small">🧡 ENDURANCE</div>
        </footer>
    </main>

    <?php require_once("footer.php"); ?>
</body>
</html>