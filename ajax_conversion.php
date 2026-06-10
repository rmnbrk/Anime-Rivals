<?php
require_once 'config.php';
require_once 'fonctions.php';

$pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_POST['action'] ?? '') !== 'convert') {
    echo json_encode([
        'success' => false,
        'message' => 'Requête invalide.'
    ]);
    exit;
}

if (empty($_SESSION['joueur']['no_joueur'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Utilisateur non connecté.'
    ]);
    exit;
}

$cartesIds = json_decode($_POST['cartes'] ?? '[]', true);

if (!is_array($cartesIds) || count($cartesIds) !== 2) {
    echo json_encode([
        'success' => false,
        'message' => 'Vous devez sélectionner exactement 2 cartes.'
    ]);
    exit;
}

$idJoueur = (int) $_SESSION['joueur']['no_joueur'];

$resultat = convertirCartes($pdo, $idJoueur, $cartesIds);

echo json_encode($resultat);
exit;