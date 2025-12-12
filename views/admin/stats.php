<?php
/**
 * PAPYRUS - Système de Gestion de Bibliothèque IUC
 * Vue Statistiques - Tableau de bord administrateur
 *
 * @author Lead Developer - Papyrus Team
 * @version 1.0
 * @since 2024-01-26
 */
?>
<div class="container-fluid">
    <h1>Statistiques</h1>
    
    <!-- Cartes de statistiques -->
    <div class="row g-4 mb-4">
        <!-- Statistiques des livres -->
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Livres</h5>
                            <h2><?= $book_stats['total_livres'] ?? 0 ?></h2>
                        </div>
                        <ion-icon name="book" style="font-size: 2rem;"></ion-icon>
                    </div>
                    <div class="mt-2">
                        <small>
                            <ion-icon name="file-tray-full"></ion-icon>
                            Physiques: <?= $book_stats['livres_physiques'] ?? 0 ?>
                        </small>
                    </div>
                    <div>
                        <small>
                            <ion-icon name="globe"></ion-icon>
                            Numériques: <?= $book_stats['livres_numeriques'] ?? 0 ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistiques des exemplaires -->
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Exemplaires</h5>
                            <h2><?= $book_stats['total_exemplaires'] ?? 0 ?></h2>
                        </div>
                        <ion-icon name="copy" style="font-size: 2rem;"></ion-icon>
                    </div>
                    <div class="mt-2">
                        <small>
                            <ion-icon name="checkmark-circle"></ion-icon>
                            Disponibles: <?= $book_stats['exemplaires_disponibles'] ?? 0 ?>
                        </small>
                    </div>
                    <div>
                        <small>
                            <ion-icon name="close-circle"></ion-icon>
                            Empruntés: <?= $book_stats['exemplaires_empruntes'] ?? 0 ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistiques des emprunts -->
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Emprunts</h5>
                            <h2><?= $loan_stats['total_emprunts'] ?? 0 ?></h2>
                        </div>
                        <ion-icon name="swap-horizontal" style="font-size: 2rem;"></ion-icon>
                    </div>
                    <div class="mt-2">
                        <small>
                            <ion-icon name="time"></ion-icon>
                            Actifs: <?= $loan_stats['emprunts_actifs'] ?? 0 ?>
                        </small>
                    </div>
                    <div>
                        <small>
                            <ion-icon name="calendar"></ion-icon>
                            Aujourd'hui: <?= $loan_stats['emprunts_aujourd_hui'] ?? 0 ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistiques des utilisateurs -->
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Utilisateurs</h5>
                            <h2><?= $user_stats['total_users'] ?? 0 ?></h2>
                        </div>
                        <ion-icon name="people" style="font-size: 2rem;"></ion-icon>
                    </div>
                    <div class="mt-2">
                        <small>
                            <ion-icon name="school"></ion-icon>
                            Étudiants: <?= $user_stats['total_etudiants'] ?? 0 ?>
                        </small>
                    </div>
                    <div>
                        <small>
                            <ion-icon name="briefcase"></ion-icon>
                            Enseignants: <?= $user_stats['total_enseignants'] ?? 0 ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Graphiques et données supplémentaires -->
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Activité récente</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Connexions aujourd'hui</h6>
                            <p class="fs-4"><?= $connection_stats['connexions_aujourd_hui'] ?? 0 ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Échecs de connexion</h6>
                            <p class="fs-4"><?= $connection_stats['echecs_aujourd_hui'] ?? 0 ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informations système</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled">
                        <li><strong>Version :</strong> Papyrus IUC 1.0</li>
                        <li><strong>Base de données :</strong> MySQL</li>
                        <li><strong>Statut :</strong> Opérationnel</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>