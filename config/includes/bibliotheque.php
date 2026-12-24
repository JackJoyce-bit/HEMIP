<?php
declare(strict_types=1);

require_once __DIR__ . '/pedagogie-fichiers.php';

/**
 * Bibliothèque numérique des mémoires.
 * Les PDF sont rangés dans config/storage/memoires/ (fermé au web) et ne sont
 * servis que par lire_memoire.php, après vérification du statut « Publié ».
 */

const BIBLIO_DOSSIER = 'memoires';
const BIBLIO_TAILLE_MAX = 30 * 1048576;
const BIBLIO_PAR_PAGE = 9;

function biblio_h($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Un administrateur SuperAdmin est-il connecté ? (relu en base, sans redirection) */
function biblio_superadmin_connecte(PDO $connexion): bool
{
    hemip_start_session();
    if (empty($_SESSION['admin_connecte']) || empty($_SESSION['idAdmin'])) {
        return false;
    }
    try {
        $requete = $connexion->prepare("SELECT 1 FROM administrateur WHERE idAdmin = ? AND role = 'SuperAdmin' LIMIT 1");
        $requete->execute([(int) $_SESSION['idAdmin']]);
        return (bool) $requete->fetchColumn();
    } catch (PDOException $exception) {
        return false;
    }
}

/** @return array<int,string> idFiliere => nom */
function biblio_filieres(PDO $connexion): array
{
    $liste = [];
    foreach ($connexion->query('SELECT idFiliere, nomFiliere FROM filiere ORDER BY nomFiliere') as $ligne) {
        $liste[(int) $ligne['idFiliere']] = (string) $ligne['nomFiliere'];
    }
    return $liste;
}

function biblio_annee_valide(string $annee): bool
{
    return (bool) preg_match('/^(20\d{2})-(20\d{2})$/', $annee, $m) && (int) $m[2] === (int) $m[1] + 1;
}

/** @return list<string> années ayant au moins un mémoire publié, de la plus récente à la plus ancienne */
function biblio_annees_publiees(PDO $connexion): array
{
    $requete = $connexion->query("SELECT DISTINCT annee_academique FROM memoire WHERE statut = 'Publié' ORDER BY annee_academique DESC");
    return array_map('strval', $requete->fetchAll(PDO::FETCH_COLUMN));
}

/** @return list<string> */
function biblio_mots_cles(?string $texte): array
{
    $mots = [];
    foreach (explode(',', (string) $texte) as $mot) {
        $mot = trim($mot);
        if ($mot !== '') {
            $mots[] = $mot;
        }
    }
    return $mots;
}

function biblio_extrait(string $texte, int $longueur = 170): string
{
    $texte = trim(preg_replace('/\s+/u', ' ', $texte) ?? $texte);
    if (mb_strlen($texte) <= $longueur) {
        return $texte;
    }
    return rtrim(mb_substr($texte, 0, $longueur - 1)) . '…';
}

function biblio_date_fr(?string $date): string
{
    if ($date === null || $date === '' || str_starts_with($date, '0000')) {
        return '—';
    }
    $mois = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $t = strtotime($date);
    return $t ? (int) date('j', $t) . ' ' . $mois[(int) date('n', $t)] . ' ' . date('Y', $t) : '—';
}

function biblio_taille_lisible(int $octets): string
{
    return $octets >= 1048576
        ? number_format($octets / 1048576, 1, ',', ' ') . ' Mo'
        : max(1, (int) round($octets / 1024)) . ' Ko';
}

const BIBLIO_SELECT = 'SELECT m.*, f.nomFiliere FROM memoire m LEFT JOIN filiere f ON f.idFiliere = m.id_filiere';

/**
 * Construit la clause WHERE d'une recherche.
 * Filtres : q (texte), filiere (id numérique ou « autre »), annee, statut.
 *
 * @param array<string,string> $filtres
 * @return array{0:string,1:array<string,mixed>}
 */
function biblio_clause(array $filtres, bool $publiesSeulement): array
{
    $criteres = [];
    $params = [];

    if ($publiesSeulement) {
        $criteres[] = "m.statut = 'Publié'";
    } elseif (($filtres['statut'] ?? '') === 'Publié' || ($filtres['statut'] ?? '') === 'En attente') {
        $criteres[] = 'm.statut = :statut';
        $params[':statut'] = $filtres['statut'];
    }

    $q = trim($filtres['q'] ?? '');
    if ($q !== '') {
        $motif = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
        $criteres[] = '(m.titre LIKE :q1 OR m.auteur LIKE :q2 OR m.mots_cles LIKE :q3 OR m.resume LIKE :q4 OR m.directeur LIKE :q5)';
        foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $nom) {
            $params[':' . $nom] = $motif;
        }
    }

    $filiere = $filtres['filiere'] ?? '';
    if ($filiere === 'autre') {
        $criteres[] = 'm.id_filiere IS NULL';
    } elseif ($filiere !== '' && ctype_digit($filiere)) {
        $criteres[] = 'm.id_filiere = :filiere';
        $params[':filiere'] = (int) $filiere;
    }

    $annee = $filtres['annee'] ?? '';
    if ($annee !== '' && biblio_annee_valide($annee)) {
        $criteres[] = 'm.annee_academique = :annee';
        $params[':annee'] = $annee;
    }

    return [$criteres ? ' WHERE ' . implode(' AND ', $criteres) : '', $params];
}

/** @param array<string,string> $filtres */
function biblio_compter(PDO $connexion, array $filtres, bool $publiesSeulement): int
{
    [$where, $params] = biblio_clause($filtres, $publiesSeulement);
    $requete = $connexion->prepare('SELECT COUNT(*) FROM memoire m' . $where);
    $requete->execute($params);
    return (int) $requete->fetchColumn();
}

/**
 * @param array<string,string> $filtres
 * @return list<array<string,mixed>>
 */
function biblio_lister(PDO $connexion, array $filtres, bool $publiesSeulement, int $limite, int $decalage = 0): array
{
    [$where, $params] = biblio_clause($filtres, $publiesSeulement);
    $ordre = $publiesSeulement
        ? ' ORDER BY m.date_publication DESC, m.id_memoire DESC'
        : ' ORDER BY m.date_creation DESC, m.id_memoire DESC';
    $requete = $connexion->prepare(BIBLIO_SELECT . $where . $ordre . ' LIMIT ' . max(1, $limite) . ' OFFSET ' . max(0, $decalage));
    $requete->execute($params);
    return $requete->fetchAll(PDO::FETCH_ASSOC);
}

/** @return array<string,mixed>|null */
function biblio_trouver(PDO $connexion, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    $requete = $connexion->prepare(BIBLIO_SELECT . ' WHERE m.id_memoire = ? LIMIT 1');
    $requete->execute([$id]);
    $ligne = $requete->fetch(PDO::FETCH_ASSOC);
    return $ligne ?: null;
}

/**
 * Valide les champs texte du formulaire d'administration.
 *
 * @param array<string,mixed> $post
 * @param array<int,string> $filieres
 * @return array{0:array<string,mixed>,1:list<string>} [données nettoyées, erreurs]
 */
function biblio_valider_saisie(array $post, array $filieres): array
{
    $nettoyer = static fn($v): string => trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string) $v) ?? '');
    $erreurs = [];

    $titre = $nettoyer($post['titre'] ?? '');
    $auteur = $nettoyer($post['auteur'] ?? '');
    $filiere = $nettoyer($post['filiere'] ?? '');
    $annee = $nettoyer($post['annee'] ?? '');
    $directeur = $nettoyer($post['directeur'] ?? '');
    $resume = $nettoyer($post['resume'] ?? '');
    $motsBruts = $nettoyer($post['mots_cles'] ?? '');

    if (mb_strlen($titre) < 5 || mb_strlen($titre) > 255) {
        $erreurs[] = 'Le titre doit contenir entre 5 et 255 caractères.';
    }
    if (mb_strlen($auteur) < 3 || mb_strlen($auteur) > 150) {
        $erreurs[] = 'Le nom de l’auteur doit contenir entre 3 et 150 caractères.';
    }

    $idFiliere = null;
    if ($filiere === 'autre') {
        $idFiliere = null;
    } elseif ($filiere !== '' && ctype_digit($filiere) && isset($filieres[(int) $filiere])) {
        $idFiliere = (int) $filiere;
    } else {
        $erreurs[] = 'Veuillez choisir une filière.';
    }

    if (!biblio_annee_valide($annee)) {
        $erreurs[] = 'L’année académique doit avoir la forme 2025-2026 (deux années consécutives).';
    }
    if (mb_strlen($directeur) > 150) {
        $erreurs[] = 'Le nom du directeur est limité à 150 caractères.';
    }
    if (mb_strlen($resume) < 30 || mb_strlen($resume) > 5000) {
        $erreurs[] = 'Le résumé doit contenir entre 30 et 5 000 caractères.';
    }

    $mots = [];
    foreach (biblio_mots_cles($motsBruts) as $mot) {
        if (mb_strlen($mot) > 40) {
            $erreurs[] = 'Chaque mot-clé est limité à 40 caractères.';
            break;
        }
        $mots[mb_strtolower($mot)] = $mot;
    }
    if (count($mots) > 12) {
        $erreurs[] = 'Maximum 12 mots-clés.';
    }

    return [[
        'titre' => $titre,
        'auteur' => $auteur,
        'id_filiere' => $idFiliere,
        'filiere_saisie' => $filiere,
        'annee_academique' => $annee,
        'directeur' => $directeur !== '' ? $directeur : null,
        'resume' => $resume,
        'mots_cles' => $mots ? implode(', ', array_values($mots)) : null,
    ], $erreurs];
}

/** Carte d'un mémoire publié (catalogue et page d'accueil de la bibliothèque). */
function biblio_carte(array $m): string
{
    $id = (int) $m['id_memoire'];
    $filiere = $m['nomFiliere'] !== null && $m['nomFiliere'] !== '' ? (string) $m['nomFiliere'] : 'Autre filière';
    $mots = array_slice(biblio_mots_cles($m['mots_cles'] ?? null), 0, 3);

    $html = '<article class="memoire-card">';
    $html .= '<a class="memoire-card-link" href="details_memoire.php?id=' . $id . '" aria-label="Voir la fiche : ' . biblio_h($m['titre']) . '">';
    $html .= '<div class="memoire-card-cover" aria-hidden="true"><i class="ri-file-text-line"></i>';
    $html .= '<span class="memoire-card-year">' . biblio_h($m['annee_academique']) . '</span></div>';
    $html .= '<div class="memoire-card-body">';
    $html .= '<span class="memoire-card-filiere">' . biblio_h($filiere) . '</span>';
    $html .= '<h3>' . biblio_h($m['titre']) . '</h3>';
    $html .= '<p class="memoire-card-author"><i class="ri-user-line" aria-hidden="true"></i> ' . biblio_h($m['auteur']) . '</p>';
    $html .= '<p class="memoire-card-summary">' . biblio_h(biblio_extrait((string) $m['resume'])) . '</p>';
    if ($mots) {
        $html .= '<ul class="memoire-card-tags">';
        foreach ($mots as $mot) {
            $html .= '<li>' . biblio_h($mot) . '</li>';
        }
        $html .= '</ul>';
    }
    $html .= '</div>';
    $html .= '<span class="memoire-card-more">Voir la fiche <i class="ri-arrow-right-line" aria-hidden="true"></i></span>';
    $html .= '</a></article>';
    return $html;
}
