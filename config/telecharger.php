<?php
declare(strict_types=1);

/**
 * Téléchargement protégé des supports de cours et des emplois du temps.
 *   telecharger.php?type=support&id=<id_ressource>
 *   telecharger.php?type=edt&id=<id_emploi>&f=image|pdf
 * Accès : SAC et administrateurs (tout), enseignant (ses classes), étudiant (sa classe).
 */
require_once __DIR__ . '/includes/pedagogie-fichiers.php';
hemip_start_session();
require_once __DIR__ . '/connexion.php';

function telecharger_refuser(int $code, string $message): never
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}

// Identification du rôle d'après la session ; le garde relit l'identité en base.
$role = null;
if (!empty($_SESSION['sac_connecte'])) {
    $role = 'SAC';
} elseif (!empty($_SESSION['admin_connecte'])) {
    $role = ($_SESSION['role'] ?? '') === 'SuperAdmin' ? 'SuperAdmin' : 'Administrateur';
} elseif (!empty($_SESSION['enseignant_connecte'])) {
    $role = 'Enseignant';
} elseif (!empty($_SESSION['etudiant_connecte'])) {
    $role = 'Etudiant';
}
if ($role === null) {
    header('Location: login.php');
    exit;
}
$compte = hemip_require_role($connexion, $role);

$type = (string) ($_GET['type'] ?? '');
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    telecharger_refuser(400, 'Requête invalide.');
}

/** Vrai si l'utilisateur connecté a le droit de voir cette classe. */
$peutVoirClasse = static function (int $idClasse) use ($role, $compte, $connexion): bool {
    if (in_array($role, ['SAC', 'Administrateur', 'SuperAdmin'], true)) {
        return true;
    }
    if ($role === 'Enseignant') {
        return pedagogie_enseignant_autorise($connexion, (int) $compte['id_enseignant'], $idClasse);
    }
    return in_array($idClasse, pedagogie_classes_etudiant($connexion, (int) $compte['idCandidat']), true);
};

$cheminRelatif = null;
$nomTelechargement = 'fichier';
$mime = 'application/octet-stream';

try {
    if ($type === 'support') {
        $requete = $connexion->prepare(
            "SELECT r.type, r.libelle, r.chemin, r.mime, s.id_classe
             FROM support_ressource r
             INNER JOIN support_cours s ON s.id_support = r.id_support
             WHERE r.id_ressource = ? LIMIT 1"
        );
        $requete->execute([$id]);
        $ligne = $requete->fetch(PDO::FETCH_ASSOC);
        if (!$ligne || $ligne['type'] !== 'fichier' || $ligne['chemin'] === null) {
            telecharger_refuser(404, 'Fichier introuvable.');
        }
        if (!$peutVoirClasse((int) $ligne['id_classe'])) {
            telecharger_refuser(403, 'Accès refusé.');
        }
        $cheminRelatif = (string) $ligne['chemin'];
        $nomTelechargement = (string) $ligne['libelle'];
        $mime = (string) ($ligne['mime'] ?: $mime);
    } elseif ($type === 'edt') {
        $format = (string) ($_GET['f'] ?? 'pdf');
        if (!in_array($format, ['image', 'pdf'], true)) {
            telecharger_refuser(400, 'Format invalide.');
        }
        $requete = $connexion->prepare('SELECT id_classe, titre, fichier_image, fichier_pdf FROM emploi_du_temps WHERE id_emploi = ? LIMIT 1');
        $requete->execute([$id]);
        $ligne = $requete->fetch(PDO::FETCH_ASSOC);
        if (!$ligne) {
            telecharger_refuser(404, 'Emploi du temps introuvable.');
        }
        if (!$peutVoirClasse((int) $ligne['id_classe'])) {
            telecharger_refuser(403, 'Accès refusé.');
        }
        $cheminRelatif = (string) ($format === 'image' ? $ligne['fichier_image'] : $ligne['fichier_pdf']);
        $extension = strtolower(pathinfo($cheminRelatif, PATHINFO_EXTENSION));
        $mime = HEMIP_MIME_SERVI[$extension] ?? $mime;
        $nomTelechargement = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $ligne['titre']) . '.' . $extension;
    } else {
        telecharger_refuser(400, 'Requête invalide.');
    }
} catch (PDOException $exception) {
    telecharger_refuser(503, 'Service momentanément indisponible.');
}

$complet = pedagogie_chemin_stockage($cheminRelatif);
if ($complet === null) {
    telecharger_refuser(404, 'Fichier introuvable.');
}

$affichable = in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm'], true);
$nomSur = str_replace(['"', "\r", "\n", '\\'], '', $nomTelechargement);
$nomUtf8 = rawurlencode($nomTelechargement);

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($complet));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
header('Cache-Control: private, no-store');
header('Content-Disposition: ' . ($affichable && !isset($_GET['dl']) ? 'inline' : 'attachment') . '; filename="' . $nomSur . '"; filename*=UTF-8\'\'' . $nomUtf8);
readfile($complet);
