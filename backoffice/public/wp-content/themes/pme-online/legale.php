<?php if (!defined('ABSPATH')) { exit; } $p = pme_legale(); get_header(); ?>
<main id="contenu" tabindex="-1"><article class="conteneur page-simple">
  <h1 class="titre"><?php echo esc_html($p['titre']); ?></h1>
  <p class="muet">Version <?php echo (int) $p['version']; ?>, publiée le <?php echo esc_html(wp_date('d/m/Y', (int) strtotime($p['publie_le']))); ?></p>
  <div class="texte"><?php echo wp_kses_post($p['html']); ?></div>
</article></main>
<?php get_footer();
