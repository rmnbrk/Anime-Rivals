<header class="en-tete">
    <div class="barre-superieure">
        <div class="bloc-marque">
            <a href="index.php" class="bloc-marque-lien">
                <img src="images/logo.png" alt="Logo" class="logo">
                <h1 class="titre-site">Anime Rivals</h1>
            </a>
        </div>

        <nav class="menu-actions">
            <a href="cartodex.php" class="lien-nav">Cartodex</a>
            <a href="pageBoutique.php" class="lien-nav">Boutique</a>
            
            <div class="profil-menu" <?php if (isset($_SESSION['joueur'])) echo 'id="userMenu" onclick="toggleMobileMenu()"'; ?>>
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

<script>
function toggleMobileMenu(event) {
    var menu = document.getElementById('userMenu');
    if (menu) {
        menu.classList.toggle('active');
    }
}

window.onclick = function(event) {
    if (!event.target.closest('.profil-menu')) {
        var menu = document.getElementById('userMenu');
        if (menu && menu.classList.contains('active')) {
            menu.classList.remove('active');
        }
    }
}
</script>