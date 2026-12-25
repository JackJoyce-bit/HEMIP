<?php
if (!function_exists('asset')) {
    function asset($p) {
        $f = __DIR__ . '/' . $p;
        return $p . '?v=' . (is_file($f) ? filemtime($f) : '1');
    }
}

require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/includes/bibliotheque.php';

/* Accès réservé au SuperAdmin (rôle relu en base à chaque requête) */
$compte = hemip_require_role($connexion, 'SuperAdmin');
$adminConnecte = true;
$etudiantConnecte = false;

$flash = $_SESSION['biblio_flash'] ?? null;
unset($_SESSION['biblio_flash']);
$erreurs = [];
$saisie = [];
$idEdition = 0;
$filieres = biblio_filieres($connexion);

function biblio_flash(string $type, string $message): void
{
    $_SESSION['biblio_flash'] = ['type' => $type, 'message' => $message];
}

function biblio_retour(string $ancre = ''): void
{
    header('Location: admin_bibliotheque.php' . $ancre);
    exit;
}

/* Formulaire dépassant post_max_size : PHP vide alors $_POST et $_FILES */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    biblio_flash('error', 'Le fichier est trop volumineux (maximum ' . (int) (BIBLIO_TAILLE_MAX / 1048576) . ' Mo).');
    biblio_retour('#formulaire-memoire');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hemip_csrf_valid($_POST['csrf'] ?? null)) {
        biblio_flash('error', 'La session du formulaire a expiré. Veuillez réessayer.');
        biblio_retour();
    }

    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    try {
        if ($action === 'creer' || $action === 'modifier') {
            $existant = null;
            if ($action === 'modifier') {
                $existant = biblio_trouver($connexion, $id);
                if ($existant === null) {
                    biblio_flash('error', 'Ce mémoire n’existe plus.');
                    biblio_retour();
                }
                $idEdition = $id;
            }

            [$donnees, $erreurs] = biblio_valider_saisie($_POST, $filieres);
            $saisie = $donnees;

            $fichier = $_FILES['fichier'] ?? null;
            $fichierEnvoye = $fichier !== null && (int) $fichier['error'] !== UPLOAD_ERR_NO_FILE;
            if ($action === 'creer' && !$fichierEnvoye) {
                $erreurs[] = 'Le document PDF du mémoire est obligatoire.';
            }

            $stocke = null;
            if (!$erreurs && $fichierEnvoye) {
                try {
                    $stocke = pedagogie_enregistrer_fichier($fichier, HEMIP_TYPES_PDF, BIBLIO_TAILLE_MAX, BIBLIO_DOSSIER);
                } catch (RuntimeException $e) {
                    $erreurs[] = $e->getMessage();
                }
            }

            if (!$erreurs) {
                try {
                    if ($action === 'creer') {
                        $publier = isset($_POST['publier']) && $_POST['publier'] === '1';
                        $requete = $connexion->prepare(
                            'INSERT INTO memoire (titre, auteur, id_filiere, annee_academique, directeur, resume, mots_cles, fichier_pdf, taille_pdf, statut, id_admin, date_publication)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                        );
                        $requete->execute([
                            $donnees['titre'], $donnees['auteur'], $donnees['id_filiere'], $donnees['annee_academique'],
                            $donnees['directeur'], $donnees['resume'], $donnees['mots_cles'],
                            $stocke['chemin'], $stocke['taille'],
                            $publier ? 'Publié' : 'En attente', (int) $compte['idAdmin'],
                            $publier ? date('Y-m-d H:i:s') : null,
                        ]);
                        biblio_flash('success', $publier ? 'Mémoire enregistré et publié.' : 'Mémoire enregistré (en attente de publication).');
                    } else {
                        $requete = $connexion->prepare(
                            'UPDATE memoire SET titre = ?, auteur = ?, id_filiere = ?, annee_academique = ?, directeur = ?, resume = ?, mots_cles = ?'
                            . ($stocke ? ', fichier_pdf = ?, taille_pdf = ?' : '') . ' WHERE id_memoire = ?'
                        );
                        $params = [
                            $donnees['titre'], $donnees['auteur'], $donnees['id_filiere'], $donnees['annee_academique'],
                            $donnees['directeur'], $donnees['resume'], $donnees['mots_cles'],
                        ];
                        if ($stocke) {
                            $params[] = $stocke['chemin'];
                            $params[] = $stocke['taille'];
                        }
                        $params[] = $id;
                        $requete->execute($params);
                        if ($stocke) {
                            pedagogie_supprimer_fichier((string) $existant['fichier_pdf']);
                        }
                        biblio_flash('success', 'Mémoire mis à jour.');
                    }
                    biblio_retour();
                } catch (PDOException $e) {
                    if ($stocke) {
                        pedagogie_supprimer_fichier($stocke['chemin']);
                    }
                    error_log('[bibliotheque] ' . $e->getMessage());
                    $erreurs[] = 'L’enregistrement a échoué. Veuillez réessayer.';
                }
            }
        } elseif ($action === 'publier' || $action === 'depublier') {
            $memoire = biblio_trouver($connexion, $id);
            if ($memoire === null) {
                biblio_flash('error', 'Ce mémoire n’existe plus.');
            } elseif ($action === 'publier') {
                $connexion->prepare("UPDATE memoire SET statut = 'Publié', date_publication = COALESCE(date_publication, NOW()) WHERE id_memoire = ?")->execute([$id]);
                biblio_flash('success', 'Mémoire publié : il est visible dans le catalogue.');
            } else {
                $connexion->prepare("UPDATE memoire SET statut = 'En attente' WHERE id_memoire = ?")->execute([$id]);
                biblio_flash('success', 'Mémoire retiré du catalogue (en attente).');
            }
            biblio_retour('#liste-memoires');
        } elseif ($action === 'supprimer') {
            $memoire = biblio_trouver($connexion, $id);
            if ($memoire === null) {
                biblio_flash('error', 'Ce mémoire n’existe plus.');
            } else {
                $connexion->prepare('DELETE FROM memoire WHERE id_memoire = ?')->execute([$id]);
                pedagogie_supprimer_fichier((string) $memoire['fichier_pdf']);
                biblio_flash('success', 'Mémoire supprimé définitivement.');
            }
            biblio_retour('#liste-memoires');
        } else {
            biblio_flash('error', 'Action inconnue.');
            biblio_retour();
        }
    } catch (Throwable $e) {
        error_log('[bibliotheque] ' . $e->getMessage());
        biblio_flash('error', 'Une erreur est survenue. Veuillez réessayer.');
        biblio_retour();
    }
}

/* Mode édition (GET) : préremplit le formulaire */
if ($idEdition === 0 && isset($_GET['modifier'])) {
    $aEditer = biblio_trouver($connexion, (int) $_GET['modifier']);
    if ($aEditer !== null) {
        $idEdition = (int) $aEditer['id_memoire'];
        $saisie = [
            'titre' => $aEditer['titre'],
            'auteur' => $aEditer['auteur'],
            'filiere_saisie' => $aEditer['id_filiere'] === null ? 'autre' : (string) $aEditer['id_filiere'],
            'annee_academique' => $aEditer['annee_academique'],
            'directeur' => $aEditer['directeur'],
            'resume' => $aEditer['resume'],
            'mots_cles' => $aEditer['mots_cles'],
        ];
    }
}
$edition = $idEdition > 0;
$champ = static fn(string $nom): string => biblio_h($saisie[$nom] ?? '');

/* Liste et statistiques */
$filtres = [
    'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
    'statut' => (string) ($_GET['statut'] ?? ''),
];
$pageListe = max(1, (int) ($_GET['page'] ?? 1));
$parPage = 10;
$totalListe = biblio_compter($connexion, $filtres, false);
$pagesListe = max(1, (int) ceil($totalListe / $parPage));
$pageListe = min($pageListe, $pagesListe);
$liste = biblio_lister($connexion, $filtres, false, $parPage, ($pageListe - 1) * $parPage);
$stats = $connexion->query("SELECT COUNT(*) AS total, COALESCE(SUM(statut = 'Publié'), 0) AS publies, COALESCE(SUM(statut = 'En attente'), 0) AS attente, COALESCE(SUM(taille_pdf), 0) AS octets FROM memoire")->fetch(PDO::FETCH_ASSOC);

function admin_liste_url(array $filtres, int $page): string
{
    $params = array_filter($filtres, static fn($v) => $v !== '');
    if ($page > 1) {
        $params['page'] = $page;
    }
    return 'admin_bibliotheque.php' . ($params ? '?' . http_build_query($params) : '') . '#liste-memoires';
}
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

            <?php if ($flash): ?>
                <div class="memoire-flash memoire-flash-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="<?= $flash['type'] === 'success' ? 'status' : 'alert' ?>">
                    <i class="<?= $flash['type'] === 'success' ? 'ri-checkbox-circle-line' : 'ri-error-warning-line' ?>" aria-hidden="true"></i>
                    <span><?= biblio_h($flash['message']) ?></span>
                </div>
            <?php endif; ?>

            <!-- STATISTIQUES -->
            <div class="admin-biblio-stats">

                <article class="admin-stat-card">
                    <div class="admin-stat-icon stat-blue">
                        <i class="ri-book-2-line"></i>
                    </div>
                    <div>
                        <span>Total des mémoires</span>
                        <strong><?= (int) $stats['total'] ?></strong>
                        <small>Enregistrés dans la bibliothèque</small>
                    </div>
                </article>

                <article class="admin-stat-card">
                    <div class="admin-stat-icon stat-green">
                        <i class="ri-checkbox-circle-line"></i>
                    </div>
                    <div>
                        <span>Mémoires publiés</span>
                        <strong><?= (int) $stats['publies'] ?></strong>
                        <small>Visibles dans le catalogue</small>
                    </div>
                </article>

                <article class="admin-stat-card">
                    <div class="admin-stat-icon stat-orange">
                        <i class="ri-time-line"></i>
                    </div>
                    <div>
                        <span>En attente</span>
                        <strong><?= (int) $stats['attente'] ?></strong>
                        <small>Non encore publiés</small>
                    </div>
                </article>

                <article class="admin-stat-card">
                    <div class="admin-stat-icon stat-purple">
                        <i class="ri-file-pdf-line"></i>
                    </div>
                    <div>
                        <span>Documents PDF</span>
                        <strong><?= (int) $stats['total'] ?></strong>
                        <small><?= biblio_h(biblio_taille_lisible((int) $stats['octets'])) ?> au total</small>
                    </div>
                </article>

            </div>

            <!-- FORMULAIRE D'AJOUT -->
            <section class="admin-panel" id="formulaire-memoire">

                <div class="admin-panel-heading">
                    <div>
                        <span class="admin-biblio-label"><?= $edition ? 'MODIFICATION' : 'NOUVEAU DOCUMENT' ?></span>
                        <h2><?= $edition ? 'Modifier le mémoire' : 'Ajouter un mémoire' ?></h2>
                        <p><?= $edition ? 'Mettez à jour les informations ou remplacez le document PDF.' : 'Renseignez les informations du mémoire à intégrer.' ?></p>
                    </div>

                    <div class="admin-panel-heading-icon">
                        <i class="ri-file-add-line"></i>
                    </div>
                </div>

                <div class="admin-form-illustration">
                    <img src="assets/img/livre3(2).jpeg" alt="Livre académique" style="width: 100%; height: 200px; object-fit: cover; border-radius: 12px;">
                </div>

                <form class="admin-memoire-form" method="post" action="admin_bibliotheque.php#formulaire-memoire" enctype="multipart/form-data" novalidate>

                    <?= hemip_csrf_input() ?>
                    <input type="hidden" name="action" value="<?= $edition ? 'modifier' : 'creer' ?>">
                    <?php if ($edition): ?>
                        <input type="hidden" name="id" value="<?= (int) $idEdition ?>">
                    <?php endif; ?>

                    <?php if ($erreurs): ?>
                        <div class="memoire-flash memoire-flash-error" role="alert">
                            <i class="ri-error-warning-line" aria-hidden="true"></i>
                            <ul>
                                <?php foreach ($erreurs as $erreur): ?>
                                    <li><?= biblio_h($erreur) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="admin-form-section-title">
                        <i class="ri-information-line"></i>
                        Informations générales
                    </div>

                    <div class="admin-form-grid">

                        <div class="admin-form-group full-width">
                            <label for="titreMemoire">Titre du mémoire *</label>
                            <input type="text" id="titreMemoire" name="titre" maxlength="255" required
                                value="<?= $champ('titre') ?>"
                                placeholder="Saisir le titre complet du mémoire">
                        </div>

                        <div class="admin-form-group">
                            <label for="auteurMemoire">Nom et prénom de l'auteur *</label>
                            <input type="text" id="auteurMemoire" name="auteur" maxlength="150" required
                                value="<?= $champ('auteur') ?>"
                                placeholder="Nom complet de l'étudiant">
                        </div>

                        <div class="admin-form-group">
                            <label for="filiereMemoire">Filière *</label>
                            <select id="filiereMemoire" name="filiere" required>
                                <option value="">Sélectionner une filière</option>
                                <?php foreach ($filieres as $idF => $nomF): ?>
                                    <option value="<?= (int) $idF ?>"<?= ($saisie['filiere_saisie'] ?? '') === (string) $idF ? ' selected' : '' ?>><?= biblio_h($nomF) ?></option>
                                <?php endforeach; ?>
                                <option value="autre"<?= ($saisie['filiere_saisie'] ?? '') === 'autre' ? ' selected' : '' ?>>Autre filière</option>
                            </select>
                        </div>

                        <div class="admin-form-group">
                            <label for="anneeMemoire">Année académique *</label>
                            <input type="text" id="anneeMemoire" name="annee" maxlength="9" required
                                pattern="20[0-9]{2}-20[0-9]{2}" inputmode="numeric"
                                value="<?= $champ('annee_academique') ?>"
                                placeholder="Ex. : 2025-2026">
                        </div>

                        <div class="admin-form-group">
                            <label for="directeurMemoire">Directeur de mémoire</label>
                            <input type="text" id="directeurMemoire" name="directeur" maxlength="150"
                                value="<?= $champ('directeur') ?>"
                                placeholder="Nom du directeur de mémoire">
                        </div>

                        <div class="admin-form-group full-width">
                            <label for="resumeMemoire">Résumé du mémoire *</label>
                            <textarea id="resumeMemoire" name="resume" rows="5" maxlength="5000" required
                                placeholder="Présentez brièvement le contenu et les objectifs du mémoire..."><?= $champ('resume') ?></textarea>
                        </div>

                        <div class="admin-form-group full-width">
                            <label for="motsClesMemoire">Mots-clés</label>
                            <input type="text" id="motsClesMemoire" name="mots_cles" maxlength="500"
                                value="<?= $champ('mots_cles') ?>"
                                placeholder="Ex. : Informatique, gestion, application web">
                            <small>Séparez les mots-clés par des virgules (12 maximum).</small>
                        </div>

                    </div>

                    <div class="admin-form-divider"></div>

                    <div class="admin-form-section-title">
                        <i class="ri-file-pdf-line"></i>
                        Document à joindre
                    </div>

                    <div class="admin-upload-area">
                        <i class="ri-upload-cloud-2-line"></i>
                        <h3><?= $edition ? 'Remplacer le document PDF (facultatif)' : 'Importer le mémoire au format PDF' ?></h3>
                        <p>Sélectionnez le fichier PDF depuis votre appareil.</p>

                        <label for="fichierMemoire" class="admin-upload-button">
                            <i class="ri-folder-open-line"></i>
                            Choisir un fichier
                        </label>

                        <input type="file" id="fichierMemoire" name="fichier"
                            accept=".pdf,application/pdf"<?= $edition ? '' : ' required' ?>>

                        <span class="admin-upload-filename" id="nomFichier">
                            Aucun fichier sélectionné
                        </span>

                        <small>Format accepté : PDF uniquement, <?= (int) (BIBLIO_TAILLE_MAX / 1048576) ?> Mo maximum.</small>
                    </div>

                    <div class="admin-form-actions">
                        <?php if ($edition): ?>
                            <a href="admin_bibliotheque.php" class="admin-reset-button">
                                <i class="ri-close-line"></i>
                                Annuler
                            </a>
                            <button type="submit" class="admin-save-button">
                                <i class="ri-save-line"></i>
                                Enregistrer les modifications
                            </button>
                        <?php else: ?>
                            <button type="reset" class="admin-reset-button">
                                <i class="ri-refresh-line"></i>
                                Réinitialiser
                            </button>
                            <button type="submit" name="publier" value="0" class="admin-save-button admin-save-secondary">
                                <i class="ri-save-line"></i>
                                Enregistrer (en attente)
                            </button>
                            <button type="submit" name="publier" value="1" class="admin-save-button">
                                <i class="ri-send-plane-line"></i>
                                Enregistrer et publier
                            </button>
                        <?php endif; ?>
                    </div>

                </form>
            </section>

            <!-- LISTE DES MÉMOIRES -->
            <section class="admin-panel admin-memoires-list" id="liste-memoires">

                <div class="admin-panel-heading">
                    <div>
                        <span class="admin-biblio-label">DOCUMENTS ENREGISTRÉS</span>
                        <h2>Liste des mémoires</h2>
                        <p>Consultez et gérez les documents de la bibliothèque.</p>
                    </div>
                </div>

                <form class="admin-list-toolbar" method="get" action="admin_bibliotheque.php#liste-memoires" role="search">
                    <div class="admin-list-search">
                        <i class="ri-search-line"></i>
                        <input type="search" name="q" value="<?= biblio_h($filtres['q']) ?>" maxlength="100"
                            placeholder="Rechercher un mémoire..."
                            aria-label="Rechercher un mémoire">
                    </div>

                    <select name="statut" aria-label="Filtrer par statut" onchange="this.form.submit()">
                        <option value="">Tous les statuts</option>
                        <option value="Publié"<?= $filtres['statut'] === 'Publié' ? ' selected' : '' ?>>Publié</option>
                        <option value="En attente"<?= $filtres['statut'] === 'En attente' ? ' selected' : '' ?>>En attente</option>
                    </select>

                    <button type="submit" class="admin-list-submit">Rechercher</button>
                </form>

                <?php if ($liste): ?>

                    <ul class="admin-memoire-rows">
                        <?php foreach ($liste as $m): ?>
                            <?php $publie = $m['statut'] === 'Publié'; ?>
                            <li class="admin-memoire-row">
                                <div class="admin-memoire-info">
                                    <strong><?= biblio_h($m['titre']) ?></strong>
                                    <span>
                                        <?= biblio_h($m['auteur']) ?> ·
                                        <?= biblio_h($m['nomFiliere'] ?? 'Autre filière') ?> ·
                                        <?= biblio_h($m['annee_academique']) ?> ·
                                        <?= biblio_h(biblio_taille_lisible((int) $m['taille_pdf'])) ?>
                                    </span>
                                </div>
                                <span class="admin-memoire-badge <?= $publie ? 'is-published' : 'is-pending' ?>">
                                    <?= biblio_h($m['statut']) ?>
                                </span>
                                <div class="admin-memoire-actions">
                                    <a href="details_memoire.php?id=<?= (int) $m['id_memoire'] ?>" title="Voir la fiche" aria-label="Voir la fiche de <?= biblio_h($m['titre']) ?>"><i class="ri-eye-line"></i></a>
                                    <a href="admin_bibliotheque.php?modifier=<?= (int) $m['id_memoire'] ?>#formulaire-memoire" title="Modifier" aria-label="Modifier <?= biblio_h($m['titre']) ?>"><i class="ri-edit-line"></i></a>
                                    <form method="post" action="admin_bibliotheque.php">
                                        <?= hemip_csrf_input() ?>
                                        <input type="hidden" name="id" value="<?= (int) $m['id_memoire'] ?>">
                                        <input type="hidden" name="action" value="<?= $publie ? 'depublier' : 'publier' ?>">
                                        <button type="submit" title="<?= $publie ? 'Retirer du catalogue' : 'Publier' ?>" aria-label="<?= $publie ? 'Retirer du catalogue' : 'Publier' ?> : <?= biblio_h($m['titre']) ?>">
                                            <i class="<?= $publie ? 'ri-eye-off-line' : 'ri-send-plane-line' ?>"></i>
                                        </button>
                                    </form>
                                    <form method="post" action="admin_bibliotheque.php" data-confirm="Supprimer définitivement ce mémoire et son document PDF ?">
                                        <?= hemip_csrf_input() ?>
                                        <input type="hidden" name="id" value="<?= (int) $m['id_memoire'] ?>">
                                        <input type="hidden" name="action" value="supprimer">
                                        <button type="submit" class="is-danger" title="Supprimer" aria-label="Supprimer <?= biblio_h($m['titre']) ?>">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <?php if ($pagesListe > 1): ?>
                        <nav class="memoire-pagination" aria-label="Pagination de la liste">
                            <?php if ($pageListe > 1): ?>
                                <a href="<?= biblio_h(admin_liste_url($filtres, $pageListe - 1)) ?>" rel="prev"><i class="ri-arrow-left-s-line"></i> Précédent</a>
                            <?php endif; ?>
                            <span>Page <?= (int) $pageListe ?> sur <?= (int) $pagesListe ?></span>
                            <?php if ($pageListe < $pagesListe): ?>
                                <a href="<?= biblio_h(admin_liste_url($filtres, $pageListe + 1)) ?>" rel="next">Suivant <i class="ri-arrow-right-s-line"></i></a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>

                <?php else: ?>

                <div class="admin-empty-state">
                    <div class="admin-empty-visual">
                        <img src="assets/img/livre2 (6).jpeg" alt="" style="width: 100%; height: 100%; object-fit: cover; border-radius: 12px;">
                    </div>

                    <div class="admin-empty-icon">
                        <i class="ri-folder-open-line"></i>
                    </div>

                    <?php if ($filtres['q'] !== '' || $filtres['statut'] !== ''): ?>
                        <h3>Aucun mémoire ne correspond</h3>
                        <p>Modifiez votre recherche ou réinitialisez le filtre de statut.</p>
                        <a href="admin_bibliotheque.php#liste-memoires">
                            <i class="ri-refresh-line"></i>
                            Réinitialiser
                        </a>
                    <?php else: ?>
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
                    <?php endif; ?>
                </div>

                <?php endif; ?>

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

    <script>
        const fichierMemoire = document.getElementById('fichierMemoire');
        const nomFichier = document.getElementById('nomFichier');

        fichierMemoire.addEventListener('change', function () {
            nomFichier.textContent = this.files.length
                ? this.files[0].name
                : 'Aucun fichier sélectionné';
        });
    </script>

    <script>
        document.querySelectorAll('form[data-confirm]').forEach(function (f) {
            f.addEventListener('submit', function (e) {
                if (!window.confirm(f.getAttribute('data-confirm'))) { e.preventDefault(); }
            });
        });
    </script>

    <script src="<?= asset('assets/js/main.js') ?>"></script>
    <script src="<?= asset('assets/js/pwa.js') ?>" defer></script>

</body>
</html>