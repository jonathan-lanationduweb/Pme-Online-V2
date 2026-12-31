<?php if (!defined('ABSPATH')) { exit; } $v = pme_visiteur(); ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> data-compte="<?php echo $v['connecte'] ? 'membre' : 'visiteur'; ?>">
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1C3041">
<link rel="icon" type="image/svg+xml" href="<?php echo esc_url(get_theme_file_uri('icone.svg')); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="evitement" href="#contenu">Aller au contenu</a>
<header class="entete<?php echo is_front_page() ? ' entete-accueil' : ''; ?>" id="entete"><div class="conteneur">
  <a class="logo" href="<?php echo esc_url(home_url('/')); ?>"><?php echo pme_icone('sceau', 'sceau'); ?><span class="logo-mot">PME-Online</span></a>
  <nav class="nav" aria-label="Menu principal"><?php echo pme_menu_haut(); ?></nav>
  <div class="outils">
    <?php echo pme_recherche(); ?>
    <?php if ($v['connecte']) : $c = pme_compteurs(); ?>
      <?php foreach (['messages' => ['Messages', $c['messages'], 'non lus'], 'notifications' => ['Notifications', $c['avis'], 'non lues']] as $p => [$t, $n, $x]) : ?>
      <a class="icone-btn" href="<?php echo esc_url(pme_lien($p)); ?>" aria-label="<?php echo esc_attr($t . ($n ? ", $n $x" : '')); ?>"><?php echo pme_icone($p === 'messages' ? 'messages' : 'avis'); ?><?php if ($n) : ?><span class="pastille" aria-hidden="true"><?php echo (int) min(99, $n); ?></span><?php endif; ?></a>
      <?php endforeach; ?>
      <details class="deroulant compte"><summary class="avatar" aria-label="Mon compte, <?php echo esc_attr($v['nom']); ?>"><?php echo esc_html(pme_initiales($v['nom'])); ?></summary><div class="compte-menu">
        <div class="compte-qui"><span class="avatar" aria-hidden="true"><?php echo esc_html(pme_initiales($v['nom'])); ?></span><span><strong><?php echo esc_html($v['nom']); ?></strong><small><?php echo esc_html($v['entreprise']['nom'] ?? 'Sans entreprise'); ?></small></span></div>
        <?php foreach (['compte' => 'Mon compte', 'mon-entreprise' => 'Mon entreprise', 'dossier' => 'Vérification et badge', 'messages' => 'Mes messages', 'mes-devis' => 'Mes devis'] as $p => $t) : ?><a href="<?php echo esc_url(pme_lien($p)); ?>"><?php echo esc_html($t); ?></a><?php endforeach; ?>
        <button type="button" data-pme-deconnexion>Se déconnecter</button>
      </div></details>
    <?php elseif (pme_actif()) : ?>
      <a class="btn btn-contour btn-petit" href="<?php echo esc_url(pme_lien('connexion')); ?>">Connexion</a>
      <a class="btn btn-action btn-petit" href="<?php echo esc_url(pme_lien('inscription')); ?>">Créer un compte</a>
      <?php $d = is_page('inscription'); ?><div class="interrupteur" data-cote="<?php echo $d ? 'droite' : 'gauche'; ?>" data-vue="<?php echo $d ? 'droite' : 'gauche'; ?>" role="group" aria-label="Se connecter ou créer un compte"><span class="int-pouce" aria-hidden="true"></span><a class="int-g" href="<?php echo esc_url(pme_lien('connexion')); ?>">Connexion</a><a class="int-d" href="<?php echo esc_url(pme_lien('inscription')); ?>">S'inscrire</a></div>
    <?php endif; ?>
    <details class="menu-mobile"><summary class="icone-btn" aria-label="Menu"><?php echo pme_icone('menu'); ?></summary><div><?php echo pme_menu_plat(); ?></div></details>
  </div>
</div></header>
