<?php
declare(strict_types=1);

/**
 * Sert le PDF d'un mémoire en lecture dans le navigateur.
 * Le fichier est stocké hors d'accès direct (config/storage/) : seuls les
 * mémoires « Publié » sont servis, sauf aperçu par un SuperAdmin.
 */

require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/includes/bibliotheque.php';

hemip_start_session();

function memoire_refuser(int $code, string $message): void
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo $message;
    exit;
}

if (!isset($connexion) || !($connexion instanceof PDO)) {
    memoire_refuser(503, 'Service indisponible.');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$memoire = $id ? biblio_trouver($connexion, (int) $id) : null;

if ($memoire === null) {
    memoire_refuser(404, 'Document introuvable.');
}
if ($memoire['statut'] !== 'Publié' && !biblio_superadmin_connecte($connexion)) {
    memoire_refuser(404, 'Document introuvable.');
}

$complet = pedagogie_chemin_stockage((string) $memoire['fichier_pdf']);
if ($complet === null) {
    memoire_refuser(404, 'Le fichier de ce mémoire est indisponible.');
}

$nom = 'memoire-' . (int) $memoire['id_memoire'] . '.pdf';
header('Content-Type: application/pdf');
header('Content-Length: ' . (string) filesize($complet));
header('Content-Disposition: inline; filename="' . $nom . '"');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: frame-ancestors 'self'");
header('X-Frame-Options: SAMEORIGIN');
header('Cache-Control: private, no-cache, must-revalidate');
readfile($complet);
