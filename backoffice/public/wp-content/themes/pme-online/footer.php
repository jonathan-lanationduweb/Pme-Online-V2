<?php if (!defined('ABSPATH')) { exit; } $legales = pme_actif() ? PME\Site::legales() : []; ?>
<footer class="pied"><div class="conteneur">
  <div><p class="logo"><?php echo pme_icone('sceau', 'sceau'); ?>PME-Online</p><p class="pied-texte">Le réseau gratuit des PME françaises.</p></div>
  <?php if (has_nav_menu('pied')) : ?><nav aria-labelledby="pied-plateforme"><h2 id="pied-plateforme">Plateforme</h2><?php wp_nav_menu(['theme_location' => 'pied', 'container' => false, 'depth' => 1, 'menu_id' => '']); ?></nav><?php endif; ?>
  <?php if ($legales) : ?><nav aria-labelledby="pied-cadre"><h2 id="pied-cadre">Cadre</h2><ul><?php foreach ($legales as $c => $t) : ?><li><a href="<?php echo esc_url(home_url("/$c/")); ?>"><?php echo esc_html($t); ?></a></li><?php endforeach; ?></ul></nav><?php endif; ?>
  <p class="bas"><span>© <?php echo esc_html(wp_date('Y')); ?> PME-Online</span><?php if (defined('PME_ENV') && PME_ENV !== 'production') : ?><span>Site d'essai, entreprises fictives</span><?php endif; ?><span>Site conçu par La Nation du Web</span></p>
</div></footer>
<?php wp_footer(); ?>
</body>
</html>
