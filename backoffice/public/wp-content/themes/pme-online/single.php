<?php if (!defined('ABSPATH')) { exit; } get_header(); ?>
<main id="contenu" tabindex="-1">
<?php while (have_posts()) : the_post(); ?>
  <article class="conteneur page-simple"><p><a class="lien" href="<?php echo esc_url(pme_lien('blog')); ?>">Tous les articles</a></p><h1 class="titre"><?php the_title(); ?></h1>
  <p class="muet">Publié le <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date()); ?></time></p>
  <?php if (has_post_thumbnail()) : the_post_thumbnail('large', ['class' => 'article-photo']); endif; ?>
  <div class="texte"><?php echo post_password_required() ? '<p>Cet article est protégé.</p>' : pme_contenu(); ?></div></article>
<?php endwhile; ?>
</main>
<?php get_footer();
