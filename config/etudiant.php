<?php
declare(strict_types=1);

/**
 * Point d'entrée historique de l'espace étudiant (liens du site public, connexion).
 * L'espace est désormais réparti sur trois pages : mon-profil.php, mes-cours.php et
 * emploi-du-temps.php. Cette page conserve l'adresse existante : elle redirige vers le profil
 * (ou vers la connexion si la session n'est pas celle d'un étudiant), et garde la déconnexion
 * par formulaire POST pour les anciens écrans.
 */
require_once __DIR__ . '/includes/role-guard.php';
hemip_start_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'deconnexion') {
    header('Location: deconnexion.php');
    exit;
}

header('Location: ' . (!empty($_SESSION['etudiant_connecte']) ? 'mon-profil.php' : 'login.php'));
exit;
