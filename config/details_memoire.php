<?php
/* =========================================================
   DÉTAILS D'UN MÉMOIRE - HEMIP
   Fiche publique de présentation d'un mémoire
   ========================================================= */

if (!function_exists('asset')) {
    function asset($p) {
        $f = __DIR__ . '/' . $p;
        return $p . '?v=' . (is_file($f) ? filemtime($f) : '1');
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Vérification des sessions existantes */
$adminConnecte = isset($_SESSION['admin_connecte'])
    && $_SESSION['admin_connecte'] === true;

$etudiantConnecte = isset($_SESSION['etudiant_connecte'])
    && $_SESSION['etudiant_connecte'] === true;

require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/includes/bibliotheque.php';

/* Identifiant du mémoire transmis par le catalogue */
$memoireId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

/* Un mémoire non publié n'est visible que par le SuperAdmin (aperçu) */
$memoire = null;
$apercu = false;
try {
    $memoire = biblio_trouver($connexion, $memoireId);
    if ($memoire !== null && $memoire['statut'] !== 'Publié') {
        $apercu = biblio_superadmin_connecte($connexion);
        if (!$apercu) {
            $memoire = null;
        }
    }
} catch (Throwable $e) {
    $memoire = null;
}
if ($memoire === null) {
    http_response_code(404);
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

    <title><?= $memoire ? biblio_h($memoire['titre']) . ' | HEMIP' : 'Mémoire introuvable | HEMIP' ?></title>

    <meta name="description" content="Découvrez les informations détaillées des mémoires publiés par l'Institut HEMIP.">
    <meta name="theme-color" content="#23a8eb">

    <!-- Icônes Remix -->
    <link href="<?= asset('assets/vendor/remixicon/remixicon.css') ?>" rel="stylesheet">

    <!-- Feuilles de style communes HEMIP -->
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/pwa.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/hemip-theme.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">

    <!-- Style propre aux détails -->
    <link rel="stylesheet" href="<?= asset('assets/css/details_memoire.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/bibliotheque-data.css') ?>">

    <link rel="icon" type="image/png" href="assets/icons/hemip-192.png">
</head>

<body>

<!-- =====================================================
     EN-TÊTE ET NAVIGATION HEMIP
     ===================================================== -->

<header class="header">

    <nav class="navbar">

        <a href="index.php" class="logo">
            <img src="assets/img/logo-hemip.jpg" alt="Logo HEMIP">
            <span>HEMIP</span>
        </a>

        <button
            class="menu-btn"
            id="menu-btn"
            type="button"
            aria-label="Ouvrir le menu de navigation"
            aria-expanded="false"
            aria-controls="nav-list"
        >
            <span aria-hidden="true">☰</span>
        </button>

        <ul class="nav-list" id="nav-list">

            <li><a href="index.php">Accueil</a></li>
            <li><a href="index.php#formations">Formations</a></li>
            <li><a href="inscription.php">Inscription</a></li>
            <li><a href="actualite.php">Actualités</a></li>

            <li>
                <a href="bibliotheque.php" aria-current="page">
                    Bibliothèque
                </a>
            </li>

            <li><a href="realisations.php">Nos réalisations</a></li>
            <li><a href="contact.php">Contact</a></li>
            <li><a href="faq.php">FAQ</a></li>
            <li><a href="a-propos.php">À propos</a></li>

            <?php if ($adminConnecte): ?>

                <li>
                    <a href="dashboard.php" title="Tableau de bord">
                        <i class="ri-dashboard-line"></i>
                    </a>
                </li>

                <li class="admin-status">
                    <i class="ri-admin-line"></i>
                    <span>Connecté</span>
                </li>

            <?php elseif ($etudiantConnecte): ?>

                <li>
                    <a href="etudiant.php" title="Mon espace étudiant">
                        <i class="ri-user-3-line"></i>
                    </a>
                </li>

                <li class="admin-status">
                    <i class="ri-user-line"></i>
                    <span>Connecté</span>
                </li>

            <?php else: ?>

                <li>
                    <a href="login.php" title="Connexion administrateur">
                        <i class="ri-admin-line"></i>
                    </a>
                </li>

            <?php endif; ?>

        </ul>

    </nav>

</header>


<!-- =====================================================
     CONTENU DE LA FICHE DU MÉMOIRE
     ===================================================== -->

<main class="details-memoire-page">

    <!-- Fil d'Ariane -->
    <div class="details-breadcrumb">

        <a href="bibliotheque.php">Bibliothèque</a>

        <i class="ri-arrow-right-s-line"></i>

        <a href="catalogue_memoires.php">Catalogue</a>

        <i class="ri-arrow-right-s-line"></i>

        <span>Détails du mémoire</span>

    </div>


    <!-- En-tête de la fiche -->
    <section class="details-hero">

        <div class="details-hero-content">

            <span class="details-eyebrow">
                <i class="ri-graduation-cap-line"></i>
                COLLECTION ACADÉMIQUE HEMIP
            </span>

            <h1>Fiche descriptive du mémoire</h1>

            <p>
                Découvrez les informations relatives à ce travail
                académique réalisé au sein de l'Institut HEMIP.
            </p>

        </div>

        <div class="details-hero-icon" aria-hidden="true">
            <i class="ri-book-open-line"></i>
        </div>

    </section>


    <!-- Informations détaillées -->
    <?php if ($memoire === null): ?>
    <section class="details-main">
        <a href="catalogue_memoires.php" class="details-back">
            <i class="ri-arrow-left-line"></i>
            Retour au catalogue
        </a>
        <div class="memoire-notfound">
            <i class="ri-file-warning-line" aria-hidden="true"></i>
            <h2>Mémoire introuvable</h2>
            <p>Ce mémoire n'existe pas ou n'est pas (ou plus) publié dans la bibliothèque.</p>
            <a href="catalogue_memoires.php" class="details-consult-button">
                <i class="ri-book-open-line"></i>
                Parcourir le catalogue
            </a>
        </div>
    </section>
    <?php else: ?>
    <section class="details-main">

        <a href="catalogue_memoires.php" class="details-back">
            <i class="ri-arrow-left-line"></i>
            Retour au catalogue
        </a>


        <div class="details-layout">

            <!-- Présentation principale -->
            <div class="details-content">

                <div class="details-document-card">

                    <div class="details-document-icon">
                        <i class="ri-file-text-line"></i>
                    </div>

                    <div class="details-document-heading">

                        <span class="details-document-label">
                            MÉMOIRE UNIVERSITAIRE
                        </span>

                        <h2><?= biblio_h($memoire['titre']) ?></h2>
                        <p>Par <?= biblio_h($memoire['auteur']) ?></p>

                    </div>

                    <span class="details-status<?= $apercu ? ' is-pending' : '' ?>">
                        <?php if ($apercu): ?>
                            <i class="ri-time-line"></i>
                            Aperçu : en attente de publication
                        <?php else: ?>
                            <i class="ri-checkbox-circle-line"></i>
                            Mémoire publié
                        <?php endif; ?>
                    </span>

                </div>


                <!-- Informations générales -->
                <div class="details-section">

                    <div class="details-section-heading">
                        <i class="ri-information-line"></i>
                        <h3>Informations générales</h3>
                    </div>

                    <div class="details-information-grid">

                        <div class="details-information-item">
                            <span>Auteur</span>
                            <strong><?= biblio_h($memoire['auteur']) ?></strong>
                        </div>

                        <div class="details-information-item">
                            <span>Filière</span>
                            <strong><?= biblio_h($memoire['nomFiliere'] ?? 'Autre filière') ?></strong>
                        </div>

                        <div class="details-information-item">
                            <span>Année académique</span>
                            <strong><?= biblio_h($memoire['annee_academique']) ?></strong>
                        </div>

                        <div class="details-information-item">
                            <span>Directeur de mémoire</span>
                            <strong><?= $memoire['directeur'] !== null && $memoire['directeur'] !== '' ? biblio_h($memoire['directeur']) : 'Non renseigné' ?></strong>
                        </div>

                        <div class="details-information-item">
                            <span>Date de publication</span>
                            <strong><?= $memoire['date_publication'] ? biblio_h(biblio_date_fr($memoire['date_publication'])) : 'Pas encore publié' ?></strong>
                        </div>

                        <div class="details-information-item">
                            <span>Type de document</span>
                            <strong>Mémoire de fin d'études</strong>
                        </div>

                    </div>

                </div>


                <!-- Résumé -->
                <div class="details-section">

                    <div class="details-section-heading">
                        <i class="ri-file-text-line"></i>
                        <h3>Résumé du mémoire</h3>
                    </div>

                    <p class="details-summary"><?= nl2br(biblio_h($memoire['resume'])) ?></p>

                </div>


                <!-- Mots-clés -->
                <div class="details-section">

                    <div class="details-section-heading">
                        <i class="ri-price-tag-3-line"></i>
                        <h3>Mots-clés</h3>
                    </div>

                    <?php $mots = biblio_mots_cles($memoire['mots_cles']); ?>
                    <?php if ($mots): ?>
                        <ul class="memoire-keywords">
                            <?php foreach ($mots as $mot): ?>
                                <li><?= biblio_h($mot) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="details-keywords-placeholder">Aucun mot-clé renseigné.</p>
                    <?php endif; ?>

                </div>

            </div>


            <!-- Colonne latérale -->
            <aside class="details-sidebar">

                <div class="details-illustration-card">
                    <img src="assets/img/livre2 (7).jpeg" alt="Livre académique" style="width: 100%; height: 160px; object-fit: cover; border-radius: 12px;">
                </div>

                <div class="details-action-card">

                    <div class="details-action-icon">
                        <i class="ri-book-2-line"></i>
                    </div>

                    <h3>Consulter le document</h3>

                    <p>
                        Accédez à la version numérique du mémoire
                        pour consulter son contenu.
                    </p>

                    <a
                        href="consulter_memoire.php?id=<?= (int) $memoire['id_memoire'] ?>"
                        class="details-consult-button"
                    >
                        <i class="ri-eye-line"></i>
                        Consulter le mémoire
                    </a>

                    <span class="details-pdf-note">
                        <i class="ri-file-pdf-2-line"></i>
                        Document au format PDF · <?= biblio_h(biblio_taille_lisible((int) $memoire['taille_pdf'])) ?>
                    </span>

                </div>


                <div class="details-help-card">

                    <i class="ri-information-line"></i>

                    <h4>À propos de la bibliothèque</h4>

                    <p>
                        Cette bibliothèque numérique rassemble les travaux
                        académiques validés et publiés par l'administration
                        de l'Institut HEMIP.
                    </p>

                    <a href="bibliotheque.php">
                        En savoir plus
                        <i class="ri-arrow-right-line"></i>
                    </a>

                </div>

            </aside>

        </div>

    </section>
    <?php endif; ?>
</main>


<!-- =====================================================
     PIED DE PAGE HEMIP
     ===================================================== -->

<footer class="footer">

    <div class="footer-container" id="footer">

        <div class="footer-col footer-about">

            <div class="footer-logo">
                <img src="assets/img/logo-hemip.jpg" alt="Logo HEMIP">
                <span>HEMIP</span>
            </div>

            <p class="footer-slogan">
                « Nous formons des professionnels qualifiés et chevronnés »
            </p>

            <a class="footer-dev-link" href="developpeurs.php">Les développeurs <i class="ri-arrow-right-line" aria-hidden="true"></i></a>

        </div>

        <div class="footer-col">

            <h3>Contactez-nous</h3>

            <ul class="footer-contact">

                <li>
                    <i class="ri-mail-line"></i>
                    <a href="mailto:hemilaperceeinformation@gmail.com">
                        hemilaperceeinformation@gmail.com
                    </a>
                </li>

                <li>
                    <i class="ri-phone-line"></i>
                    <a href="tel:+242069149242">
                        +242 06 914 92 42
                    </a>
                </li>

                <li>
                    <i class="ri-phone-line"></i>
                    <a href="tel:+242063560677">
                        +242 06 356 06 77
                    </a>
                </li>

                <li>
                    <i class="ri-whatsapp-line"></i>
                    <a href="https://wa.me/242055865094" target="_blank">
                        WhatsApp
                    </a>
                </li>

            </ul>

        </div>

        <div class="footer-col">

            <h3>Suivez-nous</h3>

            <p class="social-text">
                Retrouvez HEMIP sur nos réseaux sociaux.
            </p>

            <div class="social-links">

                <a
                    href="https://vm.tiktok.com/ZS9kFSarLrbTD-96s9G/"
                    class="social-link"
                    aria-label="TikTok"
                >
                    <i class="ri-tiktok-line"></i>
                </a>

                <a
                    href="https://www.facebook.com/hemipcongo"
                    class="social-link"
                    aria-label="Facebook"
                >
                    <i class="ri-facebook-fill"></i>
                </a>

                <a
                    href="https://wa.me/242055865094"
                    class="social-link"
                    aria-label="WhatsApp"
                    target="_blank"
                >
                    <i class="ri-whatsapp-line"></i>
                </a>

            </div>

        </div>

    </div>

    <div class="footer-bottom">

        <p>©️ 2026 HEMIP. Tous droits réservés.</p>

        <p>
            Haute École de Management et de l'Ingénierie la Percée
        </p>

    </div>

</footer>


<!-- Scripts communs HEMIP -->
<script src="<?= asset('assets/js/main.js') ?>"></script>
<script src="<?= asset('assets/js/pwa.js') ?>" defer></script>

</body>
</html>