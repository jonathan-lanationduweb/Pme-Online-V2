<?php if (!defined('ABSPATH')) { exit; } get_header(); ?>
<main id="contenu" tabindex="-1"><div class="conteneur page-simple">
  <h1 class="titre">Page introuvable</h1>
  <p class="muet">L'adresse est incomplète, ou la page n'est plus publiée.</p>
  <p><a class="btn btn-action" href="<?php echo esc_url(pme_lien('annuaire')); ?>">Ouvrir l'annuaire</a></p>
</div></main>
<?php get_footer();
