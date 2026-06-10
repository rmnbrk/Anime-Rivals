<?php
session_start();

require_once 'config.php';
require_once 'fonctions.php';

$pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

if (!isset($_SESSION['joueur'])) {
    header('Location: connexion.php');
    exit;
}

$idJoueur = $_SESSION['joueur']['no_joueur'] ?? null;
if (!$idJoueur) {
    echo '<p>Erreur: joueur non connecté correctement.</p>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_deck'])) {
    $noDeck = (int)$_POST['no_deck'];
    $stmt = $pdo->prepare("SELECT no_deck FROM DECK WHERE no_deck = :no_deck AND no_joueur = :id_joueur");
    $stmt->execute([':no_deck' => $noDeck, ':id_joueur' => $idJoueur]);
    
    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM DECK WHERE no_deck = ?")->execute([$noDeck]);
    } else {
        $_SESSION['message_error'] = "Vous ne pouvez pas supprimer ce deck.";
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['replace_card'])) {
    $noDeck = (int)($_POST['no_deck'] ?? 0);
    $slot = (int)($_POST['slot'] ?? 0); 
    $newCard = (int)($_POST['new_card'] ?? 0);

    $stmt = $pdo->prepare("SELECT * FROM DECK WHERE no_deck = :no_deck AND no_joueur = :id_joueur");
    $stmt->execute([':no_deck' => $noDeck, ':id_joueur' => $idJoueur]);
    $deckRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($deckRow && $slot >= 1 && $slot <= 5) {
        $deckCards = [(int)$deckRow['no_carte_1'], (int)$deckRow['no_carte_2'], (int)$deckRow['no_carte_3'], (int)$deckRow['no_carte_4'], (int)$deckRow['no_carte_5']];
        
        if (in_array($newCard, $deckCards, true)) {
            $_SESSION['message_error'] = 'La carte est déjà présente dans ce deck.';
        } else {
            $col = 'no_carte_' . $slot;
            $up = $pdo->prepare("UPDATE DECK SET $col = :new WHERE no_deck = :no_deck");
            $up->execute([':new' => $newCard, ':no_deck' => $noDeck]);
            $_SESSION['message_success'] = 'Carte remplacée avec succès.';
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF'] . '?edit_deck=' . $noDeck);
    exit;
}

$stmt = $pdo->prepare("SELECT d.*, c1.nom_carte AS nom1, c2.nom_carte AS nom2, c3.nom_carte AS nom3, c4.nom_carte AS nom4, c5.nom_carte AS nom5
    FROM DECK d
    LEFT JOIN CARTE c1 ON d.no_carte_1 = c1.no_carte
    LEFT JOIN CARTE c2 ON d.no_carte_2 = c2.no_carte
    LEFT JOIN CARTE c3 ON d.no_carte_3 = c3.no_carte
    LEFT JOIN CARTE c4 ON d.no_carte_4 = c4.no_carte
    LEFT JOIN CARTE c5 ON d.no_carte_5 = c5.no_carte
    WHERE d.no_joueur = :id ORDER BY d.nom_deck ASC");
$stmt->execute([':id' => $idJoueur]);
$decks = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (isset($_GET['edit_deck'])) {
    $editId = (int)$_GET['edit_deck'];
    $eStmt = $pdo->prepare("SELECT d.*, c1.nom_carte AS nom1, c2.nom_carte AS nom2, c3.nom_carte AS nom3, c4.nom_carte AS nom4, c5.nom_carte AS nom5 FROM DECK d LEFT JOIN CARTE c1 ON d.no_carte_1 = c1.no_carte LEFT JOIN CARTE c2 ON d.no_carte_2 = c2.no_carte LEFT JOIN CARTE c3 ON d.no_carte_3 = c3.no_carte LEFT JOIN CARTE c4 ON d.no_carte_4 = c4.no_carte LEFT JOIN CARTE c5 ON d.no_carte_5 = c5.no_carte WHERE d.no_deck = ? AND d.no_joueur = ?");
    $eStmt->execute([$editId, $idJoueur]);
    $deckToEdit = $eStmt->fetch(PDO::FETCH_ASSOC);

    if (isset($_GET['slot']) && $deckToEdit) {
        $slot = (int)$_GET['slot'];
        $deckCards = [];
        for ($i = 1; $i <= 5; $i++) { $deckCards[] = (int)$deckToEdit['no_carte_' . $i]; }
        $params = [$idJoueur];
        $sql = "SELECT c.* FROM CARTE c JOIN POSSEDE p ON c.no_carte = p.no_carte WHERE p.no_joueur = ?";
        $nonEmpty = array_filter($deckCards);
        if (!empty($nonEmpty)) {
            $sql .= " AND c.no_carte NOT IN (".implode(',', array_fill(0, count($nonEmpty), '?')).")";
            $params = array_merge($params, array_values($nonEmpty));
        }
        $availStmt = $pdo->prepare($sql . " ORDER BY c.nom_carte ASC");
        $availStmt->execute($params);
        $availableCards = $availStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once 'head.php'; ?>
    <link rel="stylesheet" href="styles/choose_deck.css">
</head>
<body id="choose-deck">
    <?php require_once 'header.php'; ?>

    <main class="conteneur-principal">
        <div class="nav-header-deck">
            <a href="deck_selection.php" class="btn-quit">RETOUR</a>
            <h1 style="margin:0;">Decks pré-enregistrés</h1>
        </div>

        <?php if (isset($deckToEdit)): ?>
            <section class="modif-deck">
                <h2>Modifier : <?= htmlspecialchars($deckToEdit['nom_deck']) ?></h2>
                
                <?php if (isset($_SESSION['message_success'])): ?>
                    <div class="message success"><?= htmlspecialchars($_SESSION['message_success']); unset($_SESSION['message_success']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['message_error'])): ?>
                    <div class="message error"><?= htmlspecialchars($_SESSION['message_error']); unset($_SESSION['message_error']); ?></div>
                <?php endif; ?>

                <?php if (isset($slot) && isset($availableCards)): ?>
                    <h3>Sélectionnez une carte pour remplacer le combattant</h3>
                    
                    <div class="grille-replacement-anime">
                        <?php foreach ($availableCards as $ac): 
                            $rarete_slug = strtolower(str_replace(['É', 'é'], 'e', $ac['rarete_carte'] ?? 'commune'));
                        ?>
                            <article class="carte carte-<?= $rarete_slug ?> mini">
                                <div class="carte-nom"><?= h($ac['nom_carte']) ?></div>
                                <div class="img-class"><img src="<?= getCardImage($ac['nom_carte']) ?>" class="carte-img"></div>
                                <div class="carte-stats">
                                    <div class="stat attaque">
                                        <div class="stat-info"><span>⚔️ ATT</span> <span><?= $ac['pts_attaque'] ?></span></div>
                                        <div class="barre"><div class="remplissage" style="width:<?= pct1000($ac['pts_attaque']) ?>;"></div></div>
                                    </div>
                                    <div class="stat agilite">
                                        <div class="stat-info"><span>🏃 AGI</span> <span><?= $ac['pts_agilite'] ?></span></div>
                                        <div class="barre"><div class="remplissage" style="width:<?= pct1000($ac['pts_agilite']) ?>;"></div></div>
                                    </div>
                                    <div class="stat intelligence">
                                        <div class="stat-info"><span>🧠 INT</span> <span><?= $ac['pts_intelligence'] ?></span></div>
                                        <div class="barre"><div class="remplissage" style="width:<?= pct1000($ac['pts_intelligence']) ?>;"></div></div>
                                    </div>
                                    <div class="stat endurance">
                                        <div class="stat-info"><span>❤️ END</span> <span><?= $ac['pts_endurance'] ?></span></div>
                                        <div class="barre"><div class="remplissage" style="width:<?= pct1000($ac['pts_endurance']) ?>;"></div></div>
                                    </div>
                                </div>
                                <form method="post">
                                    <input type="hidden" name="no_deck" value="<?= $deckToEdit['no_deck'] ?>">
                                    <input type="hidden" name="slot" value="<?= $slot ?>">
                                    <input type="hidden" name="new_card" value="<?= $ac['no_carte'] ?>">
                                    <input type="hidden" name="replace_card" value="1">
                                    <button type="submit" class="bouton-primaire btn-choisir-mini">CHOISIR</button>
                                </form>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <div style="text-align:center;"><a href="?edit_deck=<?= $deckToEdit['no_deck'] ?>" class="btn-retour-liste">Annuler le remplacement</a></div>

                <?php else: ?>
                    <div class="grille-slots-edit">
                        <?php for ($i = 1; $i <= 5; $i++):
                            $cardId = (int)$deckToEdit['no_carte_' . $i];
                            $nom = $deckToEdit['nom'.$i];
                        ?>
                            <div class="slot-item">
                                <?php if ($nom): ?>
                                    <img src="<?= getCardImage($nom) ?>" class="slot-img">
                                    <strong><?= h($nom) ?></strong>
                                <?php else: ?>
                                    <div class="slot-empty">VIDE</div>
                                <?php endif; ?>
                                <a href="?edit_deck=<?= $deckToEdit['no_deck'] ?>&slot=<?= $i ?>" class="btn-modifier">REMPLACER</a>
                            </div>
                        <?php endfor; ?>
                    </div>
                    <div style="text-align:center;"><a href="<?= $_SERVER['PHP_SELF'] ?>" class="btn-retour-liste">Terminer les modifications</a></div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <?php if (!isset($deckToEdit)): ?>
            <div class="liste-decks">
                <?php foreach ($decks as $d): ?>
                    <div class="deck-card">
                        <div class="deck-card-header">
                            <h3><?= h($d['nom_deck']) ?></h3>
                            <div class="deck-preview-images">
                                <?php for($k=1; $k<=5; $k++): 
                                    if($d['nom'.$k]): ?>
                                        <img src="<?= getCardImage($d['nom'.$k]) ?>" title="<?= h($d['nom'.$k]) ?>">
                                    <?php endif; 
                                endfor; ?>
                            </div>
                        </div>
                        <div class="deck-card-footer">
                            <form method="post" action="partie.php">
                                <input type="hidden" name="start" value="1">
                                <input type="hidden" name="idbot" value="<?= htmlspecialchars($_GET['idbot'] ?? '1') ?>">
                                <input type="hidden" name="mode" value="solo">
                                <?php for($k=1; $k<=5; $k++): ?>
                                    <input type="hidden" name="selected_cards[]" value="<?= (int)$d['no_carte_'.$k] ?>">
                                <?php endfor; ?>
                                <button type="submit" class="bouton-primaire">COMBATTRE</button>
                            </form>
                            <div class="deck-actions-secondary">
                                <a href="?edit_deck=<?= $d['no_deck'] ?>" class="btn-modifier">MODIFIER</a>
                                <form method="post" onsubmit="return confirm('Supprimer ?');">
                                    <input type="hidden" name="no_deck" value="<?= $d['no_deck'] ?>">
                                    <input type="hidden" name="delete_deck" value="1">
                                    <button type="submit" class="btn-supprimer-link">SUPPRIMER</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
    <?php require_once 'footer.php'; ?>
</body>
</html>