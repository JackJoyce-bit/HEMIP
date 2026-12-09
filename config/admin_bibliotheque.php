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
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Administration de la bibliothèque | HEMIP</title>

    <link href="<?= asset('assets/vendor/remixicon/remixicon.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/pwa.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/hemip-theme.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/responsive.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/admin_bibliotheque.css') ?>">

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

    <main class="admin-biblio-page">

        <!-- BANDEAU -->
        <section class="admin-biblio-hero">
            <div class="admin-biblio-hero-content">
                <span class="admin-biblio-eyebrow">
                    <i class="ri-shield-user-line"></i>
                    ESPACE DE GESTION
                </span>

                <h1>Administration de la bibliothèque</h1>

                <p>
                    Gérez les mémoires universitaires de HEMIP,
                    leurs informations et leur mise à disposition
                    dans la bibliothèque numérique.
                </p>
            </div>
        </section>

        <section class="admin-biblio-main">

            <!-- NAVIGATION INTERNE -->
            <div class="admin-biblio-topbar">
                <div class="admin-biblio-breadcrumb">
                    <a href="bibliotheque.php">Bibliothèque</a>
                    <i class="ri-arrow-right-s-line"></i>
                    <span>Administration</span>
                </div>

                <span class="admin-biblio-mode">
                    <i class="ri-settings-3-line"></i>
                    Interface de gestion
                </span>
            </div>

            <!-- INTRODUCTION -->
            <div class="admin-biblio-welcome">
                <div>
                    <span class="admin-biblio-label">TABLEAU DE BORD</span>
                    <h2>Gestion des mémoires</h2>
                    <p>
                        Ajoutez, organisez et gérez les documents
                        destinés à la bibliothèque numérique.
                    </p>
                </div>

                <a href="#formulaire-memoire" class="admin-add-button">
                    <i class="ri-add-line"></i>
                    Ajouter un mémoire
                </a>
            </div>

            <!-- STATISTIQUES -->
            <div class="admin-biblio-stats">

                <article class="admin-stat-card">
                    <div class="admin-stat-icon stat-blue">
                        <i class="ri-book-2-line"></i>
                    </div>
                    <div>
                        <span>Total des mémoires</span>
                        <strong>—</strong>
                        <small>Enregistrés dans la bibliothèque</small>
                    </div>
                </article>

                <article class="admin-stat-card">
                    <div class="admin-stat-icon stat-green">
                        <i class="ri-checkbox-circle-line"></i>
                    </div>
                    <div>
                        <span>Mémoires publiés</span>
                        <strong>—</strong>
                        <small>Visibles dans le catalogue</small>
                    </div>
                </article>

                <article class="admin-stat-card">
                    <div class="admin-stat-icon stat-orange">
                        <i class="ri-time-line"></i>
                    </div>
                    <div>
                        <span>En attente</span>
                        <strong>—</strong>
                        <small>Non encore publiés</small>
                    </div>
                </article>

                <article class="admin-stat-card">
                    <div class="admin-stat-icon stat-purple">
                        <i class="ri-file-pdf-line"></i>
                    </div>
                    <div>
                        <span>Documents PDF</span>
                        <strong>—</strong>
                        <small>Fichiers associés aux mémoires</small>
                    </div>
                </article>

            </div>

            <!-- FORMULAIRE D'AJOUT -->
            <section class="admin-panel" id="formulaire-memoire">

                <div class="admin-panel-heading">
                    <div>
                        <span class="admin-biblio-label">NOUVEAU DOCUMENT</span>
                        <h2>Ajouter un mémoire</h2>
                        <p>Renseignez les informations du mémoire à intégrer.</p>
                    </div>

                    <div class="admin-panel-heading-icon">
                        <i class="ri-file-add-line"></i>
                    </div>
                </div>

                <div class="admin-form-illustration">
                    <img src="assets/img/livre3(2).jpeg" alt="Livre académique" style="width: 100%; height: 200px; object-fit: cover; border-radius: 12px;">
                </div>

                <form class="admin-memoire-form" onsubmit="return false;">

                    <div class="admin-form-section-title">
                        <i class="ri-information-line"></i>
                        Informations générales
                    </div>

                    <div class="admin-form-grid">

                        <div class="admin-form-group full-width">
                            <label for="titreMemoire">Titre du mémoire *</label>
                            <input type="text" id="titreMemoire"
                                placeholder="Saisir le titre complet du mémoire">
                        </div>

                        <div class="admin-form-group">
                            <label for="auteurMemoire">Nom et prénom de l'auteur *</label>
                            <input type="text" id="auteurMemoire"
                                placeholder="Nom complet de l'étudiant">
                        </div>

                        <div class="admin-form-group">
                            <label for="filiereMemoire">Filière *</label>
                            <select id="filiereMemoire">
                                <option value="">Sélectionner une filière</option>
                                <option value="Genie logiciel">Génie logiciel</option>
                                <option value="Gestion">Gestion</option>
                                <option value="Informatique">Informatique</option>
                                <option value="Autre">Autre</option>
                            </select>
                        </div>

                        <div class="admin-form-group">
                            <label for="anneeMemoire">Année académique *</label>
                            <input type="text" id="anneeMemoire"
                                placeholder="Ex. : 2025-2026">
                        </div>

                        <div class="admin-form-group">
                            <label for="directeurMemoire">Directeur de mémoire</label>
                            <input type="text" id="directeurMemoire"
                                placeholder="Nom du directeur de mémoire">
                        </div>

                        <div class="admin-form-group full-width">
                            <label for="resumeMemoire">Résumé du mémoire *</label>
                            <textarea id="resumeMemoire" rows="5"
                                placeholder="Présentez brièvement le contenu et les objectifs du mémoire..."></textarea>
                        </div>

                        <div class="admin-form-group full-width">
                            <label for="motsClesMemoire">Mots-clés</label>
                            <input type="text" id="motsClesMemoire"
                                placeholder="Ex. : Informatique, gestion, application web">
                            <small>Séparez les mots-clés par des virgules.</small>
                        </div>

                    </div>

                    <div class="admin-form-divider"></div>

                    <div class="admin-form-section-title">
                        <i class="ri-file-pdf-line"></i>
                        Document à joindre
                    </div>

                    <div class="admin-upload-area">
                        <i class="ri-upload-cloud-2-line"></i>
                        <h3>Importer le mémoire au format PDF</h3>
                        <p>Sélectionnez le fichier PDF depuis votre appareil.</p>

                        <label for="fichierMemoire" class="admin-upload-button">
                            <i class="ri-folder-open-line"></i>
                            Choisir un fichier
                        </label>

                        <input type="file" id="fichierMemoire"
                            accept=".pdf,application/pdf">

                        <span class="admin-upload-filename" id="nomFichier">
                            Aucun fichier sélectionné
                        </span>

                        <small>Format accepté : PDF uniquement.</small>
                    </div>

                    <div class="admin-form-actions">
                        <button type="reset" class="admin-reset-button">
                            <i class="ri-refresh-line"></i>
                            Réinitialiser
                        </button>

                        <button type="button" class="admin-save-button" disabled>
                            <i class="ri-save-line"></i>
                            Enregistrer le mémoire
                        </button>
                    </div>

                    <p class="admin-form-note">
                        <i class="ri-information-line"></i>
                        Formulaire d'interface : l'enregistrement sera activé
                        après la connexion à la base de données.
                    </p>

                </form>
            </section>

            <!-- LISTE DES MÉMOIRES -->
            <section class="admin-panel admin-memoires-list">

                <div class="admin-panel-heading">
                    <div>
                        <span class="admin-biblio-label">DOCUMENTS ENREGISTRÉS</span>
                        <h2>Liste des mémoires</h2>
                        <p>Consultez et gérez les documents de la bibliothèque.</p>
                    </div>
                </div>

                <div class="admin-list-toolbar">
                    <div class="admin-list-search">
                        <i class="ri-search-line"></i>
                        <input type="search" placeholder="Rechercher un mémoire..."
                            aria-label="Rechercher un mémoire" disabled>
                    </div>

                    <select aria-label="Filtrer par statut" disabled>
                        <option>Tous les statuts</option>
                        <option>Publié</option>
                        <option>En attente</option>
                    </select>
                </div>

                <div class="admin-empty-state">
                    <div class="admin-empty-visual">
                        <img src="assets/img/livre2 (9).jpeg" alt="Bibliothèque vide" style="width: 100%; height: 100%; object-fit: cover; border-radius: 12px;">
                    </div>

                    <div class="admin-empty-icon">
                        <i class="ri-folder-open-line"></i>
                    </div>

                    <h3>Aucun mémoire enregistré pour le moment</h3>

                    <p>
                        Les mémoires ajoutés et enregistrés apparaîtront
                        dans cette liste. Vous pourrez ensuite modifier
                        leurs informations et gérer leur publication.
                    </p>

                    <a href="#formulaire-memoire">
                        <i class="ri-add-line"></i>
                        Ajouter le premier mémoire
                    </a>
                </div>

            </section>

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

    <script>
        const fichierMemoire = document.getElementById('fichierMemoire');
        const nomFichier = document.getElementById('nomFichier');

        fichierMemoire.addEventListener('change', function () {
            nomFichier.textContent = this.files.length
                ? this.files[0].name
                : 'Aucun fichier sélectionné';
        });
    </script>

    <script src="<?= asset('assets/js/main.js') ?>"></script>
    <script src="<?= asset('assets/js/pwa.js') ?>" defer></script>

</body>
</html>