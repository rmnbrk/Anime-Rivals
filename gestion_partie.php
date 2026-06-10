<?php

function detectCardColumns(PDO $pdo): array {
    $pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

    $colStmt = $pdo->prepare("SELECT column_name FROM INFORMATION_SCHEMA.COLUMNS WHERE table_schema = DATABASE() AND table_name = 'JOUE'");
    $colStmt->execute();
    $cols = $colStmt->fetchAll(PDO::FETCH_COLUMN);

    $joueurColsByIndex = [];
    $botColsByIndex = [];
    $otherColsByIndex = [];
    foreach ($cols as $c) {
        if (stripos($c, 'no_carte') === false) continue;
        $idx = preg_match('/(\d+)/', $c, $m) ? (int)$m[1] : null;
        $isJoueur = stripos($c, 'joueur') !== false;
        $isBot = stripos($c, 'bot') !== false;

        if ($idx !== null) {
            if ($isJoueur) $joueurColsByIndex[$idx] = $c;
            elseif ($isBot) $botColsByIndex[$idx] = $c;
            else $otherColsByIndex[$idx] = $c;
        } else {
            $otherColsByIndex[] = $c;
        }
    }

    $playerCols = [];
    $botCols = [];
    for ($i = 1; $i <= 5; $i++) {
        $playerCols[$i] = $joueurColsByIndex[$i] ?? ($otherColsByIndex[$i] ?? 'no_carte_' . $i . '_joueur');
        $botCols[$i] = $botColsByIndex[$i] ?? ($otherColsByIndex[$i] ?? 'no_carte_' . $i . '_bot');
    }

    return [
        'player' => array_values($playerCols),
        'bot' => array_values($botCols)
    ];
}

function assignBotCards(PDO $pdo, int $idPartie, int $idJoueur) {
    $cols = detectCardColumns($pdo);
    $playerCols = $cols['player'];
    $botCols = $cols['bot'];

    $selectCols = implode(', ', $playerCols);
    $stmt = $pdo->prepare("SELECT $selectCols FROM JOUE WHERE no_partie = :p LIMIT 1");
    $stmt->execute([':p' => $idPartie]);
    $row = $stmt->fetch(PDO::FETCH_NUM);
    if (!$row) return;

    $playerCardIds = array_map('intval', $row);
    $botChosen = [];
    $excluded = $playerCardIds;

    foreach ($playerCardIds as $cid) {
        $sR = $pdo->prepare('SELECT rarete_carte FROM CARTE WHERE no_carte = :c');
        $sR->execute([':c' => $cid]);
        $rar = $sR->fetchColumn();

        $found = null;
        $placeholders = implode(',', array_fill(0, count($excluded), '?'));
        
        if ($rar) {
            $sP = $pdo->prepare("SELECT no_carte FROM CARTE WHERE rarete_carte = ? AND no_carte NOT IN ($placeholders) ORDER BY RAND() LIMIT 1");
            $sP->execute(array_merge([$rar], $excluded));
            $found = $sP->fetchColumn();
        }

        if (!$found) {
            $sA = $pdo->prepare("SELECT no_carte FROM CARTE WHERE no_carte NOT IN ($placeholders) ORDER BY RAND() LIMIT 1");
            $sA->execute($excluded);
            $found = $sA->fetchColumn();
        }

        if ($found) {
            $botChosen[] = (int)$found;
            $excluded[] = (int)$found;
        } else {
            $botChosen[] = null;
        }
    }

    $updateParts = [];
    $params = [':p' => $idPartie];
    foreach ($botCols as $idx => $colName) {
        $updateParts[] = "$colName = :b$idx";
        $params[":b$idx"] = $botChosen[$idx] ?? null;
    }

    $pdo->prepare("UPDATE JOUE SET " . implode(', ', $updateParts) . " WHERE no_partie = :p")->execute($params);
}

function processDuel(PDO $pdo, int $partieId, array &$state, int $playerChoice, int $botChoice, string $attr): array {
    $cstmt = $pdo->prepare('SELECT * FROM CARTE WHERE no_carte = :c');
    $cstmt->execute([':c' => $playerChoice]); $pc = $cstmt->fetch(PDO::FETCH_ASSOC);
    $cstmt->execute([':c' => $botChoice]); $bc = $cstmt->fetch(PDO::FETCH_ASSOC);

    $pval = (int)($pc[$attr] ?? 0);
    $bval = (int)($bc[$attr] ?? 0);

    if ($pval > $bval) {
        $winner = 'player'; $state['duel_wins_current_manche']['player']++; $scoreField = 'score_joueur';
    } elseif ($bval > $pval) {
        $winner = 'bot'; $state['duel_wins_current_manche']['bot']++; $scoreField = 'score_bot';
    } else {
        $winner = 'draw'; $scoreField = null;
    }

    $mStmt = $pdo->prepare('SELECT id_manche FROM MANCHE WHERE id_partie = :p ORDER BY no_manche ASC');
    $mStmt->execute([':p' => $partieId]);
    $idManche = $mStmt->fetchAll(PDO::FETCH_COLUMN)[max(0, $state['manche'] - 1)] ?? null;

    if ($idManche && $scoreField) {
        $pdo->prepare("UPDATE DUEL SET $scoreField = $scoreField + 1 WHERE id_manche = :m AND no_duel = :d")
            ->execute([':m' => $idManche, ':d' => $state['duel']]);
    }

    $state['used_player'][] = $playerChoice;
    $state['used_bot'][] = $botChoice;
    $state['duel']++;

    if ($state['duel_wins_current_manche']['player'] >= 3 || $state['duel_wins_current_manche']['bot'] >= 3) {
        $state['manche_wins'][$state['duel_wins_current_manche']['player'] > $state['duel_wins_current_manche']['bot'] ? 'player' : 'bot']++;
        $state['duel_wins_current_manche'] = ['player' => 0, 'bot' => 0];
        $state['used_player'] = []; $state['used_bot'] = [];
        $state['manche']++; $state['duel'] = 1;
    }

    $finished = ($state['manche_wins']['player'] >= 2 || $state['manche_wins']['bot'] >= 2);
    if ($finished) {
        $win = ($state['manche_wins']['player'] >= 2) ? 'player' : 'bot';
        $pUpd = $pdo->prepare('UPDATE PARTIE SET nom_vainqueur = :w WHERE id_partie = :p');
        $pUpd->execute([':w' => $win, ':p' => $partieId]);
        
        $sqlStat = ($win === 'player') ? "nb_parties_gagnees = nb_parties_gagnees + 1, solde_monnaie = solde_monnaie + 100" : "nb_parties_perdues = nb_parties_perdues + 1";
        $pdo->prepare("UPDATE JOUEUR SET $sqlStat WHERE no_joueur = (SELECT no_joueur FROM JOUE WHERE no_partie = :p)")->execute([':p' => $partieId]);
    }

    return ['winner' => $winner, 'pval' => $pval, 'bval' => $bval, 'player_card' => $pc, 'bot_card' => $bc, 'finished' => $finished];
}

function initGameView(PDO $pdo, int $partieId): array {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);
    $result = ['joue' => null, 'playerDeck' => [], 'botDeck' => [], 'error' => null, 'lastDuel' => null];

    $stmt = $pdo->prepare('SELECT * FROM JOUE WHERE no_partie = :p LIMIT 1');
    $stmt->execute([':p' => $partieId]);
    $joue = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$joue) { $result['error'] = 'Partie introuvable.'; return $result; }
    $result['joue'] = $joue;

    $cols = detectCardColumns($pdo);
    foreach ($cols['player'] as $c) { if (!empty($joue[$c])) $result['playerDeck'][] = (int)$joue[$c]; }
    foreach ($cols['bot'] as $c) { if (!empty($joue[$c])) $result['botDeck'][] = (int)$joue[$c]; }

    if (!isset($_SESSION['game'][$partieId])) {
        $_SESSION['game'][$partieId] = [
            'manche' => 1, 'duel' => 1, 'manche_wins' => ['player' => 0, 'bot' => 0],
            'duel_wins_current_manche' => ['player' => 0, 'bot' => 0],
            'used_player' => [], 'used_bot' => [], 'current_attr' => null
        ];
    }
    $state = &$_SESSION['game'][$partieId];

    $attrs = ['pts_attaque','pts_agilite','pts_intelligence','pts_endurance'];
    if (empty($state['current_attr'])) { $state['current_attr'] = $attrs[array_rand($attrs)]; }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['choose_card'])) {
        $chosen = (int)$_POST['choose_card'];
        
        $attrDuDuel = $state['current_attr'];

        if (in_array($chosen, $state['used_player'], true)) {
            $result['error'] = 'Carte déjà utilisée.';
        } else {
            $availableBot = array_values(array_diff($result['botDeck'], $state['used_bot']));
            $botId = (int)($joue['no_bot'] ?? 0);
            $botChoice = null;

            if (!empty($availableBot)) {
                if ($botId >= 2) { 
                    $placeholders = implode(',', array_fill(0, count($availableBot), '?'));
                    $sV = $pdo->prepare("SELECT no_carte, $attrDuDuel AS val FROM CARTE WHERE no_carte IN ($placeholders)");
                    $sV->execute($availableBot);
                    $vals = $sV->fetchAll(PDO::FETCH_KEY_PAIR);
                    if ($botId === 2) { arsort($vals); } else { asort($vals); }
                    $botChoice = key($vals);
                } else { $botChoice = $availableBot[array_rand($availableBot)]; }
            }

            if ($botChoice) {
                $res = processDuel($pdo, $partieId, $state, $chosen, $botChoice, $attrDuDuel);
                
                $state['current_attr'] = $attrs[array_rand($attrs)];

                $result['lastDuel'] = array_merge($res, ['attr' => $attrDuDuel]);

                if (!empty($res['finished'])) {
                    $state['finished'] = true;
                    header('Location: ' . ($state['manche_wins']['player'] >= 2 ? 'victoire.php' : 'defaite.php'));
                    exit;
                }
            }
        }
    }
    return $result;
}

function creerPartie(PDO $pdo, int $idJoueur, int $idBot, string $modeJeu, string $modaliteCartes, array $cartesChoisies = []) {
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO PARTIE (date_partie, mode_de_jeu, modalite_choix_carte, nom_vainqueur) VALUES (CURRENT_DATE(), :mode, :modalite, '')");
        $stmt->execute([':mode' => $modeJeu, ':modalite' => $modaliteCartes]);
        $idPartie = $pdo->lastInsertId();

        $cols = detectCardColumns($pdo);
        $cards = array_values($cartesChoisies);
        $params = [':p0' => $idPartie, ':p1' => $idJoueur, ':p2' => $idBot];
        for ($i = 0; $i < 5; $i++) { $params[':p' . (3 + $i)] = isset($cards[$i]) ? (int)$cards[$i] : null; }

        $sqlJoue = sprintf("INSERT INTO JOUE (no_partie, no_joueur, no_bot, %s) VALUES (:p0, :p1, :p2, :p3, :p4, :p5, :p6, :p7)", implode(', ', $cols['player']));
        $pdo->prepare($sqlJoue)->execute($params);

        assignBotCards($pdo, (int)$idPartie, (int)$idJoueur);

        for ($m = 1; $m <= 3; $m++) {
            $pdo->prepare("INSERT INTO MANCHE (no_manche, id_partie) VALUES (?, ?)")->execute([$m, $idPartie]);
            $idM = $pdo->lastInsertId();
            for ($d = 1; $d <= 5; $d++) { $pdo->prepare("INSERT INTO DUEL (no_duel, score_joueur, score_bot, id_manche) VALUES (?, 0, 0, ?)")->execute([$d, $idM]); }
        }
        $pdo->commit();
        return ['id_partie' => $idPartie];
    } catch (Exception $e) { $pdo->rollBack(); throw $e; }
}