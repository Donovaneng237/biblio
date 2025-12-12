<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Catalogue - Détails d'un livre
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Détails du livre</h1>
        <a href="/papyrus/public/index.php?page=catalog" class="btn btn-secondary">
            <ion-icon name="arrow-back"></ion-icon>
            Retour au catalogue
        </a>
    </div>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <?php if (!empty($book['image_couverture'])): ?>
                        <img src="/papyrus/public/uploads/covers/<?= htmlspecialchars($book['image_couverture']) ?>" 
                             alt="Couverture de <?= htmlspecialchars($book['titre']) ?>"
                             class="img-fluid rounded mb-3"
                             style="max-height: 300px;">
                    <?php else: ?>
                        <div class="bg-light rounded d-flex align-items-center justify-content-center mb-3" 
                             style="height: 300px;">
                            <ion-icon name="book" style="font-size: 5rem; color: var(--text-gray);"></ion-icon>
                        </div>
                    <?php endif; ?>
                    
                    <h5 class="card-title"><?= htmlspecialchars($book['titre']) ?></h5>
                    <p class="text-muted">par <?= htmlspecialchars($book['auteur']) ?></p>
                    
                    <div class="d-grid gap-2">
                        <?php if ($book['type_ressource'] === 'physique'): ?>
                            <button class="btn btn-primary" disabled>
                                <ion-icon name="library"></ion-icon>
                                Ressource physique
                            </button>
                        <?php elseif ($book['type_ressource'] === 'numerique' && !empty($book['fichier_pdf'])): ?>
                            <a href="/papyrus/public/index.php?page=catalog&action=download&id=<?= $book['id'] ?>" 
                               class="btn btn-success">
                                <ion-icon name="download"></ion-icon>
                                Télécharger le PDF
                            </a>
                        <?php else: ?>
                            <button class="btn btn-secondary" disabled>
                                <ion-icon name="ban"></ion-icon>
                                Non disponible
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title"><?= htmlspecialchars($book['titre']) ?></h3>
                    <p class="lead">par <?= htmlspecialchars($book['auteur']) ?></p>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6><ion-icon name="pricetag"></ion-icon> Catégorie</h6>
                            <p><?= htmlspecialchars($book['categorie'] ?? 'Non spécifiée') ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6><ion-icon name="document-text"></ion-icon> Type de ressource</h6>
                            <p>
                                <span class="badge bg-<?= $book['type_ressource'] === 'physique' ? 'primary' : 'success' ?>">
                                    <?= $book['type_ressource'] === 'physique' ? 'Physique' : 'Numérique' ?>
                                </span>
                            </p>
                        </div>
                    </div>
                    
                    <h6><ion-icon name="information-circle"></ion-icon> Description</h6>
                    <p><?= nl2br(htmlspecialchars($book['description'] ?? 'Aucune description disponible.')) ?></p>
                    
                    <hr>
                    
                    <h6><ion-icon name="calendar"></ion-icon> Informations</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>ISBN:</strong> <?= htmlspecialchars($book['isbn'] ?? 'N/A') ?></p>
                            <p><strong>Date de publication:</strong> <?= htmlspecialchars($book['date_publication'] ?? 'N/A') ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Éditeur:</strong> <?= htmlspecialchars($book['editeur'] ?? 'N/A') ?></p>
                            <p><strong>Nombre de pages:</strong> <?= htmlspecialchars($book['nombre_pages'] ?? 'N/A') ?></p>
                        </div>
                    </div>
                    
                    <?php if ($book['type_ressource'] === 'physique' && !empty($exemplaires)): ?>
                        <hr>
                        <h6><ion-icon name="copy"></ion-icon> Exemplaires disponibles</h6>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Code-barre</th>
                                        <th>Statut</th>
                                        <th>Date d'acquisition</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($exemplaires as $exemplaire): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($exemplaire['code_barre']) ?></td>
                                            <td>
                                                    <?php
                                                    $statut_mappings = $statut_mappings ?? [];
                                                    $statutKey = strtolower(trim($exemplaire['statut'] ?? ''));
                                                    $statutConfig = $statut_mappings[$statutKey] ?? null;
                                                    $statutClass = $statutConfig['class'] ?? ($statutKey === 'disponible' ? 'success' : 'secondary');
                                                    $statutLabel = $statutConfig['label'] ?? ucfirst($exemplaire['statut']);
                                                    ?>
                                                    <span class="badge bg-<?= $statutClass ?>">
                                                        <?= htmlspecialchars($statutLabel) ?>
                                                    </span>
                                            </td>
                                            <td><?= date('d/m/Y', strtotime($exemplaire['date_acquisition'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>