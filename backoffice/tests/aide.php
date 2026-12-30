<?php
/** Aide de la recette : lecture de la base de test. */
declare(strict_types=1);
require dirname(__DIR__) . '/outils/commun.php'; if (pme_env() !== 'test') { exit(1); } pme_wordpress(); [, $c, $a] = $argv + [2 => ''];
if ($c === 'sql') { echo PME\Db::val($a); }
elseif ($c === 'courriel') { $f = new ReflectionMethod(PME\Avis::class, 'ouvrir'); echo $f->invoke(null, (string) PME\Db::val("SELECT texte FROM {courriels} WHERE destinataire=%s ORDER BY id DESC LIMIT 1", $a)); }
elseif ($c === 'dernier') { wp_set_current_user((int) $a); echo PME\Roles::dernierResponsable((int) $a) && !current_user_can('delete_user', (int) $a) && !current_user_can('promote_user', (int) $a) ? 'dernier protégé' : 'non protégé'; }
elseif ($c === 'vieillir') { PME\Db::exec('UPDATE {sessions} SET vu=vu-120 WHERE user_id=%d', (int) $a); }
elseif ($c === 'inactif') { PME\Db::exec('UPDATE {sessions} SET vu=vu-1801 WHERE user_id=%d', (int) $a); }
