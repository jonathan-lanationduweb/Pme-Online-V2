<?php if (!defined('ABSPATH')) { exit; } $p = pme_legale(); $docs = PME\Site::legales(); $code = (string) array_search($p['titre'], $docs, true); get_header();
[$html, $plan] = PME\Texte::plan(wp_kses_post($p['html']), true);
$html = preg_replace('~^\s*<p>(Texte provisoire\.)~', '<p class="gj-avert"><strong>$1</strong>', $html); $n = 0;
$chapo = ['mentions-legales' => "Qui édite PME-Online, qui l'héberge et comment nous joindre.", 'conditions' => "Les règles qui s'appliquent à toute personne qui utilise PME-Online, avec ou sans compte.", 'confidentialite' => 'Quelles données nous gardons, pourquoi, combien de temps, et comment exercer vos droits.'][$code] ?? ''; ?>
<main id="contenu" tabindex="-1">
  <header class="gj-tete"><div class="conteneur">
    <?php if (count($docs) > 1) : ?><nav class="gj-docs" aria-label="Pages légales"><?php foreach (['mentions-legales', 'conditions', 'confidentialite'] as $c) { if (isset($docs[$c])) { echo '<a href="' . esc_url(PME_URL_PUBLIC . "/$c/") . '"' . ($c === $code ? ' aria-current="page"' : '') . '>' . esc_html($docs[$c]) . '</a>'; } } ?></nav><?php endif; ?>
    <h1 class="titre gj-titre"><?php echo esc_html($p['titre']); ?></h1>
    <?php if ($chapo) : ?><p class="gj-chapo"><?php echo esc_html($chapo); ?></p><?php endif; ?>
    <p class="gj-maj mono">Mis à jour le <?php echo esc_html(wp_date('d/m/Y', (int) strtotime($p['publie_le']))); ?> · version <?php echo (int) $p['version']; ?></p>
  </div></header>
  <div class="conteneur gj-plan">
    <nav class="gj-som" aria-label="Sommaire"><?php if ($plan) : ?><p class="gj-som-titre">Sommaire</p><ol><?php foreach ($plan as $id => $t) { echo '<li><a href="#' . esc_attr($id) . '"><span class="mono" aria-hidden="true">' . (++$n) . '</span>' . esc_html($t) . '</a></li>'; } ?></ol><?php endif; ?></nav>
    <article class="gj-doc"><?php echo $html; // Déjà filtré par wp_kses_post. ?></article>
  </div>
</main>
<?php get_footer();
