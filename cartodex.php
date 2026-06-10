<?php
require_once("config.php");
require_once("fonctions.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

if (!isset($_SESSION['joueur'])) {
    header('Location: connexion.php');
    exit;
}

$idJoueur = $_SESSION['joueur']['no_joueur'] ?? null;

$univers   = trim($_GET['univers']   ?? '');
$rarete    = trim($_GET['rarete']    ?? '');
$order     = trim($_GET['order']     ?? '');
$recherche = trim($_GET['recherche'] ?? '');
$pos       = trim($_GET['pos']       ?? '');

$filters = [
    'univers' => $univers, 
    'rarete'  => $rarete, 
    'order'   => $order, 
    'pos'     => $pos
];

$cartes = getAllCards($filters, $idJoueur);

if ($recherche !== '') {
    $q = mb_strtolower($recherche);
    $cartes = array_values(array_filter($cartes, function($c) use ($q) {
        return str_contains(mb_strtolower($c['nom_carte'] ?? ''), $q);
    }));
}

$mangas = getAllUnivers($pdo);

function getRareteClass($r) {
    $r = mb_strtolower($r ?? '');
    if (str_contains($r, 'legendaire') || str_contains($r, 'légendaire')) return 'carte-legendaire';
    if (str_contains($r, 'epique') || str_contains($r, 'épique')) return 'carte-epique';
    if (str_contains($r, 'rare')) return 'carte-rare';
    return 'carte-commune';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once("head.php"); ?>
    <link rel="stylesheet" href="styles/carte.css">
    <style>
        .filtres-container {
            background: rgba(15, 23, 42, 0.8);
            padding: 20px;
            border-radius: 15px;
            border: 1px solid var(--bordure);
            margin-bottom: 30px;
        }
        .filtres-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: center;
        }
        .filtre-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .filtre-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--accent);
        }
        .filtres-form input[type="text"], 
        .filtres-form select {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--bordure);
            background: #1e293b;
            color: white;
        }
        .radio-group {
            display: flex;
            gap: 10px;
            align-items: center;
            background: #1e293b;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--bordure);
        }

        #contenu-cartes {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); 
            gap: 35px;
            padding: 20px;
            align-items: stretch; 
        }
    </style>
</head>
<body id="cartodex">
    <?php require_once("header.php"); ?>

    <main class="conteneur-principal">
        <h2 class="titre-site-grand" style="text-align:center; margin-bottom:20px;">Mon Cartodex</h2>

        <section class="filtres-container">
            <form method="get" class="filtres-form">
                <div class="filtre-group">
                    <label for="recherche">Rechercher</label>
                    <input type="text" id="recherche" name="recherche" placeholder="Nom du perso..." value="<?= h($recherche) ?>">
                </div>

                <div class="filtre-group">
                    <label for="univers">Univers</label>
                    <select id="univers" name="univers">
                        <option value="">Tous</option>
                        <?php foreach ($mangas as $m): ?>
                            <option value="<?= h($m) ?>" <?= $univers === $m ? 'selected' : '' ?>><?= h($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filtre-group">
                    <label for="rarete">Rareté</label>
                    <select id="rarete" name="rarete">
                        <option value="">Toutes</option>
                        <option value="commune" <?= $rarete === 'commune' ? 'selected' : '' ?>>Commune</option>
                        <option value="rare" <?= $rarete === 'rare' ? 'selected' : '' ?>>Rare</option>
                        <option value="epique" <?= $rarete === 'epique' ? 'selected' : '' ?>>Épique</option>
                        <option value="legendaire" <?= $rarete === 'legendaire' ? 'selected' : '' ?>>Légendaire</option>
                    </select>
                </div>

                <div class="filtre-group">
                    <label for="order">Trier par</label>
                    <select id="order" name="order">
                        <option value="">Défaut</option>
                        <option value="attaque" <?= $order === 'attaque' ? 'selected' : '' ?>>⚔️ Attaque</option>
                        <option value="agilite" <?= $order === 'agilite' ? 'selected' : '' ?>>🏃 Agilité</option>
                        <option value="intelligence" <?= $order === 'intelligence' ? 'selected' : '' ?>>🧠 Intelligence</option>
                        <option value="endurance" <?= $order === 'endurance' ? 'selected' : '' ?>>🧡 Endurance</option>
                    </select>
                </div>

                <div class="filtre-group">
                    <label>Collection</label>
                    <div class="radio-group">
                        <label style="color:white; font-size:0.8rem;"><input type="radio" name="pos" value="p" <?= $pos === 'p' ? 'checked' : '' ?>> Possédées</label>
                        <label style="color:white; font-size:0.8rem;"><input type="radio" name="pos" value="np" <?= $pos === 'np' ? 'checked' : '' ?>> Manquantes</label>
                    </div>
                </div>

                <div class="filtre-group" style="flex-direction:row; gap:10px;">
                    <button type="submit" class="bouton-primaire">Filtrer</button>
                    <a href="cartodex.php" class="bouton-secondaire" style="text-decoration:none; padding:8px 15px; font-size:0.9rem;">Reset</a>
                </div>
            </form>
        </section>

        <div id="contenu-cartes">
            <?php if (empty($cartes)): ?>
                <p style="grid-column: 1/-1; text-align: center; font-style: italic; color: var(--texte-muet);">Aucune carte ne correspond à vos critères.</p>
            <?php else: ?>
                <?php foreach ($cartes as $c): 
                    $isOwned = possession($pdo, $idJoueur, $c['no_carte']);
                    $rareteClass = getRareteClass($c['rarete_carte'] ?? '');
                ?>
                    <article class="carte <?= $rareteClass ?> <?= !$isOwned ? 'np' : '' ?>">
                        <div class="carte-entete">
                            <div class="carte-nom"><?= h($c['nom_carte']) ?></div>
                            <div class="carte-univers"><?= h($c['nom_manga']) ?></div>
                        </div>

                        <div class="img-class">
                            <img src="<?= getCardImage($c['nom_carte']) ?>" alt="<?= h($c['nom_carte']) ?>" class="carte-img">
                        </div>

                        <div class="carte-description">
                            <?= nl2br(h($c['description_carte'])) ?>
                        </div>

                        <div class="carte-stats">
                            <?php
                            $attributs = [
                                ['label' => 'ATTAQUE',      'val' => $c['pts_attaque'],      'class' => 'attaque',      'ico' => '⚔️'],
                                ['label' => 'AGILITÉ',      'val' => $c['pts_agilite'],      'class' => 'agilite',      'ico' => '🏃'],
                                ['label' => 'INTELLIGENCE', 'val' => $c['pts_intelligence'], 'class' => 'intelligence', 'ico' => '🧠'],
                                ['label' => 'ENDURANCE',    'val' => $c['pts_endurance'],    'class' => 'endurance',    'ico' => '🧡']
                            ];

                            foreach ($attributs as $st): ?>
                                <div class="stat <?= $st['class'] ?>" style="margin-bottom: 15px;">
                                    <div class="stat-info" style="display: flex; justify-content: space-between; font-size: 0.95rem; margin-bottom: 6px;">
                                        <span style="font-weight: 800;"><?= $st['ico'] ?> <?= $st['label'] ?></span>
                                        <span style="font-family: 'Bangers', cursive; color: var(--accent); font-size: 1.2rem;"><?= (int)$st['val'] ?></span>
                                    </div>
                                    <div class="barre">
                                        <div class="remplissage" style="width: <?= pct1000($st['val']) ?>;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <?php require_once("footer.php"); ?>
</body>
</html>