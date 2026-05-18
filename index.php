<?php
require_once 'fonctions.php';

$messageErreur = "";
$recherche = isset($_GET['search']) ? $_GET['search'] : "";

// Gestion de l'ajout d'un livre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter') {
    $validation = validerDonneesLivre($_POST['titre'], $_POST['auteur'], $_POST['annee']);
    if ($validation === true) {
        ajouterLivre($_POST['titre'], $_POST['auteur'], $_POST['annee']);
        header('Location: index.php'); // Redirection pour éviter la soumission multiple
        exit;
    } else {
        $messageErreur = $validation;
    }
}

// Gestion du changement de statut (emprunté/disponible)
if (isset($_GET['action']) && $_GET['action'] === 'toggle' && isset($_GET['id'])) {
    basculerStatutLivre((int)$_GET['id']);
    header('Location: index.php' . (!empty($recherche) ? "?search=" . urlencode($recherche) : ""));
    exit;
}

// Gestion de la suppression d'un livre
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    supprimerLivre((int)$_GET['id']);
    header('Location: index.php' . (!empty($recherche) ? "?search=" . urlencode($recherche) : ""));
    exit;
}

// Récupération des livres à afficher depuis MariaDB
$livres = obtenirLivres($recherche);
// Récupération des statistiques (total, disponibles, empruntés)
$stats = obtenirStats();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mini Gestionnaire de Bibliothèque</title>
    <link rel="stylesheet" href="./Bootsrap/bootstrap-5.3.8-dist/css/bootstrap.min.css">
    <style>
        body {
            min-height: 100vh;
            background: url('images/background.jpg') center/cover no-repeat fixed;
            position: relative;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body::before {
            content: "";
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.12);
            backdrop-filter: blur(2px);
            z-index: 0;
        }
        .page-content {
            position: relative;
            z-index: 1;
            max-width: 1180px;
            margin: 2rem auto 3rem;
            background: rgba(255,255,255,0.76);
            border-radius: 24px;
            box-shadow: 0 22px 60px rgba(0,0,0,0.22);
            padding: 2.5rem;
        }
        .main-title {
            letter-spacing: 0.02em;
            font-weight: 700;
        }
        .stats-card {
            border: none;
            border-radius: 18px;
            min-height: 90px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 18px 40px rgba(0,0,0,0.14);
        }
        .search-panel {
            border: none;
            border-radius: 18px;
            background: rgba(255,255,255,0.96);
            box-shadow: 0 18px 40px rgba(0,0,0,0.08);
        }
        .search-panel .form-control {
            border-radius: 0.75rem;
            min-height: 56px;
        }
        .table-responsive {
            border-radius: 18px;
            overflow: hidden;
        }
        .table thead th {
            border-bottom: 2px solid rgba(0,0,0,0.08);
            background-color: #202529;
            color: #fff;
        }
        .table tbody tr:hover {
            background: rgba(0,0,0,0.04);
        }
        .card.shadow-sm {
            box-shadow: 0 10px 24px rgba(0,0,0,0.1) !important;
            background: rgba(255,255,255,0.95);
        }
        .btn {
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .btn:hover {
            transform: translateY(-1px);
        }
        .badge {
            font-size: 0.9rem;
        }
        @media (max-width: 576px) {
            .page-content { margin: 1rem 0 1.5rem; padding: 1.25rem; }
            .stats-card { min-height: auto; }
        }
    </style>
</head>
<body>

<div class="container py-5 page-content">
    <h1 class="text-center mb-4 main-title">📚 Mini Gestionnaire de Bibliothèque</h1>

    <?php if (!empty($messageErreur)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($messageErreur) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Formulaire d'ajout -->
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">Ajouter un livre</div>
                <div class="card-body">
                    <form action="index.php" method="POST">
                        <input type="hidden" name="action" value="ajouter">
                        <div class="mb-3">
                            <label class="form-label">Titre</label>
                            <input type="text" name="titre" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Auteur</label>
                            <input type="text" name="auteur" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Année de publication</label>
                            <input type="number" name="annee" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Enregistrer</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Section Liste et Recherche -->
        <div class="col-md-8">
            <!-- Stat cards: total / disponibles / empruntés -->
            <div class="row mb-2">
                <div class="col-sm-4">
                    <div class="card stats-card text-white bg-primary shadow-sm">
                        <div class="card-body py-1">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="small">Total de livres</div>
                                    <div class="fs-4 fw-bold"><?= (int)$stats['total'] ?></div>
                                </div>
                                <div class="ms-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" class="bi bi-book" viewBox="0 0 16 16">
                                      <path d="M1 2.828c.885-.37 2.154-.828 4-.828 1.847 0 3.115.458 4 .828V14c-.885-.37-2.153-.828-4-.828-1.846 0-3.115.458-4 .828V2.828z"/>
                                      <path d="M14 2.5V13c-1-.5-2.5-.5-4-.5s-3 .0-4 .5V2.5c1-.5 2.5-.5 4-.5s3 0 4 .5z"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="card stats-card text-white bg-success shadow-sm">
                        <div class="card-body py-1">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="small">Disponibles</div>
                                    <div class="fs-4 fw-bold"><?= (int)$stats['disponibles'] ?></div>
                                </div>
                                <div class="ms-2">
                                    <span class="badge bg-light text-success">✓</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="card stats-card text-white bg-danger shadow-sm">
                        <div class="card-body py-1">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="small">Empruntés</div>
                                    <div class="fs-4 fw-bold"><?= (int)$stats['empruntes'] ?></div>
                                </div>
                                <div class="ms-2">
                                    <span class="badge bg-light text-danger">−</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card mb-4 shadow-sm search-panel">
                <div class="card-body">
                    <form action="index.php" method="GET" class="row g-2 align-items-center">
                        <div class="col">
                            <input type="text" name="search" class="form-control" placeholder="Rechercher un livre par titre..." value="<?= htmlspecialchars($recherche) ?>">
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-secondary">Rechercher</button>
                            <?php if (!empty($recherche)): ?>
                                <a href="index.php" class="btn btn-outline-danger">Annuler</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Titre</th>
                                <th>Auteur</th>
                                <th>Année</th>
                                <th>Statut</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($livres)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-3 text-muted">Aucun livre trouvé.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($livres as $livre): 
                                    $idReel = $livre['id']; // ID unique de la base de données
                                ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($livre['titre']) ?></strong></td>
                                        <td><?= htmlspecialchars($livre['auteur']) ?></td>
                                        <td><?= (int)$livre['annee'] ?></td>
                                        <td>
                                            <?php if ($livre['disponible']): ?>
                                                <span class="badge bg-success">Disponible</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Emprunté</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="index.php?action=toggle&id=<?= $idReel ?><?= !empty($recherche) ? '&search='.urlencode($recherche) : '' ?>" 
                                               class="btn btn-sm <?= $livre['disponible'] ? 'btn-outline-warning' : 'btn-outline-success' ?> me-1">
                                                <?= $livre['disponible'] ? 'Marquer emprunté' : 'Rendre disponible' ?>
                                            </a>
                                            
                                            <a href="index.php?action=delete&id=<?= $idReel ?><?= !empty($recherche) ? '&search='.urlencode($recherche) : '' ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               onclick="return confirm('Voulez-vous vraiment supprimer ce livre ?');" 
                                               title="Supprimer le livre">
                                                🗑️
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="js/bootstrap.bundle.min.js"></script>
</body>
</html>