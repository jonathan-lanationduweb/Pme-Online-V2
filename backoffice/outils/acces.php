<?php
/** Crée le premier responsable, ou rétablit un accès perdu. À lancer par la personne concernée, dans son propre terminal. */
declare(strict_types=1);
require __DIR__ . '/commun.php'; pme_wordpress();
$q = static function (string $t): string { fwrite(STDERR, $t); return trim((string) fgets(STDIN)); }; $mode = $argv[1] ?? '';
if (!in_array($mode, ['creer', 'retablir'], true)) { exit("Usage : php acces.php creer | retablir\n"); }
try {
    $login = strtolower($q('Identifiant personnel : '));
    if ($mode === 'creer') {
        if (get_users(['role' => 'administrator', 'number' => 1])) { throw new PME\Refus('existe', "Un responsable existe déjà. Les autres comptes se créent dans Équipe, ou utilisez « retablir »."); }
        if (!preg_match('/^[a-z0-9][a-z0-9._-]{3,39}$/D', $login) || in_array($login, ['admin', 'administrateur', 'administrator', 'root'], true)) { throw new PME\Refus('x', 'Identifiant non accepté : 4 caractères au moins, en minuscules, et pas « admin ».'); }
        $email = PME\Saisie::lire(['email' => $q('E-mail : ')], ['email' => ['type' => 'email', 'requis' => true]])['email']; $nom = $q('Nom affiché : ') ?: $login;
    } else { $u = get_user_by('login', $login); if (!$u || !PME\Roles::equipe($u->ID)) { throw new PME\Refus('x', "Aucun compte d'équipe avec cet identifiant."); } $email = $u->user_email; }
    $a = pme_lire_secret('Mot de passe (12 caractères au moins) : '); PME\Comptes::mdpValide($a, $email); if (!hash_equals($a, pme_lire_secret('Encore une fois : '))) { throw new PME\Refus('x', 'Les deux mots de passe sont différents.'); }
    if ($mode === 'creer') { $id = wp_insert_user(['user_login' => $login, 'user_email' => $email, 'display_name' => $nom, 'user_nicename' => bin2hex(random_bytes(8)), 'user_pass' => $a, 'role' => 'administrator']); if (is_wp_error($id)) { throw new PME\Refus('x', $id->get_error_message()); } }
    else { $id = $u->ID; wp_set_password($a, $id); delete_user_meta($id, 'pme_desactive'); PME\Sessions::revoquer($id); }
    PME\Journal::noter($mode === 'creer' ? 'equipe_ajout' : 'acces_retabli', 'compte', $id, 'Par la ligne de commande du serveur', [], 0); echo "\nTerminé. Connexion : " . PME_URL_ADMIN . "/connexion\n";
} catch (PME\Refus $e) { fwrite(STDERR, "\n" . $e->getMessage() . "\n"); exit(1); }
