<?php
require_once 'config.php';
require_once 'fonctions.php';
require_once 'gestion_partie.php';

if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
$pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

if (!isset($_SESSION['joueur'])) { header('Location: connexion.php'); exit; }

$partieId = isset($_GET['partie']) ? (int)$_GET['partie'] : null;

$view = initGameView($pdo, $partieId);
$state = &$_SESSION['game'][$partieId];

$nomJoueur = $_SESSION['joueur']['nom_joueur'] ?? 'Joueur';
$nomBot = $state['bot_name'] ?? 'Adversaire';

$currentAttr = $state['current_attr'] ?? 'pts_attaque';

$duelAttr = $view['lastDuel']['attr'] ?? $currentAttr;

$attrInfo = [
    'pts_attaque'      => ['label' => 'ATTAQUE', 'icon' => '⚔️', 'color' => '#ff3e3e'],
    'pts_agilite'      => ['label' => 'AGILITÉ',  'icon' => '🏃', 'color' => '#ffca28'],
    'pts_intelligence' => ['label' => 'INTELLIGENCE', 'icon' => '🧠', 'color' => '#3e93ff'],
    'pts_endurance'    => ['label' => 'ENDURANCE', 'icon' => '🧡', 'color' => '#26de81']
];

$cardsData = [];
$ids = array_values(array_unique(array_merge($view['playerDeck'] ?? [], $view['botDeck'] ?? [])));
if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM CARTE WHERE no_carte IN ($placeholders)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) { $cardsData[(int)$r['no_carte']] = $r; }
}

$botLastCard = $view['lastDuel']['bot_card'] ?? null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once 'head.php'; ?>
    <link rel="stylesheet" href="styles/jouer.css">
    <style>
        .stat-row.highlight { 
            background: <?= $attrInfo[$currentAttr]['color'] ?> !important; 
            box-shadow: 0 0 15px <?= $attrInfo[$currentAttr]['color'] ?>88;
            color: #000 !important;
        }
        .stat-row.highlight .stat-label, .stat-row.highlight .stat-value { color: #000 !important; }
        .spotlight-content { border-color: <?= $attrInfo[$currentAttr]['color'] ?>; color: <?= $attrInfo[$currentAttr]['color'] ?>; }
        
        .duel-feedback.player { color: #26de81; text-shadow: 0 0 10px #26de81; }
        .duel-feedback.bot { color: #ff3e3e; text-shadow: 0 0 10px #ff3e3e; }
    </style>
</head>
<body id="jouer">

    <main class="game-screen">
        <nav class="game-nav">
            <div class="nav-block">
                <a href="index.php" class="btn-quit" onclick="return confirmerQuitter();">QUITTER</a>
                <span class="p-name"><?= htmlspecialchars($nomJoueur) ?></span>
                <div class="score-display"><?= $state['manche_wins']['player'] ?></div>
            </div>

            <div class="progress-center">
                <div class="step-indicator">
                    <?php for($i=1; $i<=5; $i++): ?>
                        <div class="step <?= $i < $state['duel'] ? 'done' : ($i == $state['duel'] ? 'current' : '') ?>"></div>
                    <?php endfor; ?>
                </div>
                <div class="phase-label">MANCHE <?= $state['manche'] ?>/3 — DUEL <?= max(0, $state['duel']-1) ?>/5</div>
            </div>

            <div class="nav-block">
                <div class="score-display"><?= $state['manche_wins']['bot'] ?></div>
                <span class="p-name"><?= htmlspecialchars($nomBot) ?></span>
            </div>
        </nav>

        <div class="attribute-spotlight">
            <div class="spotlight-content">
                <span class="spot-icon"><?= $attrInfo[$currentAttr]['icon'] ?></span>
                <span class="spot-text">PROCHAIN COMBAT : <?= $attrInfo[$currentAttr]['label'] ?></span>
            </div>
        </div>

        <section class="arena">
            <?php if (!empty($view['lastDuel'])): ?>
                <div class="arena-display">
                    <div class="duel-feedback <?= $view['lastDuel']['winner'] ?>">
                        <?php 
                            if($view['lastDuel']['winner'] === 'player') echo "TU GAGNES LE DUEL !";
                            elseif($view['lastDuel']['winner'] === 'bot') echo "L'ADVERSAIRE GAGNE LE DUEL !";
                            else echo "ÉGALITÉ !";
                        ?>
                    </div>
                    
                    <?php if ($botLastCard): ?>
                        <div class="bot-played-card">
                            <div class="mini-card">
                                <img src="<?= getCardImage($botLastCard['nom_carte']) ?>" alt="">
                                <div class="mini-card-info">
                                    <span class="name"><?= htmlspecialchars($botLastCard['nom_carte']) ?></span>
                                    <span class="val" style="color:<?= $attrInfo[$duelAttr]['color'] ?>"><?= $botLastCard[$duelAttr] ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="player-hand">
            <?php foreach ($view['playerDeck'] as $cid):
                $d = $cardsData[$cid] ?? null;
                if (!$d) continue;
                $used = in_array($cid, $state['used_player'] ?? []);
                $rarete = strtolower($d['rarete_carte'] ?? 'commune');
            ?>
                <div class="card-slot <?= $used ? 'is-used' : '' ?>">
                    <article class="pro-card rarity-<?= $rarete ?>">
                        <div class="card-thumb">
                            <img src="<?= getCardImage($d['nom_carte']) ?>" alt="">
                            <div class="card-name-overlay"><?= htmlspecialchars($d['nom_carte']) ?></div>
                        </div>

                        <div class="card-stats-list">
                            <?php foreach ($attrInfo as $key => $info): ?>
                                <div class="stat-row <?= ($key === $currentAttr) ? 'highlight' : '' ?>">
                                    <span class="stat-icon"><?= $info['icon'] ?></span>
                                    <span class="stat-label"><?= explode(' ', $info['label'])[0] ?></span>
                                    <span class="stat-value"><?= $d[$key] ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (!$used && empty($state['finished'])): ?>
                            <form method="post" class="play-action">
                                <input type="hidden" name="choose_card" value="<?= $cid ?>">
                                <button type="submit">JOUER</button>
                            </form>
                        <?php endif; ?>
                    </article>
                </div>
            <?php endforeach; ?>
        </section>
    </main>

    <script>
    function confirmerQuitter() {
        return confirm("Quitter la partie ?");
    }
    </script>
</body>
</html>