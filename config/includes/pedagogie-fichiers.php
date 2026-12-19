<?php
declare(strict_types=1);

require_once __DIR__ . '/pedagogie.php';

/**
 * Stockage des fichiers pédagogiques (supports de cours, emplois du temps).
 * Le dossier config/storage/ est fermé au web (.htaccess) : tout accès passe
 * par telecharger.php, qui vérifie le rôle et la classe de l'utilisateur.
 */
const HEMIP_STOCKAGE_RACINE = __DIR__ . '/../storage';

/** Extensions autorisées pour les supports de cours => types MIME acceptables. */
const HEMIP_TYPES_SUPPORTS = [
    'pdf' => ['application/pdf'],
    'doc' => ['application/msword', 'application/x-ole-storage', 'application/CDFV2'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    'ppt' => ['application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/CDFV2'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
    'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
    'zip' => ['application/zip'],
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
    'mp4' => ['video/mp4'],
    'webm' => ['video/webm'],
];

const HEMIP_TYPES_IMAGES = [
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
    'webp' => ['image/webp'],
];

const HEMIP_TYPES_PDF = ['pdf' => ['application/pdf']];

/** Type MIME servi au téléchargement, selon l'extension validée à l'envoi. */
const HEMIP_MIME_SERVI = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'ppt' => 'application/vnd.ms-powerpoint',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'zip' => 'application/zip',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    'mp4' => 'video/mp4',
    'webm' => 'video/webm',
];

function pedagogie_dossier_stockage(string $sousDossier): string
{
    if (!preg_match('/^[a-z_]+$/', $sousDossier)) {
        throw new InvalidArgumentException('Dossier de stockage invalide.');
    }
    $dossier = HEMIP_STOCKAGE_RACINE . '/' . $sousDossier;
    if (!is_dir($dossier) && !mkdir($dossier, 0755, true) && !is_dir($dossier)) {
        throw new RuntimeException('Impossible de créer le dossier de stockage.');
    }
    $protection = HEMIP_STOCKAGE_RACINE . '/.htaccess';
    if (!is_file($protection)) {
        file_put_contents($protection, "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
    }
    return $dossier;
}

/**
 * Valide et enregistre un fichier reçu par $_FILES (une seule entrée).
 * Retourne ['chemin' => relatif au stockage, 'libelle', 'mime', 'taille'].
 *
 * @param array<string,list<string>> $typesAutorises extension => MIME acceptables
 * @throws RuntimeException message affichable à l'utilisateur
 */
function pedagogie_enregistrer_fichier(array $fichier, array $typesAutorises, int $tailleMax, string $sousDossier): array
{
    $erreur = (int) ($fichier['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($erreur === UPLOAD_ERR_INI_SIZE || $erreur === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('Un fichier dépasse la taille maximale autorisée par le serveur.');
    }
    if ($erreur !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($fichier['tmp_name'] ?? ''))) {
        throw new RuntimeException('Le fichier n’a pas pu être reçu. Veuillez réessayer.');
    }

    $taille = (int) $fichier['size'];
    if ($taille <= 0 || $taille > $tailleMax) {
        throw new RuntimeException('Un fichier dépasse la taille maximale de ' . (int) round($tailleMax / 1048576) . ' Mo.');
    }

    $nomOriginal = basename(str_replace('\\', '/', (string) $fichier['name']));
    $extension = strtolower(pathinfo($nomOriginal, PATHINFO_EXTENSION));
    if (!isset($typesAutorises[$extension])) {
        throw new RuntimeException('Format non autorisé : ' . $nomOriginal . '.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file((string) $fichier['tmp_name']);
    if (!in_array($mime, $typesAutorises[$extension], true)) {
        throw new RuntimeException('Le contenu de ' . $nomOriginal . ' ne correspond pas à son format.');
    }

    $dossier = pedagogie_dossier_stockage($sousDossier);
    $nomStocke = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file((string) $fichier['tmp_name'], $dossier . '/' . $nomStocke)) {
        throw new RuntimeException('L’enregistrement du fichier a échoué.');
    }

    $libelle = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $nomOriginal) ?? $nomOriginal, 0, 255);
    return [
        'chemin' => $sousDossier . '/' . $nomStocke,
        'libelle' => $libelle,
        'mime' => HEMIP_MIME_SERVI[$extension] ?? $mime,
        'taille' => $taille,
    ];
}

/** Normalise un tableau $_FILES à champ multiple en liste d'entrées simples (sans les champs vides). */
function pedagogie_fichiers_multiples(?array $champ): array
{
    if ($champ === null || !isset($champ['name'])) {
        return [];
    }
    if (!is_array($champ['name'])) {
        return ((int) $champ['error'] === UPLOAD_ERR_NO_FILE) ? [] : [$champ];
    }
    $liste = [];
    foreach (array_keys($champ['name']) as $i) {
        if ((int) $champ['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $liste[] = [
            'name' => $champ['name'][$i],
            'type' => $champ['type'][$i],
            'tmp_name' => $champ['tmp_name'][$i],
            'error' => $champ['error'][$i],
            'size' => $champ['size'][$i],
        ];
    }
    return $liste;
}

function pedagogie_supprimer_fichier(?string $cheminRelatif): void
{
    if ($cheminRelatif === null || !preg_match('~^[a-z_]+/[a-f0-9]{32}\.[a-z0-9]{2,5}$~', $cheminRelatif)) {
        return;
    }
    $complet = HEMIP_STOCKAGE_RACINE . '/' . $cheminRelatif;
    if (is_file($complet)) {
        @unlink($complet);
    }
}

function pedagogie_chemin_stockage(string $cheminRelatif): ?string
{
    if (!preg_match('~^[a-z_]+/[a-f0-9]{32}\.[a-z0-9]{2,5}$~', $cheminRelatif)) {
        return null;
    }
    $complet = HEMIP_STOCKAGE_RACINE . '/' . $cheminRelatif;
    return is_file($complet) ? $complet : null;
}

/** Valide une liste de liens (un par ligne) : http/https uniquement. @return list<string> */
function pedagogie_liens_valides(string $texte, int $max = 10): array
{
    $liens = [];
    foreach (preg_split('/\R/u', $texte) ?: [] as $ligne) {
        $ligne = trim($ligne);
        if ($ligne === '') {
            continue;
        }
        $schema = strtolower((string) parse_url($ligne, PHP_URL_SCHEME));
        if (strlen($ligne) > 500 || !in_array($schema, ['http', 'https'], true) || !filter_var($ligne, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Lien invalide (http ou https uniquement) : ' . mb_substr($ligne, 0, 80));
        }
        $liens[] = $ligne;
    }
    if (count($liens) > $max) {
        throw new RuntimeException('Maximum ' . $max . ' liens par cours.');
    }
    return array_values(array_unique($liens));
}

function pedagogie_cycle(string $niveau): string
{
    return str_starts_with($niveau, 'Master') ? 'Master' : 'Licence';
}

/**
 * Classes pédagogiques d'un étudiant, d'après ses inscriptions validées.
 * @return list<int>
 */
function pedagogie_classes_etudiant(PDO $connexion, int $idCandidat): array
{
    $inscriptions = $connexion->prepare(
        "SELECT idFiliere, niveau, annee_academique FROM preinscription WHERE idCandidat = ? AND statut = 'Validée'"
    );
    $inscriptions->execute([$idCandidat]);
    $classe = $connexion->prepare(
        'SELECT id_classe FROM classe_pedagogique WHERE id_filiere = ? AND niveau = ? AND annee_academique = ? LIMIT 1'
    );
    $ids = [];
    foreach ($inscriptions->fetchAll(PDO::FETCH_ASSOC) as $inscription) {
        $niveau = pedagogie_normaliser_niveau((string) $inscription['niveau']);
        if ($niveau === null) {
            continue;
        }
        $classe->execute([(int) $inscription['idFiliere'], $niveau, $inscription['annee_academique']]);
        $id = $classe->fetchColumn();
        if ($id !== false) {
            $ids[] = (int) $id;
        }
    }
    return array_values(array_unique($ids));
}

/** Classes (avec filière et modules) où l'enseignant a une affectation active. @return array<int,array<string,mixed>> */
function pedagogie_classes_enseignant(PDO $connexion, int $idEnseignant): array
{
    $classes = [];
    foreach (pedagogie_affectations_enseignant($connexion, $idEnseignant) as $affectation) {
        $idClasse = (int) $affectation['id_classe'];
        if (!isset($classes[$idClasse])) {
            $classes[$idClasse] = [
                'id_classe' => $idClasse,
                'id_filiere' => (int) $affectation['id_filiere'],
                'niveau' => $affectation['niveau'],
                'annee_academique' => $affectation['annee_academique'],
                'code_filiere' => $affectation['code_filiere'],
                'nomFiliere' => $affectation['nomFiliere'],
                'modules' => [],
            ];
        }
        $classes[$idClasse]['modules'][(int) $affectation['id_module']] = $affectation['nom_module'];
    }
    return $classes;
}

function pedagogie_format_taille(?int $octets): string
{
    if ($octets === null) {
        return '';
    }
    if ($octets >= 1048576) {
        return number_format($octets / 1048576, 1, ',', ' ') . ' Mo';
    }
    return max(1, (int) round($octets / 1024)) . ' Ko';
}

function pedagogie_date_fr(?string $horodatage): string
{
    $date = $horodatage ? date_create($horodatage) : false;
    return $date ? $date->format('d/m/Y') : '';
}
