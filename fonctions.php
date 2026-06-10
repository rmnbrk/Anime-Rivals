<?php

if (!function_exists('h')) {
    function h($v) {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }
}

function pct1000($v) {
    $v = (int)$v;
    $pourcentage = ($v / 1000) * 100;
    return max(0, min(100, $pourcentage)) . '%';
}

function getCardImage($nom) {
    $basePath = "images_personnages/" . $nom;
    $extensions = ['.png', '.jpg', '.jpeg', '.webp'];
    foreach ($extensions as $ext) {
        if (file_exists($basePath . $ext)) return $basePath . $ext;
    }
    return "images_personnages/default.png";
}

function getAllCards(array $filters = [], $idJoueur = null) {
    global $pdo;
    $sql = "SELECT * FROM CARTE WHERE 1 ";
    $params = [];

    if (!empty($filters['univers'])) {
        $sql .= " AND nom_manga = :univers ";
        $params['univers'] = $filters['univers'];
    }

    if (!empty($filters['rarete'])) {
        $sql .= " AND rarete_carte = :rarete ";
        $params['rarete'] = $filters['rarete'];
    }

    if (!empty($filters['pos']) && $idJoueur) {
        if ($filters['pos'] === 'p') {
            $sql .= " AND no_carte IN (SELECT no_carte FROM POSSEDE WHERE no_joueur = :idJ) ";
        } elseif ($filters['pos'] === 'np') {
            $sql .= " AND no_carte NOT IN (SELECT no_carte FROM POSSEDE WHERE no_joueur = :idJ) ";
        }
        $params['idJ'] = $idJoueur;
    }

    if (!empty($filters['order'])) {
        $orderMap = [
            'attaque'      => 'pts_attaque',
            'agilite'      => 'pts_agilite',
            'intelligence' => 'pts_intelligence',
            'endurance'    => 'pts_endurance'
        ];
        $col = $orderMap[$filters['order']] ?? null;
        if ($col) $sql .= " ORDER BY $col DESC ";
    }
    else{
		  $sql .="ORDER BY FIELD(rarete_carte, 'commun', 'rare', 'epique', 'legendaire')";
		}

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getAllUnivers($conn) {
    return $conn->query("SELECT DISTINCT nom_manga FROM CARTE ORDER BY nom_manga ASC")->fetchAll(PDO::FETCH_COLUMN);
}

function possession(PDO $pdo, $idJoueur, $no_carte): bool {
    if (!$idJoueur) return false;
    $sql = "SELECT 1 FROM POSSEDE WHERE no_joueur = ? AND no_carte = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$idJoueur, $no_carte]);
    return (bool) $stmt->fetchColumn();
}

function getSoldeJoueur(PDO $pdo, int $idJoueur): float {
    $stmt = $pdo->prepare('SELECT solde_monnaie FROM JOUEUR WHERE no_joueur = ? LIMIT 1');
    $stmt->execute([$idJoueur]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    return $res ? (float)$res['solde_monnaie'] : 0.0;
}

function achatCarte(PDO $pdo, int $noCarte, int $idJoueur) {
    try {
        if (possession($pdo, $idJoueur, $noCarte)) {
            return ['success' => false, 'message' => "Vous possédez déjà cette carte."];
        }

        $stmt = $pdo->prepare('SELECT prix_carte FROM CARTE WHERE no_carte = ?');
        $stmt->execute([$noCarte]);
        $carte = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$carte) return ['success' => false, 'message' => "Carte introuvable."];

        $prix = (float)$carte['prix_carte'];
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT solde_monnaie FROM JOUEUR WHERE no_joueur = ? FOR UPDATE');
        $stmt->execute([$idJoueur]);
        $solde = (float)$stmt->fetchColumn();

        if ($solde < $prix) {
            $pdo->rollBack();
            return ['success' => false, 'message' => "Solde insuffisant."];
        }

        $pdo->prepare('INSERT INTO POSSEDE (no_carte, no_joueur) VALUES (?, ?)')->execute([$noCarte, $idJoueur]);
        $pdo->prepare('UPDATE JOUEUR SET solde_monnaie = solde_monnaie - ? WHERE no_joueur = ?')->execute([$prix, $idJoueur]);
        
        $pdo->commit();
        return ['success' => true, 'message' => "Achat effectué avec succès."];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['success' => false, 'message' => "Erreur : " . $e->getMessage()];
    }
}

function recupererInfosJoueur($identifiant, $pdo) {
    $stmt = $pdo->prepare("SELECT no_joueur, nom_joueur, bio_joueur, nb_parties_gagnees, nb_parties_perdues, solde_monnaie FROM JOUEUR WHERE nom_joueur = :id OR email = :id");
    $stmt->execute(['id' => $identifiant]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    return $res ?: null;
}

function checkNumberDecksPlayer($pdo, $idJ) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM DECK WHERE no_joueur = ?");
    $s->execute([$idJ]);
    return (int)$s->fetchColumn();
}

function saveDeck($pdo, $idJ, $nom, $cards) {
    if(checkNumberDecksPlayer($pdo, $idJ) >= 10) return ['success'=>false, 'message'=>'Limite de 10 decks !'];
    $id = (int)$pdo->query("SELECT COALESCE(MAX(no_deck),0)+1 FROM DECK")->fetchColumn();
    $sql = "INSERT INTO DECK (no_deck, nom_deck, no_carte_1, no_carte_2, no_carte_3, no_carte_4, no_carte_5, no_joueur) VALUES (?,?,?,?,?,?,?,?)";
    $pdo->prepare($sql)->execute([$id, $nom, $cards[0], $cards[1], $cards[2], $cards[3], $cards[4], $idJ]);
    return ['success'=>true, 'message'=>'Deck enregistré !'];
}

function convertirCartes(PDO $pdo, int $idJoueur, array $cartesIds): array {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM POSSEDE WHERE no_joueur = ?");
    $stmt->execute([$idJoueur]);

    if ((int)$stmt->fetchColumn() < 6) {
        return ['success' => false, 'message' => 'Il vous faut au moins 6 cartes au total pour sacrifier des doublons.'];
    }

    try {
        $pdo->beginTransaction();
        $placeholders = implode(',', array_fill(0, count($cartesIds), '?'));
        
        $stmt = $pdo->prepare("SELECT c.no_carte, c.rarete_carte FROM CARTE c JOIN POSSEDE p ON c.no_carte = p.no_carte WHERE p.no_joueur = ? AND c.no_carte IN ($placeholders)");
        $stmt->execute(array_merge([$idJoueur], $cartesIds));
        $cartes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($cartes) !== 2 || $cartes[0]['rarete_carte'] !== $cartes[1]['rarete_carte']) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Sélection invalide ou raretés différentes.'];
        }

        $r_cible = match ($cartes[0]['rarete_carte']) {
            'Commune' => 'Rare', 
            'Rare' => 'Épique', 
            'Épique' => 'Légendaire', 
            default => null
        };

        if (!$r_cible) { 
            $pdo->rollBack(); 
            return ['success' => false, 'message' => 'Conversion impossible.']; 
        }

        $stmt = $pdo->prepare("SELECT * FROM CARTE WHERE rarete_carte = ? AND no_carte NOT IN (SELECT no_carte FROM POSSEDE WHERE no_joueur = ?) ORDER BY RAND() LIMIT 1");
        $stmt->execute([$r_cible, $idJoueur]);
        $nouvelle = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$nouvelle) { 
            $pdo->rollBack(); 
            return ['success' => false, 'message' => "Toutes les cartes du rang $r_cible sont déjà possédées."]; 
        }

        $sqlDeck = "DELETE FROM DECK WHERE no_joueur = ? AND (
                    no_carte_1 IN ($placeholders) OR 
                    no_carte_2 IN ($placeholders) OR 
                    no_carte_3 IN ($placeholders) OR 
                    no_carte_4 IN ($placeholders) OR 
                    no_carte_5 IN ($placeholders))";
        
        $stmtDeck = $pdo->prepare($sqlDeck);
        $paramsDeck = array_merge([$idJoueur], $cartesIds, $cartesIds, $cartesIds, $cartesIds, $cartesIds);
        $stmtDeck->execute($paramsDeck);

        $pdo->prepare("DELETE FROM POSSEDE WHERE no_joueur = ? AND no_carte IN ($placeholders)")->execute(array_merge([$idJoueur], $cartesIds));
        $pdo->prepare("INSERT INTO POSSEDE (no_carte, no_joueur) VALUES (?, ?)")->execute([$nouvelle['no_carte'], $idJoueur]);

        $pdo->commit();
        return ['success' => true, 'message' => "Obtenu : {$nouvelle['nom_carte']} ({$nouvelle['rarete_carte']}). Vos anciens decks invalides ont été supprimés."];
        
    } catch (Exception $e) { 
        if ($pdo->inTransaction()) $pdo->rollBack(); 
        return ['success' => false, 'message' => $e->getMessage()]; 
    }
}

function verifierConnexion(PDO $pdo, string $identifiant, string $password) {
    $pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_LOWER);

    try {
        $stmt = $pdo->prepare("SELECT * FROM JOUEUR WHERE nom_joueur = :id OR email = :id LIMIT 1");
        $stmt->execute(['id' => $identifiant]);
        $joueur = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($joueur) {
            if ($password === $joueur['mot_de_passe']) {
                return $joueur;
            }
            if (password_verify($password, $joueur['mot_de_passe'])) {
                return $joueur;
            }
        }
    } catch (Exception $e) {
        error_log("Erreur SQL Connexion : " . $e->getMessage());
    }

    return false;
}
?>