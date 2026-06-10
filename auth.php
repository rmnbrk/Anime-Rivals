<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['joueur'])) {
    header('Location: connexion.php');
    exit;
}

if (isset($pdo) && $pdo instanceof PDO) {
    $pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);
}
?>