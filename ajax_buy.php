<?php
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once 'config.php';
require_once 'fonctions.php';

$pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action']) || $_POST['action'] !== 'buy') {
    $extra = trim(ob_get_clean());
    echo json_encode(['success' => false, 'message' => 'Requête invalide', 'debug' => $extra ?: null]);
    exit;
}

$no_carte = isset($_POST['no_carte']) ? intval($_POST['no_carte']) : 0;
if ($no_carte <= 0 || empty($_SESSION['joueur']['no_joueur'])) {
    $extra = trim(ob_get_clean());
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté ou carte invalide.', 'debug' => $extra ?: null]);
    exit;
}

$idJoueur = intval($_SESSION['joueur']['no_joueur']);

try {
    $preInfo = [];
    try {
        $stmt = $pdo->prepare('SELECT solde_monnaie FROM JOUEUR WHERE no_joueur = :no_joueur');
        $stmt->execute(['no_joueur' => $idJoueur]);
        $preInfo['solde'] = $stmt->fetchColumn();
    } catch (Exception $e) {
        $preInfo['solde'] = null;
    }

    try {
        $stmt = $pdo->prepare('SELECT 1 FROM POSSEDE WHERE no_joueur = :no_joueur AND no_carte = :no_carte LIMIT 1');
        $stmt->execute(['no_joueur' => $idJoueur, 'no_carte' => $no_carte]);
        $preInfo['possede'] = (bool)$stmt->fetchColumn();
    } catch (Exception $e) {
        $preInfo['possede'] = null;
    }

    $result = achatCarte($pdo, $no_carte, $idJoueur);

    $extra = trim(ob_get_clean());

    $logDir = __DIR__ . DIRECTORY_SEPARATOR . 'logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
    $logFile = $logDir . DIRECTORY_SEPARATOR . 'buy.log';
    $entry = [
        'ts' => date('c'),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'CLI',
        'joueur' => $idJoueur,
        'no_carte' => $no_carte,
        'pre' => $preInfo,
        'result' => $result,
        'extra' => $extra ?: null
    ];
    @file_put_contents($logFile, json_encode($entry, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);

    if (is_array($result) && array_key_exists('success', $result)) {
        if ($extra) $result['debug'] = $extra;
        echo json_encode($result);
    } else {
        $resp = ['success' => false, 'message' => 'Erreur serveur lors de l\'achat.'];
        if ($extra) $resp['debug'] = $extra;
        echo json_encode($resp);
    }
} catch (Exception $e) {
    $extra = trim(ob_get_clean());
    $resp = ['success' => false, 'message' => 'Erreur lors de l\'achat.'];
    if ($extra) $resp['debug'] = $extra;
    echo json_encode($resp);
}
exit;