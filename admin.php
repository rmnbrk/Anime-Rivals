<?php
session_start();
require_once("config.php");
require_once("fonctions.php");
require_once("head.php");

if (!isset($_SESSION['joueur'])) {
    header('Location: connexion.php');
    exit;
}

$isAdmin = false;
if (isset($_SESSION['joueur']['email']) && $_SESSION['joueur']['email'] === 'admin@animerivals.fr') {
    $isAdmin = true;
}
if (isset($_SESSION['joueur']['nom_joueur']) && strtoupper($_SESSION['joueur']['nom_joueur']) === 'ADMINISTRATEUR') {
    $isAdmin = true;
}

if (!$isAdmin) {
    header('Location: index.php');
    exit;
}

$message = "";
$messageType = "";

$recherche = isset($_GET['recherche']) ? trim($_GET['recherche']) : '';
$f_univers = isset($_GET['univers']) ? trim($_GET['univers']) : '';
$f_rarete   = isset($_GET['rarete']) ? trim($_GET['rarete']) : '';

function calculerRarete($att, $agi, $int, $end) {
    $total = $att + $agi + $int + $end;
    
    if ($total >= 3000 && $total <= 3499) {
        return 'Légendaire';
    } elseif ($total >= 2500 && $total <= 2999) {
        return 'Épique';
    } elseif ($total >= 2000 && $total <= 2499) {
        return 'Rare';
    } elseif ($total >= 1500 && $total <= 1999) {
        return 'Commune';
    }
    
    return null;
}

function attributsUniques($pdo, $att, $agi, $int, $end, $excludeId = null) {
    $errors = [];
    $attributs = ['pts_attaque' => $att, 'pts_agilite' => $agi, 'pts_intelligence' => $int, 'pts_endurance' => $end];
    
    foreach ($attributs as $colonne => $valeur) {
        $sql = "SELECT nom_carte FROM CARTE WHERE $colonne = :val";
        if ($excludeId !== null) $sql .= " AND no_carte != :id";
        
        $stmt = $pdo->prepare($sql);
        $params = [':val' => $valeur];
        if ($excludeId !== null) $params[':id'] = $excludeId;
        $stmt->execute($params);
        
        if ($carte = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $nomAttribut = ucfirst(str_replace('pts_', '', $colonne));
            $errors[] = "$nomAttribut ($valeur) déjà utilisé par '{$carte['nom_carte']}'";
        }
    }
    return $errors;
}

if (isset($_POST['action']) && $_POST['action'] === 'add') {
    try {
        $nomCarte = trim($_POST['nom_carte']);
        $sqlCheck = "SELECT COUNT(*) FROM CARTE WHERE nom_carte = :nom";
        $stmtCheck = $pdo->prepare($sqlCheck);
        $stmtCheck->execute([':nom' => $nomCarte]);
        
        if ($stmtCheck->fetchColumn() > 0) {
            $message = "Une carte avec ce nom existe déjà.";
            $messageType = "error";
        } else {
            $att = intval($_POST['pts_attaque']); $agi = intval($_POST['pts_agilite']);
            $int = intval($_POST['pts_intelligence']); $end = intval($_POST['pts_endurance']);
            
            $errorsAttributs = attributsUniques($pdo, $att, $agi, $int, $end);
            if (!empty($errorsAttributs)) {
                $message = "Attributs non uniques : " . implode(", ", $errorsAttributs);
                $messageType = "error";
            } else {
                $rarete = calculerRarete($att, $agi, $int, $end);
                if ($rarete === null) {
                    $message = "Total invalide."; $messageType = "error";
                } else {
                    $sql = "INSERT INTO CARTE (nom_carte, nom_manga, description_carte, pts_attaque, pts_agilite, pts_intelligence, pts_endurance, rarete_carte, prix_carte) VALUES (:nom, :manga, :desc, :att, :agi, :int, :end, :rarete, :prix)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':nom' => $nomCarte, ':manga' => trim($_POST['nom_manga']), 
                        ':desc' => trim($_POST['description_carte'] ?? ''), 
                        ':att' => $att, ':agi' => $agi, ':int' => $int, ':end' => $end, 
                        ':rarete' => $rarete, ':prix' => intval($_POST['prix_carte'])
                    ]);
                    $message = "Carte ajoutée avec succès ! N'oublie pas de mettre l'image du personnage avec le même nom (en png ou jpj) ^^"; $messageType = "success";
                }
            }
        }
    } catch (Exception $e) { $message = "Erreur : " . $e->getMessage(); $messageType = "error"; }
}

if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    try {
        $noCarte = intval($_POST['no_carte']);
        $nomCarte = trim($_POST['nom_carte']);
        $att = intval($_POST['pts_attaque']); $agi = intval($_POST['pts_agilite']); 
        $int = intval($_POST['pts_intelligence']); $end = intval($_POST['pts_endurance']);
        
        $errorsAttributs = attributsUniques($pdo, $att, $agi, $int, $end, $noCarte);
        if (!empty($errorsAttributs)) { 
            $message = "Attributs non uniques : " . implode(", ", $errorsAttributs); 
            $messageType = "error"; 
        } else {
            $rarete = calculerRarete($att, $agi, $int, $end);
            $sql = "UPDATE CARTE SET nom_carte = :nom, nom_manga = :manga, description_carte = :desc, pts_attaque = :att, pts_agilite = :agi, pts_intelligence = :int, pts_endurance = :end, rarete_carte = :rarete, prix_carte = :prix WHERE no_carte = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nom' => $nomCarte, ':manga' => trim($_POST['nom_manga']), 
                ':desc' => trim($_POST['description_carte'] ?? ''), 
                ':att' => $att, ':agi' => $agi, ':int' => $int, ':end' => $end, 
                ':rarete' => $rarete, ':prix' => intval($_POST['prix_carte']), ':id' => $noCarte
            ]);
            $message = "Carte modifiée avec succès !"; $messageType = "success";
        }
    } catch (Exception $e) { $message = "Erreur : " . $e->getMessage(); $messageType = "error"; }
}

if (isset($_GET['delete'])) {
    try {
        $id = intval($_GET['delete']);
        $sqlDeck = "DELETE FROM DECK WHERE no_carte_1 = :id OR no_carte_2 = :id OR no_carte_3 = :id OR no_carte_4 = :id OR no_carte_5 = :id";
        $pdo->prepare($sqlDeck)->execute([':id' => $id]);
        $pdo->prepare("DELETE FROM POSSEDE WHERE no_carte = :id")->execute([':id' => $id]);
        $pdo->prepare("DELETE FROM CARTE WHERE no_carte = :id")->execute([':id' => $id]);
        $message = "Carte et decks associés supprimés !"; $messageType = "success";
    } catch (Exception $e) { $message = "Erreur : " . $e->getMessage(); $messageType = "error"; }
}

$params = [];
$query = "SELECT * FROM CARTE WHERE 1=1";
if ($recherche !== '') { $query .= " AND nom_carte LIKE :recherche"; $params[':recherche'] = "%$recherche%"; }
if ($f_univers !== '') { $query .= " AND nom_manga = :univers"; $params[':univers'] = $f_univers; }
if ($f_rarete !== '') { $query .= " AND rarete_carte = :rarete"; $params[':rarete'] = $f_rarete; }
$query .= " ORDER BY rarete_carte, nom_carte";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$cartes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$mangas = $pdo->query("SELECT DISTINCT nom_manga FROM CARTE ORDER BY nom_manga")->fetchAll(PDO::FETCH_COLUMN);

$existants = $pdo->query("SELECT no_carte, nom_carte, pts_attaque, pts_agilite, pts_intelligence, pts_endurance FROM CARTE")->fetchAll(PDO::FETCH_ASSOC);

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>

<body id="admin">
    <header class="en-tete">
        <div class="barre-superieure">
            <div class="bloc-marque">
                <a href="admin.php" class="bloc-marque-lien">
                    <img src="images/logo.png" alt="Logo" class="logo">
                    <h1 class="titre-site">Administration</h1>
                </a>
            </div>

            <nav class="menu-actions">
                
                <div class="profil-menu">
                    <?php if (isset($_SESSION['joueur'])): ?>
                        <div class="utilisateur-info">
                            <span class="nom-joueur"> <?= htmlspecialchars($_SESSION['joueur']['nom_joueur']) ?></span>
                        </div>
                        <div class="profil-dropdown">
                            <a href="profil.php" class="profil-item">Mon Profil</a>
                            <a href="deconnexion.php" class="profil-item danger">Déconnexion</a>
                        </div>
                    <?php else: ?>
                        <a href="connexion.php" class="bouton-connexion">Connexion</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <main class="conteneur-principal">
        <section class="carte-introduction">
            <h2 class="titre-section">Gestion des Cartes</h2>
            
            <?php if ($message): ?>
                <div class="admin-message <?= $messageType ?>"><?= h($message) ?></div>
            <?php endif; ?>
            
            <div style="margin-bottom: 30px;">
                <button class="bouton-primaire" onclick="toggleForm('add-form')">Ajouter une nouvelle carte</button>
            </div>
            
            <div id="add-form" class="admin-form" style="display: none; margin-bottom: 40px;">
                <h3>Nouvelle Carte</h3>
                <form method="post" onsubmit="return validateForm(this)">
                    <input type="hidden" name="action" value="add">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nom de la carte *</label>
                            <input type="text" name="nom_carte" required oninput="checkDoublons(this, 'add')">
                            <div class="legende-erreur" id="err-nom-add"></div>
                        </div>
                        <div class="form-group">
                            <label>Manga/Univers *</label>
                            <input type="text" name="nom_manga" list="manga-list" required>
                            <datalist id="manga-list">
                                <?php foreach ($mangas as $manga): ?>
                                    <option value="<?= h($manga) ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="form-group">
                            <label>Prix *</label>
                            <input type="number" name="prix_carte" required value="100">
                        </div>
                        
                        <div class="form-group">
                            <label>Attaque *</label>
                            <input type="number" name="pts_attaque" required oninput="updateRarete('add'); checkDoublons(this, 'add')">
                            <div class="legende-erreur" id="err-pts_attaque-add"></div>
                        </div>
                        <div class="form-group">
                            <label>Agilité *</label>
                            <input type="number" name="pts_agilite" required oninput="updateRarete('add'); checkDoublons(this, 'add')">
                            <div class="legende-erreur" id="err-pts_agilite-add"></div>
                        </div>
                        <div class="form-group">
                            <label>Rareté (auto)</label>
                            <input type="text" id="rarete-display-add" readonly style="background: rgba(255,212,0,.1);" placeholder="Calcul automatique">
                            <div id="rarete-legende-add" class="rarete-legende">En attente de stats...</div>
                        </div>

                        <div class="form-group">
                            <label>Intelligence *</label>
                            <input type="number" name="pts_intelligence" required oninput="updateRarete('add'); checkDoublons(this, 'add')">
                            <div class="legende-erreur" id="err-pts_intelligence-add"></div>
                        </div>
                        <div class="form-group">
                            <label>Endurance *</label>
                            <input type="number" name="pts_endurance" required oninput="updateRarete('add'); checkDoublons(this, 'add')">
                            <div class="legende-erreur" id="err-pts_endurance-add"></div>
                        </div>
                        <div class="form-group"></div>

                        <div class="form-group full-width">
                            <label>Description</label>
                            <textarea name="description_carte" rows="4" maxlength="250" oninput="updateCharCount(this, 'count-add')"></textarea>
                            <div id="count-add" class="char-counter">0 / 250</div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="bouton-primaire">Créer la carte</button>
                        <button type="button" class="bouton-secondaire" onclick="toggleForm('add-form')">Annuler</button>
                    </div>
                </form>
            </div>

            <hr style="border: 0; border-top: 1px solid rgba(255,212,0,0.1); margin: 40px 0;">

            <form method="get" class="admin-search-bar">
                <div class="form-group">
                    <label for="recherche">Rechercher une carte</label>
                    <input type="text" name="recherche" id="recherche" value="<?= h($recherche) ?>">
                </div>
                <div class="form-group">
                    <label for="univers">Univers</label>
                    <select name="univers" id="univers">
                        <option value="">Tous</option>
                        <?php foreach ($mangas as $m): ?>
                            <option value="<?= h($m) ?>" <?= $f_univers === $m ? 'selected' : '' ?>><?= h($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="rarete">Rareté</label>
                    <select name="rarete" id="rarete">
                        <option value="">Toutes</option>
                        <option value="Commune" <?= $f_rarete === 'Commune' ? 'selected' : '' ?>>Commune</option>
                        <option value="Rare" <?= $f_rarete === 'Rare' ? 'selected' : '' ?>>Rare</option>
                        <option value="Épique" <?= $f_rarete === 'Épique' ? 'selected' : '' ?>>Épique</option>
                        <option value="Légendaire" <?= $f_rarete === 'Légendaire' ? 'selected' : '' ?>>Légendaire</option>
                    </select>
                </div>
                <div style="display: flex; gap: 5px;">
                    <button type="submit" class="bouton-primaire">Filtrer</button>
                    <a href="admin.php" class="bouton-secondaire" style="text-decoration: none; padding: 10px 15px; border-radius: 6px;">Reset</a>
                </div>
            </form>

            <div id="contenu-cartes" class="admin-cards-list">
                <?php foreach ($cartes as $c): ?>
                    <article class="admin-card-item">
                        <div class="admin-card-header">
                            <div>
                                <h3><?= h($c['nom_carte']) ?> (<?= h($c['rarete_carte']) ?>)</h3>
                                <small><?= h($c['nom_manga']) ?> | Prix: <?= intval($c['prix_carte']) ?></small>
                                <span class="stats-aperçu">
                                    ATK: <span><?= $c['pts_attaque'] ?></span> | 
                                    AGI: <span><?= $c['pts_agilite'] ?></span> | 
                                    INT: <span><?= $c['pts_intelligence'] ?></span> | 
                                    END: <span><?= $c['pts_endurance'] ?></span>
                                </span>
                            </div>
                            <div class="admin-card-actions">
                                <button class="btn-edit" onclick="toggleEditForm(<?= $c['no_carte'] ?>)">Modifier</button>
                                <a href="?delete=<?= $c['no_carte'] ?>" class="btn-delete" onclick="return confirm('Supprimer ?')">Supprimer</a>
                            </div>
                        </div>
                        
                        <div id="edit-form-<?= $c['no_carte'] ?>" class="admin-form edit-form" style="display: none;">
                            <form method="post" onsubmit="return validateForm(this)">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="no_carte" value="<?= $c['no_carte'] ?>">
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label>Nom</label>
                                        <input type="text" name="nom_carte" value="<?= h($c['nom_carte']) ?>" required oninput="checkDoublons(this, <?= $c['no_carte'] ?>)">
                                        <div class="legende-erreur" id="err-nom-<?= $c['no_carte'] ?>"></div>
                                    </div>
                                    <div class="form-group"><label>Manga</label><input type="text" name="nom_manga" value="<?= h($c['nom_manga']) ?>" required></div>
                                    <div class="form-group"><label>Prix</label><input type="number" name="prix_carte" value="<?= intval($c['prix_carte']) ?>" required></div>
                                    
                                    <div class="form-group">
                                        <label>Attaque</label>
                                        <input type="number" name="pts_attaque" value="<?= $c['pts_attaque'] ?>" required oninput="updateRarete(<?= $c['no_carte'] ?>); checkDoublons(this, <?= $c['no_carte'] ?>)">
                                        <div class="legende-erreur" id="err-pts_attaque-<?= $c['no_carte'] ?>"></div>
                                    </div>
                                    <div class="form-group">
                                        <label>Agilité</label>
                                        <input type="number" name="pts_agilite" value="<?= $c['pts_agilite'] ?>" required oninput="updateRarete(<?= $c['no_carte'] ?>); checkDoublons(this, <?= $c['no_carte'] ?>)">
                                        <div class="legende-erreur" id="err-pts_agilite-<?= $c['no_carte'] ?>"></div>
                                    </div>
                                    <div class="form-group">
                                        <label>Rareté (auto)</label>
                                        <input type="text" id="rarete-display-<?= $c['no_carte'] ?>" readonly style="background: rgba(255,212,0,.1);" value="<?= h($c['rarete_carte']) ?>">
                                        <div id="rarete-legende-<?= $c['no_carte'] ?>" class="rarete-legende">Rareté actuelle : <?= h($c['rarete_carte']) ?></div>
                                    </div>

                                    <div class="form-group">
                                        <label>Intelligence</label>
                                        <input type="number" name="pts_intelligence" value="<?= $c['pts_intelligence'] ?>" required oninput="updateRarete(<?= $c['no_carte'] ?>); checkDoublons(this, <?= $c['no_carte'] ?>)">
                                        <div class="legende-erreur" id="err-pts_intelligence-<?= $c['no_carte'] ?>"></div>
                                    </div>
                                    <div class="form-group">
                                        <label>Endurance</label>
                                        <input type="number" name="pts_endurance" value="<?= $c['pts_endurance'] ?>" required oninput="updateRarete(<?= $c['no_carte'] ?>); checkDoublons(this, <?= $c['no_carte'] ?>)">
                                        <div class="legende-erreur" id="err-pts_endurance-<?= $c['no_carte'] ?>"></div>
                                    </div>
                                    <div class="form-group"></div>

                                    <div class="form-group full-width">
                                        <label>Description</label>
                                        <textarea name="description_carte" rows="4" maxlength="250" oninput="updateCharCount(this, 'count-<?= $c['no_carte'] ?>')"><?= h($c['description_carte']) ?></textarea>
                                        <div id="count-<?= $c['no_carte'] ?>" class="char-counter"><?= mb_strlen($c['description_carte'] ?? '') ?> / 250</div>
                                    </div>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="bouton-primaire">Sauvegarder</button>
                                    <button type="button" class="bouton-secondaire" onclick="toggleEditForm(<?= $c['no_carte'] ?>)">Annuler</button>
                                </div>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <?php require_once("footer.php"); ?>

    <script>
        const cardsData = <?= json_encode($existants) ?>;

        function toggleForm(id) {
            const f = document.getElementById(id);
            f.style.display = f.style.display === 'none' ? 'block' : 'none';
        }
        function toggleEditForm(id) {
            const f = document.getElementById('edit-form-' + id);
            f.style.display = f.style.display === 'none' ? 'block' : 'none';
        }

        function updateCharCount(textarea, counterId) {
            const count = textarea.value.length;
            document.getElementById(counterId).innerText = count + " / 250";
        }

        function checkDoublons(inputElement, idSuffix) {
            const form = inputElement.closest('form');
            const nomVal = form.querySelector('[name="nom_carte"]').value.trim().toLowerCase();
            const attVal = form.querySelector('[name="pts_attaque"]').value;
            const agiVal = form.querySelector('[name="pts_agilite"]').value;
            const intVal = form.querySelector('[name="pts_intelligence"]').value;
            const endVal = form.querySelector('[name="pts_endurance"]').value;

            document.getElementById('err-nom-' + idSuffix).innerText = "";
            document.getElementById('err-pts_attaque-' + idSuffix).innerText = "";
            document.getElementById('err-pts_agilite-' + idSuffix).innerText = "";
            document.getElementById('err-pts_intelligence-' + idSuffix).innerText = "";
            document.getElementById('err-pts_endurance-' + idSuffix).innerText = "";

            cardsData.forEach(card => {
                if (idSuffix !== 'add' && card.no_carte == idSuffix) return;

                if (nomVal && card.nom_carte.toLowerCase() === nomVal) {
                    document.getElementById('err-nom-' + idSuffix).innerText = "⚠ Ce nom est déjà pris par une autre carte.";
                }
                if (attVal && card.pts_attaque == attVal) {
                    document.getElementById('err-pts_attaque-' + idSuffix).innerText = "⚠ Valeur déjà utilisée.";
                }
                if (agiVal && card.pts_agilite == agiVal) {
                    document.getElementById('err-pts_agilite-' + idSuffix).innerText = "⚠ Valeur déjà utilisée.";
                }
                if (intVal && card.pts_intelligence == intVal) {
                    document.getElementById('err-pts_intelligence-' + idSuffix).innerText = "⚠ Valeur déjà utilisée.";
                }
                if (endVal && card.pts_endurance == endVal) {
                    document.getElementById('err-pts_endurance-' + idSuffix).innerText = "⚠ Valeur déjà utilisée.";
                }
            });
        }

        function updateRarete(id) {
            const form = id === 'add' ? document.querySelector('#add-form form') : document.querySelector('#edit-form-' + id + ' form');
            const att = parseInt(form.querySelector('[name="pts_attaque"]').value) || 0;
            const agi = parseInt(form.querySelector('[name="pts_agilite"]').value) || 0;
            const int = parseInt(form.querySelector('[name="pts_intelligence"]').value) || 0;
            const end = parseInt(form.querySelector('[name="pts_endurance"]').value) || 0;
            const total = att + agi + int + end;
            
            let r = 'Invalide';
            if (total >= 3000 && total <= 3499) r = 'Légendaire'; 
            else if (total >= 2500 && total <= 2999) r = 'Épique'; 
            else if (total >= 2000 && total <= 2499) r = 'Rare'; 
            else if (total >= 1500 && total <= 1999) r = 'Commune';
            
            const display = document.getElementById('rarete-display-' + id);
            const legende = document.getElementById('rarete-legende-' + id);
            
            if (display) display.value = r;
            if (legende) legende.innerText = 'Rareté calculée : ' + r + ' (Total : ' + total + ')';
        }

        function validateForm(form) {
            const total = (parseInt(form.querySelector('[name="pts_attaque"]').value)||0) + (parseInt(form.querySelector('[name="pts_agilite"]').value)||0) + (parseInt(form.querySelector('[name="pts_intelligence"]').value)||0) + (parseInt(form.querySelector('[name="pts_endurance"]').value)||0);
            if (total < 1500 || total > 3499) { alert('Total invalide (1500-3499)'); return false; }
            return true;
        }
    </script>
</body>
</html>