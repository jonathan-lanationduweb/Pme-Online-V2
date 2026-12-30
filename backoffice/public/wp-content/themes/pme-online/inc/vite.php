<?php
declare(strict_types=1);
if (!defined('ABSPATH')) { exit; }

/** Lit le manifeste une fois par page. Vide si le thème n'est pas compilé ou si le fichier est abîmé. */
function pme_manifeste(): array {
    static $m = null; if ($m !== null) { return $m; }
    $f = get_theme_file_path('dist/.vite/manifest.json'); $j = is_file($f) ? json_decode((string) file_get_contents($f), true) : null; $e = is_array($j) ? ($j['src/main.js'] ?? null) : null;
    $sain = static fn($x): bool => is_string($x) && preg_match('#^assets/[\w.-]+$#D', $x) && is_file(get_theme_file_path("dist/$x"));
    if (!is_array($e) || !$sain($e['file'] ?? null) || array_filter($e['css'] ?? [], static fn($c) => !$sain($c))) { error_log('Thème PME-Online : compilation absente ou incomplète (npm ci, puis npm run build).'); return $m = []; }
    return $m = $e;
}
/** Serveur de développement : jamais en production, jamais dans l'administration. */
function pme_vite_dev(): string { return defined('PME_CONTEXTE') && PME_CONTEXTE === 'public' && method_exists('PME_Separation', 'vite') ? PME_Separation::vite() : ''; }

add_action('wp_enqueue_scripts', static function (): void {
    if ($d = pme_vite_dev()) { wp_enqueue_script('pme-vite-client', "$d/@vite/client", [], null, ['in_footer' => false]); wp_enqueue_script('pme-theme', "$d/src/main.js", ['pme-vite-client'], null, ['in_footer' => false]); return; }
    $e = pme_manifeste();
    if (!$e) { wp_enqueue_style('pme-theme-secours', get_theme_file_uri('secours.css'), [], '1'); return; }
    foreach ($e['css'] ?? [] as $i => $c) { wp_enqueue_style("pme-theme-$i", get_theme_file_uri("dist/$c"), [], null); }
    wp_enqueue_script('pme-theme', get_theme_file_uri('dist/' . $e['file']), [], null, ['strategy' => 'defer', 'in_footer' => false]);
});
add_filter('wp_script_attributes', static function (array $a): array { if (in_array($a['id'] ?? '', ['pme-theme-js', 'pme-vite-client-js'], true)) { $a['type'] = 'module'; unset($a['defer'], $a['data-wp-strategy']); } return $a; });
add_action('admin_notices', static function (): void { if (current_user_can('manage_options') && !pme_manifeste()) { echo '<div class="notice notice-error"><p>Le thème PME-Online n\'est pas compilé. Dans son dossier : <code>npm ci</code> puis <code>npm run build</code>.</p></div>'; } });
