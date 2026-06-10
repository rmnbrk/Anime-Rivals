<?php

$sqlDumpPath = __DIR__ . DIRECTORY_SEPARATOR . 'op7wnh_animerivals.sql';

$localHost = getenv('DB_LOCAL_HOST') ?: '127.0.0.1';
$localPort = getenv('DB_LOCAL_PORT') ?: '3306';
$localUser = getenv('DB_LOCAL_USER') ?: 'root';
$localPass = getenv('DB_LOCAL_PASS') ?: '';
$dbname    = getenv('DB_NAME')       ?: 'op7wnh_animerivals';

$remoteHost   = "op7wnh.myd.infomaniak.com";
$remotePort   = "3306";
$remoteDbname = "op7wnh_animerivals";
$remoteUser   = "op7wnh_admin_ani";
$remotePass   = "DOUZe.12";

function importSqlDumpToMysqli($mysqli, string $dumpPath): bool
{
    if (!is_readable($dumpPath)) {
        throw new RuntimeException("SQL dump introuvable : $dumpPath");
    }
    if (!class_exists('mysqli')) {
        throw new RuntimeException('Extension mysqli manquante.');
    }
    if (!($mysqli instanceof mysqli)) {
        throw new RuntimeException('La connexion n\'est pas une instance mysqli.');
    }

    $sql = file_get_contents($dumpPath);
    if ($sql === false) {
        throw new RuntimeException("Erreur de lecture du dump.");
    }

    if (!$mysqli->multi_query($sql)) {
        throw new RuntimeException("Import échoué : " . $mysqli->error);
    }

    do {
        if ($res = $mysqli->store_result()) {
            $res->free();
        }
    } while ($mysqli->more_results() && $mysqli->next_result());

    if ($mysqli->errno) {
        throw new RuntimeException("Erreur durant l'import : " . $mysqli->error);
    }
    return true;
}

$pdo = null;
$connectedTo = null;

try {
    $dsnNoDb = "mysql:host={$localHost};port={$localPort};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_CASE => PDO::CASE_LOWER
    ];
    
    $tmpPdo = new PDO($dsnNoDb, $localUser, $localPass, $options);

    $stmt = $tmpPdo->prepare('SELECT schema_name FROM INFORMATION_SCHEMA.SCHEMATA WHERE schema_name = :db');
    $stmt->execute([':db' => $dbname]);
    $exists = (bool) $stmt->fetchColumn();

    if ($exists) {
        $stmtTables = $tmpPdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE table_schema = :db');
        $stmtTables->execute([':db' => $dbname]);
        $tablesCount = (int) $stmtTables->fetchColumn();

        if ($tablesCount === 0) {
            try {
                if (class_exists('mysqli')) {
                    $mysqli = new mysqli($localHost, $localUser, $localPass, $dbname, (int)$localPort);
                    importSqlDumpToMysqli($mysqli, $sqlDumpPath);
                    $mysqli->close();
                }
            } catch (Throwable $e) {
                error_log('Import local échoué : ' . $e->getMessage());
            }
        }
    }

    if (!$exists) {
        $tmpPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        $mysqli = new mysqli($localHost, $localUser, $localPass, $dbname, (int)$localPort);
        importSqlDumpToMysqli($mysqli, $sqlDumpPath);
        $mysqli->close();
    }

    $dsnLocal = "mysql:host={$localHost};port={$localPort};dbname={$dbname};charset=utf8mb4";
    $pdo = new PDO($dsnLocal, $localUser, $localPass, $options);
    $connectedTo = "local";

} catch (Throwable $e) {
    try {
        $dsnRemote = "mysql:host={$remoteHost};port={$remotePort};dbname={$remoteDbname};charset=utf8";
        $pdo = new PDO($dsnRemote, $remoteUser, $remotePass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_CASE => PDO::CASE_LOWER
        ]);
        $connectedTo = "remote";
    } catch (PDOException $e2) {
        echo "Connexion impossible (local & distant).";
        exit;
    }
}

if (!defined('DB_CONNECTED_TO')) {
    define('DB_CONNECTED_TO', $connectedTo ?? 'unknown');
}