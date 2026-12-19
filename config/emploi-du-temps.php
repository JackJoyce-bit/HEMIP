<?php
declare(strict_types=1);

/**
 * Emplois du temps publiés par classe.
 *  - SAC : publier, remplacer, supprimer (interface de gestion).
 *  - Enseignant : consulter ceux de ses classes.
 * Les étudiants les consultent depuis etudiant.php ; tout fichier passe par telecharger.php.
 */
require_once __DIR__ . '/includes/pedagogie-fichiers.php';
require_once __DIR__ . '/includes/layout-professeur.php';
hemip_start_session();
require_once __DIR__ . '/connexion.php';

const EDT_IMAGE_MAX = 8 * 1048576;
const EDT_PDF_MAX = 15 * 1048576;

$estSac = !empty($_SESSION['sac_connecte']);
$estEnseignant = !$estSac && !empty($_SESSION['enseignant_connecte']);

/* ------------------------------------------------------------------ */
/* Consultation par un étudiant (ses classes uniquement)               */
/* ------------------------------------------------------------------ */
if (!$estSac && !$estEnseignant && !empty($_SESSION['etudiant_connecte'])) {
    require_once __DIR__ . '/includes/layout-etudiant.php';
    $ctx = etud_contexte($connexion);
    hemip_private_headers();

    $emploi = null;
    $disponible = true;
    if ($ctx['classes']) {
        try {
            $marques = implode(',', array_fill(0, count($ctx['classes']), '?'));
            $requete = $connexion->prepare("SELECT id_emploi, titre, fichier_pdf, date_modification FROM emploi_du_temps WHERE id_classe IN ($marques) ORDER BY date_modification DESC, id_emploi DESC LIMIT 1");
            $requete->execute($ctx['classes']);
            $emploi = $requete->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $exception) {
            $disponible = false;
        }
    }

    // Repli : ancienne méthode (image déposée à la main dans assets/img/emplois-du-temps/).
    $imageLegacy = null;
    if (!$emploi && $ctx['inscription']) {
        $idFiliere = (int) $ctx['inscription']['idFiliere'];
        $niveauSur = preg_replace('/[^A-Za-z0-9-]/', '', (string) $ctx['inscription']['niveau']);
        foreach (["emploi-$idFiliere-$niveauSur", "emploi-$idFiliere"] as $base) {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
                if (is_file(__DIR__ . '/assets/img/emplois-du-temps/' . $base . '.' . $ext)) {
                    $imageLegacy = 'assets/img/emplois-du-temps/' . $base . '.' . $ext;
                    break 2;
                }
            }
        }
    }

    etud_entete($ctx, 'Emploi du temps', 'planning', 'Emploi du temps');
    etud_titre($ctx, 'Portail académique HEMIP', 'Emploi du temps', 'Consultez l\'emploi du temps de votre classe.');
    ?>
        <section class="hero">
            <div>
                <div class="eyebrow">Planning officiel</div>
                <h2>L'emploi du temps de votre classe.</h2>
                <p>L'administration publie ici l'image officielle de l'emploi du temps. Vous pouvez aussi télécharger sa version PDF.</p>
            </div>
            <span class="hero-tag"><i class="ri-calendar-check-line"></i> Planning officiel</span>
        </section>
        <div class="section-head"><div><h2>Emploi du temps publié</h2><p>Document officiel mis à jour par l'administration.</p></div></div>
        <section class="timetable-card">
            <?php if ($emploi): ?>
                <img class="timetable-preview" src="telecharger.php?type=edt&amp;id=<?= (int) $emploi['id_emploi'] ?>&amp;f=image" alt="Emploi du temps : <?= pedagogie_e($emploi['titre']) ?>">
                <div class="timetable-actions">
                    <a class="action" href="telecharger.php?type=edt&amp;id=<?= (int) $emploi['id_emploi'] ?>&amp;f=image" target="_blank" rel="noopener"><i class="ri-zoom-in-line"></i> Agrandir</a>
                    <a class="action" href="telecharger.php?type=edt&amp;id=<?= (int) $emploi['id_emploi'] ?>&amp;f=pdf&amp;dl=1"><i class="ri-file-pdf-2-line"></i> Télécharger en PDF</a>
                </div>
                <p class="note">Mis à jour le <?= pedagogie_e(pedagogie_date_fr($emploi['date_modification'])) ?>. Le PDF est enregistré sur votre appareil, pas dans un espace de stockage étudiant sur le site.</p>
            <?php elseif ($imageLegacy): ?>
                <img class="timetable-preview" src="<?= pedagogie_e($imageLegacy) ?>" alt="Emploi du temps de votre filière">
                <div class="timetable-actions">
                    <a class="action" href="<?= pedagogie_e($imageLegacy) ?>" target="_blank" rel="noopener"><i class="ri-zoom-in-line"></i> Agrandir</a>
                    <a class="action" href="<?= pedagogie_e($imageLegacy) ?>" download><i class="ri-download-2-line"></i> Télécharger</a>
                </div>
            <?php else: ?>
                <div class="empty"><i class="ri-image-line"></i><?= $disponible ? "L'emploi du temps n'a pas encore été publié par l'administration." : "Les emplois du temps ne sont pas encore disponibles pour le moment." ?></div>
            <?php endif; ?>
        </section>
<?php
    etud_pied();
    exit;
}

if (!$estSac && !$estEnseignant) {
    header('Location: login.php');
    exit;
}
$compte = $estSac ? pedagogie_exiger_sac($connexion) : pedagogie_exiger_enseignant($connexion);
hemip_private_headers();

/* ------------------------------------------------------------------ */
/* Consultation par un enseignant                                      */
/* ------------------------------------------------------------------ */
if ($estEnseignant) {
    $idEnseignant = (int) $compte['id_enseignant'];
    $classes = pedagogie_classes_enseignant($connexion, $idEnseignant);
    $filtreClasse = filter_var($_GET['classe'] ?? null, FILTER_VALIDATE_INT) ?: 0;
    if ($filtreClasse > 0 && !isset($classes[$filtreClasse])) {
        http_response_code(403);
        exit('Accès refusé à cette classe.');
    }

    $emplois = [];
    $disponible = true;
    if ($classes) {
        try {
            $ids = $filtreClasse > 0 ? [$filtreClasse] : array_keys($classes);
            $marques = implode(',', array_fill(0, count($ids), '?'));
            $requete = $connexion->prepare("SELECT id_emploi, id_classe, titre, date_modification FROM emploi_du_temps WHERE id_classe IN ($marques) ORDER BY date_modification DESC, id_emploi DESC");
            $requete->execute($ids);
            $emplois = $requete->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            $disponible = false;
        }
    }

    prof_entete($compte, 'Emplois du temps', 'planning', 'Emplois du temps');
    ?>
<section class="heading">
    <div>
        <div class="eyebrow">Planning</div>
        <h1>Emplois du temps</h1>
        <p>Emplois du temps publiés par le service académique pour vos classes.</p>
    </div>
    <?php if ($filtreClasse > 0): ?><a class="btn btn-light" href="emploi-du-temps.php"><i class="ri-list-check"></i> Toutes mes classes</a><?php endif; ?>
</section>
<?php if (!$disponible): ?>
    <div class="alerte alerte--erreur" role="alert"><i class="ri-error-warning-line"></i> Les emplois du temps ne sont pas encore installés (migration <code>2026_12_19_supports_emplois_du_temps.sql</code>).</div>
<?php elseif (!$classes): ?>
    <section class="panel"><div class="empty"><i class="ri-inbox-line"></i>Aucune affectation active pour le moment.</div></section>
<?php elseif (!$emplois): ?>
    <section class="panel"><div class="empty"><i class="ri-calendar-2-line"></i>Aucun emploi du temps publié pour <?= $filtreClasse > 0 ? 'cette classe' : 'vos classes' ?> pour le moment.</div></section>
<?php else: ?>
<section class="edt-grid">
    <?php foreach ($emplois as $e): $classe = $classes[(int) $e['id_classe']] ?? null; ?>
    <article class="edt-card">
        <header>
            <h3><?= pedagogie_e($e['titre']) ?></h3>
            <div class="meta"><?= $classe ? pedagogie_e(pedagogie_cycle($classe['niveau']) . ' · ' . $classe['niveau'] . ' · ' . $classe['nomFiliere']) : '' ?><br>
                Année académique <?= $classe ? pedagogie_e($classe['annee_academique']) : '' ?> · mis à jour le <?= pedagogie_e(pedagogie_date_fr($e['date_modification'])) ?></div>
        </header>
        <div class="apercu"><img class="apercu-edt" src="telecharger.php?type=edt&amp;id=<?= (int) $e['id_emploi'] ?>&amp;f=image" alt="Emploi du temps <?= pedagogie_e($e['titre']) ?>" loading="lazy"></div>
        <footer>
            <a class="btn btn-light" href="telecharger.php?type=edt&amp;id=<?= (int) $e['id_emploi'] ?>&amp;f=image" target="_blank" rel="noopener"><i class="ri-image-line"></i> Voir l'image</a>
            <a class="btn" href="telecharger.php?type=edt&amp;id=<?= (int) $e['id_emploi'] ?>&amp;f=pdf&amp;dl=1"><i class="ri-file-pdf-2-line"></i> Télécharger le PDF</a>
        </footer>
    </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<?php
    prof_pied();
    exit;
}

/* ------------------------------------------------------------------ */
/* Gestion par le SAC                                                  */
/* ------------------------------------------------------------------ */
$idAdmin = (int) $compte['idAdmin'];
$filieres = pedagogie_filieres($connexion);
$filieresParId = pedagogie_filieres_par_id($filieres);
$annees = pedagogie_options_annees($connexion);

function edt_flash(string $type, string $message): void
{
    $_SESSION['edt_flash'] = ['type' => $type, 'message' => $message];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        edt_flash('erreur', 'L’envoi est trop volumineux pour le serveur. Réduisez la taille des fichiers.');
        header('Location: emploi-du-temps.php');
        exit;
    }
    if (!hemip_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Session expirée. Rechargez la page et recommencez.');
    }
    $action = (string) ($_POST['action'] ?? '');
    $idEmploi = filter_var($_POST['id_emploi'] ?? null, FILTER_VALIDATE_INT) ?: 0;

    if ($action === 'supprimer') {
        $existant = $connexion->prepare('SELECT fichier_image, fichier_pdf FROM emploi_du_temps WHERE id_emploi = ?');
        $existant->execute([$idEmploi]);
        $ligne = $existant->fetch(PDO::FETCH_ASSOC);
        if ($ligne) {
            $connexion->prepare('DELETE FROM emploi_du_temps WHERE id_emploi = ?')->execute([$idEmploi]);
            pedagogie_supprimer_fichier($ligne['fichier_image']);
            pedagogie_supprimer_fichier($ligne['fichier_pdf']);
            edt_flash('succes', 'L’emploi du temps a été supprimé.');
        } else {
            edt_flash('erreur', 'Emploi du temps introuvable.');
        }
        header('Location: emploi-du-temps.php');
        exit;
    }

    if ($action === 'publier') {
        $niveau = pedagogie_normaliser_niveau((string) ($_POST['niveau'] ?? ''));
        $idFiliere = filter_var($_POST['id_filiere'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $annee = trim((string) ($_POST['annee'] ?? ''));
        $titre = trim((string) ($_POST['titre'] ?? ''));
        $nouveaux = [];
        $erreur = null;

        try {
            if ($titre === '' || mb_strlen($titre) > 150) {
                throw new RuntimeException('Le titre est obligatoire (150 caractères maximum).');
            }
            if ($niveau === null || !isset($filieresParId[$idFiliere]) || !pedagogie_valider_annee($annee)) {
                throw new RuntimeException('Niveau, filière ou année académique invalide.');
            }
            $image = $_FILES['image'] ?? null;
            $pdf = $_FILES['pdf'] ?? null;
            $aImage = $image && (int) $image['error'] !== UPLOAD_ERR_NO_FILE;
            $aPdf = $pdf && (int) $pdf['error'] !== UPLOAD_ERR_NO_FILE;

            $ancien = null;
            if ($idEmploi > 0) {
                $requete = $connexion->prepare('SELECT fichier_image, fichier_pdf FROM emploi_du_temps WHERE id_emploi = ?');
                $requete->execute([$idEmploi]);
                $ancien = $requete->fetch(PDO::FETCH_ASSOC);
                if (!$ancien) {
                    throw new RuntimeException('Emploi du temps introuvable.');
                }
            } elseif (!$aImage || !$aPdf) {
                throw new RuntimeException('Pour une nouvelle publication, sélectionnez une image et un PDF.');
            }

            $idClasse = pedagogie_ensure_class($connexion, $idFiliere, $niveau, $annee);
            $fichierImage = $ancien['fichier_image'] ?? '';
            $fichierPdf = $ancien['fichier_pdf'] ?? '';
            if ($aImage) {
                $nouveaux['image'] = pedagogie_enregistrer_fichier($image, HEMIP_TYPES_IMAGES, EDT_IMAGE_MAX, 'emplois_du_temps');
                $fichierImage = $nouveaux['image']['chemin'];
            }
            if ($aPdf) {
                $nouveaux['pdf'] = pedagogie_enregistrer_fichier($pdf, HEMIP_TYPES_PDF, EDT_PDF_MAX, 'emplois_du_temps');
                $fichierPdf = $nouveaux['pdf']['chemin'];
            }

            if ($ancien) {
                $connexion->prepare('UPDATE emploi_du_temps SET id_classe = ?, titre = ?, fichier_image = ?, fichier_pdf = ?, id_admin = ? WHERE id_emploi = ?')
                    ->execute([$idClasse, $titre, $fichierImage, $fichierPdf, $idAdmin, $idEmploi]);
                if (isset($nouveaux['image'])) {
                    pedagogie_supprimer_fichier($ancien['fichier_image']);
                }
                if (isset($nouveaux['pdf'])) {
                    pedagogie_supprimer_fichier($ancien['fichier_pdf']);
                }
                edt_flash('succes', 'L’emploi du temps a été mis à jour.');
            } else {
                $connexion->prepare('INSERT INTO emploi_du_temps (id_classe, titre, fichier_image, fichier_pdf, id_admin) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$idClasse, $titre, $fichierImage, $fichierPdf, $idAdmin]);
                edt_flash('succes', 'L’emploi du temps a été publié.');
            }
            header('Location: emploi-du-temps.php');
            exit;
        } catch (RuntimeException | InvalidArgumentException $exception) {
            $erreur = $exception->getMessage();
        } catch (PDOException $exception) {
            $erreur = 'L’emploi du temps n’a pas pu être enregistré. Vérifiez que la migration est appliquée.';
        }
        foreach ($nouveaux as $fichier) {
            pedagogie_supprimer_fichier($fichier['chemin']);
        }
        edt_flash('erreur', (string) $erreur);
        header('Location: emploi-du-temps.php');
        exit;
    }

    http_response_code(400);
    exit('Action inconnue.');
}

$flash = $_SESSION['edt_flash'] ?? null;
unset($_SESSION['edt_flash']);

$filtreNiveau = pedagogie_normaliser_niveau((string) ($_GET['niveau'] ?? ''));
$filtreFiliere = filter_var($_GET['filiere'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$emplois = [];
$disponible = true;
try {
    $sql = 'SELECT e.id_emploi, e.titre, e.date_modification, e.id_classe, c.niveau, c.annee_academique, c.id_filiere, f.nomFiliere
            FROM emploi_du_temps e
            INNER JOIN classe_pedagogique c ON c.id_classe = e.id_classe
            INNER JOIN filiere f ON f.idFiliere = c.id_filiere WHERE 1=1';
    $parametres = [];
    if ($filtreNiveau !== null) {
        $sql .= ' AND c.niveau = ?';
        $parametres[] = $filtreNiveau;
    }
    if ($filtreFiliere > 0) {
        $sql .= ' AND c.id_filiere = ?';
        $parametres[] = $filtreFiliere;
    }
    $requete = $connexion->prepare($sql . ' ORDER BY e.date_modification DESC, e.id_emploi DESC');
    $requete->execute($parametres);
    $emplois = $requete->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $disponible = false;
}
$nbClasses = count(array_unique(array_map(static fn(array $e): int => (int) $e['id_classe'], $emplois)));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Gestion des emplois du temps | HEMIP</title>
    <link rel="stylesheet" href="assets/vendor/fonts/fonts.css">
    <link rel="stylesheet" href="assets/vendor/remixicon/remixicon.css">
    <link rel="stylesheet" href="assets/css/hemip-theme.css">
    <link rel="stylesheet" href="assets/css/gestion-admin.css">
    <link rel="icon" type="image/png" href="assets/icons/hemip-192.png">
</head>
<body>
<header class="topbar">
    <a href="sac.php"><i class="ri-arrow-left-line"></i> Retour au tableau de bord</a>
    <nav class="toplinks">
        <a href="modules.php"><i class="ri-book-2-line"></i> Modules</a>
        <a href="affectations.php"><i class="ri-user-shared-line"></i> Affectations</a>
        <a href="emploi-du-temps.php" aria-current="page"><i class="ri-calendar-schedule-line"></i> Emplois du temps</a>
        <a href="deconnexion.php"><i class="ri-logout-box-r-line"></i> Déconnexion</a>
    </nav>
</header>
<main>
    <section class="heading">
        <div>
            <h1>Gestion des emplois du temps</h1>
            <p class="sub">Publiez et mettez à jour les emplois du temps destinés aux classes concernées.</p>
        </div>
        <button class="btn" id="addBtn" type="button"><i class="ri-upload-cloud-2-line"></i> Publier un emploi du temps</button>
    </section>
    <?php if ($flash): ?>
        <div class="alerte alerte--<?= $flash['type'] === 'succes' ? 'succes' : 'erreur' ?>" role="<?= $flash['type'] === 'succes' ? 'status' : 'alert' ?>"><?= pedagogie_e($flash['message']) ?></div>
    <?php endif; ?>
    <?php if (!$disponible): ?>
        <div class="alerte alerte--erreur" role="alert">Les tables d’emplois du temps ne sont pas installées. Appliquez la migration <code>2026_12_19_supports_emplois_du_temps.sql</code>.</div>
    <?php endif; ?>
    <section class="stats">
        <article class="stat"><span>Emplois du temps publiés</span><strong><?= count($emplois) ?></strong></article>
        <article class="stat"><span>Classes concernées</span><strong><?= $nbClasses ?></strong></article>
        <article class="stat"><span>Fichiers PDF disponibles</span><strong><?= count($emplois) ?></strong></article>
    </section>
    <section class="panel">
        <div class="toolbar">
            <div><b>Emplois du temps</b><div class="meta">Chaque publication est destinée à une seule classe ciblée.</div></div>
            <form class="filters" method="get" action="emploi-du-temps.php">
                <select name="niveau" aria-label="Filtrer par niveau" onchange="this.form.submit()">
                    <option value="">Tous les niveaux</option>
                    <?php foreach (PEDAGOGIE_NIVEAUX as $n): ?><option<?= $filtreNiveau === $n ? ' selected' : '' ?>><?= pedagogie_e($n) ?></option><?php endforeach; ?>
                </select>
                <select name="filiere" aria-label="Filtrer par filière" onchange="this.form.submit()">
                    <option value="">Toutes les filières</option>
                    <?php foreach ($filieres as $f): ?><option value="<?= (int) $f['idFiliere'] ?>"<?= $filtreFiliere === (int) $f['idFiliere'] ? ' selected' : '' ?>><?= pedagogie_e($f['nomFiliere']) ?></option><?php endforeach; ?>
                </select>
                <noscript><button class="btn light small" type="submit">Filtrer</button></noscript>
            </form>
        </div>
        <div class="grid" id="scheduleGrid">
            <?php if (!$emplois): ?>
                <div class="empty">Aucun emploi du temps pour ces filtres.</div>
            <?php endif; ?>
            <?php foreach ($emplois as $e): ?>
            <article class="schedule-card">
                <div class="cardtop">
                    <div>
                        <h3><?= pedagogie_e($e['titre']) ?></h3>
                        <div class="meta"><?= pedagogie_e(pedagogie_cycle($e['niveau']) . ' · ' . $e['niveau'] . ' · ' . $e['nomFiliere']) ?><br>Année académique <?= pedagogie_e($e['annee_academique']) ?></div>
                    </div>
                    <span class="state">Publié</span>
                </div>
                <div class="preview"><img src="telecharger.php?type=edt&amp;id=<?= (int) $e['id_emploi'] ?>&amp;f=image" alt="Emploi du temps <?= pedagogie_e($e['niveau'] . ' ' . $e['nomFiliere']) ?>" loading="lazy"></div>
                <div class="cardbottom">
                    <span class="fileinfo"><i class="ri-file-pdf-2-line"></i> <a href="telecharger.php?type=edt&amp;id=<?= (int) $e['id_emploi'] ?>&amp;f=pdf&amp;dl=1">Télécharger le PDF</a><br>Mis à jour le <?= pedagogie_e(pedagogie_date_fr($e['date_modification'])) ?></span>
                    <div class="actions">
                        <button class="btn light small" type="button"
                                data-modifier
                                data-id="<?= (int) $e['id_emploi'] ?>"
                                data-niveau="<?= pedagogie_e($e['niveau']) ?>"
                                data-filiere="<?= (int) $e['id_filiere'] ?>"
                                data-annee="<?= pedagogie_e($e['annee_academique']) ?>"
                                data-titre="<?= pedagogie_e($e['titre']) ?>"><i class="ri-edit-line"></i> Modifier</button>
                        <form method="post" action="emploi-du-temps.php" onsubmit="return confirm('Supprimer l\u2019emploi du temps <?= pedagogie_e($e['niveau'] . ' ' . $e['nomFiliere']) ?> ?')">
                            <?= hemip_csrf_input() ?>
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id_emploi" value="<?= (int) $e['id_emploi'] ?>">
                            <button class="btn danger small" type="submit"><i class="ri-delete-bin-line" aria-hidden="true"></i><span>Supprimer</span></button>
                        </form>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<div class="modal" id="scheduleModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="dialog">
        <div class="dialoghead">
            <h2 id="modalTitle">Publier un emploi du temps</h2>
            <button class="close" id="closeModal" type="button" aria-label="Fermer">&times;</button>
        </div>
        <form id="scheduleForm" method="post" action="emploi-du-temps.php" enctype="multipart/form-data">
            <?= hemip_csrf_input() ?>
            <input type="hidden" name="action" value="publier">
            <input type="hidden" name="id_emploi" id="scheduleId" value="">
            <div class="formgrid">
                <div class="field">
                    <label for="sLevel">Niveau *</label>
                    <select id="sLevel" name="niveau" required>
                        <option value="">Choisir</option>
                        <?php foreach (PEDAGOGIE_NIVEAUX as $n): ?><option><?= pedagogie_e($n) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="sFil">Filière *</label>
                    <select id="sFil" name="id_filiere" required>
                        <option value="">Choisir</option>
                        <?php foreach ($filieres as $f): ?><option value="<?= (int) $f['idFiliere'] ?>"><?= pedagogie_e($f['nomFiliere']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="academic">Année académique *</label>
                    <select id="academic" name="annee" required>
                        <?php foreach ($annees as $a): ?><option<?= $a === '2026-2027' ? ' selected' : '' ?>><?= pedagogie_e($a) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="field full">
                    <label for="title">Titre / période *</label>
                    <input id="title" name="titre" required maxlength="150" placeholder="Ex. Emploi du temps - Semestre 1">
                </div>
                <div class="field">
                    <label for="imageFile">Image de l'emploi du temps <span id="imgRequis">*</span></label>
                    <input id="imageFile" name="image" type="file" accept="image/png,image/jpeg,image/webp">
                </div>
                <div class="field">
                    <label for="pdfFile">Document PDF <span id="pdfRequis">*</span></label>
                    <input id="pdfFile" name="pdf" type="file" accept="application/pdf">
                </div>
                <div class="field full">
                    <img id="imagePreview" class="preview-upload" alt="Aperçu de l'image">
                    <div class="hintbox">Formats conseillés : image PNG/JPG/WebP lisible (8 Mo max) et PDF (15 Mo max). Vérifiez que les deux fichiers correspondent à la même version. En modification, laissez un champ vide pour conserver le fichier actuel.</div>
                </div>
            </div>
            <div class="formactions">
                <button type="button" class="btn light" id="cancelBtn">Annuler</button>
                <button type="submit" class="btn">Publier</button>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const modal = $("scheduleModal"), form = $("scheduleForm");
    function ouvrir(donnees) {
        form.reset();
        $("scheduleId").value = donnees ? donnees.id : "";
        $("modalTitle").textContent = donnees ? "Remplacer / modifier l'emploi du temps" : "Publier un emploi du temps";
        $("imgRequis").hidden = $("pdfRequis").hidden = !!donnees;
        if (donnees) {
            $("sLevel").value = donnees.niveau;
            $("sFil").value = donnees.filiere;
            $("academic").value = donnees.annee;
            $("title").value = donnees.titre;
        }
        $("imagePreview").style.display = "none";
        modal.classList.add("show");
        $("sLevel").focus();
    }
    const fermer = () => modal.classList.remove("show");
    $("addBtn").addEventListener("click", () => ouvrir(null));
    document.querySelectorAll("[data-modifier]").forEach((b) => b.addEventListener("click", () => ouvrir({
        id: b.dataset.id, niveau: b.dataset.niveau, filiere: b.dataset.filiere, annee: b.dataset.annee, titre: b.dataset.titre
    })));
    $("closeModal").addEventListener("click", fermer);
    $("cancelBtn").addEventListener("click", fermer);
    modal.addEventListener("click", (e) => { if (e.target === modal) fermer(); });
    document.addEventListener("keydown", (e) => { if (e.key === "Escape") fermer(); });
    $("imageFile").addEventListener("change", (e) => {
        const f = e.target.files[0];
        if (f) { $("imagePreview").src = URL.createObjectURL(f); $("imagePreview").style.display = "block"; }
    });
    form.addEventListener("submit", (e) => {
        if (!$("scheduleId").value && (!$("imageFile").files[0] || !$("pdfFile").files[0])) {
            e.preventDefault();
            alert("Pour une nouvelle publication, sélectionnez une image et un PDF.");
        }
    });
})();
</script>
</body>
</html>
