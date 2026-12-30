<?php if (!defined('ABSPATH')) { exit; } $v = pme_visiteur(); ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#1C3041">
<link rel="icon" type="image/svg+xml" href="<?php echo esc_url(get_theme_file_uri('icone.svg')); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="evitement" href="#contenu">Aller au contenu</a>
<header class="entete" id="entete"><div class="conteneur">
  <a class="logo" href="<?php echo esc_url(home_url('/')); ?>"><?php echo pme_icone('sceau', 'sceau'); ?>PME-Online</a>
  <?php $menu = static fn(string $classe) => has_nav_menu('principal') ? wp_nav_menu(['theme_location' => 'principal', 'container' => false, 'menu_class' => $classe, 'depth' => 1, 'echo' => false, 'menu_id' => '']) : ''; ?>
  <nav class="nav" aria-label="Menu principal"><?php echo $menu('nav-liste'); ?></nav>
  <div class="outils">
    <?php if ($v['connecte']) : ?>
      <span class="outils-nom"><?php echo esc_html($v['nom']); ?></span>
      <a class="btn btn-contour btn-petit" href="<?php echo esc_url(pme_lien('dossier')); ?>">Mon dossier</a>
      <button class="btn btn-contour btn-petit" type="button" data-pme-deconnexion>Se déconnecter</button>
    <?php elseif (pme_actif()) : ?>
      <a class="btn btn-contour btn-petit" href="<?php echo esc_url(pme_lien('connexion')); ?>">Connexion</a>
      <a class="btn btn-action btn-petit" href="<?php echo esc_url(pme_lien('inscription')); ?>">Créer un compte</a>
    <?php endif; ?>
  </div>
  <details class="menu-mobile"><summary class="icone-btn" aria-label="Menu"><?php echo pme_icone('menu'); ?></summary>
    <div><nav aria-label="Menu"><?php echo $menu('mobile-liste'); ?>
      <ul class="mobile-liste"><?php if ($v['connecte']) : ?><li><a href="<?php echo esc_url(pme_lien('dossier')); ?>">Mon dossier</a></li><li><button type="button" data-pme-deconnexion>Se déconnecter</button></li><?php elseif (pme_actif()) : ?><li><a href="<?php echo esc_url(pme_lien('connexion')); ?>">Connexion</a></li><li><a href="<?php echo esc_url(pme_lien('inscription')); ?>">Créer un compte</a></li><?php endif; ?></ul>
    </nav></div>
  </details>
</div></header>
