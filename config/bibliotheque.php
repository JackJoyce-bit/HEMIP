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

require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/includes/bibliotheque.php';

/* Derniers mémoires publiés */
$recents = [];
$totalPublies = 0;
try {
    $totalPublies = biblio_compter($connexion, [], true);
    $recents = biblio_lister($connexion, [], true, 3);
} catch (Throwable $e) {
    $recents = [];
}

/* Filières : bandeau de navigation vers le catalogue */
$filieres = [];
try {
    $filieres = biblio_filieres($connexion);
} catch (Throwable $e) {
    $filieres = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<script>document.documentElement.classList.add('js-motion');setTimeout(function(){document.documentElement.classList.add('motion-ready')},3500);</script>
<title>Bibliothèque numérique | HEMIP</title>
<?php require_once __DIR__ . '/seo-meta.php'; seo_meta('Bibliothèque numérique | HEMIP', "Découvrez la bibliothèque numérique des mémoires de fin d'études de HEMIP : les travaux académiques validés et publiés par l'institut, consultables en ligne.", 'bibliotheque.php'); ?>
<link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/vendor/fonts/fonts.css') ?>">
<link href="<?= asset('assets/vendor/remixicon/remixicon.css') ?>" rel="stylesheet">
<link rel="icon" type="image/png" href="assets/icons/hemip-192.png">
<meta name="theme-color" content="#1094d7">
<meta name="application-name" content="HEMIP">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="HEMIP">
<script>window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();window.__hemipInstallPrompt=e;});</script>
<link rel="manifest" href="manifest.json" crossorigin="use-credentials">
<link rel="apple-touch-icon" sizes="180x180" href="assets/icons/hemip-180.png">
<link rel="icon" type="image/png" sizes="192x192" href="assets/icons/hemip-192.png">
<link rel="stylesheet" href="<?= asset('assets/css/pwa.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/hemip-theme.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/vendor/fonts/dm-sans.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/vendor/fonts/playfair.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/hemip-motion.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/bibliotheque-data.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/bibliotheque-home.css') ?>">
</head>
<body class="bk-page" data-library>
<a class="skip-link" href="#main-content">Aller au contenu</a>

<header class="header">
    <nav class="navbar">
        <a href="index.php" class="logo">
            <img src="assets/img/logo-hemip.jpg" alt="Logo HEMIP">
            <span>HEMIP</span>
        </a>
        <button class="menu-btn" id="menu-btn" type="button" aria-label="Ouvrir le menu de navigation" aria-expanded="false" aria-controls="nav-list">
            <i class="ri-menu-line"></i>
        </button>
        <ul class="nav-list" id="nav-list">
            <li>
                <a href="index.php">Accueil</a>
            </li>
            <li class="dropdown">
                <button class="dropdown-btn" type="button">Formation <i class="ri-arrow-down-s-line"></i>
            </button><ul class="dropdown-menu">
                    <li class="submenu"><button class="submenu-btn" type="button">Pôle technique <i class="ri-arrow-right-s-line"></i></button><ul class="submenu-menu">
                        <li><a href="GP.html">Génie Pétrolier</a></li>
                        <li><a href="GL.html">Génie Logiciel</a></li>
                        <li><a href="RT.html">Réseaux et Télécommunication</a></li>
                        <li><a href="MI.html">Maintenance Industrielle</a></li>
                        <li><a href="AII.html">Automatisation et Informatique Industriel</a></li>
                        <li><a href="EE.html">Électrotechnique et Électronique</a></li>
                        <li><a href="GC.html">Génie Chimique</a></li>
                        <li><a href="RP.html">Raffinage et Pétrochimie</a></li>
                        <li><a href="ENR.html">Énergies Renouvelables</a></li>
                    </ul></li>
                    <li class="submenu"><button class="submenu-btn" type="button">Pôle Commercial <i class="ri-arrow-right-s-line"></i></button><ul class="submenu-menu">
                        <li><a href="DAE.html">Droit des Affaires et des Entreprises</a></li>
                        <li><a href="GLT.html">Gestion Logistique et Transport</a></li>
                        <li><a href="BFA.html">Banque et Finance des Assurances</a></li>
                        <li><a href="CIT.html">Commerce International et Transit</a></li>
                        <li><a href="GFC.html">Gestion Finance et Comptable</a></li>
                        <li><a href="MRH.html">Management des Ressources Humaines</a></li>
                    </ul></li>
                </ul></li>

            <li>
                <a href="inscription.php">Inscription</a>
            </li>
            <li>
                <a href="actualite.php">Actualités</a>
            </li>
            <li>
                <a href="realisations.php">Nos réalisations</a>
            </li>
            <li>
                <a href="bibliotheque.php" class="active" aria-current="page">Bibliothèque</a>
            </li>
            <li>
                <a href="contact.php">Contact</a>
            </li>
            <li><a href="faq.php">FAQ</a></li>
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
                    <i class="ri-admin-line" style="color: var(--hemip-bg);"></i>
                    <span style="color: var(--hemip-bg); font-size: 15px;">Connecté</span>
                </li>
            <?php elseif ($etudiantConnecte): ?>
                <li>
                    <a href="etudiant.php" title="Mon espace étudiant">
                        <i class="ri-user-3-line"></i>
                    </a>
                </li>
                <li class="admin-status">
                    <i class="ri-user-line" style="color: var(--hemip-bg);"></i>
                    <span style="color: var(--hemip-bg); font-size: 15px;">Connecté</span>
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

<main id="main-content" tabindex="-1">

    <!-- ===== Bannière : le livre HEMIP s'ouvre ===== -->
    <section class="bk-hero" data-book-hero aria-labelledby="bk-title">
        <canvas class="bk-hero-canvas" aria-hidden="true"></canvas>
        <div class="bk-hero-inner">
            <div class="bk-hero-copy">
                <span class="bk-eyebrow bk-rise"><i class="ri-graduation-cap-line" aria-hidden="true"></i> Espace documentaire HEMIP</span>
                <h1 id="bk-title">Bienvenue dans <em>HEMIP Mémoire</em></h1>
                <p class="bk-lead bk-rise">Explorez les savoirs, découvrez les recherches menées par nos étudiants et enrichissez vos connaissances grâce aux mémoires validés par l'institut.</p>
                <div class="bk-actions bk-rise">
                    <a href="#collection" class="bk-btn bk-btn--gold"><i class="ri-book-open-line" aria-hidden="true"></i> Découvrir la bibliothèque</a>
                    <a href="catalogue_memoires.php" class="bk-btn bk-btn--ghost">Explorer le catalogue <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
                </div>
                <ul class="bk-facts bk-rise">
                    <?php if ($totalPublies > 0): ?>
                        <li><strong data-count><?= (int) $totalPublies ?></strong> <span>mémoire<?= $totalPublies > 1 ? 's' : '' ?> publié<?= $totalPublies > 1 ? 's' : '' ?></span></li>
                    <?php else: ?>
                        <li><i class="ri-seedling-line" aria-hidden="true"></i> <span>Collection en cours de constitution</span></li>
                    <?php endif; ?>
                    <li><i class="ri-eye-line" aria-hidden="true"></i> <span>Lecture libre en ligne</span></li>
                    <li><i class="ri-shield-check-line" aria-hidden="true"></i> <span>Travaux validés</span></li>
                </ul>
            </div>
        </div>
        <a class="bk-scroll bk-rise" href="#collection" aria-label="Aller à la collection"><i class="ri-arrow-down-line" aria-hidden="true"></i></a>
    </section>

    <!-- ===== Collection ===== -->
    <section class="bk-collection" id="collection" aria-labelledby="bk-collection-title">
        <div class="bk-wrap">

            <?php if ($filieres): ?>
                <nav class="bk-filieres" aria-label="Parcourir par filière">
                    <span class="bk-filieres-label"><i class="ri-compass-3-line" aria-hidden="true"></i> Parcourir par filière</span>
                    <ul class="bk-filieres-track" data-marquee>
                        <?php foreach ($filieres as $idF => $nomF): ?>
                            <li><a href="catalogue_memoires.php?filiere=<?= (int) $idF ?>"><?= biblio_h($nomF) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
            <?php endif; ?>

            <header class="bk-heading">
                <div>
                    <span class="bk-label">Collection académique</span>
                    <h2 id="bk-collection-title">Les mémoires de <em>HEMIP</em></h2>
                    <p>Retrouvez ici les mémoires validés et officiellement publiés par l'établissement.</p>
                </div>
                <a href="catalogue_memoires.php" class="bk-btn bk-btn--navy">
                    <i class="ri-book-open-line" aria-hidden="true"></i> Explorer le catalogue <i class="ri-arrow-right-line" aria-hidden="true"></i>
                </a>
            </header>

            <?php if ($recents): ?>

                <div class="memoire-grid">
                    <?php foreach ($recents as $m): ?>
                        <?= biblio_carte($m) ?>
                    <?php endforeach; ?>
                </div>

                <p class="memoire-home-count">
                    <?= (int) $totalPublies ?> mémoire<?= $totalPublies > 1 ? 's' : '' ?> publié<?= $totalPublies > 1 ? 's' : '' ?> dans la bibliothèque.
                </p>

            <?php else: ?>

                <!-- Aucun faux mémoire : les documents seront ajoutés depuis
                     l'espace de gestion après validation. -->
                <div class="bk-empty">
                    <div class="bk-empty-art" aria-hidden="true">
                        <span class="bk-empty-book"><i></i><i></i><i></i></span>
                    </div>
                    <h3>La bibliothèque se prépare</h3>
                    <p>Les mémoires validés seront bientôt disponibles dans cet espace. Vous pourrez les découvrir et consulter leurs informations directement depuis cette plateforme.</p>
                    <span class="bk-empty-note"><i class="ri-information-line" aria-hidden="true"></i> Seuls les mémoires officiellement publiés par HEMIP apparaîtront dans cette bibliothèque.</span>
                </div>

            <?php endif; ?>
        </div>
    </section>

    <!-- ===== Engagement : le livre se feuillette au scroll ===== -->
    <section class="showcase showcase--book" id="engagement" data-book-scene aria-labelledby="bk-engagement-title">
        <div class="showcase-stage">
            <canvas class="showcase-canvas" aria-hidden="true"></canvas>
            <div class="showcase-copy">
                <h2 id="bk-engagement-title">Le savoir mérite <em>d'être partagé.</em></h2>
                <ol class="showcase-steps">
                    <li class="showcase-step">
                        <span class="step-num" aria-hidden="true">01</span>
                        <div>
                            <h3>Des travaux validés</h3>
                            <p>Les mémoires sont publiés après leur validation par les responsables compétents.</p>
                        </div>
                    </li>
                    <li class="showcase-step">
                        <span class="step-num" aria-hidden="true">02</span>
                        <div>
                            <h3>Une consultation facilitée</h3>
                            <p>Les visiteurs et les étudiants peuvent découvrir les mémoires rendus accessibles par l'établissement.</p>
                        </div>
                    </li>
                    <li class="showcase-step">
                        <span class="step-num" aria-hidden="true">03</span>
                        <div>
                            <h3>Un patrimoine conservé</h3>
                            <p>Les productions académiques sont regroupées dans un espace numérique dédié à leur valorisation.</p>
                        </div>
                    </li>
                </ol>
            </div>
            <div class="showcase-meter" aria-hidden="true"><span></span></div>
        </div>
    </section>

    <!-- ===== Appel final ===== -->
    <section class="bk-cta" aria-labelledby="bk-cta-title">
        <div class="bk-wrap bk-cta-inner">
            <div>
                <span class="bk-label bk-label--light">Catalogue complet</span>
                <h2 id="bk-cta-title">Prêt à ouvrir <em>le prochain chapitre</em> ?</h2>
                <p>Parcourez l'ensemble des mémoires publiés, filtrez-les par filière ou par année académique et lisez-les directement en ligne.</p>
            </div>
            <div class="bk-cta-actions">
                <a href="catalogue_memoires.php" class="bk-btn bk-btn--gold"><i class="ri-search-line" aria-hidden="true"></i> Rechercher un mémoire</a>
                <?php if ($superAdmin): ?>
                    <a href="admin_bibliotheque.php" class="bk-btn bk-btn--ghost"><i class="ri-settings-3-line" aria-hidden="true"></i> Gérer la bibliothèque</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

</main>

<footer class="footer reveal">
    <div class="footer-container " id="footer">

        <!-- Présentation -->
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

            </ul>
        </div>

        <!-- Réseaux sociaux -->
        <div class="footer-col">
            <h3>Suivez-nous</h3>

            <p class="social-text">
                Retrouvez HEMIP sur nos réseaux sociaux.
            </p>

            <div class="social-links">

                <a href="https://vm.tiktok.com/ZS9kFSarLrbTD-96s9G/" class="social-link" aria-label="TikTok">
                    <i class="ri-tiktok-line"></i>
                </a>

                <a href="https://www.facebook.com/hemipcongo" class="social-link" aria-label="Facebook">
                    <i class="ri-facebook-fill"></i>
                </a>

                <a href="https://wa.me/242055865094"
                   class="social-link"
                   aria-label="WhatsApp"
                   target="_blank">
                    <i class="ri-whatsapp-line"></i>
                </a>

            </div>
        </div>

    </div>

    <!-- Bas du footer -->
    <div class="footer-bottom">
        <p>
            © 2026 HEMIP. Tous droits réservés.
        </p>

        <p>
            Haute École de Management et d'Ingénierie la Percée
        </p>
    </div>
</footer>

<script src="<?= asset('assets/js/main.js') ?>"></script>
<script src="<?= asset('assets/js/pwa.js') ?>" defer></script>
<script type="module" src="<?= asset('assets/js/3d/motion.js') ?>"></script>

</body>
</html>
