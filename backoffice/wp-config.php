<?php
/**
 * Configuration WordPress de PME-Online. Aucun secret ici : ils sont lus dans un fichier placé hors du dossier web
 * (PME_SECRETS, par défaut C:/wamp64/prive-pme-online/secrets-<env>.php).
 *
 * Deux hôtes, deux contextes : le site public et l'administration. L'hôte est comparé à une liste fermée,
 * et chaque contexte a ses propres clés : un cookie membre est invalide côté administration, et inversement.
 */
$pme_env = getenv('PME_ENV') ?: 'local';
if (!in_array($pme_env, ['local', 'test', 'production'], true)) { http_response_code(500); exit('Environnement inconnu.'); }
$pme_prive = rtrim(getenv('PME_PRIVE') ?: 'C:/wamp64/prive-pme-online', '/');
$pme_fichier = $pme_prive . '/secrets-' . $pme_env . '.php';
if (!is_file($pme_fichier)) { http_response_code(503); exit('Configuration absente. Voir backoffice/docs/INSTALLATION.md.'); }
$pme_s = require $pme_fichier;

$pme_hotes = [$pme_s['hote_public'] => 'public', $pme_s['hote_admin'] => 'admin'];
if (PHP_SAPI === 'cli') {
    $pme_contexte = getenv('PME_CONTEXTE') === 'public' ? 'public' : 'admin';
    $pme_hote = array_search($pme_contexte, $pme_hotes, true);
    $_SERVER['HTTP_HOST'] = $pme_hote;
    $_SERVER['HTTPS'] = 'on';
} else {
    $pme_hote = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $pme_contexte = $pme_hotes[$pme_hote] ?? null;
    // L'hôte virtuel Apache annonce aussi son contexte : les deux doivent concorder.
    if ($pme_contexte === null || getenv('PME_CONTEXTE') !== $pme_contexte) { http_response_code(421); exit; }
    if (($_SERVER['HTTPS'] ?? '') !== 'on') { http_response_code(403); exit('HTTPS obligatoire.'); }
}

define('PME_ENV', $pme_env);
define('PME_CONTEXTE', $pme_contexte);
define('PME_PRIVE', $pme_prive);
define('PME_URL_PUBLIC', 'https://' . $pme_s['hote_public']);
define('PME_URL_ADMIN', 'https://' . $pme_s['hote_admin']);
define('WP_HOME', 'https://' . $pme_hote);
define('WP_SITEURL', WP_HOME);

define('DB_NAME', $pme_s['db_nom']);
define('DB_USER', $pme_s['db_utilisateur']);
define('DB_PASSWORD', $pme_s['db_mot_de_passe']);
define('DB_HOST', $pme_s['db_hote']);
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');
$table_prefix = 'pmeo_';

foreach (['AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT'] as $pme_nom) {
    define($pme_nom, hash_hmac('sha256', $pme_nom . '|' . PME_CONTEXTE, $pme_s['cle_wp']));
}
// Cookies propres à chaque hôte : pas de Domain, donc jamais partagés entre sous-domaines.
define('COOKIEHASH', substr(hash('sha256', $pme_env . PME_CONTEXTE), 0, 16));
define('COOKIE_DOMAIN', false);
define('FORCE_SSL_ADMIN', true);

define('PME_CLE_FICHIERS', $pme_s['cle_fichiers']);
define('PME_API_ENCRYPTION_KEY', $pme_s['cle_api']);
if (!empty($pme_s['cle_api_precedente'])) { define('PME_API_PREVIOUS_ENCRYPTION_KEY', $pme_s['cle_api_precedente']); }
define('PME_SMTP', $pme_s['smtp'] ?? '');
define('PME_ANTIVIRUS', $pme_s['antivirus'] ?? '');

define('DISALLOW_FILE_EDIT', true);
define('DISABLE_WP_CRON', true); // Planificateur Windows : backoffice/outils/planificateur.php
define('WP_POST_REVISIONS', 30);
define('WP_ENVIRONMENT_TYPE', $pme_env === 'production' ? 'production' : 'local');
define('WP_DEBUG', $pme_env !== 'production');
define('WP_DEBUG_DISPLAY', false);
define('WP_DEBUG_LOG', $pme_prive . '/journaux/wordpress-' . $pme_env . '.log');
@ini_set('display_errors', '0');
unset($pme_s, $pme_fichier, $pme_hotes, $pme_nom);

if (!defined('ABSPATH')) { define('ABSPATH', __DIR__ . '/public/'); }
require_once ABSPATH . 'wp-settings.php';
