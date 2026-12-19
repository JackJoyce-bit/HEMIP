<?php
declare(strict_types=1);

require_once __DIR__ . '/pedagogie-fichiers.php';

const ETUD_NIVEAUX_LIBELLES = [
    '1ere-annee' => '1ère année',
    '2eme-annee' => '2ème année',
    '3eme-annee' => '3ème année',
    'master-1' => 'Master 1',
    'master-2' => 'Master 2',
];

/**
 * Identité et inscription de l'étudiant connecté (même source de vérité que l'ancien etudiant.php).
 * Redirige vers login.php si la session n'est pas celle d'un étudiant à inscription validée.
 */
function etud_contexte(PDO $connexion): array
{
    $compte = pedagogie_exiger_etudiant($connexion);
    $idCandidat = (int) $compte['idCandidat'];

    $requete = $connexion->prepare(
        'SELECT idCandidat, nom, prenom, email, telephone, date_naissance, sexe, adresse, matricule_ancien
         FROM candidat WHERE idCandidat = :id LIMIT 1'
    );
    $requete->execute([':id' => $idCandidat]);
    $etudiant = $requete->fetch(PDO::FETCH_ASSOC) ?: $compte;

    $requete = $connexion->prepare(
        "SELECT p.idPreinscription, p.idFiliere, p.niveau, p.annee_academique, f.nomFiliere
         FROM preinscription p
         LEFT JOIN filiere f ON f.idFiliere = p.idFiliere
         WHERE p.idCandidat = :id AND p.statut = 'Validée'
         ORDER BY p.idPreinscription DESC LIMIT 1"
    );
    $requete->execute([':id' => $idCandidat]);
    $inscription = $requete->fetch(PDO::FETCH_ASSOC) ?: [];

    $requete = $connexion->prepare(
        'SELECT d.nom_document, d.type_document, d.chemin_fichier
         FROM document d INNER JOIN preinscription p ON p.idPreinscription = d.idPreinscription
         WHERE p.idCandidat = :id'
    );
    $requete->execute([':id' => $idCandidat]);
    $documents = $requete->fetchAll(PDO::FETCH_ASSOC);

    $photo = null;
    foreach ($documents as $doc) {
        if ($doc['type_document'] === 'Photo') {
            $extension = strtolower(pathinfo((string) $doc['chemin_fichier'], PATHINFO_EXTENSION));
            if (in_array($extension, ['jpg', 'jpeg', 'png'], true) && is_file(__DIR__ . '/../' . $doc['chemin_fichier'])) {
                $photo = (string) $doc['chemin_fichier'];
            }
            break;
        }
    }

    $niveauBrut = (string) ($inscription['niveau'] ?? '');
    return [
        'etudiant' => $etudiant,
        'inscription' => $inscription,
        'documents' => $documents,
        'photo' => $photo,
        'niveau' => ETUD_NIVEAUX_LIBELLES[$niveauBrut] ?? $niveauBrut,
        'filiere' => (string) ($inscription['nomFiliere'] ?? ''),
        'annee' => (string) ($inscription['annee_academique'] ?? ''),
        'classes' => pedagogie_classes_etudiant($connexion, $idCandidat),
        'initiales' => mb_strtoupper(mb_substr((string) $etudiant['prenom'], 0, 1) . mb_substr((string) $etudiant['nom'], 0, 1)),
        'nom_complet' => trim((string) $etudiant['prenom'] . ' ' . (string) $etudiant['nom']),
    ];
}

/** Ouvre une page de l'espace étudiant. $actif : 'cours' | 'planning' | 'profil'. */
function etud_entete(array $ctx, string $titre, string $actif, string $fil): void
{
    $liens = [
        'cours' => ['mes-cours.php', 'ri-book-open-line', 'Mes cours'],
        'planning' => ['emploi-du-temps.php', 'ri-calendar-line', 'Emploi du temps'],
        'profil' => ['mon-profil.php', 'ri-user-line', 'Mon profil'],
    ];
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= pedagogie_e($titre) ?> | HEMIP</title>
    <link rel="stylesheet" href="assets/vendor/remixicon/remixicon.css">
    <link rel="stylesheet" href="assets/css/espace-etudiant.css">
    <link rel="icon" type="image/png" href="assets/icons/hemip-192.png">
</head>
<body>
<aside class="sidebar">
    <a class="brand" href="mon-profil.php">
        <img src="assets/img/logo-hemip.jpg" alt="HEMIP">
        <span><strong>HEMIP</strong><small>ESPACE ÉTUDIANT</small></span>
    </a>
    <div class="nav-label">MON ESPACE</div>
    <nav class="side-nav">
        <?php foreach ($liens as $cle => [$url, $icone, $libelle]): ?>
        <a class="side-link<?= $cle === $actif ? ' active' : '' ?>" href="<?= $url ?>"<?= $cle === $actif ? ' aria-current="page"' : '' ?>><i class="<?= $icone ?>"></i> <?= $libelle ?></a>
        <?php endforeach; ?>
        <a class="side-link" href="deconnexion.php"><i class="ri-logout-box-r-line"></i> Déconnexion</a>
    </nav>
    <div class="sidebar-bottom">
        <div class="help-card">
            <strong>Besoin d'aide ?</strong>
            <p>Une question sur votre espace étudiant ?</p>
            <a href="contact.php">Contacter HEMIP →</a>
        </div>
    </div>
</aside>
<main class="main">
    <header class="topbar">
        <div class="top-left">
            <button class="menu-toggle" type="button" aria-label="Ouvrir le menu"><i class="ri-menu-line"></i></button>
            <div class="crumb">Espace étudiant / <b><?= pedagogie_e($fil) ?></b></div>
        </div>
        <div class="top-right">
            <?php if ($ctx['photo']): ?>
                <img class="avatar" src="<?= pedagogie_e($ctx['photo']) ?>" alt="Photo de <?= pedagogie_e($ctx['nom_complet']) ?>" style="object-fit:cover">
            <?php else: ?>
                <div class="avatar" aria-hidden="true"><?= pedagogie_e($ctx['initiales']) ?></div>
            <?php endif; ?>
            <div class="user user-text">
                <strong><?= pedagogie_e($ctx['nom_complet']) ?></strong>
                <small>Étudiant HEMIP</small>
            </div>
        </div>
    </header>
    <div class="content">
<?php
}

/** En-tête commun : titre, année, bandeau filière / niveau / année. */
function etud_titre(array $ctx, string $eyebrow, string $titre, string $sousTitre, bool $bandeau = true): void
{
    ?>
        <div class="heading">
            <div>
                <div class="eyebrow"><?= pedagogie_e($eyebrow) ?></div>
                <h1><?= pedagogie_e($titre) ?></h1>
                <p><?= pedagogie_e($sousTitre) ?></p>
            </div>
            <div class="year">Année : <b><?= pedagogie_e($ctx['annee'] ?: '—') ?></b></div>
        </div>
<?php if ($bandeau): ?>
        <section class="meta">
            <div class="meta-card"><span>FILIÈRE</span><strong><?= pedagogie_e($ctx['filiere'] ?: '—') ?></strong></div>
            <div class="meta-card"><span>NIVEAU</span><strong><?= pedagogie_e($ctx['niveau'] ?: '—') ?></strong></div>
            <div class="meta-card"><span>ANNÉE ACADÉMIQUE</span><strong><?= pedagogie_e($ctx['annee'] ?: '—') ?></strong></div>
        </section>
<?php endif;
}

function etud_pied(): void
{
    ?>
        <footer class="footer">© 2026 HEMIP · Espace étudiant</footer>
    </div>
</main>
<script src="assets/js/espace-etudiant.js"></script>
</body>
</html>
<?php
}
