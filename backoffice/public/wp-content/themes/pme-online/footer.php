<?php if (!defined('ABSPATH')) { exit; } $legales = pme_actif() ? PME\Site::legales() : []; $x = 0; ?>
<footer class="pied"><div class="conteneur">
  <div><a class="logo" href="<?php echo esc_url(home_url('/')); ?>"><?php echo pme_icone('sceau', 'sceau'); ?>PME-Online</a><p class="pied-texte">Le réseau gratuit des PME françaises : annuaire vérifié, forum, devis et appels d'offres.</p></div>
  <?php foreach (['pied' => 'Plateforme', 'pied-ressources' => 'Ressources'] as $lieu => $t) : if (!($m = pme_menu($lieu))) { continue; } ?>
  <nav aria-labelledby="t-<?php echo $lieu; ?>"><h2 id="t-<?php echo $lieu; ?>"><?php echo $t; ?></h2><ul><?php foreach ($m as $l) : ?><li><?php echo pme_menu_lien($l); ?></li><?php endforeach; ?></ul></nav>
  <?php endforeach; ?>
  <?php if (pme_actif()) : ?><nav aria-labelledby="t-cadre"><h2 id="t-cadre">Cadre</h2><ul><?php foreach (['mentions-legales', 'conditions', 'confidentialite'] as $c) : if (isset($legales[$c])) : ?><li><a href="<?php echo esc_url(home_url("/$c/")); ?>"><?php echo esc_html($legales[$c]); ?></a></li><?php endif; endforeach; ?><li><a href="<?php echo esc_url(pme_lien('signaler')); ?>">Signaler un contenu</a></li></ul></nav><?php endif; ?>
  <p class="bas"><span>© <?php echo esc_html(wp_date('Y')); ?> PME-Online<?php echo defined('PME_ENV') && PME_ENV !== 'production' ? " · Site d'essai, entreprises et chiffres fictifs" : ''; ?></span><span>Site conçu par <a href="https://lanationduweb.fr" rel="noopener">La Nation du Web</a></span></p>
</div></footer>
<?php if (pme_actif()) : $ici = trim((string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/'); ?>
<nav class="barre-mobile" aria-label="Accès rapides"><?php foreach (['accueil' => ['maison', 'Accueil'], 'reseau' => ['reseau', 'Réseau'], 'annuaire' => ['annuaire', 'Annuaire'], 'opportunites' => ['mallette', 'Opportunités']] as $p => [$i, $t]) : ?><a href="<?php echo esc_url(pme_lien($p)); ?>"<?php echo $ici === ($p === 'accueil' ? '' : $p) ? ' aria-current="page"' : ''; ?>><?php echo pme_icone($i) . $t; ?></a><?php endforeach; ?><button type="button" class="barre-menu" data-pme-menu aria-expanded="false"><?php echo pme_icone('grille'); ?>Menu</button></nav>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
