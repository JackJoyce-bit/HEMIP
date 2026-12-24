<?php
if (!function_exists('asset')) { function asset($p) { $f = __DIR__ . '/' . $p; return $p . '?v=' . (is_file($f) ? filemtime($f) : '1'); } }
session_start();

$adminConnecte = isset($_SESSION['admin_connecte'])
    && $_SESSION['admin_connecte'] === true;
$etudiantConnecte = isset($_SESSION['etudiant_connecte'])
    && $_SESSION['etudiant_connecte'] === true;

/* Catégories proposées dans les filtres (clé => libellé). */
$categories = [
    'education'   => 'Éducation & formation',
    'partenariat' => 'Partenariats & ouverture',
    'orientation' => 'Orientation',
    'vie'         => 'Vie étudiante',
    'sport'       => 'Sport',
];

/*
 * Activités de la vie à HEMIP. Pour en ajouter une, dupliquer un bloc :
 * « video » (+ « poster » facultatif) OU « images » (une ou plusieurs photos).
 */
$activites = [
    [
        'cat'    => 'education',
        'tag'    => 'Éducation',
        'titre'  => 'Un nouveau Directeur des Affaires Académiques',
        'texte'  => 'HEMIP accueille son nouveau Directeur des Affaires Académiques, Arthur Nseka Mpela. Découvrez son intervention et sa vision pour accompagner le développement académique de l\'établissement.',
        'video'  => 'assets/img/vie/daac.mp4',
        'poster' => 'assets/img/vie/daac-poster.jpg',
    ],
    [
        'cat'    => 'education',
        'tag'    => 'Formation',
        'titre'  => 'Les soutenances à HEMIP',
        'texte'  => 'Les soutenances constituent une étape importante du parcours académique. Elles permettent aux étudiants de présenter leurs travaux et de valoriser les compétences acquises au cours de leur formation.',
        'video'  => 'assets/img/vie/soutenance.mp4',
        'poster' => 'assets/img/vie/soutenance-poster.jpg',
    ],
    [
        'cat'    => 'education',
        'tag'    => 'Formation',
        'titre'  => 'Un nouveau cycle Master à HEMIP',
        'texte'  => 'HEMIP ouvre un nouveau cycle de formation Master afin d\'offrir aux étudiants de nouvelles possibilités de spécialisation et de poursuivre leur parcours académique dans un environnement professionnel.',
        'images' => ['assets/img/master.png'],
        'alt'    => 'Master à HEMIP',
    ],
    [
        'cat'    => 'education',
        'tag'    => 'Formation',
        'titre'  => 'Travaux pratiques en atelier',
        'texte'  => 'Les étudiants en Maintenance développent leurs compétences à travers des travaux pratiques réalisés directement en atelier, en mettant en application les connaissances acquises en cours.',
        'images' => ['assets/img/vie/travaux-mi-1.jpg', 'assets/img/vie/travaux-mi-3.jpg', 'assets/img/vie/travaux-mi-2.jpg'],
        'alt'    => 'Travaux pratiques à HEMIP',
    ],
    [
        'cat'    => 'education',
        'tag'    => 'Formation',
        'titre'  => 'Travaux en laboratoire',
        'texte'  => 'Les étudiants en Génie pétrolier expérimentent et mettent en pratique leurs connaissances dans les laboratoires de HEMIP.',
        'images' => ['assets/img/classe-hemip-science.jpg'],
        'alt'    => 'travaux pratique en laboratoire',
    ],
    [
        'cat'    => 'partenariat',
        'tag'    => 'Partenariat',
        'titre'  => 'Séance de travail ISTA Kinshasa × HEMIP',
        'texte'  => 'Une séance de travail réunissant l\'ISTA de Kinshasa et HEMIP de Pointe-Noire autour d\'échanges et de perspectives de collaboration dans le domaine de l\'enseignement supérieur.',
        'video'  => 'assets/img/vie/collaboration-ista.mp4',
        'poster' => 'assets/img/vie/ista-vs-hemip-poster.jpg',
    ],
    [
        'cat'    => 'partenariat',
        'tag'    => 'Partenariat',
        'titre'  => 'Signature de partenariat avec l\'hôpital Général Adolphe Sicé',
        'texte'  => 'HEMIP renforce son ouverture professionnelle à travers la signature d\'un partenariat avec l\'hôpital Général Adolphe Sicé, ouvrant la voie à de nouvelles possibilités de collaboration.',
        'video'  => 'assets/img/vie/partenariat-a-cisse.mp4',
        'poster' => 'assets/img/vie/partenariat-a-cisse-poster.jpg',
    ],
    [
        'cat'    => 'orientation',
        'tag'    => 'Orientation',
        'titre'  => 'HEMIP engagé pour l\'orientation des nouveaux bacheliers',
        'texte'  => 'HEMIP accompagne les nouveaux bacheliers dans leur orientation en leur permettant de découvrir les formations, les parcours et les opportunités professionnelles qui correspondent à leurs ambitions.',
        'images' => ['assets/img/vie/orientation-hemip-1.jpg', 'assets/img/vie/orientation-hemip-2.jpg'],
        'alt'    => 'orientation à HEMIP',
    ],
    [
        'cat'    => 'vie',
        'tag'    => 'Vie étudiante',
        'titre'  => 'Les excursions à HEMIP',
        'texte'  => 'Des moments de découverte, de partage et de convivialité permettant aux étudiants de vivre des expériences en dehors du cadre académique.',
        'images' => ['assets/img/vie/excursion-1.jpg', 'assets/img/vie/excursion-2.jpg', 'assets/img/vie/excursion-3.jpg', 'assets/img/vie/excursion-4.jpg', 'assets/img/vie/excursion-5.jpg'],
        'alt'    => 'Excursion à HEMIP',
    ],
    [
        'cat'    => 'vie',
        'tag'    => 'Vie étudiante',
        'titre'  => 'Célébration de la fête de la femme',
        'texte'  => 'Une journée de partage et de convivialité consacrée à la célébration de la femme au sein de la communauté HEMIP.',
        'images' => ['assets/img/vie/8-mars-1.jpg', 'assets/img/vie/8-mars-2.jpg', 'assets/img/vie/8-mars-3.jpg'],
        'alt'    => '8 mars à HEMIP',
    ],
    [
        'cat'    => 'vie',
        'tag'    => 'Vie étudiante',
        'titre'  => 'Journée fraîcheur à HEMIP',
        'texte'  => 'Une journée placée sous le signe de la détente, du partage et de la convivialité entre les membres de la communauté HEMIP.',
        'images' => ['assets/img/vie/journee-fraicheur-1.jpg', 'assets/img/vie/journee-fraicheur-2.jpg', 'assets/img/vie/journee-fraicheur-3.jpg', 'assets/img/vie/journee-fraicheur-4.jpg', 'assets/img/vie/journee-fraicheur-5.jpg'],
        'alt'    => 'Journée fraîcheur à HEMIP',
    ],
    [
        'cat'    => 'vie',
        'tag'    => 'Vie étudiante',
        'titre'  => 'Les moments importants de notre communauté',
        'texte'  => 'HEMIP partage également les moments importants de la vie de ses membres dans un esprit de proximité, de solidarité et de convivialité.',
        'images' => ['assets/img/vie/maraige-1.jpg', 'assets/img/vie/maraige-2.jpg'],
        'alt'    => 'Jour de mariage des membres HEMIP',
    ],
    [
        'cat'    => 'vie',
        'tag'    => 'Vie étudiante',
        'titre'  => 'Course pour le poste de Président des Étudiants',
        'texte'  => 'Un moment important de la vie étudiante qui permet aux étudiants de participer activement à la représentation et à la vie de leur établissement.',
        'images' => ['assets/img/vie/election-1.jpg', 'assets/img/vie/election-2.jpg', 'assets/img/vie/election-3.jpg'],
        'alt'    => 'Election BDE à HEMIP',
    ],
    [
        'cat'    => 'sport',
        'tag'    => 'Sport',
        'titre'  => 'Marche sportive à HEMIP',
        'texte'  => 'Une activité sportive favorisant le bien-être, la cohésion et l\'esprit d\'équipe au sein de la communauté étudiante.',
        'video'  => 'assets/img/vie/marche-sportive.mp4',
        'poster' => '',
    ],
    [
        'cat'    => 'sport',
        'tag'    => 'Sport',
        'titre'  => 'Jour de match HEMIP',
        'texte'  => 'Les rencontres sportives permettent aux étudiants de représenter HEMIP, de développer leur esprit d\'équipe et de partager des moments de compétition.',
        'images' => ['assets/img/vie/foot-1.jpg', 'assets/img/vie/foot-2.jpg', 'assets/img/vie/foot-3.jpg'],
        'alt'    => 'Jour de match HEMIPP',
    ],
];

function e(string $texte): string
{
    return htmlspecialchars($texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$total = count($activites);
?>
<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <script>document.documentElement.classList.add('js-motion');setTimeout(function(){document.documentElement.classList.add('motion-ready')},3500);</script>

    <!-- Remix Icon -->
    <link
        href="<?= asset('assets/vendor/remixicon/remixicon.css') ?>"
        rel="stylesheet"
    >

    <!-- CSS -->
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/pwa.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/home-sections.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/hemip-theme.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/vie-etudiante.css') ?>">

    <!-- favicon -->
    <link rel="icon" type="image/png" href="assets/icons/hemip-192.png">
    <title>La vie à HEMIP | Activités et vie étudiante</title>
    <?php require_once __DIR__ . '/seo-meta.php'; seo_meta('La vie à HEMIP | Activités et vie étudiante', "Formation, partenariats, orientation, sport et moments de partage : découvrez la vie de la communauté HEMIP en photos et en vidéos.", 'vie-etudiante.php'); ?>

    <meta name="theme-color" content="#23a8eb">
    <meta name="application-name" content="HEMIP">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="HEMIP">
    <script>window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();window.__hemipInstallPrompt=e;});</script>
    <link rel="manifest" href="manifest.json" crossorigin="use-credentials">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/icons/hemip-180.png">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/icons/hemip-192.png">

    <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/vendor/fonts/dm-sans.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/vendor/fonts/playfair.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/hemip-motion.css') ?>">

</head>

<body>
<a class="skip-link" href="#main-content">Aller au contenu</a>

<header class="header">

    <nav class="navbar">

        <!-- LOGO -->
        <a href="index.php" class="logo">
            <img src="assets/img/logo-hemip.jpg" alt="Logo HEMIP">
            <span>HEMIP</span>
        </a>

        <!-- BOUTON MOBILE -->
        <button class="menu-btn" id="menu-btn" type="button" aria-label="Ouvrir le menu de navigation" aria-expanded="false" aria-controls="nav-list">
            <span aria-hidden="true">☰</span>
        </button>

        <!-- MENU -->
        <ul class="nav-list" id="nav-list">

            <li>
                <a href="index.php">Accueil</a>
            </li>

            <!-- DROPDOWN FORMATION -->
            <li class="dropdown" id="formations">

                <button class="dropdown-btn" aria-expanded="false">
                    Formation
                    <i class="ri-arrow-down-s-line"></i>
                </button>

                <ul class="dropdown-menu">

                    <!-- SOUS MENU pole technique-->
                    <li class="submenu">

                        <button class="submenu-btn">
                            Pôle technique

                            <i class="ri-arrow-right-s-line"></i>
                        </button>

                        <ul class="submenu-menu">
                            <li><a href="GP.html">Génie Pétrolier</a></li>
                            <li><a href="GL.html">Génie Logiciel</a></li>
                            <li><a href="RT.html">Réseaux et Télécommunication</a></li>
                            <li><a href="MI.html">Maintenance Industrielle</a></li>
                            <li><a href="AII.html">Automatisation et Informatique Industriel</a></li>
                            <li><a href="EE.html">Électrotechnique et Électronique</a></li>
                            <li><a href="GC.html">Génie Chimique</a></li>
                            <li><a href="RP.html">Raffinage et Pétrochimie</a></li>
                            <li><a href="ENR.html">Énergies Renouvelables</a></li>
                        </ul>

                    </li>

                    <!-- SOUS MENU -->
                    <li class="submenu">

                        <button class="submenu-btn">
                            Pôle Commercial
                            <i class="ri-arrow-right-s-line"></i>
                        </button>

                        <ul class="submenu-menu">
                            <li><a href="DAE.html">Droit des Affaires et des Entreprises</a></li>
                            <li><a href="GLT.html">Gestion Logistique et Transport</a></li>
                            <li><a href="BFA.html">Banque et Finance des Assurances</a></li>
                            <li><a href="CIT.html">Commerce International et Transit</a></li>
                            <li><a href="GFC.html">Gestion Finance et Comptable</a></li>
                            <li><a href="MRH.html">Management des Ressources Humaines</a></li>
                        </ul>

                    </li>

                </ul>

            </li>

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
                <a href="contact.php#contact">Contact</a>
            </li>
            <li><a href="faq.php">FAQ</a></li>

            <li>
                <a href="a-propos.php">À propos</a>
            </li>

           <?php if ($adminConnecte): ?>

            <!-- Accès au tableau de bord -->
            <li>
                <a href="dashboard.php" title="Tableau de bord">
                    <i class="ri-dashboard-line"></i>
                </a>
            </li>

            <!-- Administrateur connecté -->
            <li class="admin-status">
                <i class="ri-admin-line" style="color: var(--hemip-bg);"></i>
                <span style="color: var(--hemip-bg); font-size: 15px;">Connecté</span>
            </li>

           <?php elseif ($etudiantConnecte): ?>

            <!-- Accès à l'espace étudiant -->
            <li>
                <a href="etudiant.php" title="Mon espace étudiant">
                    <i class="ri-user-3-line"></i>
                </a>
            </li>

            <!-- Étudiant connecté -->
            <li class="admin-status">
                <i class="ri-user-line" style="color: var(--hemip-bg);"></i>
                <span style="color: var(--hemip-bg); font-size: 15px;">Connecté</span>
            </li>

           <?php else: ?>

            <!-- Connexion administrateur -->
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

    <section class="vie-hero" aria-labelledby="vie-title">
        <div class="vie-hero-inner">
            <nav class="vie-crumbs" aria-label="Fil d'Ariane">
                <a href="actualite.php">Actualités</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">La vie à HEMIP</span>
            </nav>
            <span class="vie-eyebrow">La vie à HEMIP</span>
            <h1 id="vie-title">Apprendre,<br><em>vivre &amp; construire.</em></h1>
            <p>
                La vie à HEMIP ne se limite pas aux salles de classe. Formation, innovation,
                partenariats, engagement, sport et moments de partage rythment la vie de notre communauté.
            </p>
        </div>
    </section>

    <section class="vie-activites" aria-labelledby="vie-liste-title">

        <h2 id="vie-liste-title" class="vie-sr">Les activités</h2>

        <div class="vie-controls">

            <div class="vie-search">
                <label class="vie-sr" for="activitySearch">Rechercher une activité</label>
                <i class="ri-search-line" aria-hidden="true"></i>
                <input
                    type="search"
                    id="activitySearch"
                    placeholder="Rechercher une activité…"
                    autocomplete="off"
                >
            </div>

            <div class="vie-filters" role="group" aria-label="Filtrer par catégorie">
                <button type="button" class="vie-filter is-active" data-filter="all" aria-pressed="true">Tout</button>
                <?php foreach ($categories as $cle => $libelle): ?>
                    <button type="button" class="vie-filter" data-filter="<?= e($cle) ?>" aria-pressed="false"><?= e($libelle) ?></button>
                <?php endforeach; ?>
            </div>

        </div>

        <p class="vie-count" aria-live="polite">
            <strong id="activityCount"><?= $total ?></strong>
            <span id="activityCountLabel">activités</span>
        </p>

        <div class="vie-grid" id="activitiesGrid">
            <?php foreach ($activites as $i => $a): ?>
                <?php
                    $numero  = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
                    $images  = $a['images'] ?? [];
                    $nbImg   = count($images);
                    $galerie = $nbImg > 0 ? json_encode(array_map(
                        static fn($k, $src) => ['src' => $src, 'alt' => $a['titre'] . ' — photo ' . ($k + 1) . ' sur ' . count($images)],
                        array_keys($images),
                        $images
                    ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
                ?>
                <article
                    class="vie-card reveal"
                    data-category="<?= e($a['cat']) ?>"
                    data-search="<?= e(mb_strtolower($a['titre'] . ' ' . $a['texte'] . ' ' . $a['tag'], 'UTF-8')) ?>"
                    <?= $galerie !== '' ? 'data-title="' . e($a['titre']) . '"' : '' ?>
                >

                    <?php if (!empty($a['video'])): ?>

                        <div class="vie-media vie-media--video">
                            <video
                                controls
                                preload="metadata"
                                playsinline
                                <?= !empty($a['poster']) ? 'poster="' . e($a['poster']) . '"' : '' ?>
                                aria-label="Vidéo : <?= e($a['titre']) ?>"
                            >
                                <source src="<?= e($a['video']) ?>" type="video/mp4">
                                Votre navigateur ne permet pas la lecture de cette vidéo.
                            </video>
                            <span class="vie-badge">Vidéo</span>
                        </div>

                    <?php elseif ($nbImg > 0): ?>

                        <div class="vie-gallery vie-gallery--<?= min($nbImg, 3) ?>" data-gallery="<?= e($galerie) ?>">
                            <?php foreach (array_slice($images, 0, 3) as $k => $src): ?>
                                <button
                                    type="button"
                                    class="vie-photo"
                                    data-index="<?= $k ?>"
                                    aria-label="Agrandir la photo <?= $k + 1 ?> sur <?= $nbImg ?> : <?= e($a['titre']) ?>"
                                >
                                    <img
                                        src="<?= e($src) ?>"
                                        alt="<?= e($a['titre']) ?> — photo <?= $k + 1 ?> sur <?= $nbImg ?>"
                                        loading="lazy" decoding="async"
                                    >
                                </button>
                            <?php endforeach; ?>
                            <?php if ($nbImg > 1): ?>
                                <span class="vie-badge"><?= $nbImg ?> photos</span>
                            <?php endif; ?>
                        </div>

                    <?php endif; ?>

                    <div class="vie-body">
                        <div class="vie-meta">
                            <span class="vie-num" aria-hidden="true"><?= $numero ?></span>
                            <span class="vie-tag"><?= e($a['tag']) ?></span>
                        </div>
                        <h3><?= e($a['titre']) ?></h3>
                        <p><?= e($a['texte']) ?></p>
                    </div>

                </article>
            <?php endforeach; ?>
        </div>

        <div class="vie-empty" id="noResults" hidden>
            <i class="ri-search-eye-line" aria-hidden="true"></i>
            <h3>Aucune activité trouvée</h3>
            <p>Essayez une autre recherche ou sélectionnez une autre catégorie.</p>
        </div>

    </section>

    <section class="vie-back">
        <div class="vie-back-inner">
            <p>Retrouvez aussi toutes les annonces officielles de l'établissement.</p>
            <a class="vie-back-link" href="actualite.php">Voir les actualités <span aria-hidden="true">→</span></a>
        </div>
    </section>

</main>

<!-- Visionneuse de photos -->
<dialog class="vie-lightbox" id="activityLightbox" aria-label="Visionneuse de photos">
    <button type="button" class="vie-lb-close" id="lightboxClose" aria-label="Fermer la visionneuse">×</button>
    <button type="button" class="vie-lb-nav vie-lb-prev" id="lightboxPrev" aria-label="Photo précédente">‹</button>
    <figure class="vie-lb-figure">
        <img id="lightboxImage" alt="">
        <figcaption>
            <span id="lightboxTitle"></span>
            <span id="lightboxCounter"></span>
        </figcaption>
    </figure>
    <button type="button" class="vie-lb-nav vie-lb-next" id="lightboxNext" aria-label="Photo suivante">›</button>
</dialog>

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
            Haute École de Management et de l'Ingénierie la Percée
        </p>
    </div>
</footer>

<script src="<?= asset('assets/js/main.js') ?>"></script>
<script src="<?= asset('assets/js/vie-etudiante.js') ?>" defer></script>
<script src="<?= asset('assets/js/pwa.js') ?>" defer></script>
<script type="module" src="<?= asset('assets/js/3d/motion.js') ?>"></script>
</body>
</html>
