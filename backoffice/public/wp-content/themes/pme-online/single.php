<?php if (!defined('ABSPATH')) { exit; } get_header(); ?>
<main id="contenu" tabindex="-1">
<?php while (have_posts()) : the_post();
  $ferme = post_password_required(); $html = $ferme ? '<p>Cet article est protégé.</p>' : pme_contenu(); $plan = []; if (pme_actif() && !$ferme) { [$html, $plan] = PME\Texte::plan($html); }
  $cat = array_values(array_filter(get_the_category(), static fn($c) => $c->slug !== 'non-classe' && $c->slug !== 'uncategorized'))[0] ?? null; $min = max(1, (int) ceil(count(preg_split('/\s+/', trim(wp_strip_all_tags($html)))) / 180));
  $lies = get_posts(['numberposts' => 3, 'post__not_in' => [get_the_ID()], 'has_password' => false]); ?>
  <div class="gar">
    <header class="gar-tete conteneur">
      <nav class="gar-fil" aria-label="Fil d'Ariane"><a href="<?php echo esc_url(pme_lien('blog')); ?>">Blog</a><?php if ($cat) : ?> <span aria-hidden="true">/</span> <span><?php echo esc_html($cat->name); ?></span><?php endif; ?></nav>
      <p class="gar-type">Article</p>
      <h1 class="titre gar-titre"><?php the_title(); ?></h1>
      <?php if (has_excerpt() && !$ferme) : ?><p class="gar-chapo"><?php echo esc_html(get_the_excerpt()); ?></p><?php endif; ?>
      <p class="mono gar-date">Publié le <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('d/m/Y')); ?></time><?php if (!$ferme) : ?> · <?php echo $min; ?> min de lecture<?php endif; ?></p>
    </header>
    <?php if (has_post_thumbnail() && !$ferme) : ?><div class="conteneur gar-photo"><?php the_post_thumbnail('full'); ?></div><?php endif; ?>
    <div class="conteneur gar-plan">
      <nav class="gar-som" aria-label="Sommaire de l'article"><?php if ($plan) : ?><p class="gar-som-titre">Sommaire</p><ol><?php foreach ($plan as $id => $t) { echo '<li><a href="#' . esc_attr($id) . '">' . esc_html($t) . '</a></li>'; } ?></ol><?php endif; ?><div class="gar-som-actions"><a class="gar-act" href="<?php echo esc_url(pme_lien('blog')); ?>">Tous les articles</a></div></nav>
      <article class="gar-texte"><?php echo $html; // Contenu WordPress déjà filtré. ?><p class="gar-question">Une question sur ce sujet ? <a class="lien" href="<?php echo esc_url(pme_lien('nouveau-sujet')); ?>">Demander sur le forum</a></p></article>
    </div>
    <?php if ($lies) : ?><section class="gar-lies" aria-labelledby="gar-lies-t"><div class="conteneur"><h2 class="gar-lies-titre" id="gar-lies-t">À lire ensuite</h2><div class="gar-lies-grille"><?php foreach ($lies as $a) { echo '<a href="' . esc_url(get_permalink($a)) . '"><span class="gar-lies-type">Article</span><span class="gar-lies-nom">' . esc_html(get_the_title($a)) . '</span><span class="mono">' . esc_html(get_the_date('d/m/Y', $a)) . '</span></a>'; } ?></div></div></section><?php endif; ?>
  </div>
<?php endwhile; ?>
</main>
<?php get_footer();
