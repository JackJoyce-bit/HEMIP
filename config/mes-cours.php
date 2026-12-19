<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout-etudiant.php';
hemip_start_session();
require_once __DIR__ . '/connexion.php';
$ctx = etud_contexte($connexion);
hemip_private_headers();

$cours = [];
$ressourcesParCours = [];
$disponible = true;
if ($ctx['classes']) {
    try {
        $marques = implode(',', array_fill(0, count($ctx['classes']), '?'));
        $requete = $connexion->prepare(
            "SELECT s.id_support, s.titre, s.description, s.date_publication, m.nom_module, e.prenom, e.nom
             FROM support_cours s
             INNER JOIN module_pedagogique m ON m.id_module = s.id_module
             INNER JOIN enseignant e ON e.id_enseignant = s.id_enseignant
             WHERE s.id_classe IN ($marques)
             ORDER BY s.date_publication DESC, s.id_support DESC"
        );
        $requete->execute($ctx['classes']);
        $cours = $requete->fetchAll(PDO::FETCH_ASSOC);
        if ($cours) {
            $ids = array_map(static fn(array $c): int => (int) $c['id_support'], $cours);
            $marquesIds = implode(',', array_fill(0, count($ids), '?'));
            $ressources = $connexion->prepare("SELECT id_ressource, id_support, type, libelle, url, mime, taille FROM support_ressource WHERE id_support IN ($marquesIds) ORDER BY id_ressource");
            $ressources->execute($ids);
            foreach ($ressources->fetchAll(PDO::FETCH_ASSOC) as $ressource) {
                $ressourcesParCours[(int) $ressource['id_support']][] = $ressource;
            }
        }
    } catch (PDOException $exception) {
        $disponible = false;
    }
}
$matieres = array_values(array_unique(array_map(static fn(array $c): string => (string) $c['nom_module'], $cours)));
sort($matieres, SORT_STRING | SORT_FLAG_CASE);

function etud_icone_ressource(array $ressource): string
{
    if ($ressource['type'] === 'lien') {
        return 'ri-external-link-line';
    }
    $mime = (string) $ressource['mime'];
    return match (true) {
        $mime === 'application/pdf' => 'ri-file-pdf-2-line',
        str_starts_with($mime, 'video/') => 'ri-video-line',
        str_starts_with($mime, 'image/') => 'ri-image-line',
        str_contains($mime, 'word') => 'ri-file-word-2-line',
        str_contains($mime, 'presentation') || str_contains($mime, 'powerpoint') => 'ri-file-ppt-2-line',
        str_contains($mime, 'sheet') || str_contains($mime, 'excel') => 'ri-file-excel-2-line',
        default => 'ri-file-line',
    };
}

etud_entete($ctx, 'Mes cours', 'cours', 'Mes cours');
etud_titre($ctx, 'Portail académique HEMIP', 'Mes cours', 'Consultez les cours publiés pour votre classe.');
?>
        <section class="hero">
            <div>
                <div class="eyebrow">Espace pédagogique de votre classe</div>
                <h2>Les ressources de votre classe.</h2>
                <p>Ouvrez les liens ou téléchargez les fichiers directement sur votre téléphone ou votre ordinateur.</p>
            </div>
            <span class="hero-tag"><i class="ri-lock-line"></i> Accès par classe</span>
        </section>

        <div class="section-head"><div><h2>Cours publiés</h2><p>Les cours de votre filière et de votre niveau.</p></div></div>
        <?php if (!$disponible): ?>
            <div class="empty"><i class="ri-error-warning-line"></i>Les cours ne sont pas encore disponibles pour le moment.</div>
        <?php elseif (!$ctx['classes']): ?>
            <div class="empty"><i class="ri-inbox-line"></i>Votre classe n'a pas encore été ouverte par le service académique : aucun cours à afficher pour le moment.</div>
        <?php else: ?>
        <div class="toolbar">
            <label class="search"><i class="ri-search-line"></i><input id="course-search" type="search" placeholder="Rechercher un cours ou un professeur..."></label>
            <select class="filter" id="subject-filter" aria-label="Filtrer par matière">
                <option value="all">Toutes les matières</option>
                <?php foreach ($matieres as $matiere): ?><option value="<?= pedagogie_e($matiere) ?>"><?= pedagogie_e($matiere) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="course-grid" id="course-grid">
            <?php foreach ($cours as $c):
                $liste = $ressourcesParCours[(int) $c['id_support']] ?? [];
                $enseignant = trim($c['prenom'] . ' ' . $c['nom']);
            ?>
            <article class="course" data-cours data-matiere="<?= pedagogie_e($c['nom_module']) ?>" data-texte="<?= pedagogie_e(mb_strtolower($c['titre'] . ' ' . $c['nom_module'] . ' ' . $enseignant)) ?>">
                <div class="course-top">
                    <span class="course-icon"><i class="ri-book-open-line"></i></span>
                    <span class="course-date"><i class="ri-calendar-line"></i> <?= pedagogie_e(pedagogie_date_fr($c['date_publication'])) ?></span>
                </div>
                <h3><?= pedagogie_e($c['titre']) ?></h3>
                <div class="subject"><?= pedagogie_e($c['nom_module']) ?></div>
                <p class="description"><?= pedagogie_e($c['description']) ?></p>
                <div class="teacher">Enseignant : <b><?= pedagogie_e($enseignant) ?></b></div>
                <?php if ($liste): ?>
                <div class="resources">
                    <?php foreach ($liste as $r): ?>
                        <?php if ($r['type'] === 'fichier'): ?>
                            <a class="resource" href="telecharger.php?type=support&amp;id=<?= (int) $r['id_ressource'] ?>&amp;dl=1"><i class="<?= etud_icone_ressource($r) ?>"></i> <?= pedagogie_e($r['libelle']) ?><?= $r['taille'] ? ' · ' . pedagogie_e(pedagogie_format_taille((int) $r['taille'])) : '' ?></a>
                        <?php else: ?>
                            <a class="resource" href="<?= pedagogie_e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><i class="ri-external-link-line"></i> <?= pedagogie_e(mb_strimwidth((string) $r['url'], 0, 45, '…')) ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </article>
            <?php endforeach; ?>
            <div class="empty" id="course-empty" style="grid-column:1/-1"<?= $cours ? ' hidden' : '' ?>><i class="ri-inbox-line"></i><?= $cours ? 'Aucun cours ne correspond à votre recherche.' : 'Aucun cours n’a encore été publié pour votre classe.' ?></div>
        </div>
        <p class="note"><i class="ri-information-line"></i> Les fichiers sont téléchargés directement sur votre appareil. Aucun espace de stockage personnel n'est prévu sur le site.</p>
        <?php endif; ?>
<?php etud_pied(); ?>
