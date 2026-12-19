<?php
require_once __DIR__ . '/includes/role-guard.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/pedagogie.php';
hemip_start_session();
require_once __DIR__ . '/connexion.php';
$superadmin = hemip_require_superadmin($connexion);
hemip_private_headers();

$flash = $_SESSION['flash_enseignants'] ?? null;
unset($_SESSION['flash_enseignants']);
$identifiantsUneFois = $_SESSION['enseignant_identifiants_une_fois'] ?? null;
unset($_SESSION['enseignant_identifiants_une_fois']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = '';
    if (!hemip_csrf_valid($_POST['csrf'] ?? null)) {
        $message = 'Session expirée. Rechargez la page puis réessayez.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'creer') {
            $nomSaisi = $_POST['nom'] ?? '';
            $prenomSaisi = $_POST['prenom'] ?? '';
            $emailSaisi = $_POST['email'] ?? '';
            $telephoneSaisi = $_POST['telephone'] ?? '';
            $nom = is_string($nomSaisi) ? trim($nomSaisi) : '';
            $prenom = is_string($prenomSaisi) ? trim($prenomSaisi) : '';
            $email = is_string($emailSaisi) ? trim($emailSaisi) : '';
            $telephone = is_string($telephoneSaisi) ? trim($telephoneSaisi) : '';

            if (mb_strlen($nom) < 1 || mb_strlen($nom) > 100 || mb_strlen($prenom) < 1 || mb_strlen($prenom) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254 || mb_strlen($telephone) > 20) {
                $message = 'Vérifiez le nom, le prénom, l’adresse e-mail et le téléphone.';
            } else {
                $temporaire = bin2hex(random_bytes(16));
                try {
                    $insert = $connexion->prepare(
                        'INSERT INTO enseignant (nom, prenom, email, motdepasse, telephone, actif, force_changement_mdp)
                         VALUES (?, ?, ?, ?, ?, 1, 1)'
                    );
                    $insert->execute([$nom, $prenom, $email, password_hash($temporaire, PASSWORD_DEFAULT), $telephone !== '' ? $telephone : null]);
                    $_SESSION['enseignant_identifiants_une_fois'] = [
                        'nom' => $prenom . ' ' . $nom,
                        'email' => $email,
                        'motdepasse' => $temporaire,
                    ];
                    $message = 'Compte enseignant créé. Le mot de passe temporaire ci-dessous est visible une seule fois.';
                } catch (PDOException $exception) {
                    $message = 'Création impossible : vérifiez que cette adresse e-mail n’est pas déjà utilisée.';
                }
            }
        } elseif (in_array($action, ['suspendre', 'reactiver'], true)) {
            $idEnseignant = filter_var($_POST['id_enseignant'] ?? null, FILTER_VALIDATE_INT) ?: 0;
            if ($idEnseignant < 1) {
                $message = 'Compte enseignant invalide.';
            } else {
                $actif = $action === 'reactiver' ? 1 : 0;
                $update = $connexion->prepare('UPDATE enseignant SET actif = ? WHERE id_enseignant = ?');
                $update->execute([$actif, $idEnseignant]);
                $message = $update->rowCount() ? ($actif ? 'Compte réactivé.' : 'Compte suspendu.') : 'Aucun changement effectué.';
            }
        } else {
            $message = 'Action inconnue.';
        }
    }
    $_SESSION['flash_enseignants'] = $message;
    header('Location: enseignants.php');
    exit;
}

$liste = $connexion->query(
    'SELECT e.id_enseignant, e.nom, e.prenom, e.email, e.telephone, e.actif, e.force_changement_mdp, e.date_creation,
            COUNT(DISTINCT CASE WHEN a.active = 1 THEN a.id_affectation END) AS nb_affectations
     FROM enseignant e LEFT JOIN affectation_enseignant a ON a.id_enseignant = e.id_enseignant
     GROUP BY e.id_enseignant, e.nom, e.prenom, e.email, e.telephone, e.actif, e.force_changement_mdp, e.date_creation
     ORDER BY e.actif DESC, e.nom, e.prenom'
)->fetchAll(PDO::FETCH_ASSOC);

// Classes affectées à chaque enseignant (lecture seule : les affectations se gèrent côté SAC).
$classesParEnseignant = [];
$classes = $connexion->query(
    'SELECT DISTINCT a.id_enseignant, c.niveau, f.nomFiliere
     FROM affectation_enseignant a
     INNER JOIN classe_pedagogique c ON c.id_classe = a.id_classe
     LEFT JOIN filiere f ON f.idFiliere = c.id_filiere
     WHERE a.active = 1
     ORDER BY c.niveau, f.nomFiliere'
)->fetchAll(PDO::FETCH_ASSOC);
foreach ($classes as $classe) {
    $classesParEnseignant[(int) $classe['id_enseignant']][] = $classe['niveau'] . ' · ' . ($classe['nomFiliere'] ?? '—');
}

$nbActifs = count(array_filter($liste, static fn(array $e): bool => (int) $e['actif'] === 1));
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gestion des professeurs | HEMIP</title>
  <link rel="stylesheet" href="assets/vendor/remixicon/remixicon.css">
  <link rel="stylesheet" href="assets/css/gestion-admin.css">
  <link rel="icon" type="image/png" href="assets/icons/hemip-192.png">
</head>
<body>
<header class="topbar">
  <a href="dashboard.php"><i class="ri-arrow-left-line"></i> Retour au tableau de bord</a>
  <nav class="toplinks">
    <a href="administrateurs.php"><i class="ri-shield-user-line"></i> Administrateurs</a>
    <a href="enseignants.php" aria-current="page"><i class="ri-user-settings-line"></i> Professeurs</a>
    <a href="deconnexion.php"><i class="ri-logout-box-r-line"></i> Déconnexion</a>
  </nav>
</header>
<main>
  <section class="heading">
    <div>
      <h1>Gestion des professeurs</h1>
      <p class="sub">Créez les comptes enseignants et gérez leurs accès à la plateforme. Il n’y a pas d’inscription publique.</p>
    </div>
    <button class="btn" id="addBtn" type="button"><i class="ri-user-add-line"></i> Ajouter un professeur</button>
  </section>

  <?php if ($flash): ?><div class="alerte alerte--<?= is_array($identifiantsUneFois) || str_starts_with((string) $flash, 'Compte') ? 'succes' : 'erreur' ?>" role="status"><?= pedagogie_e($flash) ?></div><?php endif; ?>
  <?php if (is_array($identifiantsUneFois)): ?>
    <section class="identifiants" aria-live="polite">
      <strong>Accès temporaire — à remettre directement au professeur</strong><br>
      <?= pedagogie_e($identifiantsUneFois['nom']) ?> · <?= pedagogie_e($identifiantsUneFois['email']) ?><br>
      Mot de passe temporaire (affiché une seule fois) : <code><?= pedagogie_e($identifiantsUneFois['motdepasse']) ?></code><br>
      <small>À la première connexion, le professeur devra le remplacer avant d’accéder à son espace. Aucun courriel n’a été envoyé.</small>
    </section>
  <?php endif; ?>

  <section class="stats">
    <article class="stat"><span>Total des professeurs</span><strong><?= count($liste) ?></strong></article>
    <article class="stat"><span>Comptes actifs</span><strong><?= $nbActifs ?></strong></article>
    <article class="stat"><span>Comptes suspendus</span><strong><?= count($liste) - $nbActifs ?></strong></article>
  </section>

  <section class="panel">
    <div class="toolbar">
      <div class="search"><i class="ri-search-line"></i><input id="search" type="search" placeholder="Rechercher un professeur..." aria-label="Rechercher"></div>
    </div>
    <div class="tablewrap">
      <table>
        <thead><tr><th>Professeur</th><th>Contact</th><th>Classes attribuées</th><th>Compte</th><th>Actions</th></tr></thead>
        <tbody id="teacherRows">
        <?php foreach ($liste as $enseignant):
          $initiales = mb_strtoupper(mb_substr((string) $enseignant['prenom'], 0, 1) . mb_substr((string) $enseignant['nom'], 0, 1));
          $classesEns = $classesParEnseignant[(int) $enseignant['id_enseignant']] ?? [];
          $texte = mb_strtolower($enseignant['prenom'] . ' ' . $enseignant['nom'] . ' ' . $enseignant['email'] . ' ' . implode(' ', $classesEns));
        ?>
          <tr data-ligne data-texte="<?= pedagogie_e($texte) ?>">
            <td data-label="Professeur"><div class="person"><div class="avatar"><?= pedagogie_e($initiales) ?></div><div><b><?= pedagogie_e($enseignant['prenom'] . ' ' . $enseignant['nom']) ?></b><small>Créé le <?= pedagogie_e(date('d/m/Y', strtotime($enseignant['date_creation']))) ?></small></div></div></td>
            <td data-label="Contact"><?= pedagogie_e($enseignant['email']) ?><br><small><?= pedagogie_e($enseignant['telephone'] ?? '—') ?></small></td>
            <td data-label="Classes attribuées"><div class="class-list"><?php if ($classesEns): foreach ($classesEns as $c): ?><span class="class-chip"><?= pedagogie_e($c) ?></span><?php endforeach; else: ?><span class="hint">Aucune classe attribuée</span><?php endif; ?></div></td>
            <td data-label="Compte"><span class="tag <?= (int) $enseignant['actif'] === 1 ? 'on' : 'off' ?>"><?= (int) $enseignant['actif'] === 1 ? 'Actif' : 'Suspendu' ?></span><?php if ((int) $enseignant['force_changement_mdp'] === 1): ?><br><small class="hint">Mot de passe à remplacer</small><?php endif; ?></td>
            <td data-label="Actions"><div class="actions">
              <form method="post" action="enseignants.php"<?= (int) $enseignant['actif'] === 1 ? ' data-confirmer="Suspendre le compte de ' . pedagogie_e($enseignant['prenom'] . ' ' . $enseignant['nom']) . ' ?"' : '' ?>>
                <?= hemip_csrf_input() ?>
                <input type="hidden" name="id_enseignant" value="<?= (int) $enseignant['id_enseignant'] ?>">
                <input type="hidden" name="action" value="<?= (int) $enseignant['actif'] === 1 ? 'suspendre' : 'reactiver' ?>">
                <button class="btn <?= (int) $enseignant['actif'] === 1 ? 'danger' : 'light' ?> small" type="submit"><i class="<?= (int) $enseignant['actif'] === 1 ? 'ri-pause-circle-line' : 'ri-play-circle-line' ?>" aria-hidden="true"></i><span><?= (int) $enseignant['actif'] === 1 ? 'Suspendre' : 'Réactiver' ?></span></button>
              </form>
            </div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <div class="empty" id="teacherEmpty"<?= $liste ? ' hidden' : '' ?>><?= $liste ? 'Aucun professeur trouvé.' : 'Aucun compte enseignant.' ?></div>
    </div>
    <p class="hint">Les classes se gèrent depuis les affectations du service académique (SAC). Un compte suspendu ne peut plus se connecter.</p>
  </section>
</main>

<div class="modal" id="teacherModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
  <div class="dialog">
    <div class="dialoghead">
      <h2 id="modalTitle">Ajouter un professeur</h2>
      <button class="close" id="closeModal" type="button" aria-label="Fermer">&times;</button>
    </div>
    <div class="notice">Le compte est créé par l’administration avec un mot de passe temporaire, affiché une seule fois. Le professeur ne crée pas lui-même son compte.</div>
    <form id="teacherForm" method="post" action="enseignants.php">
      <?= hemip_csrf_input() ?>
      <input type="hidden" name="action" value="creer">
      <div class="formgrid">
        <div class="field"><label for="prenom">Prénom *</label><input id="prenom" name="prenom" maxlength="100" required></div>
        <div class="field"><label for="nom">Nom *</label><input id="nom" name="nom" maxlength="100" required></div>
        <div class="field full"><label for="email">Adresse e-mail *</label><input id="email" name="email" type="email" maxlength="254" required placeholder="professeur@hemip.cg"></div>
        <div class="field full"><label for="telephone">Téléphone (facultatif)</label><input id="telephone" name="telephone" type="tel" maxlength="20"></div>
      </div>
      <div class="formactions">
        <button type="button" class="btn light" id="cancelBtn">Annuler</button>
        <button class="btn" type="submit">Créer et générer un accès temporaire</button>
      </div>
    </form>
  </div>
</div>
<script>
(() => {
  const $ = (id) => document.getElementById(id);
  const modal = $('teacherModal');
  const ouvrir = () => { $('teacherForm').reset(); modal.classList.add('show'); $('prenom').focus(); };
  const fermer = () => modal.classList.remove('show');
  $('addBtn').addEventListener('click', ouvrir);
  $('closeModal').addEventListener('click', fermer);
  $('cancelBtn').addEventListener('click', fermer);
  modal.addEventListener('click', (e) => { if (e.target === modal) fermer(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') fermer(); });

  document.querySelectorAll('form[data-confirmer]').forEach((f) =>
    f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirmer)) e.preventDefault(); }));

  const lignes = [...document.querySelectorAll('[data-ligne]')];
  const vide = $('teacherEmpty');
  $('search').addEventListener('input', (e) => {
    const q = e.target.value.trim().toLowerCase();
    let visibles = 0;
    lignes.forEach((l) => { const ok = l.dataset.texte.includes(q); l.hidden = !ok; if (ok) visibles++; });
    vide.hidden = visibles !== 0 || lignes.length === 0;
  });
})();
</script>
</body>
</html>
