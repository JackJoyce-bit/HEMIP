<?php
/* =========================================================
   CATALOGUE DES MÉMOIRES - HEMIP
   Page publique de consultation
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
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

    <title>Catalogue des mémoires | HEMIP</title>

    <meta name="description" content="Consultez les mémoires universitaires validés et publiés par l'Institut HEMIP.">
    <meta name="theme-color" content="#23a8eb">

    <!-- Icônes Remix -->
    <link href="<?= asset('assets/vendor/remixicon/remixicon.css') ?>" rel="stylesheet">

    <!-- Feuilles de style communes de HEMIP -->
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/pwa.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/hemip-theme.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">

    <!-- Style propre au catalogue -->
    <link rel="stylesheet" href="<?= asset('assets/css/catalogue_memoires.css') ?>">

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
     CONTENU DU CATALOGUE
     ===================================================== -->

<main class="catalogue-page">

    <section class="catalogue-hero">

        <div class="catalogue-hero-content">

            <span class="catalogue-eyebrow">
                <i class="ri-graduation-cap-line"></i>
                COLLECTION ACADÉMIQUE HEMIP
            </span>

            <h1>
                Explorez les mémoires
                <span>de notre institut.</span>
            </h1>

            <p>
                Retrouvez les travaux de fin d'études validés et publiés
                par l'Institut HEMIP. Découvrez les recherches et les
                connaissances produites par nos étudiants.
            </p>

            <div class="catalogue-stat">
                <i class="ri-book-2-line"></i>

                <div>
                    <strong>Catalogue numérique</strong>
                    <small>Les productions académiques de HEMIP</small>
                </div>
            </div>

        </div>

        <div class="catalogue-hero-decoration" aria-hidden="true">
            <div class="catalogue-hero-orbit"></div>
            <div class="catalogue-hero-book">
                <img src="assets/img/livre2 (6).jpeg" alt="Livre académique" style="width: 100%; height: 100%; object-fit: cover; border-radius: 18px;">
            </div>
        </div>

    </section>


    <section class="catalogue-main">

        <div class="catalogue-heading">

            <div>
                <span class="catalogue-section-label">
                    ESPACE DOCUMENTAIRE
                </span>

                <h2>Catalogue des mémoires</h2>

                <p>
                    Parcourez les travaux académiques disponibles.
                </p>
            </div>

            <span class="catalogue-count">
                0 mémoire publié
            </span>

        </div>


        <!-- Recherche et filtres -->

        <div class="catalogue-search-panel">

            <div class="catalogue-search-field">

                <i class="ri-search-line"></i>

                <input
                    type="search"
                    id="rechercheMemoire"
                    placeholder="Rechercher un titre, un auteur ou un sujet..."
                    aria-label="Rechercher un mémoire"
                >

            </div>

            <div class="catalogue-filters">

                <select id="filtreFiliere" aria-label="Filtrer par filière">
                    <option value="">Toutes les filières</option>
                    <option value="genie-logiciel">Génie logiciel</option>
                    <option value="gestion">Gestion</option>
                    <option value="autre">Autres filières</option>
                </select>

                <select id="filtreAnnee" aria-label="Filtrer par année académique">
                    <option value="">Toutes les années</option>
                    <option value="2025-2026">2025-2026</option>
                    <option value="2024-2025">2024-2025</option>
                    <option value="2023-2024">2023-2024</option>
                </select>

                <button type="button" id="reinitialiserFiltres">
                    <i class="ri-refresh-line"></i>
                    Réinitialiser
                </button>

            </div>

        </div>


        <div class="catalogue-results-info">
            <span>Résultats de la collection</span>
            <span id="nombreResultats">0 résultat</span>
        </div>


        <!-- État vide en attendant les publications officielles -->

        <div class="catalogue-empty-state">

            <div class="catalogue-empty-visual">
                <img src="assets/img/livre1 (6).jpeg" alt="Bibliothèque vide">
            </div>

            <div class="catalogue-empty-icon">
                <i class="ri-book-read-line"></i>
            </div>

            <h3>Aucun mémoire disponible pour le moment</h3>

            <p>
                Les mémoires validés et officiellement publiés par
                l'administration apparaîtront ici. Revenez prochainement
                découvrir les travaux de nos étudiants.
            </p>

            <a href="bibliotheque.php">
                <i class="ri-arrow-left-line"></i>
                Retour à la bibliothèque
            </a>

        </div>

    </section>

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

<!-- Script propre au catalogue -->
<script src="<?= asset('assets/js/catalogue_memoires.js') ?>"></script>

</body>
</html>