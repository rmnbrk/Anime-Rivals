<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once("config.php");
require_once("fonctions.php"); 
require_once("gestion_partie.php"); 

if (isset($pdo)) {
    $pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);
}

if (!isset($_SESSION['joueur'])) {
    header('Location: connexion.php');
    exit;
}

$idJoueur = $_SESSION['joueur']['no_joueur'] ?? null;
if (!$idJoueur) {
    error_log('partie:missing-session-no_joueur');
    header('Location: connexion.php');
    exit;
}

$error_message = null;

if ((isset($_GET['start']) && isset($_GET['idbot'])) || ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['start']))) {
    
    $idbot = (int)($_POST['idbot'] ?? $_GET['idbot'] ?? 1);
    $modeDeJeu = $_POST['mode'] ?? $_GET['mode'] ?? 'solo';

    $selectedCards = [];
    if (!empty($_POST['selected_cards']) && is_array($_POST['selected_cards'])) {
        $selectedCards = $_POST['selected_cards'];
    } elseif (!empty($_GET['modalite']) && $_GET['modalite'] !== 'random') {
        $selectedCards = array_filter(array_map('trim', explode(',', $_GET['modalite'])));
    }

    $selectedCards = array_values(array_filter(array_map(function($v){ return $v === '' ? null : (int)$v; }, $selectedCards)));

    $modaliteParam = $_POST['modalite'] ?? ($_GET['modalite'] ?? null);
    
    if (($modaliteParam === 'random') || empty($selectedCards)) {
        $randStmt = $pdo->prepare("SELECT no_carte FROM POSSEDE WHERE no_joueur = :id ORDER BY RAND() LIMIT 5");
        $randStmt->execute([':id' => $idJoueur]);
        $rows = $randStmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($rows) < 5) {
            $error_message = "Erreur : vous ne possédez pas assez de cartes pour un deck aléatoire.";
        } else {
            $selectedCards = array_map('intval', $rows);
        }
    }

    if (!$error_message && count($selectedCards) !== 5) {
        $error_message = "Erreur : vous devez sélectionner exactement 5 cartes.";
    }

    if (!$error_message) {
        $placeholders = implode(',', array_fill(0, count($selectedCards), '?'));
        $checkStmt = $pdo->prepare("SELECT no_carte FROM POSSEDE WHERE no_joueur = ? AND no_carte IN ($placeholders)");
        $params = array_merge([$idJoueur], $selectedCards);
        $checkStmt->execute($params);
        $owned = $checkStmt->fetchAll(PDO::FETCH_COLUMN);

        if (count($owned) !== 5) {
            $error_message = "Erreur : une ou plusieurs cartes sélectionnées ne vous appartiennent pas.";
        } else {
            try {
                $result = creerPartie($pdo, $idJoueur, $idbot, $modeDeJeu, $_POST['modalite'] ?? ($_GET['modalite'] ?? 'standard'), $selectedCards);
                
                if (!empty($result['id_partie'])) {
                    assignBotCards($pdo, (int)$result['id_partie'], (int)$idJoueur);
                    header('Location: jouer.php?partie=' . urlencode($result['id_partie']));
                    exit;
                } else {
                    $error_message = "Erreur interne : la création de la partie a échoué.";
                }
            } catch (Exception $e) {
                $error_message = "Impossible de créer la partie : " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once("head.php"); ?>
</head>
<body id="traitement-partie">
    <?php require_once("header.php"); ?>

    <main class="container">
        <?php if ($error_message): ?>
            <div class="jouer-alert">
                <p><?= htmlspecialchars($error_message) ?></p>
                <a href="deck_selection.php" class="bouton-primaire">Retour à la sélection</a>
            </div>
        <?php else: ?>
            <p>Initialisation de la partie en cours...</p>
            
            <form id="launchForm" method="get" style="display:none;">
                <input type="hidden" name="start" value="1">
                <input type="hidden" name="idbot" id="idbot">
                <input type="hidden" name="mode" id="mode">
                <input type="hidden" name="modalite" id="modalite">
            </form>

            <script>
                const bot = localStorage.getItem('bot_difficulty') || '1';
                const deck = localStorage.getItem('deck_choice') || 'default';
                
                document.getElementById('idbot').value = parseInt(bot, 10) || 1;
                document.getElementById('mode').value = 'solo';
                document.getElementById('modalite').value = deck;
                document.getElementById('launchForm').submit();
            </script>
        <?php endif; ?>
    </main>

    <?php require_once("footer.php"); ?>
</body>
</html>