<?php
session_start();
require_once("config.php");

if (isset($pdo)) {
    $pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);
}

if (!isset($_SESSION['joueur'])) {
    header("Location: connexion.php");
    exit;
}

$no = $_SESSION['joueur']['no_joueur'] ?? null;

$stmt = $pdo->prepare("SELECT * FROM JOUEUR WHERE no_joueur = :id");
$stmt->execute([':id' => $no]);
$joueurData = $stmt->fetch(PDO::FETCH_ASSOC);

if ($joueurData) {
    $_SESSION['joueur'] = $joueurData;
}

$joueur = $_SESSION['joueur'];
$nom    = $joueur['nom_joueur'] ?? "Combattant";
$bio    = $joueur['bio_joueur'] ?? "";
$win    = (int)($joueur['nb_parties_gagnees'] ?? 0);
$loss   = (int)($joueur['nb_parties_perdues'] ?? 0);
$solde  = $joueur['solde_monnaie'] ?? "0";

$total = $win + $loss;
$taux  = ($total > 0) ? round(($win / $total) * 100) : 0;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["bio_joueur"])) {
    $newBio = trim($_POST["bio_joueur"]);

    if (mb_strlen($newBio) <= 300) {
        $stmt = $pdo->prepare("UPDATE JOUEUR SET bio_joueur = :bio WHERE no_joueur = :id");
        $stmt->execute([
            ":bio" => $newBio,
            ":id"  => $no
        ]);
        $_SESSION['joueur']['bio_joueur'] = $newBio;
        header("Location: profil.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once("head.php"); ?>
    <link rel="stylesheet" href="styles/profil.css">
</head>

<body id="profil">
    <?php require_once("header.php"); ?>

    <main class="conteneur-principal">

        <section class="carte-introduction">
            <div class="profil-entete">
                <div class="profil-identite">
                    <div class="profil-avatar">
                        <?php echo htmlspecialchars(strtoupper(substr($nom, 0, 1))); ?>
                    </div>
                    <div>
                        <h2 class="profil-nom"><?php echo htmlspecialchars($nom); ?></h2>
                        <p class="profil-id">Joueur #<?php echo htmlspecialchars((string)$no); ?></p>
                    </div>
                </div>

                <div class="compte-grille">
                    <div class="compte-carte">
                        <div class="stat-label">Solde monnaie</div>
                        <div class="stat-valeur solde"><?php echo number_format($solde, 0, '.', ' '); ?> 💰</div>
                    </div>

                    <div class="compte-carte">
                        <div class="stat-label">Bio</div>
                        <div id="bio-display" class="bio">
                            <?php echo ($bio !== "") ? nl2br(htmlspecialchars($bio)) : "<span class='bio-vide'>Aucune bio pour le moment.</span>"; ?>
                        </div>

                        <form method="POST" id="bio-form" class="bio-form" style="display:none;">
                            <textarea name="bio_joueur" maxlength="300" rows="4" class="bio-textarea"><?php echo htmlspecialchars($bio); ?></textarea>
                            <div style="display:flex; gap:10px; margin-top:10px;">
                                <button type="submit" class="bouton-primaire">Enregistrer</button>
                                <button type="button" id="btn-cancel-bio" class="bouton-secondaire">Annuler</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <section class="carte-introduction">
            <h2 class="titre-section">Statistiques de combat</h2>
            <div class="stats-grille">
                <div class="stat-carte">
                    <div class="stat-label">Victoires</div>
                    <div class="stat-valeur"><?php echo $win; ?></div>
                </div>
                <div class="stat-carte">
                    <div class="stat-label">Défaites</div>
                    <div class="stat-valeur"><?php echo $loss; ?></div>
                </div>
                <div class="stat-carte">
                    <div class="stat-label">Taux de victoire</div>
                    <div class="stat-valeur"><?php echo $taux; ?>%</div>
                </div>
            </div>
        </section>

        <div class="profil-actions">
            <button class="bouton-secondaire" type="button" id="btn-edit-bio">Éditer la bio</button>
            <a class="bouton-primaire" href="bot_selection.php">Jouer maintenant</a>
        </div>

    </main>

    <?php require_once("footer.php"); ?>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const btnEdit = document.getElementById("btn-edit-bio");
            const btnCancel = document.getElementById("btn-cancel-bio");
            const display = document.getElementById("bio-display");
            const form = document.getElementById("bio-form");

            btnEdit.addEventListener("click", () => {
                display.style.display = "none";
                form.style.display = "block";
                btnEdit.style.display = "none";
            });

            btnCancel.addEventListener("click", () => {
                display.style.display = "block";
                form.style.display = "none";
                btnEdit.style.display = "inline-block";
            });
        });
    </script>
</body>
</html>