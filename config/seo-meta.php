<?php
/**
 * Balises de référencement et de partage (description, canonical, Open Graph, Twitter).
 *
 * Le nom de domaine de production n'étant pas figé dans le projet, l'adresse
 * absolue est déduite de la requête (schéma + hôte validé). Si l'hôte est
 * invalide, seules les balises sans URL absolue sont émises.
 */
if (!function_exists('seo_meta')) {
    function seo_meta(string $title, string $description, string $page, string $image = 'assets/img/hemip-campus.jpg', bool $withDescription = true): void
    {
        $h = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $host = $_SERVER['HTTP_HOST'] ?? '';
        $origin = '';
        if (preg_match('/^[a-z0-9.-]+(:\d{1,5})?$/i', $host)) {
            $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
            $origin = ($https ? 'https' : 'http') . '://' . $host . $dir . '/';
        }

        if ($withDescription) {
            echo '<meta name="description" content="' . $h($description) . '">' . "\n";
        }
        echo '<meta property="og:type" content="website">' . "\n";
        echo '<meta property="og:site_name" content="HEMIP">' . "\n";
        echo '<meta property="og:locale" content="fr_FR">' . "\n";
        echo '<meta property="og:title" content="' . $h($title) . '">' . "\n";
        echo '<meta property="og:description" content="' . $h($description) . '">' . "\n";
        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
        echo '<meta name="twitter:title" content="' . $h($title) . '">' . "\n";
        echo '<meta name="twitter:description" content="' . $h($description) . '">' . "\n";

        if ($origin !== '') {
            echo '<link rel="canonical" href="' . $h($origin . $page) . '">' . "\n";
            echo '<meta property="og:url" content="' . $h($origin . $page) . '">' . "\n";
            echo '<meta property="og:image" content="' . $h($origin . $image) . '">' . "\n";
            echo '<meta name="twitter:image" content="' . $h($origin . $image) . '">' . "\n";
        }
    }
}
