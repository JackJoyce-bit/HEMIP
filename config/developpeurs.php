<?php
if (!function_exists('asset')) { function asset($p) { $f = __DIR__ . '/' . $p; return $p . '?v=' . (is_file($f) ? filemtime($f) : '1'); } }
session_start();

$adminConnecte = isset($_SESSION['admin_connecte'])
    && $_SESSION['admin_connecte'] === true;
$etudiantConnecte = isset($_SESSION['etudiant_connecte'])
    && $_SESSION['etudiant_connecte'] === true;

/*
 * Équipe du projet. Pour ajouter un membre, dupliquer un bloc du tableau :
 * « photo » est facultatif (sans photo, ses initiales sont affichées),
 * « whatsapp » est un numéro au format international sans « + »,
 * « github » est le nom d'utilisateur, « mail » l'adresse e-mail.
 */
$equipe = [
    [
        'nom'      => 'Alain Junior KALA',
        'role'     => 'Président des étudiants',
        'texte'    => "En tant que président des étudiants, je représente la communauté estudiantine auprès de l'administration et veille à faire entendre sa voix. Mon engagement sur le projet repose sur l'écoute, et la volonté de contribuer à une vie étudiante dynamique et épanouissante.",
        'skills'   => ['Représentation estudiantine', 'Négociation & Médiation', 'Communication institutionnelle'],
        'whatsapp' => '242066934574',
    ],
    [
        'nom'      => 'Dora MALOUMBI',
        'role'     => 'Développeuse front-end',
        'texte'    => "Je conçois des interfaces web modernes, intuitives et responsives, en mettant l'accent sur l'expérience utilisateur, l'esthétique et la performance. Je transforme les idées en interfaces fonctionnelles, accessibles et adaptées à tous les écrans.",
        'skills'   => ['HTML', 'CSS', 'JavaScript', 'GSAP', 'Git & GitHub'],
        'whatsapp' => '242069965717',
        'github'   => 'dora-divine',
        'mail'     => 'doramaloumbi@gmail.com',
    ],
    [
        'nom'      => 'Keith Laurent MONDZALI',
        'role'     => 'Développeur back-end',
        'texte'    => "Je développe et optimise les fonctionnalités côté serveur afin de garantir le bon fonctionnement des applications web. Je travaille sur la logique métier, la gestion des bases de données et le traitement des données.",
        'skills'   => ['PHP', 'MySQL', 'JavaScript', 'Git & GitHub', 'XAMPP'],
        'whatsapp' => '242064403310',
        'github'   => 'JackJoyce-bit',
        'mail'     => 'joycemondza@gmail.com',
    ],
    [
        'nom'      => 'Eunice Rachel MATADI',
        'role'     => 'Développeuse web',
        'texte'    => "J'interviens aussi bien sur la partie front-end que back-end, de la conception d'interfaces modernes et responsives au développement des fonctionnalités.",
        'skills'   => ['HTML', 'CSS', 'PHP', 'MySQL', 'JavaScript'],
        'whatsapp' => '242044776893',
    ],
    [
        'nom'      => 'Rodrigue Exaucé NGOYI',
        'role'     => 'Développeur back-end & animations',
        'texte'    => "Je développe et optimise les fonctionnalités côté serveur : logique métier, gestion des bases de données et traitement des données. J'ai aussi conçu les animations 3D et immersives du site avec Three.js et GSAP, et fait de HEMIP une application web progressive (PWA), installable sur téléphone et ordinateur.",
        'skills'   => ['PHP', 'MySQL', 'JavaScript', 'Three.js', 'GSAP', 'PWA', 'Git & GitHub'],
        'whatsapp' => '242066099427',
        'github'   => 'LeMadison7777',
        'mail'     => 'ngoyiexauceroro@gmail.com',
        'photo'    => 'assets/img/ngoyi.png',
    ],
    [
        'nom'      => 'Gerse Odicey KIANG-YOU',
        'role'     => 'Administrateur de bases de données',
        'texte'    => "J'assure la conception, l'administration et la maintenance des bases de données, tout en optimisant les requêtes et en garantissant l'intégrité et la fiabilité des informations.",
        'skills'   => ['MySQL', 'phpMyAdmin', 'XAMPP', 'Git & GitHub'],
        'whatsapp' => '242066099427',
        'github'   => 'gersekiang01-creator',
        'mail'     => 'gersekiang01@gmail.com',
    ],
];

/** Initiales d'un nom : « Alain Junior KALA » → « AK » (premier prénom + nom de famille). */
function equipe_initiales(string $nom): string
{
    $mots = preg_split('/\s+/u', trim($nom)) ?: [];
    if (count($mots) === 0) {
        return '';
    }
    $debut = mb_substr($mots[0], 0, 1, 'UTF-8');
    $fin   = count($mots) > 1 ? mb_substr($mots[count($mots) - 1], 0, 1, 'UTF-8') : '';

    return mb_strtoupper($debut . $fin, 'UTF-8');
}

function e(string $texte): string
{
    return htmlspecialchars($texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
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
    <link rel="stylesheet" href="<?= asset('assets/css/developpeurs.css') ?>">

    <!-- favicon -->
    <link rel="icon" type="image/png" href="assets/icons/hemip-192.png">
    <title>Développeurs | HEMIP</title>
    <?php require_once __DIR__ . '/seo-meta.php'; seo_meta('Développeurs | HEMIP', "Les étudiants qui ont conçu et développé le site web de HEMIP : leurs rôles, leurs compétences et leurs contributions.", 'developpeurs.php'); ?>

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

    <section class="dev-hero" aria-labelledby="dev-title">
        <div class="dev-hero-inner">
            <span class="dev-eyebrow">Les esprits derrière le projet</span>
            <h1 id="dev-title">Fait par nous,<br><em>pour HEMIP.</em></h1>
            <p>
                Un projet, plusieurs talents. Découvrez les étudiants qui ont développé
                le site web de HEMIP, leurs contributions et ce qu'ils savent faire.
            </p>
        </div>
    </section>

    <section class="dev-team" id="equipe" aria-labelledby="equipe-title">

        <div class="dev-intro">
            <h2 id="equipe-title">Notre équipe</h2>
            <p>Les talents, les rôles et les contributions.</p>
        </div>

        <ul class="dev-grid">
            <?php foreach ($equipe as $i => $m): ?>
                <?php
                    $prenom = explode(' ', trim($m['nom']))[0];
                    $liens  = [];
                    if (!empty($m['whatsapp'])) {
                        $liens[] = ['https://wa.me/' . rawurlencode($m['whatsapp']), 'ri-whatsapp-line', 'WhatsApp de ' . $prenom, true, 'dev-link--wa'];
                    }
                    if (!empty($m['github'])) {
                        $liens[] = ['https://github.com/' . rawurlencode($m['github']), 'ri-github-line', 'GitHub de ' . $prenom, true, ''];
                    }
                    if (!empty($m['mail'])) {
                        $liens[] = ['mailto:' . $m['mail'], 'ri-mail-line', 'E-mail de ' . $prenom, false, ''];
                    }
                    $contact = $liens[0] ?? null;
                ?>
                <li class="dev-card reveal">

                    <div class="dev-portrait">
                        <?php if (!empty($m['photo'])): ?>
                            <img
                                src="<?= e($m['photo']) ?>"
                                alt="Portrait de <?= e($m['nom']) ?>"
                                width="357" height="357"
                                loading="lazy" decoding="async"
                            >
                        <?php else: ?>
                            <span class="dev-avatar" aria-hidden="true"><?= e(equipe_initiales($m['nom'])) ?></span>
                        <?php endif; ?>
                        <span class="dev-index" aria-hidden="true"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    </div>

                    <div class="dev-body">
                        <span class="dev-role"><?= e($m['role']) ?></span>
                        <h3><?= e($m['nom']) ?></h3>
                        <p class="dev-text"><?= e($m['texte']) ?></p>

                        <ul class="dev-skills" aria-label="Compétences de <?= e($prenom) ?>">
                            <?php foreach ($m['skills'] as $skill): ?>
                                <li><?= e($skill) ?></li>
                            <?php endforeach; ?>
                        </ul>

                        <?php if ($liens): ?>
                            <div class="dev-links">
                                <?php foreach ($liens as [$href, $icone, $libelle, $externe, $classe]): ?>
                                    <a
                                        class="dev-link <?= e($classe) ?>"
                                        href="<?= e($href) ?>"
                                        aria-label="<?= e($libelle) ?>"
                                        <?= $externe ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                                    ><i class="<?= e($icone) ?>" aria-hidden="true"></i></a>
                                <?php endforeach; ?>
                                <?php if ($contact): ?>
                                    <a
                                        class="dev-contact"
                                        href="<?= e($contact[0]) ?>"
                                        <?= $contact[3] ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
                                    >Me contacter <span aria-hidden="true">↗</span></a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </li>
            <?php endforeach; ?>
        </ul>

    </section>

    <section class="dev-cta" aria-labelledby="dev-cta-title">
        <div class="dev-cta-inner">
            <div>
                <span class="dev-eyebrow dev-eyebrow--ink">Un projet en tête ?</span>
                <h2 id="dev-cta-title">Une idée, un projet ?<br>Construisons ensemble.</h2>
            </div>
            <div class="dev-cta-copy">
                <p>
                    Derrière chaque profil, une personne passionnée et prête à relever de nouveaux défis.
                    Notre équipe est à votre écoute pour échanger, répondre à vos questions et donner vie à vos idées.
                </p>
                <a class="dev-cta-link" href="contact.php#contact">Contactez-nous <span aria-hidden="true">→</span></a>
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
<script src="<?= asset('assets/js/pwa.js') ?>" defer></script>
<script type="module" src="<?= asset('assets/js/3d/motion.js') ?>"></script>
</body>
</html>
