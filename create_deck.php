<?php
require_once 'config.php';
require_once 'fonctions.php';
require_once 'gestion_partie.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
$pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

if (!isset($_SESSION['joueur'])) { header('Location: connexion.php'); exit; }
$idJoueur = $_SESSION['joueur']['no_joueur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $selectedCards = $_POST['selected_cards'] ?? [];
    $deckName = trim($_POST['deck_name'] ?? '');
    $_SESSION['temp_selection'] = $selectedCards; 

    if (count($selectedCards) !== 5) {
        $_SESSION['message_error'] = "Attention, Il faut pile 5 cartes !";
    } else {
        if ($_POST['action'] === 'launch_game') {
            unset($_SESSION['temp_selection']);
            $partie = creerPartie($pdo, $idJoueur, (int)($_POST['idbot']??1), 'solo', 'manual', $selectedCards);
            header('Location: jouer.php?partie=' . $partie['id_partie']);
            exit;
        } elseif ($_POST['action'] === 'save_deck') {
            if (empty($deckName)) {
                $_SESSION['message_error'] = "Erreur, Nom du deck obligatoire pour sauvegarder.";
            } else {
                $res = saveDeck($pdo, $idJoueur, $deckName, $selectedCards);
                if ($res['success']) unset($_SESSION['temp_selection']);
                $_SESSION[$res['success']?'message_success':'message_error'] = $res['message'];
            }
        }
    }
    header('Location: create_deck.php?idbot='.($_POST['idbot']??1)); exit;
}

$stmt = $pdo->prepare("SELECT c.* FROM CARTE c JOIN POSSEDE p ON c.no_carte = p.no_carte WHERE p.no_joueur = ? ORDER BY pts_attaque DESC");
$stmt->execute([$idJoueur]);
$cartes = $stmt->fetchAll(PDO::FETCH_ASSOC);
$temp = $_SESSION['temp_selection'] ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once 'head.php'; ?>
    <link rel="stylesheet" href="styles/create_deck.css">
</head>
<body id="create-deck-page">
    <?php require_once 'header.php'; ?>
    <main class="conteneur-principal">
        <div class="nav-header-deck">
            <a href="deck_selection.php" class="btn-quit">RETOUR</a>
            <h2 style="margin:0;">Créer ton Deck</h2>
            <span class="solde-badge"><?= checkNumberDecksPlayer($pdo, $idJoueur) ?> / 10</span>
        </div>

        <?php if(isset($_SESSION['message_success'])): ?>
            <div class="alert success-alert"><?= $_SESSION['message_success']; unset($_SESSION['message_success']); ?></div>
        <?php endif; ?>
        <?php if(isset($_SESSION['message_error'])): ?>
            <div class="alert error-alert"><?= $_SESSION['message_error']; unset($_SESSION['message_error']); ?></div>
        <?php endif; ?>

        <form id="deckForm" method="post">
            <input type="hidden" name="idbot" value="<?= $_GET['idbot']??1 ?>">
            
            <div class="grid-selection">
                <?php foreach($cartes as $c): 
                    $rarete_slug = strtolower(str_replace(['É', 'é'], 'e', $c['rarete_carte'] ?? 'commune'));
                    $isChecked = in_array($c['no_carte'], $temp);
                ?>
                    <label class="carte-selectionnable">
                        <input type="checkbox" name="selected_cards[]" value="<?= $c['no_carte'] ?>" class="card-checkbox" <?= $isChecked?'checked':'' ?>>
                        
                        <article class="carte carte-<?= $rarete_slug ?> mini">
                            <div class="carte-nom"><?= h($c['nom_carte']) ?></div>
                            <div class="img-class"><img src="<?= getCardImage($c['nom_carte']) ?>" class="carte-img"></div>
                            
                            <div class="carte-stats">
                                <div class="stat attaque">
                                    <div class="stat-info"><span>⚔️ ATT</span> <span><?= $c['pts_attaque'] ?></span></div>
                                    <div class="barre"><div class="remplissage" style="width:<?= pct1000($c['pts_attaque']) ?>;"></div></div>
                                </div>
                                <div class="stat agilite">
                                    <div class="stat-info"><span>🏃 AGI</span> <span><?= $c['pts_agilite'] ?></span></div>
                                    <div class="barre"><div class="remplissage" style="width:<?= pct1000($c['pts_agilite']) ?>;"></div></div>
                                </div>
                                <div class="stat intelligence">
                                    <div class="stat-info"><span>🧠 INT</span> <span><?= $c['pts_intelligence'] ?></span></div>
                                    <div class="barre"><div class="remplissage" style="width:<?= pct1000($c['pts_intelligence']) ?>;"></div></div>
                                </div>
                                <div class="stat endurance">
                                    <div class="stat-info"><span>❤️ END</span> <span><?= $c['pts_endurance'] ?></span></div>
                                    <div class="barre"><div class="remplissage" style="width:<?= pct1000($c['pts_endurance']) ?>;"></div></div>
                                </div>
                            </div>
                        </article>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="footer-selection">
                <div class="footer-content">
                    <div class="counter-container"><span id="selected-count">0</span> / 5</div>
                    <input type="text" name="deck_name" id="deck_name" class="deck-name-field" placeholder="Nom du deck...">
                    <div class="btns">
                        <button type="submit" name="action" value="save_deck" class="bouton-secondaire">SAUVEGARDER</button>
                        <button type="submit" name="action" value="launch_game" class="bouton-primaire">JOUER</button>
                    </div>
                </div>
            </div>
        </form>
    </main>

    <script>
        const cbs = document.querySelectorAll('.card-checkbox');
        const upd = () => {
            const nb = document.querySelectorAll('.card-checkbox:checked').length;
            document.getElementById('selected-count').innerText = nb;
        };
        cbs.forEach(cb => cb.addEventListener('change', () => {
            const checked = document.querySelectorAll('.card-checkbox:checked');
            if(checked.length > 5) { 
                cb.checked = false; 
                alert('5 cartes maximum !'); 
            }
            upd();
        }));
        upd();
    </script>
</body>
</html>