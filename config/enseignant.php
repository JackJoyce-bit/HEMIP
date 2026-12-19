<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/pedagogie-fichiers.php';
require_once __DIR__ . '/includes/layout-professeur.php';
hemip_start_session();
require_once __DIR__ . '/connexion.php';
$enseignant = pedagogie_exiger_enseignant($connexion);
hemip_private_headers();

$classes = pedagogie_classes_enseignant($connexion, (int) $enseignant['id_enseignant']);
$nbAffectations = count(pedagogie_affectations_enseignant($connexion, (int) $enseignant['id_enseignant']));

// Un enseignant ne voit que les étudiants des classes qui lui sont attribuées.
foreach ($classes as &$classe) {
    $classe['etudiants'] = pedagogie_liste_etudiants($connexion, $classe['id_classe']);
}
unset($classe);

$idClasseDemandee = filter_var($_GET['classe'] ?? null, FILTER_VALIDATE_INT) ?: 0;
$classeSelectionnee = null;
if ($idClasseDemandee > 0) {
    if (!pedagogie_enseignant_autorise($connexion, (int) $enseignant['id_enseignant'], $idClasseDemandee)) {
        http_response_code(403);
        exit('Accès refusé à cette classe.');
    }
    $classeSelectionnee = $classes[$idClasseDemandee] ?? null;
    if ($classeSelectionnee === null) {
        http_response_code(403);
        exit('Cette classe ne possède plus d’affectation active.');
    }
}

// Cours déjà publiés par cet enseignant (la migration des supports peut ne pas être appliquée).
$cours = [];
$ressourcesParCours = [];
$supportsDisponibles = true;
try {
    $requete = $connexion->prepare(
        'SELECT s.id_support, s.titre, s.description, s.date_publication, s.id_classe, m.nom_module
         FROM support_cours s
         INNER JOIN module_pedagogique m ON m.id_module = s.id_module
         WHERE s.id_enseignant = ?
         ORDER BY s.date_publication DESC, s.id_support DESC'
    );
    $requete->execute([(int) $enseignant['id_enseignant']]);
    $cours = $requete->fetchAll(PDO::FETCH_ASSOC);
    if ($cours) {
        $ids = array_map(static fn(array $c): int => (int) $c['id_support'], $cours);
        $marques = implode(',', array_fill(0, count($ids), '?'));
        $ressources = $connexion->prepare("SELECT id_ressource, id_support, type, libelle, url FROM support_ressource WHERE id_support IN ($marques) ORDER BY id_ressource");
        $ressources->execute($ids);
        foreach ($ressources->fetchAll(PDO::FETCH_ASSOC) as $ressource) {
            $ressourcesParCours[(int) $ressource['id_support']][] = $ressource;
        }
    }
} catch (PDOException $exception) {
    $supportsDisponibles = false;
}
$nbRessources = array_sum(array_map('count', $ressourcesParCours));

prof_entete($enseignant, $classeSelectionnee ? 'Ma classe' : 'Tableau de bord', 'tableau', $classeSelectionnee ? 'Ma classe' : 'Tableau de bord');
?>
<?php if ($classeSelectionnee): ?>
<section class="heading">
    <div>
        <div class="eyebrow"><?= pedagogie_e($classeSelectionnee['niveau'] . ' · ' . $classeSelectionnee['annee_academique']) ?></div>
        <h1><?= pedagogie_e($classeSelectionnee['code_filiere'] . ' — ' . $classeSelectionnee['nomFiliere']) ?></h1>
        <p>Modules que vous enseignez : <?= pedagogie_e(implode(', ', array_values($classeSelectionnee['modules']))) ?></p>
    </div>
    <a class="btn btn-light" href="enseignant.php"><i class="ri-arrow-left-line"></i> Retour à mes classes</a>
</section>
<section class="panel">
    <div class="section-head" style="margin-top:0">
        <div>
            <h2>Étudiants inscrits et validés (<?= count($classeSelectionnee['etudiants']) ?>)</h2>
            <p>Inscriptions validées de cette filière, de ce niveau et de cette année académique.</p>
        </div>
    </div>
    <?php if (!$classeSelectionnee['etudiants']): ?>
        <div class="empty"><i class="ri-inbox-line"></i>Aucun étudiant ne correspond à cette filière, ce niveau et cette année académique.</div>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Matricule</th><th>Étudiant</th><th>E-mail</th><th>Téléphone</th></tr></thead>
            <tbody>
            <?php foreach ($classeSelectionnee['etudiants'] as $etudiant): ?>
                <tr>
                    <td><?= pedagogie_e($etudiant['matricule_ancien']) ?></td>
                    <td><?= pedagogie_e($etudiant['prenom'] . ' ' . $etudiant['nom']) ?></td>
                    <td><?= pedagogie_e($etudiant['email']) ?></td>
                    <td><?= pedagogie_e($etudiant['telephone']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
    <div class="form-actions" style="justify-content:flex-start;margin-top:14px">
        <a class="btn" href="supports.php?classe=<?= (int) $classeSelectionnee['id_classe'] ?>"><i class="ri-upload-cloud-2-line"></i> Publier un cours</a>
        <a class="btn btn-light" href="emploi-du-temps.php?classe=<?= (int) $classeSelectionnee['id_classe'] ?>"><i class="ri-calendar-schedule-line"></i> Emploi du temps</a>
    </div>
</section>
<?php else: ?>
<section class="heading">
    <div>
        <div class="eyebrow">Votre espace pédagogique</div>
        <h1>Tableau de bord</h1>
        <p>Retrouvez vos classes et gérez les cours que vous partagez avec vos étudiants.</p>
    </div>
    <a class="btn" href="supports.php"><i class="ri-add-line"></i> Publier un cours</a>
</section>
<section class="hero">
    <div>
        <div class="eyebrow">Bienvenue, <?= pedagogie_e($enseignant['prenom']) ?></div>
        <h2>Enseignez, partagez, accompagnez.</h2>
        <p>Publiez vos supports pédagogiques dans les espaces des classes qui vous sont attribuées. Vos étudiants pourront les consulter et les télécharger.</p>
    </div>
    <span class="hero-tag"><i class="ri-shield-check-line"></i> Accès professeur</span>
</section>
<section class="stats">
    <article class="stat"><span class="stat-icon"><i class="ri-group-line"></i></span><div><small>Classes attribuées</small><strong><?= count($classes) ?></strong></div></article>
    <article class="stat"><span class="stat-icon"><i class="ri-book-open-line"></i></span><div><small>Cours publiés</small><strong><?= count($cours) ?></strong></div></article>
    <article class="stat"><span class="stat-icon"><i class="ri-folder-3-line"></i></span><div><small>Ressources partagées</small><strong><?= $nbRessources ?></strong></div></article>
</section>

<div class="section-head">
    <div>
        <h2>Mes classes et niveaux</h2>
        <p>Uniquement les classes attribuées par l'administration (<?= $nbAffectations ?> affectation<?= $nbAffectations > 1 ? 's' : '' ?> active<?= $nbAffectations > 1 ? 's' : '' ?>).</p>
    </div>
</div>
<?php if (!$classes): ?>
    <section class="panel"><div class="empty"><i class="ri-inbox-line"></i>Aucune affectation active pour le moment. Le SAC attribuera vos classes et modules.</div></section>
<?php else: ?>
<section class="class-grid" id="class-grid">
    <?php foreach ($classes as $classe): ?>
    <article class="class-card">
        <span class="class-icon"><i class="ri-group-line"></i></span>
        <h3><?= pedagogie_e($classe['code_filiere'] . ' — ' . $classe['nomFiliere']) ?></h3>
        <p><?= pedagogie_e(pedagogie_cycle($classe['niveau']) . ' · ' . $classe['niveau']) ?> · <?= count($classe['etudiants']) ?> étudiant(s) validé(s)</p>
        <p><?= pedagogie_e(implode(', ', array_values($classe['modules']))) ?></p>
        <div class="class-meta"><span class="pill"><?= pedagogie_e($classe['annee_academique']) ?></span><span class="pill">Classe attribuée</span></div>
        <a class="btn btn-light" href="enseignant.php?classe=<?= (int) $classe['id_classe'] ?>">Voir la classe</a>
    </article>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<div class="section-head">
    <div>
        <h2>Mes cours publiés</h2>
        <p>Cours disponibles dans les espaces de classe.</p>
    </div>
    <a class="btn btn-light" href="supports.php"><i class="ri-add-line"></i> Nouveau cours</a>
</div>
<?php if (!$supportsDisponibles): ?>
    <div class="alerte alerte--erreur" role="alert"><i class="ri-error-warning-line"></i> Les tables de supports de cours ne sont pas encore installées. Appliquez la migration <code>2026_12_19_supports_emplois_du_temps.sql</code>.</div>
<?php else: ?>
<div class="toolbar">
    <label class="search"><i class="ri-search-line"></i><input id="course-search" type="search" placeholder="Rechercher un cours, une matière ou une classe..."></label>
    <select class="filter" id="class-filter" aria-label="Filtrer par classe">
        <option value="all">Toutes les classes</option>
        <?php foreach ($classes as $classe): ?>
            <option value="<?= (int) $classe['id_classe'] ?>"><?= pedagogie_e($classe['code_filiere'] . ' — ' . $classe['niveau']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<section class="course-list" id="course-list">
    <?php foreach ($cours as $c):
        $classeCours = $classes[(int) $c['id_classe']] ?? null;
        $libelleClasse = $classeCours ? $classeCours['code_filiere'] . ' · ' . $classeCours['niveau'] : 'Classe non attribuée';
        $liste = $ressourcesParCours[(int) $c['id_support']] ?? [];
        $texte = mb_strtolower($c['titre'] . ' ' . $c['nom_module'] . ' ' . $libelleClasse);
    ?>
    <article class="course-card" data-cours data-classe="<?= (int) $c['id_classe'] ?>" data-texte="<?= pedagogie_e($texte) ?>">
        <div class="course-main">
            <span class="course-icon"><i class="ri-book-open-line"></i></span>
            <div>
                <h3><?= pedagogie_e($c['titre']) ?></h3>
                <div class="course-sub"><?= pedagogie_e($c['nom_module']) ?> · <?= pedagogie_e($libelleClasse) ?></div>
                <p class="course-desc"><?= pedagogie_e($c['description']) ?></p>
                <div class="course-info"><i class="ri-calendar-line"></i> Publié le <?= pedagogie_e(pedagogie_date_fr($c['date_publication'])) ?> · <?= count($liste) ?> ressource(s)</div>
                <?php if ($liste): ?>
                <div class="ressources">
                    <?php foreach ($liste as $r): ?>
                        <?php if ($r['type'] === 'fichier'): ?>
                            <a href="telecharger.php?type=support&amp;id=<?= (int) $r['id_ressource'] ?>"><i class="ri-file-download-line"></i> <?= pedagogie_e($r['libelle']) ?></a>
                        <?php else: ?>
                            <a href="<?= pedagogie_e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><i class="ri-external-link-line"></i> <?= pedagogie_e(mb_strimwidth((string) $r['url'], 0, 40, '…')) ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="course-actions">
            <form method="post" action="supports.php" data-confirmer="Supprimer le cours « <?= pedagogie_e($c['titre']) ?> » et ses ressources ?">
                <?= hemip_csrf_input() ?>
                <input type="hidden" name="action" value="supprimer">
                <input type="hidden" name="id_support" value="<?= (int) $c['id_support'] ?>">
                <button class="btn btn-danger" type="submit"><i class="ri-delete-bin-line"></i> Supprimer</button>
            </form>
        </div>
    </article>
    <?php endforeach; ?>
    <div class="empty" id="course-empty"<?= $cours ? ' hidden' : '' ?>><i class="ri-inbox-line"></i><?= $cours ? 'Aucun cours ne correspond à votre recherche.' : 'Vous n’avez encore publié aucun cours.' ?></div>
</section>
<?php endif; ?>
<?php endif; ?>
<?php prof_pied(); ?>
