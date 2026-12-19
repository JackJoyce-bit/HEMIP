<?php
declare(strict_types=1);

require_once __DIR__ . '/pedagogie.php';

/** Message à usage unique affiché après une redirection (POST puis GET). */
function prof_flash(string $type, string $message): void
{
    hemip_start_session();
    $_SESSION['prof_flash'] = ['type' => $type === 'succes' ? 'succes' : 'erreur', 'message' => $message];
}

function prof_flash_lire(): ?array
{
    hemip_start_session();
    $flash = $_SESSION['prof_flash'] ?? null;
    unset($_SESSION['prof_flash']);
    return is_array($flash) ? $flash : null;
}

/** Photo de profil de l'enseignant si elle existe sur le disque, sinon null. */
function prof_photo(array $enseignant): ?string
{
    $candidate = $enseignant['photo'] ?? '';
    if (is_string($candidate) && preg_match('~^uploads/enseignants/[A-Za-z0-9_.-]+\.(?:png|jpe?g|webp)$~i', $candidate) && is_file(__DIR__ . '/../' . $candidate)) {
        return $candidate;
    }
    return null;
}

/**
 * Ouvre la page de l'espace professeur : barre latérale, en-tête, début du contenu.
 * $actif : 'tableau' | 'publier' | 'planning'.
 */
function prof_entete(array $enseignant, string $titre, string $actif, string $fil): void
{
    $nomComplet = trim((string) $enseignant['prenom'] . ' ' . (string) $enseignant['nom']);
    $initiales = mb_strtoupper(mb_substr((string) $enseignant['prenom'], 0, 1) . mb_substr((string) $enseignant['nom'], 0, 1));
    $photo = prof_photo($enseignant);
    $liens = [
        'tableau' => ['enseignant.php', 'ri-dashboard-line', 'Tableau de bord'],
        'publier' => ['supports.php', 'ri-upload-cloud-2-line', 'Publier un cours'],
        'planning' => ['emploi-du-temps.php', 'ri-calendar-schedule-line', 'Emplois du temps'],
    ];
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= pedagogie_e($titre) ?> | HEMIP</title>
    <link rel="stylesheet" href="assets/vendor/remixicon/remixicon.css">
    <link rel="stylesheet" href="assets/css/professeur.css">
    <link rel="icon" type="image/png" href="assets/icons/hemip-192.png">
</head>
<body>
<aside class="sidebar">
    <a class="brand" href="enseignant.php">
        <img src="assets/img/logo-hemip.jpg" alt="Logo HEMIP">
        <span><strong>HEMIP</strong><small>ESPACE PROFESSEUR</small></span>
    </a>
    <div class="nav-label">ESPACE DE TRAVAIL</div>
    <nav class="side-nav">
        <?php foreach ($liens as $cle => [$url, $icone, $libelle]): ?>
        <a class="side-link<?= $cle === $actif ? ' active' : '' ?>" href="<?= $url ?>"<?= $cle === $actif ? ' aria-current="page"' : '' ?>><i class="<?= $icone ?>"></i> <?= $libelle ?></a>
        <?php endforeach; ?>
        <a class="side-link" href="deconnexion.php"><i class="ri-logout-box-r-line"></i> Déconnexion</a>
    </nav>
    <div class="sidebar-bottom">
        <div class="help-card">
            <strong>Besoin d'aide ?</strong>
            <p>Contactez l'administration HEMIP pour toute difficulté liée à vos classes ou publications.</p>
            <a href="contact.php">Contacter l'administration →</a>
        </div>
    </div>
</aside>
<main class="main">
    <header class="topbar">
        <div class="top-left">
            <button class="menu-toggle" type="button" aria-label="Ouvrir le menu"><i class="ri-menu-line"></i></button>
            <div class="crumb">Espace professeur / <b><?= pedagogie_e($fil) ?></b></div>
        </div>
        <div class="top-right">
            <div class="user user-text">
                <strong><?= pedagogie_e($nomComplet) ?></strong>
                <small>Enseignant</small>
            </div>
            <?php if ($photo): ?>
            <img class="avatar" src="<?= pedagogie_e($photo) ?>" alt="Photo de <?= pedagogie_e($nomComplet) ?>" style="object-fit:cover">
            <?php else: ?>
            <div class="avatar" aria-hidden="true"><?= pedagogie_e($initiales) ?></div>
            <?php endif; ?>
        </div>
    </header>
    <div class="content">
<?php
    $flash = prof_flash_lire();
    if ($flash !== null): ?>
        <div class="alerte alerte--<?= $flash['type'] ?>" role="<?= $flash['type'] === 'succes' ? 'status' : 'alert' ?>">
            <i class="<?= $flash['type'] === 'succes' ? 'ri-checkbox-circle-line' : 'ri-error-warning-line' ?>"></i>
            <?= pedagogie_e($flash['message']) ?>
        </div>
<?php endif;
}

function prof_pied(array $donneesJs = []): void
{
    ?>
        <div class="footer">© HEMIP — Espace professeur</div>
    </div>
</main>
<?php if ($donneesJs): ?>
<script id="donnees-page" type="application/json"><?= json_encode($donneesJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif; ?>
<script src="assets/js/professeur.js"></script>
</body>
</html>
<?php
}
