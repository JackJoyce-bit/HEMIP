<?php
/* =========================================================
   BIBLIOTHÈQUE NUMÉRIQUE DES MÉMOIRES - HEMIP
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

$superAdmin = $adminConnecte
    && isset($_SESSION['role'])
    && $_SESSION['role'] === 'SuperAdmin';
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

    <title>Bibliothèque numérique | HEMIP</title>

    <meta name="description" content="Découvrez la bibliothèque numérique des mémoires universitaires de HEMIP. Consultez les travaux académiques publiés par l'institut.">
    <meta name="theme-color" content="#23a8eb">

    <!-- Icônes Remix -->
    <link
        href="<?= asset('assets/vendor/remixicon/remixicon.css') ?>"
        rel="stylesheet"
    >

    <!-- Feuilles de style principales de HEMIP -->
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/pwa.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/hemip-theme.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">

    <!-- Style propre à la bibliothèque -->
    <link rel="stylesheet" href="<?= asset('assets/css/bibliotheque.css') ?>">

    <link rel="icon" type="image/png" href="assets/icons/hemip-192.png">
</head>

<body>

<!-- =====================================================
     EN-TÊTE ET NAVIGATION
     ===================================================== -->

<header class="header">

    <nav class="navbar">

        <!-- Logo HEMIP -->
        <a href="index.php" class="logo">
            <img src="assets/img/logo-hemip.jpg" alt="Logo HEMIP">
            <span>HEMIP</span>
        </a>

        <!-- Menu mobile -->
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

        <!-- Liens de navigation -->
        <ul class="nav-list" id="nav-list">

            <li>
                <a href="index.php">Accueil</a>
            </li>

            <li>
                <a href="index.php#formations">Formations</a>
            </li>

            <li>
                <a href="inscription.php">Inscription</a>
            </li>

            <li>
                <a href="actualite.php">Actualités</a>
            </li>

            <li>
                <a href="bibliotheque.php" aria-current="page">
                    Bibliothèque
                </a>
            </li>

            <li>
                <a href="realisations.php">Nos réalisations</a>
            </li>

            <li>
                <a href="contact.php">Contact</a>
            </li>

            <li>
                <a href="faq.php">FAQ</a>
            </li>

            <li>
                <a href="a-propos.php">À propos</a>
            </li>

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
     CONTENU PRINCIPAL DE LA BIBLIOTHÈQUE
     ===================================================== -->

<main class="bibliotheque-page">

   <section class="biblio-hero">

    <div class="biblio-hero-content">

        <span class="biblio-eyebrow">

            <i class="ri-graduation-cap-line"></i>

            ESPACE DOCUMENTAIRE HEMIP

        </span>

        <h1>

            <span class="hero-welcome">Bienvenue dans</span>

            <span class="hero-name">HEMIP Mémoire</span>

        </h1>

        <p>

            Explorez les savoirs, découvrez les recherches

            et enrichissez vos connaissances.

        </p>

        <a href="#collection" class="biblio-hero-button">

            <i class="ri-book-open-line"></i>

            Découvrir la bibliothèque

            <i class="ri-arrow-right-line"></i>

        </a>

    </div>

</section>


    <!-- Présentation de la collection -->
    <section class="biblio-collection" id="collection">

        <div class="biblio-section-heading">

            <div>
                <span class="biblio-section-label">
                    COLLECTION ACADÉMIQUE
                </span>

                <h2>
                    Les mémoires de <span>HEMIP</span>
                </h2>

                <p>
                    Retrouvez ici les mémoires validés et officiellement
                    publiés par l'établissement.
                </p>
            </div>
            <div class="biblio-catalogue-action">
                <a href="catalogue_memoires.php" class="btn-explorer-catalogue">

                    <i class="ri-book-open-line"></i>
                    <span>
                        Explorer le catalogue
                    </span>
                    <i class="ri-arrow-right-line"></i>
                </a>
            </div>

            <div class="biblio-collection-icon">
                <i class="ri-library-2-line"></i>
            </div>

        </div>


        <!-- Aucun faux mémoire : les documents seront ajoutés depuis
             l'espace de gestion après validation. -->

        <div class="biblio-empty-state">

            <div class="biblio-empty-icon">
                <i class="ri-book-read-line"></i>
            </div>

            <h3>La bibliothèque se prépare</h3>

            <p>
                Les mémoires validés seront bientôt disponibles dans cet
                espace. Vous pourrez les découvrir et consulter leurs
                informations directement depuis cette plateforme.
            </p>

            <span class="biblio-empty-note">
                <i class="ri-information-line"></i>
                Seuls les mémoires officiellement publiés par HEMIP
                apparaîtront dans cette bibliothèque.
            </span>

        </div>

    </section>


    <!-- Informations sur le fonctionnement -->
    <section class="biblio-process">

        <div class="biblio-process-heading">

            <span class="biblio-section-label">
                NOTRE ENGAGEMENT
            </span>

            <h2>
                Le savoir mérite <span>d'être partagé.</span>
            </h2>

            <p>
                La bibliothèque numérique contribue à conserver,
                valoriser et rendre accessibles les productions
                scientifiques de notre établissement.
            </p>

        </div>


        <div class="biblio-benefits">

            <article class="biblio-benefit-card">

                <div class="biblio-benefit-visual">
                    <img src="assets/img/livre1 (2).jpeg" alt="Livre académique">
                </div>

                <div class="biblio-benefit-icon">
                    <i class="ri-shield-check-line"></i>
                </div>

                <h3>Des travaux validés</h3>

                <p>
                    Les mémoires sont publiés après leur validation
                    par les responsables compétents.
                </p>

            </article>


            <article class="biblio-benefit-card">

                <div class="biblio-benefit-visual">
                    <img src="assets/img/livre1 (3).jpeg" alt="Livre académique">
                </div>

                <div class="biblio-benefit-icon">
                    <i class="ri-search-eye-line"></i>
                </div>

                <h3>Une consultation facilitée</h3>

                <p>
                    Les visiteurs et les étudiants peuvent découvrir
                    les mémoires rendus accessibles par l'établissement.
                </p>

            </article>


            <article class="biblio-benefit-card">

                <div class="biblio-benefit-visual">
                    <img src="assets/img/livre1 (4).jpeg" alt="Livre académique">
                </div>

                <div class="biblio-benefit-icon">
                    <i class="ri-archive-line"></i>
                </div>

                <h3>Un patrimoine conservé</h3>

                <p>
                    Les productions académiques sont regroupées dans
                    un espace numérique dédié à leur valorisation.
                </p>

            </article>

        </div>

    </section>

</main>


<!-- =====================================================
     PIED DE PAGE
     ===================================================== -->

<footer class="footer">

    <div class="footer-container" id="footer">

        <!-- Présentation -->
        <div class="footer-col footer-about">

            <div class="footer-logo">
                <img src="assets/img/logo-hemip.jpg" alt="Logo HEMIP">
                <span>HEMIP</span>
            </div>

            <p class="footer-slogan">
                « Nous formons des professionnels qualifiés et chevronnés »
            </p>

        </div>


        <!-- Contact -->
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


        <!-- Réseaux sociaux -->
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

        <p>
            © 2026 HEMIP. Tous droits réservés.
        </p>

        <p>
            Haute École de Management et de l'Ingénierie la Percée
        </p>

    </div>

</footer>


<!-- Scripts du site -->
<script src="<?= asset('assets/js/main.js') ?>"></script>
<script src="<?= asset('assets/js/pwa.js') ?>" defer></script>

</body>
</html>