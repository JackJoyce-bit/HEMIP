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

require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/includes/bibliotheque.php';

/* Filtres de recherche (GET) */
$filtres = [
    'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
    'filiere' => (string) ($_GET['filiere'] ?? ''),
    'annee' => (string) ($_GET['annee'] ?? ''),
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$erreurBase = false;
$memoires = [];
$total = 0;
$filieres = [];
$annees = [];
try {
    $filieres = biblio_filieres($connexion);
    $annees = biblio_annees_publiees($connexion);
    $total = biblio_compter($connexion, $filtres, true);
    $pages = max(1, (int) ceil($total / BIBLIO_PAR_PAGE));
    $page = min($page, $pages);
    $memoires = biblio_lister($connexion, $filtres, true, BIBLIO_PAR_PAGE, ($page - 1) * BIBLIO_PAR_PAGE);
} catch (Throwable $e) {
    $erreurBase = true;
    $pages = 1;
}
$filtresActifs = $filtres['q'] !== '' || $filtres['filiere'] !== '' || $filtres['annee'] !== '';

function catalogue_url(array $filtres, int $page): string
{
    $params = array_filter($filtres, static fn($v) => $v !== '');
    if ($page > 1) {
        $params['page'] = $page;
    }
    return 'catalogue_memoires.php' . ($params ? '?' . http_build_query($params) : '') . '#resultats';
}

/* Vérification des sessions existantes */
$adminConnecte = isset($_SESSION['admin_connecte'])
    && $_SESSION['admin_connecte'] === true;

$etudiantConnecte = isset($_SESSION['etudiant_connecte'])
    && $_SESSION['etudiant_connecte'] === true;

/* Libellés des filtres actifs (pastilles retirables) */
$pastilles = [];
if ($filtres['q'] !== '') {
    $pastilles[] = ['label' => '« ' . $filtres['q'] . ' »', 'url' => catalogue_url(array_merge($filtres, ['q' => '']), 1)];
}
if ($filtres['filiere'] !== '') {
    $nomFiliere = $filtres['filiere'] === 'autre' ? 'Autres filières' : ($filieres[(int) $filtres['filiere']] ?? null);
    if ($nomFiliere !== null) {
        $pastilles[] = ['label' => $nomFiliere, 'url' => catalogue_url(array_merge($filtres, ['filiere' => '']), 1)];
    }
}
if ($filtres['annee'] !== '') {
    $pastilles[] = ['label' => $filtres['annee'], 'url' => catalogue_url(array_merge($filtres, ['annee' => '']), 1)];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<script>document.documentElement.classList.add('js-motion');setTimeout(function(){document.documentElement.classList.add('motion-ready')},3500);</script>
<title>Catalogue des mémoires | HEMIP</title>
<?php require_once __DIR__ . '/seo-meta.php'; seo_meta('Catalogue des mémoires | HEMIP', "Parcourez le catalogue des mémoires de fin d'études validés et publiés par HEMIP : recherche par titre, auteur ou sujet, filtres par filière et par année académique.", 'catalogue_memoires.php'); ?>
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
<link rel="stylesheet" href="<?= asset('assets/css/bibliotheque-catalogue.css') ?>">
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
                <a href="bibliotheque.php" class="active">Bibliothèque</a>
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

    <!-- ===== Bannière compacte ===== -->
    <section class="bk-hero bk-hero--compact" data-shelf-hero aria-labelledby="cat-title">
        <canvas class="bk-hero-canvas" aria-hidden="true"></canvas>
        <div class="bk-hero-inner">
            <div class="bk-hero-copy">
                <nav class="bk-crumbs bk-rise" aria-label="Fil d'Ariane">
                    <a href="bibliotheque.php">Bibliothèque</a>
                    <i class="ri-arrow-right-s-line" aria-hidden="true"></i>
                    <span aria-current="page">Catalogue</span>
                </nav>
                <h1 id="cat-title">Explorez les mémoires <em>de notre institut.</em></h1>
                <p class="bk-lead bk-rise">Retrouvez les travaux de fin d'études validés et publiés par l'Institut HEMIP. Découvrez les recherches et les connaissances produites par nos étudiants.</p>
                <ul class="bk-facts bk-rise">
                    <?php if (!$erreurBase && $total > 0 && !$filtresActifs): ?>
                        <li><strong data-count><?= (int) $total ?></strong> <span>mémoire<?= $total > 1 ? 's' : '' ?> publié<?= $total > 1 ? 's' : '' ?></span></li>
                    <?php else: ?>
                        <li><i class="ri-book-2-line" aria-hidden="true"></i> <span>Catalogue numérique HEMIP</span></li>
                    <?php endif; ?>
                    <li><i class="ri-eye-line" aria-hidden="true"></i> <span>Lecture libre en ligne</span></li>
                    <li><i class="ri-shield-check-line" aria-hidden="true"></i> <span>Travaux validés</span></li>
                </ul>
            </div>
        </div>
    </section>

    <!-- ===== Recherche, filtres et résultats ===== -->
    <section class="bk-catalogue" aria-labelledby="cat-search-title">
        <div class="bk-wrap">

            <form class="bk-panel" method="get" action="catalogue_memoires.php" role="search">
                <h2 id="cat-search-title" class="bk-panel-title"><i class="ri-search-eye-line" aria-hidden="true"></i> Trouver un mémoire</h2>

                <div class="bk-field bk-field--search">
                    <label for="rechercheMemoire">Titre, auteur ou sujet</label>
                    <div class="bk-input">
                        <i class="ri-search-line" aria-hidden="true"></i>
                        <input type="search" id="rechercheMemoire" name="q" value="<?= biblio_h($filtres['q']) ?>" maxlength="100" placeholder="Ex. : gestion scolaire, réseau électrique…" autocomplete="off">
                    </div>
                </div>

                <div class="bk-field">
                    <label for="filtreFiliere">Filière</label>
                    <div class="bk-input bk-input--select">
                        <select id="filtreFiliere" name="filiere">
                            <option value="">Toutes les filières</option>
                            <?php foreach ($filieres as $idF => $nomF): ?>
                                <option value="<?= (int) $idF ?>"<?= $filtres['filiere'] === (string) $idF ? ' selected' : '' ?>><?= biblio_h($nomF) ?></option>
                            <?php endforeach; ?>
                            <option value="autre"<?= $filtres['filiere'] === 'autre' ? ' selected' : '' ?>>Autres filières</option>
                        </select>
                        <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                    </div>
                </div>

                <div class="bk-field">
                    <label for="filtreAnnee">Année académique</label>
                    <div class="bk-input bk-input--select">
                        <select id="filtreAnnee" name="annee">
                            <option value="">Toutes les années</option>
                            <?php foreach ($annees as $a): ?>
                                <option value="<?= biblio_h($a) ?>"<?= $filtres['annee'] === $a ? ' selected' : '' ?>><?= biblio_h($a) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                    </div>
                </div>

                <button type="submit" class="bk-btn bk-btn--navy bk-panel-submit"><i class="ri-search-line" aria-hidden="true"></i> Rechercher</button>
            </form>

            <div class="bk-results-bar" id="resultats">
                <p class="bk-results-count" aria-live="polite">
                    <strong><?= (int) $total ?></strong> résultat<?= $total > 1 ? 's' : '' ?>
                    <?php if ($filtresActifs): ?><span>pour votre recherche</span><?php else: ?><span>dans la collection</span><?php endif; ?>
                </p>
                <?php if ($pastilles): ?>
                    <ul class="bk-active" aria-label="Filtres actifs">
                        <?php foreach ($pastilles as $p): ?>
                            <li><a href="<?= biblio_h($p['url']) ?>" aria-label="Retirer le filtre <?= biblio_h($p['label']) ?>"><?= biblio_h($p['label']) ?> <i class="ri-close-line" aria-hidden="true"></i></a></li>
                        <?php endforeach; ?>
                        <li><a class="bk-active-reset" href="catalogue_memoires.php#resultats"><i class="ri-refresh-line" aria-hidden="true"></i> Tout réinitialiser</a></li>
                    </ul>
                <?php endif; ?>
            </div>

            <?php if ($erreurBase): ?>

                <div class="bk-empty">
                    <div class="bk-empty-icon" aria-hidden="true"><i class="ri-error-warning-line"></i></div>
                    <h3>Catalogue momentanément indisponible</h3>
                    <p>Nous ne parvenons pas à charger les mémoires. Veuillez réessayer dans quelques instants.</p>
                    <a class="bk-btn bk-btn--navy" href="bibliotheque.php"><i class="ri-arrow-left-line" aria-hidden="true"></i> Retour à la bibliothèque</a>
                </div>

            <?php elseif ($memoires): ?>

                <div class="memoire-grid">
                    <?php foreach ($memoires as $m): ?>
                        <?= biblio_carte($m) ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($pages > 1): ?>
                    <nav class="memoire-pagination" aria-label="Pagination du catalogue">
                        <?php if ($page > 1): ?>
                            <a href="<?= biblio_h(catalogue_url($filtres, $page - 1)) ?>" rel="prev"><i class="ri-arrow-left-s-line"></i> Précédent</a>
                        <?php endif; ?>
                        <span>Page <?= (int) $page ?> sur <?= (int) $pages ?></span>
                        <?php if ($page < $pages): ?>
                            <a href="<?= biblio_h(catalogue_url($filtres, $page + 1)) ?>" rel="next">Suivant <i class="ri-arrow-right-s-line"></i></a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>

            <?php else: ?>

                <div class="bk-empty">
                    <div class="bk-empty-art" aria-hidden="true">
                        <span class="bk-empty-book"><i></i><i></i><i></i></span>
                    </div>
                    <?php if ($filtresActifs): ?>
                        <h3>Aucun mémoire ne correspond à votre recherche</h3>
                        <p>Essayez d'autres mots-clés ou retirez un filtre pour élargir les résultats.</p>
                        <a class="bk-btn bk-btn--navy" href="catalogue_memoires.php#resultats"><i class="ri-refresh-line" aria-hidden="true"></i> Réinitialiser la recherche</a>
                    <?php else: ?>
                        <h3>Aucun mémoire disponible pour le moment</h3>
                        <p>Les mémoires validés et officiellement publiés par l'administration apparaîtront ici. Revenez prochainement découvrir les travaux de nos étudiants.</p>
                        <a class="bk-btn bk-btn--navy" href="bibliotheque.php"><i class="ri-arrow-left-line" aria-hidden="true"></i> Retour à la bibliothèque</a>
                    <?php endif; ?>
                </div>

            <?php endif; ?>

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
