<?php
// Connexion à la base de données MariaDB via PDO
function connexionDB() {
    $host = 'localhost';
    $dbname = 'bibliotheque';
    $username = 'root'; // À modifier selon votre configuration
    $password = '';     // À modifier selon votre configuration

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        die("Erreur de connexion à la base de données : " . $e->getMessage());
    }
}

// 2. Validation des entrées
function validerDonneesLivre($titre, $auteur, $annee) {
    if (empty(trim($titre)) || empty(trim($auteur)) || empty($annee)) {
        return "Tous les champs sont obligatoires.";
    }
    if (!is_numeric($annee) || $annee > date('Y')) {
        return "L'année de publication n'est pas valide.";
    }
    return true;
}

// 3. Ajouter un livre (Insertion SQL)
function ajouterLivre($titre, $auteur, $annee) {
    $pdo = connexionDB();
    $sql = "INSERT INTO livres (titre, auteur, annee, disponible) VALUES (:titre, :auteur, :annee, 1)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'titre'  => trim($titre),
        'auteur' => trim($auteur),
        'annee'  => (int)$annee
    ]);
}

// 4. Récupérer et lister les livres (Sélection SQL avec ou sans filtre)
function obtenirLivres($recherche = "") {
    $pdo = connexionDB();
    
    if (empty(trim($recherche))) {
        $sql = "SELECT * FROM livres ORDER BY id DESC";
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll();
    }
    
    // Recherche par titre avec clause LIKE
    $sql = "SELECT * FROM livres WHERE titre LIKE :recherche ORDER BY id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['recherche' => '%' . $recherche . '%']);
    return $stmt->fetchAll();
}

// 5. Marquer comme emprunté / disponible (Inversion du statut en SQL)
function basculerStatutLivre($id) {
    $pdo = connexionDB();
    // On récupère le statut actuel pour l'inverser
    $sqlSelect = "SELECT disponible FROM livres WHERE id = :id";
    $stmtSelect = $pdo->prepare($sqlSelect);
    $stmtSelect->execute(['id' => $id]);
    $livre = $stmtSelect->fetch();

    if ($livre) {
        $nouveauStatut = $livre['disponible'] ? 0 : 1;
        $sqlUpdate = "UPDATE livres SET disponible = :statut WHERE id = :id";
        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([
            'statut' => $nouveauStatut,
            'id'     => $id
        ]);
    }
}

// 6. Supprimer un livre de la bibliothèque (Suppression SQL)
function supprimerLivre($id) {
    $pdo = connexionDB();
    $sql = "DELETE FROM livres WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
}

// 7. Obtenir des statistiques simples : total, disponibles, empruntes
function obtenirStats() {
    $pdo = connexionDB();
    $sql = "SELECT COUNT(*) AS total, COALESCE(SUM(disponible),0) AS disponibles FROM livres";
    $stmt = $pdo->query($sql);
    $row = $stmt->fetch();

    $total = isset($row['total']) ? (int)$row['total'] : 0;
    $disponibles = isset($row['disponibles']) ? (int)$row['disponibles'] : 0;
    $empruntes = $total - $disponibles;

    return [
        'total' => $total,
        'disponibles' => $disponibles,
        'empruntes' => $empruntes
    ];
}
?>