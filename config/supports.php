<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/pedagogie-fichiers.php';
require_once __DIR__ . '/includes/layout-professeur.php';
hemip_start_session();
require_once __DIR__ . '/connexion.php';
$enseignant = pedagogie_exiger_enseignant($connexion);
$idEnseignant = (int) $enseignant['id_enseignant'];
hemip_private_headers();

const SUPPORT_TAILLE_MAX = 25 * 1048576;
const SUPPORT_FICHIERS_MAX = 10;

$classes = pedagogie_classes_enseignant($connexion, $idEnseignant);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Un envoi plus gros que post_max_size arrive vide : le signaler plutôt que d'échouer en silence.
    if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        prof_flash('erreur', 'L’envoi est trop volumineux pour le serveur. Réduisez la taille des fichiers ou utilisez un lien externe.');
        header('Location: supports.php');
        exit;
    }
    if (!hemip_csrf_valid($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Session expirée. Rechargez la page et recommencez.');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'supprimer') {
        $idSupport = filter_var($_POST['id_support'] ?? null, FILTER_VALIDATE_INT);
        if ($idSupport === false || $idSupport === null || $idSupport < 1) {
            prof_flash('erreur', 'Cours introuvable.');
            header('Location: enseignant.php');
            exit;
        }
        $chemins = $connexion->prepare(
            "SELECT r.chemin FROM support_ressource r
             INNER JOIN support_cours s ON s.id_support = r.id_support
             WHERE s.id_support = ? AND s.id_enseignant = ? AND r.type = 'fichier'"
        );
        $chemins->execute([$idSupport, $idEnseignant]);
        $aEffacer = $chemins->fetchAll(PDO::FETCH_COLUMN);
        $suppression = $connexion->prepare('DELETE FROM support_cours WHERE id_support = ? AND id_enseignant = ?');
        $suppression->execute([$idSupport, $idEnseignant]);
        if ($suppression->rowCount() === 1) {
            foreach ($aEffacer as $chemin) {
                pedagogie_supprimer_fichier((string) $chemin);
            }
            prof_flash('succes', 'Le cours a été supprimé.');
        } else {
            prof_flash('erreur', 'Ce cours n’existe pas ou ne vous appartient pas.');
        }
        header('Location: enseignant.php');
        exit;
    }

    if ($action === 'publier') {
        $idClasse = filter_var($_POST['classId'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $idModule = filter_var($_POST['moduleId'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $titre = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $sauvegardes = [];
        $erreur = null;

        try {
            if ($titre === '' || mb_strlen($titre) > 150) {
                throw new RuntimeException('Le titre est obligatoire (150 caractères maximum).');
            }
            if ($description === '' || mb_strlen($description) > 1200) {
                throw new RuntimeException('La description est obligatoire (1 200 caractères maximum).');
            }
            // Seule une affectation active à ce module et à cette classe autorise la publication.
            if ($idClasse < 1 || $idModule < 1 || !pedagogie_enseignant_autorise($connexion, $idEnseignant, $idClasse, $idModule)) {
                throw new RuntimeException('Sélectionnez une classe et un module qui vous sont attribués.');
            }
            $liens = pedagogie_liens_valides((string) ($_POST['resourceLinks'] ?? ''));
            $fichiers = pedagogie_fichiers_multiples($_FILES['files'] ?? null);
            if (count($fichiers) > SUPPORT_FICHIERS_MAX) {
                throw new RuntimeException('Maximum ' . SUPPORT_FICHIERS_MAX . ' fichiers par cours.');
            }

            $connexion->beginTransaction();
            $support = $connexion->prepare('INSERT INTO support_cours (id_enseignant, id_classe, id_module, titre, description) VALUES (?, ?, ?, ?, ?)');
            $support->execute([$idEnseignant, $idClasse, $idModule, $titre, $description]);
            $idSupport = (int) $connexion->lastInsertId();

            $insertion = $connexion->prepare('INSERT INTO support_ressource (id_support, type, libelle, chemin, url, mime, taille) VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($fichiers as $fichier) {
                $enregistre = pedagogie_enregistrer_fichier($fichier, HEMIP_TYPES_SUPPORTS, SUPPORT_TAILLE_MAX, 'supports');
                $sauvegardes[] = $enregistre['chemin'];
                $insertion->execute([$idSupport, 'fichier', $enregistre['libelle'], $enregistre['chemin'], null, $enregistre['mime'], $enregistre['taille']]);
            }
            foreach ($liens as $lien) {
                $insertion->execute([$idSupport, 'lien', mb_strimwidth($lien, 0, 255, '…'), null, $lien, null, null]);
            }
            $connexion->commit();

            prof_flash('succes', 'Le cours « ' . $titre . ' » a été publié.');
            header('Location: enseignant.php');
            exit;
        } catch (RuntimeException $exception) {
            $erreur = $exception->getMessage();
        } catch (PDOException $exception) {
            $erreur = 'Le cours n’a pas pu être enregistré. Vérifiez que la migration des supports est appliquée.';
        }

        if ($connexion->inTransaction()) {
            $connexion->rollBack();
        }
        foreach ($sauvegardes as $chemin) {
            pedagogie_supprimer_fichier($chemin);
        }
        prof_flash('erreur', (string) $erreur);
        $retour = $idClasse > 0 ? '?classe=' . $idClasse : '';
        header('Location: supports.php' . $retour);
        exit;
    }

    http_response_code(400);
    exit('Action inconnue.');
}

$classePreselectionnee = filter_var($_GET['classe'] ?? null, FILTER_VALIDATE_INT) ?: 0;
if ($classePreselectionnee > 0 && !isset($classes[$classePreselectionnee])) {
    $classePreselectionnee = 0;
}
$filieres = [];
foreach ($classes as $classe) {
    $filieres[$classe['nomFiliere']] = true;
}
$filieres = array_keys($filieres);
sort($filieres, SORT_STRING | SORT_FLAG_CASE);

prof_entete($enseignant, 'Publier un cours', 'publier', 'Publier un cours');
?>
<section class="heading">
    <div>
        <div class="eyebrow">Partage pédagogique</div>
        <h1>Publier un cours</h1>
        <p>Ajoutez un nouveau contenu à l'espace de la classe sélectionnée.</p>
    </div>
    <a class="btn btn-light" href="enseignant.php"><i class="ri-arrow-left-line"></i> Retour au tableau de bord</a>
</section>
<div class="notice"><i class="ri-information-line"></i> Le cours sera visible par les étudiants de la classe choisie. Vérifiez le niveau et la filière avant publication. Les classes et modules proposés sont ceux attribués à votre compte.</div>

<?php if (!$classes): ?>
    <section class="panel"><div class="empty"><i class="ri-inbox-line"></i>Aucune affectation active pour le moment : vous ne pouvez pas encore publier de cours. Le SAC doit d'abord vous attribuer une classe et un module.</div></section>
<?php else: ?>
<form class="panel" id="publish-form" method="post" action="supports.php" enctype="multipart/form-data">
    <?= hemip_csrf_input() ?>
    <input type="hidden" name="action" value="publier">
    <div class="section-head" style="margin-top:0">
        <div><h2>Informations du cours</h2><p>Complétez les informations et ajoutez vos ressources.</p></div>
    </div>
    <div class="form-grid">
        <div class="field">
            <label for="title">Titre du cours *</label>
            <input id="title" name="title" required maxlength="150" placeholder="Ex. Introduction à la programmation">
        </div>
        <div class="field">
            <label for="cycle">Cycle</label>
            <select id="cycle">
                <option value="">Tous les cycles</option>
                <option>Licence</option>
                <option>Master</option>
            </select>
        </div>
        <div class="field">
            <label for="program">Filière</label>
            <select id="program">
                <option value="">Toutes mes filières</option>
                <?php foreach ($filieres as $nom): ?><option><?= pedagogie_e($nom) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="class-select">Classe attribuée *</label>
            <select id="class-select" name="classId" required>
                <option value="">Sélectionner une classe attribuée</option>
                <?php foreach ($classes as $classe): ?>
                <option value="<?= (int) $classe['id_classe'] ?>"
                        data-cycle="<?= pedagogie_e(pedagogie_cycle($classe['niveau'])) ?>"
                        data-filiere="<?= pedagogie_e($classe['nomFiliere']) ?>"
                        <?= $classe['id_classe'] === $classePreselectionnee ? 'selected' : '' ?>>
                    <?= pedagogie_e(pedagogie_cycle($classe['niveau']) . ' · ' . $classe['nomFiliere'] . ' · ' . $classe['niveau'] . ' · ' . $classe['annee_academique']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <span class="hint">La classe détermine l'espace étudiant où le cours sera affiché.</span>
        </div>
        <div class="field">
            <label for="module-select">Matière (module) *</label>
            <select id="module-select" name="moduleId" required>
                <option value="">Choisir un module</option>
                <?php foreach ($classes as $classe): foreach ($classe['modules'] as $idModule => $nomModule): ?>
                <option value="<?= (int) $idModule ?>" data-classe="<?= (int) $classe['id_classe'] ?>"><?= pedagogie_e($nomModule) ?></option>
                <?php endforeach; endforeach; ?>
            </select>
        </div>
        <div class="field full">
            <label for="description">Description *</label>
            <textarea id="description" name="description" required maxlength="1200" placeholder="Présentez brièvement le contenu et les objectifs de ce cours..."></textarea>
        </div>
        <div class="field full">
            <label for="course-files">Ajouter des fichiers ou vidéos</label>
            <div class="upload-box">
                <input id="course-files" name="files[]" type="file" multiple accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.jpg,.jpeg,.png,.mp4,.webm">
                <p>PDF, Word, PowerPoint, Excel, images ou vidéos (25 Mo maximum par fichier, 10 fichiers). Pour les vidéos volumineuses, préférez un lien externe.</p>
            </div>
        </div>
        <div class="field full">
            <label for="resourceLinks">Ajouter des liens (vidéo ou ressource externe)</label>
            <textarea id="resourceLinks" name="resourceLinks" placeholder="Collez un lien par ligne : https://..."></textarea>
            <span class="hint">Ex. YouTube ou ressource pédagogique. Liens http ou https uniquement.</span>
        </div>
    </div>
    <div class="form-actions">
        <a class="btn btn-light" href="enseignant.php">Annuler</a>
        <button class="btn" type="submit"><i class="ri-send-plane-line"></i> Publier le cours</button>
    </div>
</form>
<?php endif; ?>
<?php prof_pied(); ?>
