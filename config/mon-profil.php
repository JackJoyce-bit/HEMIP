<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/layout-etudiant.php';
hemip_start_session();
require_once __DIR__ . '/connexion.php';
$ctx = etud_contexte($connexion);
hemip_private_headers();

$etudiant = $ctx['etudiant'];
$dateNaissance = '—';
if (!empty($etudiant['date_naissance'])) {
    $date = date_create((string) $etudiant['date_naissance']);
    if ($date) {
        $dateNaissance = $date->format('d/m/Y');
    }
}

$requete = $connexion->prepare(
    'SELECT n.type_notification, n.message
     FROM notification n
     INNER JOIN preinscription p ON p.idPreinscription = n.id_preinscription
     WHERE p.idCandidat = :id'
);
$requete->execute([':id' => (int) $etudiant['idCandidat']]);
$notifications = $requete->fetchAll(PDO::FETCH_ASSOC);

$informations = [
    ['Nom et prénom', $ctx['nom_complet']],
    ['Matricule', (string) $etudiant['matricule_ancien']],
    ['Filière', $ctx['filiere'] ?: '—'],
    ['Niveau', $ctx['niveau'] ?: '—'],
    ['Année académique', $ctx['annee'] ?: '—'],
    ['E-mail', (string) $etudiant['email']],
    ['Téléphone', (string) ($etudiant['telephone'] ?? '—')],
    ['Date de naissance', $dateNaissance],
    ['Sexe', (string) ($etudiant['sexe'] ?? '—')],
    ['Adresse', (string) ($etudiant['adresse'] ?? '—')],
];

etud_entete($ctx, 'Mon profil', 'profil', 'Mon profil');
etud_titre($ctx, 'Portail académique HEMIP', 'Mon profil', 'Consultez vos informations académiques.', false);
?>
        <section class="hero">
            <div>
                <div class="eyebrow">Mon espace personnel</div>
                <h2>Bienvenue, <?= pedagogie_e((string) $etudiant['prenom']) ?>.</h2>
                <p>Retrouvez vos informations académiques et accédez aux ressources de votre classe.</p>
            </div>
            <span class="hero-tag"><i class="ri-user-smile-line"></i> Mon profil</span>
        </section>

        <div class="section-head"><div><h2>Mes informations</h2><p>Informations liées à votre inscription à HEMIP.</p></div></div>
        <section class="panel">
            <div class="profile-grid">
                <?php foreach ($informations as [$libelle, $valeur]): ?>
                <div class="profile-item"><small><?= pedagogie_e($libelle) ?></small><strong><?= pedagogie_e($valeur) ?></strong></div>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="section-head"><div><h2>Accès rapides</h2><p>Consultez les ressources de votre classe.</p></div></div>
        <section class="panel">
            <div class="resources">
                <a class="resource" href="mes-cours.php"><i class="ri-book-open-line"></i> Accéder à mes cours</a>
                <a class="resource" href="emploi-du-temps.php"><i class="ri-calendar-line"></i> Voir mon emploi du temps</a>
            </div>
        </section>

        <div class="section-head"><div><h2>Mes documents</h2><p>Pièces déposées lors de votre inscription.</p></div></div>
        <section class="panel">
            <?php if ($ctx['documents']): ?>
            <div class="resources">
                <?php foreach ($ctx['documents'] as $doc): ?>
                <a class="resource" href="<?= pedagogie_e($doc['chemin_fichier']) ?>" target="_blank" rel="noopener"><i class="ri-file-text-line"></i> <?= pedagogie_e($doc['type_document']) ?> — <?= pedagogie_e($doc['nom_document']) ?></a>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty"><i class="ri-folder-open-line"></i>Aucun document.</div>
            <?php endif; ?>
        </section>

        <div class="section-head"><div><h2>Notifications</h2><p>Messages de l'établissement.</p></div></div>
        <section class="panel">
            <?php if ($notifications): ?>
            <ul class="liste-notifications">
                <?php foreach ($notifications as $n): ?>
                <li><i class="ri-notification-3-line"></i><div><strong><?= pedagogie_e($n['type_notification']) ?></strong><small><?= pedagogie_e($n['message']) ?></small></div></li>
                <?php endforeach; ?>
            </ul>
            <?php else: ?>
            <div class="empty"><i class="ri-notification-off-line"></i>Aucune notification.</div>
            <?php endif; ?>
        </section>
<?php etud_pied(); ?>
