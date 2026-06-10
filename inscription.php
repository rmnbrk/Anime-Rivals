<?php
session_start();
require_once("config.php");
require_once("fonctions.php");

$pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

$erreur = "";
$nom_saisi = trim($_POST['nom_joueur'] ?? '');
$email_saisi = trim($_POST['email'] ?? '');

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    
    if (!hash_equals($_SESSION['csrf'], $csrf)) {
        $erreur = "Requête invalide (CSRF).";
    } else {
        $pass  = $_POST['password'] ?? '';
        $pass2 = $_POST['password_confirm'] ?? '';

        if ($nom_saisi === '' || $email_saisi === '' || $pass === '') {
            $erreur = "Tous les champs sont requis.";
        } elseif (!filter_var($email_saisi, FILTER_VALIDATE_EMAIL)) {
            $erreur = "L'adresse email n'est pas valide.";
        } elseif ($pass !== $pass2) {
            $erreur = "Les mots de passe ne correspondent pas.";
        } else {
            $checkNom = $pdo->prepare("SELECT 1 FROM JOUEUR WHERE LOWER(nom_joueur) = LOWER(:n)");
            $checkNom->execute([':n' => $nom_saisi]);
            $nomPris = $checkNom->fetch();

            $checkEmail = $pdo->prepare("SELECT 1 FROM JOUEUR WHERE LOWER(email) = LOWER(:e)");
            $checkEmail->execute([':e' => $email_saisi]);
            $emailPris = $checkEmail->fetch();

            if ($nomPris && $emailPris) {
                $erreur = "Le pseudo et l'adresse email sont déjà utilisés.";
            } elseif ($nomPris) {
                $erreur = "Ce pseudo est déjà pris.";
            } elseif ($emailPris) {
                $erreur = "Cette adresse email est déjà utilisée.";
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                
                $ins = $pdo->prepare("
                    INSERT INTO JOUEUR (nom_joueur, email, mot_de_passe, bio_joueur,
                                        nb_parties_gagnees, nb_parties_perdues, solde_monnaie)
                    VALUES (:nom, :email, :hash, '', 0, 0, 500)
                ");
                
                $ins->execute([
                    ':nom'   => $nom_saisi,
                    ':email' => $email_saisi,
                    ':hash'  => $hash
                ]);

                $idNewJoueur = $pdo->lastInsertId();

                $carte_defaut = $pdo->prepare("
                    INSERT INTO POSSEDE (no_joueur, no_carte)
                    VALUES (:id, 1), (:id, 2), (:id, 3), (:id, 4), (:id, 5)
                ");
                $carte_defaut->execute([':id' => $idNewJoueur]);

                $stmt = $pdo->prepare("SELECT * FROM JOUEUR WHERE no_joueur = ?");
                $stmt->execute([$idNewJoueur]);
                $_SESSION['joueur'] = $stmt->fetch(PDO::FETCH_ASSOC);
                
                session_regenerate_id(true);
                header("Location: index.php");
                exit;
            }
        }
    }
}

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once("head.php"); ?>
    <link rel="stylesheet" href="styles/auth.css">
</head>
<body>
    <header class="en-tete">
        <div class="barre-superieure">
            <div class="bloc-marque">
                <a href="inscription.php" class="bloc-marque-lien">
                    <img src="images/logo.png" alt="Logo" class="logo">
                    <h1 class="titre-site">ANIME RIVALS</h1>
                </a>
            </div>
        </div>
    </header>

    <main class="auth-container">
        <div class="form-auth">
            <h2>INSCRIPTION</h2>
            
            <?php if ($erreur): ?>
                <div class="error-msg">
                    <?= e($erreur) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="inscription.php">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

                <div class="input-group">
                    <label>Pseudo</label>
                    <input type="text" name="nom_joueur" placeholder="Ton pseudo de combat" value="<?= e($nom_saisi) ?>" required autofocus>
                </div>

                <div class="input-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="exemple@mail.com" value="<?= e($email_saisi) ?>" required>
                </div>

                <div class="input-group">
                    <label>Mot de passe</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>

                <div class="input-group">
                    <label>Confirmation</label>
                    <input type="password" name="password_confirm" placeholder="••••••••" required>
                </div>

                <div class="btns-group">
                    <button type="submit" class="bouton-primaire">S'INSCRIRE</button>
                    
                    <div class="separateur">DÉJÀ MEMBRE ?</div>
                    
                    <a href="connexion.php" class="bouton-secondaire">
                        SE CONNECTER
                    </a>
                </div>
            </form>
        </div>
    </main>

    <?php require_once("footer.php"); ?>
</body>
</html>