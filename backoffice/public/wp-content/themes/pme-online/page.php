<?php if (!defined('ABSPATH')) { exit; } get_header(); ?>
<main id="contenu" tabindex="-1">
<?php while (have_posts()) : the_post(); if (pme_pleine_largeur()) : echo pme_contenu(); else : ?>
  <article class="conteneur page-simple"><h1 class="titre"><?php the_title(); ?></h1><div class="texte"><?php echo pme_contenu(); ?></div></article>
<?php endif; endwhile; ?>
</main>
<?php get_footer();
