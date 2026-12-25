<?php
if (!function_exists('asset')) {
    function asset($p) {
        $f = __DIR__ . '/' . $p;
        return $p . '?v=' . (is_file($f) ? filemtime($f) : '1');
    }
}

session_start();

$adminConnecte =
    isset($_SESSION['admin_connecte']) &&
    $_SESSION['admin_connecte'] === true;

$etudiantConnecte =
    isset($_SESSION['etudiant_connecte']) &&
    $_SESSION['etudiant_connecte'] === true;

$memoireId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/includes/bibliotheque.php';

/* Mémoire non publié : visible uniquement par le SuperAdmin (aperçu) */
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $memoire ? 'Lecture : ' . biblio_h($memoire['titre']) . ' | HEMIP' : 'Document introuvable | HEMIP' ?></title>

    <link href="<?= asset('assets/vendor/remixicon/remixicon.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/pwa.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/hemip-theme.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/consulter_memoire.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/bibliotheque-data.css') ?>">

    <link rel="icon" type="image/png" href="assets/icons/hemip-192.png">
</head>

<body>

    <!-- EN-TÊTE OFFICIEL HEMIP -->
    <header class="header">
        <nav class="navbar">
            <a href="index.php" class="logo">
                <img src="assets/img/logo-hemip.jpg" alt="Logo HEMIP">
                <span>HEMIP</span>
            </a>

            <button class="menu-btn" id="menu-btn" type="button"
                aria-label="Ouvrir le menu de navigation"
                aria-expanded="false" aria-controls="nav-list">
                <span aria-hidden="true">☰</span>
            </button>

            <ul class="nav-list" id="nav-list">
                <li><a href="index.php">Accueil</a></li>
                <li><a href="index.php#formations">Formations</a></li>
                <li><a href="inscription.php">Inscription</a></li>
                <li><a href="actualite.php">Actualités</a></li>
                <li><a href="bibliotheque.php" aria-current="page">Bibliothèque</a></li>
                <li><a href="realisations.php">Nos réalisations</a></li>
                <li><a href="contact.php">Contact</a></li>
                <li><a href="faq.php">FAQ</a></li>
                <li><a href="a-propos.php">À propos</a></li>

                <?php if ($adminConnecte): ?>
                    <li><a href="dashboard.php" title="Tableau de bord"><i class="ri-dashboard-line"></i></a></li>
                    <li class="admin-status"><i class="ri-admin-line"></i><span>Connecté</span></li>
                <?php elseif ($etudiantConnecte): ?>
                    <li><a href="etudiant.php" title="Mon espace étudiant"><i class="ri-user-3-line"></i></a></li>
                    <li class="admin-status"><i class="ri-user-line"></i><span>Connecté</span></li>
                <?php else: ?>
                    <li><a href="login.php" title="Connexion administrateur"><i class="ri-admin-line"></i></a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <!-- CONTENU DE LA CONSULTATION -->
    <main class="consultation-page">

        <section class="consultation-hero">
            <div class="consultation-hero-content">
                <span class="consultation-eyebrow">
                    <i class="ri-book-open-line"></i>
                    Bibliothèque numérique HEMIP
                </span>

                <h1>Consultation du mémoire</h1>

                <p>
                    Accédez au document et consultez les travaux
                    universitaires disponibles dans la bibliothèque numérique.
                </p>
            </div>
        </section>

        <section class="consultation-main">

            <div class="consultation-breadcrumb">
                <a href="bibliotheque.php">Bibliothèque</a>
                <i class="ri-arrow-right-s-line"></i>
                <a href="catalogue_memoires.php">Catalogue</a>
                <i class="ri-arrow-right-s-line"></i>
                <a href="details_memoire.php?id=<?= $memoireId ?>">Détails du mémoire</a>
                <i class="ri-arrow-right-s-line"></i>
                <span>Consultation</span>
            </div>

            <div class="consultation-heading">
                <div>
                    <span class="consultation-label">LECTURE EN LIGNE</span>
                    <h2><?= $memoire ? biblio_h($memoire['titre']) : 'Document introuvable' ?></h2>
                    <p>
                        <?php if ($memoire): ?>
                            Par <?= biblio_h($memoire['auteur']) ?> · <?= biblio_h($memoire['annee_academique']) ?>
                        <?php else: ?>
                            Ce mémoire n'existe pas ou n'est pas (ou plus) publié.
                        <?php endif; ?>
                    </p>
                </div>

                <a href="details_memoire.php?id=<?= $memoireId ?>"
                   class="consultation-back">
                    <i class="ri-arrow-left-line"></i>
                    Retour aux détails
                </a>
            </div>

            <div class="pdf-viewer-card">

                <div class="pdf-viewer-toolbar">
                    <div class="pdf-file-information">
                        <i class="ri-file-pdf-line"></i>
                        <div>
                            <strong>Document PDF</strong>
                            <span>Bibliothèque numérique HEMIP</span>
                        </div>
                    </div>

                    <?php if ($memoire): ?>
                        <a class="pdf-open-link" href="lire_memoire.php?id=<?= (int) $memoire['id_memoire'] ?>" target="_blank" rel="noopener">
                            <i class="ri-external-link-line"></i> Ouvrir dans un nouvel onglet
                        </a>
                        <?php endif; ?>
                        <span class="pdf-viewer-status">
                        <i class="ri-shield-check-line"></i>
                        Consultation
                    </span>
                </div>

                <div class="pdf-viewer-area">
                    <?php if ($memoire): ?>
                    <iframe
                        class="memoire-pdf-frame"
                        src="lire_memoire.php?id=<?= (int) $memoire['id_memoire'] ?>#toolbar=0&amp;navpanes=0&amp;view=FitH"
                        title="Mémoire : <?= biblio_h($memoire['titre']) ?>"
                    ></iframe>
                    <?php else: ?>
                    <div class="pdf-empty-state">
                        <div class="pdf-empty-visual">
                            <img src="assets/img/livre1 (8).jpeg" alt="Document PDF" style="width: 100%; height: 100%; object-fit: cover; border-radius: 12px;">
                        </div>

                        <div class="pdf-empty-icon">
                            <i class="ri-file-pdf-line"></i>
                        </div>

                        <h3>Document indisponible</h3>

                        <p>
                            Ce mémoire n'est pas disponible à la lecture.
                            Parcourez le catalogue pour découvrir les
                            mémoires publiés par HEMIP.
                        </p>

                        <a href="catalogue_memoires.php" class="pdf-return-button">
                            <i class="ri-book-open-line"></i>
                            Retourner au catalogue
                        </a>
                    </div>
                    <?php endif; ?>
                    </div>

                <div class="pdf-viewer-footer">
                    <i class="ri-information-line"></i>
                    <span>
                        La consultation des mémoires publiés est destinée
                        à un usage académique et pédagogique.
                    </span>
                </div>

            </div>

            <div class="consultation-notice">
                <i class="ri-lock-line"></i>
                <p>
                    Les documents accessibles dans cette bibliothèque
                    correspondent aux mémoires validés et publiés par HEMIP.
                </p>
            </div>

        </section>
    </main>

    <!-- PIED DE PAGE OFFICIEL HEMIP -->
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
                        <a href="tel:+242069149242">+242 06 914 92 42</a>
                    </li>
                    <li>
                        <i class="ri-phone-line"></i>
                        <a href="tel:+242063560677">+242 06 356 06 77</a>
                    </li>
                    <li>
                        <i class="ri-whatsapp-line"></i>
                        <a href="https://wa.me/242055865094" target="_blank">WhatsApp</a>
                    </li>
                </ul>
            </div>

            <div class="footer-col">
                <h3>Suivez-nous</h3>
                <p class="social-text">
                    Retrouvez HEMIP sur nos réseaux sociaux.
                </p>

                <div class="social-links">
                    <a href="https://vm.tiktok.com/ZS9kFSarLrbTD-96s9G/"
                       class="social-link" aria-label="TikTok">
                        <i class="ri-tiktok-line"></i>
                    </a>

                    <a href="https://www.facebook.com/hemipcongo"
                       class="social-link" aria-label="Facebook">
                        <i class="ri-facebook-fill"></i>
                    </a>

                    <a href="https://wa.me/242055865094"
                       class="social-link" aria-label="WhatsApp" target="_blank">
                        <i class="ri-whatsapp-line"></i>
                    </a>
                </div>
            </div>

        </div>

        <div class="footer-bottom">
            <p>©️ 2026 HEMIP. Tous droits réservés.</p>
            <p>Haute École de Management et de l'Ingénierie la Percée</p>
        </div>
    </footer>

    <script src="<?= asset('assets/js/main.js') ?>"></script>
    <script src="<?= asset('assets/js/pwa.js') ?>" defer></script>

</body>
</html>