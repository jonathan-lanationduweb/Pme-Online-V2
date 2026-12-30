<?php if (!defined('ABSPATH')) { exit; } $p = pme_notifications(); get_header(); ?>
<main id="contenu" tabindex="-1"><div class="conteneur page-simple">
  <h1 class="titre">Notifications</h1>
<?php if (!$p) : ?>
  <p>Connectez-vous pour lire vos notifications.</p>
  <p><a class="btn btn-action" href="<?php echo esc_url(pme_lien('connexion') . '?retour=' . rawurlencode('/notifications/')); ?>">Se connecter</a></p>
<?php else : ?>
<?php if ($p['suspension'] !== null) : ?>
  <p>Votre compte est suspendu. Motif : <?php echo esc_html($p['suspension']); ?></p>
<?php endif; ?>
  <div class="texte">
<?php if ($p['elements']) : ?>
    <ul><?php foreach ($p['elements'] as $n) : ?><li><?php echo esc_html($n['titre']); ?> <span class="muet"><?php echo esc_html($n['date']); ?></span><?php if ($n['lien']) : ?> <a class="lien" href="<?php echo esc_url($n['lien']); ?>">Ouvrir mon dossier</a><?php endif; ?></li><?php endforeach; ?></ul>
<?php if ($p['pages'] > 1) : ?>
    <p><?php if ($p['page'] > 1) : ?><a class="lien" href="<?php echo esc_url(add_query_arg('n', $p['page'] - 1, pme_lien('notifications'))); ?>">Plus récentes</a> <?php endif; ?>Page <?php echo (int) $p['page']; ?> sur <?php echo (int) $p['pages']; ?><?php if ($p['page'] < $p['pages']) : ?> <a class="lien" href="<?php echo esc_url(add_query_arg('n', $p['page'] + 1, pme_lien('notifications'))); ?>">Plus anciennes</a><?php endif; ?></p>
<?php endif; ?>
<?php else : ?>
    <p>Vous n'avez aucune notification.</p>
<?php endif; ?>
<?php if ($p['decisions']) : ?>
    <h2>Décisions de modération</h2>
    <ul><?php foreach ($p['decisions'] as $d) : ?><li><?php echo esc_html($d['texte']); ?> <span class="muet"><?php echo esc_html($d['date']); ?></span></li><?php endforeach; ?></ul>
<?php endif; ?>
  </div>
<?php endif; ?>
</div></main>
<?php get_footer();
