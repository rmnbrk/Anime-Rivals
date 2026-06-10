<?php
require_once("config.php");
require_once("fonctions.php");

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

if (!isset($_SESSION['joueur'])) {
    header('Location: connexion.php');
    exit;
}

$idJoueur = $_SESSION['joueur']['no_joueur'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $response = ['success' => false, 'message' => 'Action non reconnue'];

    if ($_POST['action'] === 'buy') {
        $no_carte = isset($_POST['no_carte']) ? intval($_POST['no_carte']) : 0;

        if ($no_carte === 0) {
            $response = ['success' => false, 'message' => 'Tu ne peux pas acheter Monsieur ***...'];
        } 
        elseif ($no_carte > 0 && $idJoueur) {
            $response = achatCarte($pdo, $no_carte, $idJoueur);
        }
    } 
    elseif ($_POST['action'] === 'convert') {
        $cartesIds = json_decode($_POST['cartes'] ?? '[]', true);
        if ($idJoueur && count($cartesIds) === 2) {
            $response = convertirCartes($pdo, $idJoueur, $cartesIds);
        }
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response);
    exit;
}

$solde = $idJoueur ? getSoldeJoueur($pdo, $idJoueur) : 0;

$now = new DateTime();
$midi = (clone $now)->setTime(11, 0, 0);

if ($now < $midi) {
    $seed = (clone $now)->modify('-1 day')->format('Ymd');
    $nextRotation = $midi;
} else {
    $seed = $now->format('Ymd');
    $nextRotation = (clone $midi)->modify('+1 day');
}

$stmtAll = $pdo->query("SELECT * FROM CARTE");
$allCards = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
srand((int)$seed);
shuffle($allCards);
$cartesBoutique = array_slice($allCards, 0, 6);
srand();

$timeLeft = $nextRotation->getTimestamp() - $now->getTimestamp();

$cartesPossedees = [];
if ($idJoueur) {
    $stmt = $pdo->prepare("SELECT c.* FROM CARTE c JOIN POSSEDE p ON c.no_carte = p.no_carte WHERE p.no_joueur = ? ORDER BY c.rarete_carte ASC");
    $stmt->execute([$idJoueur]);
    $cartesPossedees = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getRareteClass($r) {
    $r = mb_strtolower($r ?? '');
    if (str_contains($r, 'legendaire')) return 'carte-legendaire';
    if (str_contains($r, 'epique')) return 'carte-epique';
    if (str_contains($r, 'rare')) return 'carte-rare';
    return 'carte-commune';
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once("head.php"); ?>
    <link rel="stylesheet" href="styles/pageBoutique.css">
</head>

<body id="boutique">
    <?php require_once("header.php"); ?>

    <main class="conteneur-principal">
        <div class="solde-header">
            <span class="solde-badge">
                💰 MON SOLDE : <?= number_format($solde, 0, '.', ' ') ?> PIÈCES
            </span>
        </div>

        <section id="achat-section">
            <h3 class="titre-section">Offres du jour</h3>
            
            <div class="shop-timer-container">
                PROCHAINE ROTATION DANS : <span id="shop-timer">--:--:--</span>
            </div>

            <div id="contenu-cartes-boutique">
                <?php foreach ($cartesBoutique as $c): 
                    $isOwned = possession($pdo, $idJoueur, $c['no_carte']);
                    $rareClass = getRareteClass($c['rarete_carte']);
                ?>
                    <article class="carte <?= $rareClass ?> <?= $isOwned ? 'carte-achetee' : '' ?>">
                        <div class="carte-entete">
                            <div class="carte-nom"><?= h($c['nom_carte']) ?></div>
                            <div class="carte-univers"><?= h($c['nom_manga'] ?? 'Univers Inconnu') ?></div>
                        </div>
                        <div class="img-class">
                            <img src="<?= getCardImage($c['nom_carte']) ?>" alt="<?= h($c['nom_carte']) ?>" class="carte-img">
                        </div>
                        <div class="carte-description">
                            <?php if ($isOwned): ?>
                                <span style="color: var(--accent); font-weight: 900; font-size: 1.2rem;">✓ POSSÉDÉE</span>
                            <?php else: ?>
                                <div class="prix-tag">PRIX : <?= h($c['prix_carte']) ?> 💰</div>
                                <button class="bouton-primaire btn-acheter" data-id="<?= $c['no_carte'] ?>" style="width:100%;">ACHETER</button>
                            <?php endif; ?>
                        </div>
                        <div class="carte-stats">
                            <?php
                            $stats = [
                                ['L'=>'ATTAQUE','V'=>$c['pts_attaque'],'C'=>'attaque','I'=>'⚔️'],
                                ['L'=>'AGILITÉ','V'=>$c['pts_agilite'],'C'=>'agilite','I'=>'🏃'],
                                ['L'=>'INTELLIGENCE','V'=>$c['pts_intelligence'],'C'=>'intelligence','I'=>'🧠'],
                                ['L'=>'ENDURANCE','V'=>$c['pts_endurance'],'C'=>'endurance','I'=>'🧡']
                            ];
                            foreach ($stats as $s): ?>
                                <div class="stat <?= $s['C'] ?>" style="margin-bottom: 8px;">
                                    <div class="stat-info" style="display:flex; justify-content:space-between; font-size:0.85rem;">
                                        <span><?= $s['I'] ?> <?= $s['L'] ?></span>
                                        <span style="font-family:'Bangers'; color:var(--accent);"><?= (int)$s['V'] ?></span>
                                    </div>
                                    <div class="barre">
                                        <div class="remplissage" style="width:<?= pct1000($s['V']) ?>; background:var(--accent); height:100%;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section id="fusion-section" class="carte-introduction" style="margin-top:80px;">
            <h2 class="titre-section">Chambre de Fusion</h2>
            <p style="text-align:center;">Sacrifiez 2 cartes de même rareté. (Minimum 6 cartes requis)</p>

            <div style="display:flex; justify-content:center; align-items:center; gap:30px; margin: 40px 0;">
                <div class="slot-fusion" id="slot-1">+</div>
                <div style="font-family:'Bangers'; color:var(--accent); font-size:2.5rem;">+</div>
                <div class="slot-fusion" id="slot-2">+</div>
            </div>

            <div style="text-align:center; margin-bottom:30px;">
                <button id="btn-lancer-fusion" class="bouton-primaire" disabled>LANCER LA FUSION</button>
                <button id="btn-vider-slots" class="lien-nav" style="margin-left:20px; cursor:pointer;">Vider les slots</button>
            </div>

            <div class="inventaire-fusion">
                <?php 
                $raretes = ['Commune', 'Rare', 'Épique'];
                foreach ($raretes as $r): 
                    $deCeRang = array_filter($cartesPossedees, fn($cp) => $cp['rarete_carte'] === $r);
                ?>
                    <h4 style="color:var(--accent); margin:20px 0 10px; border-bottom:1px solid var(--bordure);"><?= $r ?>s</h4>
                    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(100px, 1fr)); gap:15px; min-height: 50px;">
                        <?php if(empty($deCeRang)): ?>
                            <p style="color:var(--texte-muet); font-style:italic; font-size:0.8rem;">Aucune carte de ce rang.</p>
                        <?php else: ?>
                            <?php foreach($deCeRang as $cp): ?>
                                <div class="mini-carte-trigger" data-id="<?= $cp['no_carte'] ?>" data-rarete="<?= $r ?>">
                                    <img src="<?= getCardImage($cp['nom_carte']) ?>">
                                    <div style="font-size:0.7rem; margin-top:5px;"><?= h($cp['nom_carte']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </main>

    <?php require_once("footer.php"); ?>

    <script>
    let timeLeft = <?= $timeLeft ?>;
    let selectionFusion = [];
    const NB_TOTAL = <?= count($cartesPossedees) ?>;

    function updateTimer() {
        if (timeLeft <= 0) { location.reload(); return; }
        const h = Math.floor(timeLeft / 3600);
        const m = Math.floor((timeLeft % 3600) / 60);
        const s = timeLeft % 60;
        document.getElementById('shop-timer').innerText = 
            `${h.toString().padStart(2,'0')}:${m.toString().padStart(2,'0')}:${s.toString().padStart(2,'0')}`;
        timeLeft--;
    }
    setInterval(updateTimer, 1000);
    updateTimer();

    document.querySelectorAll('.btn-acheter').forEach(btn => {
        btn.addEventListener('click', function() {
            if(!confirm("Confirmer l'achat ?")) return;
            const fd = new FormData();
            fd.append('action', 'buy');
            fd.append('no_carte', this.dataset.id);
            fetch('pageBoutique.php', { method: 'POST', body: fd })
                .then(r => r.json()).then(data => {
                    alert(data.message);
                    if(data.success) location.reload();
                });
        });
    });

    document.querySelectorAll('.mini-carte-trigger').forEach(card => {
        card.addEventListener('click', function() {
            const id = this.dataset.id;
            const rarete = this.dataset.rarete;
            const img = this.querySelector('img').src;

            if (selectionFusion.find(s => s.id === id)) {
                selectionFusion = selectionFusion.filter(s => s.id !== id);
                this.classList.remove('selected');
            } else if (selectionFusion.length < 2) {
                if (selectionFusion.length === 1 && selectionFusion[0].rarete !== rarete) {
                    alert("Même rareté requise !"); return;
                }
                selectionFusion.push({ id, rarete, img });
                this.classList.add('selected');
            }
            updateUI();
        });
    });

    function updateUI() {
        const s1 = document.getElementById('slot-1');
        const s2 = document.getElementById('slot-2');
        s1.innerHTML = selectionFusion[0] ? `<img src="${selectionFusion[0].img}" style="width:100%;height:100%;object-fit:cover;border-radius:12px;">` : "+";
        s1.classList.toggle('active', !!selectionFusion[0]);
        s2.innerHTML = selectionFusion[1] ? `<img src="${selectionFusion[1].img}" style="width:100%;height:100%;object-fit:cover;border-radius:12px;">` : "+";
        s2.classList.toggle('active', !!selectionFusion[1]);
        document.getElementById('btn-lancer-fusion').disabled = selectionFusion.length !== 2;
    }

    document.getElementById('btn-vider-slots').addEventListener('click', () => {
        selectionFusion = [];
        document.querySelectorAll('.mini-carte-trigger').forEach(el => el.classList.remove('selected'));
        updateUI();
    });

    document.getElementById('btn-lancer-fusion').addEventListener('click', function() {
        if (NB_TOTAL < 6) { alert("6 cartes minimum requises !"); return; }
        if (!confirm("Attention, ces cartes seront détruites ! Continuer ?")) return;
        
        const fd = new FormData();
        fd.append('action', 'convert');
        fd.append('cartes', JSON.stringify(selectionFusion.map(s => s.id)));
        
        fetch('pageBoutique.php', { method: 'POST', body: fd })
            .then(r => r.json()).then(data => {
                alert(data.message);
                if(data.success) location.reload();
            });
    });
    </script>
</body>
</html>