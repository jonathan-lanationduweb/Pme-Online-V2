<?php
/** Aide de la recette : lecture de la base de test. */
declare(strict_types=1);
require dirname(__DIR__) . '/outils/commun.php'; if (pme_env() !== 'test') { exit(1); } pme_wordpress(); [, $c, $a] = $argv + [2 => ''];
if ($c === 'sql') { echo PME\Db::val($a); }
elseif ($c === 'courriel') { $f = new ReflectionMethod(PME\Avis::class, 'ouvrir'); echo $f->invoke(null, (string) PME\Db::val("SELECT texte FROM {courriels} WHERE destinataire=%s ORDER BY id DESC LIMIT 1", $a)); }
elseif ($c === 'dernier') { wp_set_current_user((int) $a); echo PME\Roles::dernierResponsable((int) $a) && !current_user_can('delete_user', (int) $a) && !current_user_can('promote_user', (int) $a) ? 'dernier protégé' : 'non protégé'; }
elseif ($c === 'vieillir') { PME\Db::exec('UPDATE {sessions} SET vu=vu-120 WHERE user_id=%d', (int) $a); }
elseif ($c === 'inactif') { PME\Db::exec('UPDATE {sessions} SET vu=vu-1801 WHERE user_id=%d', (int) $a); }
elseif ($c === 'analyser') { PME\Fichiers::analyser(); echo 'ok'; }
elseif ($c === 'source') { // panne | retour | retrait REF : la source fictive répond autrement, sans toucher aux fichiers du dépôt.
    if ($a === 'panne') { add_filter('pme_source_annuaire', static fn() => new class implements PME\SourceAnnuaire { public function page(?string $s): array { throw new RuntimeException('delai_depasse'); } }); }
    elseif ($a !== 'retour') { add_filter('pme_source_annuaire', static fn() => new class($a) implements PME\SourceAnnuaire { public function __construct(private string $r) {} public function page(?string $s): array { return ['fiches' => [['ref' => $this->r, 'siren' => (string) PME\Db::val('SELECT siren FROM {entreprises} WHERE source_ref=%s', $this->r), 'statut' => 'retire']], 'suite' => null]; } }); }
    try { echo PME\Sources::synchroniser(true); } catch (RuntimeException $x) { echo 'échec : ' . $x->getMessage(); }
}
elseif ($c === 'elementor') { require_once ABSPATH . 'wp-admin/includes/plugin.php'; $a === 'non' ? deactivate_plugins('elementor/elementor.php', true) : activate_plugin('elementor/elementor.php', '', false, true); echo is_plugin_active('elementor/elementor.php') ? 'actif' : 'coupé'; }
elseif ($c === 'role') { echo implode(',', get_userdata((int) $a)->roles ?? []); }
elseif ($c === 'liberer') { PME\Db::exec('DELETE FROM {freins}'); }
