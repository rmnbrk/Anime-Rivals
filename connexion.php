<?php
require_once 'config.php';
require_once 'fonctions.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (isset($pdo)) {
    $pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);
}

$erreur = null;
$valeurIdentifiant = ""; 

if (isset($_SESSION['joueur'])) {
    $joueur = $_SESSION['joueur'];
    $isAdmin = (
        (isset($joueur['email']) && $joueur['email'] === 'admin@animerivals.fr') || 
        (isset($joueur['nom_joueur']) && strtoupper($joueur['nom_joueur']) === 'ADMINISTRATEUR')
    );

    if ($isAdmin) {
        header('Location: admin.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valeurIdentifiant = trim($_POST['identifiant'] ?? '');
    $password = $_POST['password'] ?? $_POST['motdepasse'] ?? '';

    if (!empty($valeurIdentifiant) && !empty($password)) {
        $joueur = verifierConnexion($pdo, $valeurIdentifiant, $password);
        
        if ($joueur) {
            session_regenerate_id(true);
            $_SESSION['joueur'] = $joueur;

            $isAdmin = (
                (isset($joueur['email']) && $joueur['email'] === 'admin@animerivals.fr') || 
                (isset($joueur['nom_joueur']) && strtoupper($joueur['nom_joueur']) === 'ADMINISTRATEUR')
            );

            if ($isAdmin) {
                header('Location: admin.php');
            } else {
                header('Location: index.php');
            }
            exit;
        } else {
            $erreur = "Pseudo ou mot de passe incorrect.";
        }
    } else {
        $erreur = "Veuillez remplir tous les champs.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once 'head.php'; ?>
    <link rel="stylesheet" href="styles/auth.css">
</head>
<body>
    <header class="en-tete">
        <div class="barre-superieure">
            <div class="bloc-marque">
                <a href="connexion.php" class="bloc-marque-lien">
                    <img src="images/logo.png" alt="Logo" class="logo">
                    <h1 class="titre-site">ANIME RIVALS</h1>
                </a>
            </div>
        </div>
    </header>

    <main class="auth-container">
        <div class="form-auth">
            <h2>CONNEXION</h2>

            <?php if ($erreur): ?>
                <div class="error-msg"><?= htmlspecialchars($erreur) ?></div>
            <?php endif; ?>

            <form method="post" action="connexion.php">
                <div class="input-group">
                    <label>Pseudo ou Email</label>
                    <input type="text" 
                           name="identifiant" 
                           placeholder="Entrez votre pseudo" 
                           value="<?= htmlspecialchars($valeurIdentifiant) ?>" 
                           required 
                           autofocus>
                </div>

                <div class="input-group">
                    <label>Mot de passe</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>

                <div class="btns-group">
                    <button type="submit" class="bouton-primaire">SE CONNECTER</button>
                    
                    <div class="separateur">PAS ENCORE DE COMPTE ?</div>
                    
                    <a href="inscription.php" class="bouton-secondaire">
                        CRÉER UN COMPTE
                    </a>
                </div>
            </form>
        </div>
    </main>

    <?php require_once 'footer.php'; ?>
</body>
</html>