<?php
declare(strict_types=1);
namespace PME;

final class Comptes {
    static bool $enCours = false;
    const MDP = ['type' => 'secret', 'requis' => true, 'nom' => 'mot de passe'];

    static function mdpValide(string $m, string $email = ''): void {
        if (mb_strlen($m) < 12) { throw new Refus('mot_de_passe', 'Le mot de passe doit contenir au moins 12 caractères.'); }
        $nom = strtolower((string) strstr($email, '@', true));
        if (count(array_unique(mb_str_split($m))) < 5 || (strlen($nom) > 3 && str_contains(strtolower($m), $nom))) { throw new Refus('mot_de_passe', 'Ce mot de passe est trop facile à deviner.'); }
    }

    /** Même réponse et même durée de calcul, que le compte existe ou non. */
    static function authentifier(string $identifiant, string $mdp): \WP_User {
        $espace = PME_CONTEXTE; $id = strtolower(trim($identifiant)); $ip = Frein::ip();
        $refus = new Refus('identifiants', 'Identifiant ou mot de passe incorrect.', 401);
        if (Frein::bloque("cnx|$espace|c|$id", 5) || Frein::bloque("cnx|$espace|ip|$ip", 30)) { throw new Refus('trop_de_demandes', 'Trop de tentatives. Réessayez dans 15 minutes.', 429); }
        $u = is_email($id) ? get_user_by('email', $id) : ($espace === 'admin' ? get_user_by('login', $id) : false);
        $permis = $u && Roles::equipe($u->ID) === ($espace === 'admin') && !get_user_meta($u->ID, 'pme_desactive', true);
        static $leurre = null; $leurre ??= get_option('pme_leurre') ?: self::creerLeurre();
        $bon = wp_check_password($mdp, $permis ? $u->user_pass : $leurre, $permis ? $u->ID : 0);
        if ($permis && $bon) { self::$enCours = true; $r = wp_authenticate($u->user_login, $mdp); self::$enCours = false; $bon = $r instanceof \WP_User; }
        if (!$permis || !$bon) {
            try { Frein::compter("cnx|$espace|c|$id", 5, 900); Frein::compter("cnx|$espace|ip|$ip", 30, 900); } catch (Refus) {}
            Journal::noter('connexion_refusee', 'compte', $u ? $u->ID : 0, '', ['espace' => $espace], 0);
            throw $refus;
        }
        Frein::oublier("cnx|$espace|c|$id");
        return $u;
    }
    private static function creerLeurre(): string { $h = wp_hash_password(bin2hex(random_bytes(20))); update_option('pme_leurre', $h, false); return $h; }

    static function connecterMembre(string $email, string $mdp): array {
        $u = self::authentifier($email, $mdp); $m = Membre::charger($u->ID);
        if (!$m || !in_array($m['etat'], ['actif', 'suspendu'], true)) { throw new Refus('identifiants', 'Identifiant ou mot de passe incorrect.', 401); }
        Sessions::ouvrir($u); Db::modifier('membres', ['vu_le' => Temps::sql()], ['user_id' => $u->ID]);
        return Membre::profil($u->ID) + ['nonce' => wp_create_nonce('wp_rest')];
    }

    /** Étape 1 : l'adresse seule. Aucun compte et aucun mot de passe n'existent avant que son propriétaire ouvre le lien. Réponse toujours identique. */
    static function inscrire(string $email): void {
        Frein::compter('inscription|' . Frein::ip(), 10, 3600); $email = strtolower(trim($email));
        $u = get_user_by('email', $email); $m = $u ? Membre::charger($u->ID) : null;
        if ($u && Roles::equipe($u->ID)) { return; }
        if ($u && ($m['etat'] ?? '') !== 'a_confirmer') {
            Avis::courriel($u->user_email, 'Vous avez déjà un compte PME-Online', "Une inscription vient d'être demandée avec votre adresse, qui a déjà un compte.\n\nSi c'était vous, connectez-vous ou demandez un nouveau mot de passe. Sinon, ignorez ce message.", 'deja|' . $u->ID . '|' . gmdate('YmdH')); return;
        }
        self::envoyerInscription($email);
    }
    /** Un nouveau lien remplace le précédent. Au-delà de 3 par heure, rien ne part et le dernier lien reste valable. */
    private static function envoyerInscription(string $email): void {
        try { Frein::compter('inscription|c|' . $email, 3, 3600); } catch (Refus) { return; }
        $j = bin2hex(random_bytes(32)); $h = hash('sha256', $j);
        Db::tx(static function () use ($email, $j, $h): void {
            Db::exec('INSERT INTO {inscriptions} (email,empreinte,expire_le,cree_le) VALUES (%s,%s,%s,%s) ON DUPLICATE KEY UPDATE empreinte=VALUES(empreinte), expire_le=VALUES(expire_le), cree_le=VALUES(cree_le)', $email, $h, Temps::sql(86400), Temps::sql());
            Avis::courriel($email, 'Confirmez votre adresse e-mail', "Bonjour,\n\nUne inscription à PME-Online a été demandée avec votre adresse. Pour la confirmer et choisir votre mot de passe :\n" . PME_URL_PUBLIC . "/inscription/#confirmer=$j\n\nCe lien est valable 24 heures et ne sert qu'une fois. Un lien plus récent le remplace.\n\nSi vous n'avez rien demandé, ignorez ce message : aucun compte n'est créé.", 'insc|' . $h);
        });
    }
    private static function lienInscription(string $j, bool $verrou = false): array {
        return (preg_match('/^[a-f0-9]{64}$/D', $j) ? Db::ligne('SELECT id,email FROM {inscriptions} WHERE empreinte=%s AND expire_le>%s' . ($verrou ? ' FOR UPDATE' : ''), hash('sha256', $j), Temps::sql()) : null) ?? throw new Refus('lien_invalide', "Ce lien n'est plus valable. Demandez-en un nouveau.");
    }
    /** Ouverture du lien : dit quelle adresse est confirmée. Ne consomme pas le lien et ne crée rien. */
    static function ouvrirInscription(string $j): array { Frein::compter('confirmer|' . Frein::ip(), 30, 3600); return ['email' => self::lienInscription($j)['email']]; }
    /** Étape 2 : le propriétaire de l'adresse choisit son identité et son mot de passe. Le lien est consommé avec la création, ou pas du tout. */
    static function terminerInscription(array $d): void {
        Frein::compter('confirmer|' . Frein::ip(), 30, 3600);
        if (empty($d['conditions'])) { throw new Refus('conditions', "Acceptez les conditions d'utilisation pour créer un compte."); }
        Db::tx(static function () use ($d): void {
            $l = self::lienInscription($d['jeton'], true); $email = $l['email']; self::mdpValide($d['mot_de_passe'], $email);
            if (Db::exec('DELETE FROM {inscriptions} WHERE id=%d', $l['id']) !== 1) { throw Refus::conflit(); }
            $qui = ['user_pass' => $d['mot_de_passe'], 'first_name' => $d['prenom'], 'last_name' => $d['nom'], 'display_name' => $d['prenom'] . ' ' . $d['nom']]; $avant = get_user_by('email', $email);
            if ($avant) { // Reste de l'ancien parcours, jamais confirmé : tout ce qui avait été saisi est remplacé.
                $uid = $avant->ID; if (Roles::equipe($uid) || Db::exec("UPDATE {membres} SET etat='actif', fonction=%s, preferences=NULL WHERE user_id=%d AND etat='a_confirmer'", $d['fonction'], $uid) !== 1) { throw new Refus('lien_invalide', "Ce lien n'est plus valable. Demandez-en un nouveau."); }
                $r = wp_update_user(['ID' => $uid] + $qui); if (is_wp_error($r)) { throw new \RuntimeException($r->get_error_code()); } Sessions::revoquer($uid); Db::exec('DELETE FROM {consentements} WHERE user_id=%d', $uid);
            } else {
                $uid = wp_insert_user($qui + ['user_login' => 'm-' . bin2hex(random_bytes(8)), 'user_email' => $email, 'user_nicename' => bin2hex(random_bytes(8)), 'role' => 'pme_membre']);
                if (is_wp_error($uid)) { throw new \RuntimeException($uid->get_error_code()); }
                Db::inserer('membres', ['user_id' => $uid, 'etat' => 'actif', 'fonction' => $d['fonction'], 'cree_le' => Temps::sql()]);
            }
            foreach (Db::lignes("SELECT id FROM {pages} WHERE etat='publiee' AND code IN ('conditions','confidentialite')") as $p) { Db::inserer('consentements', ['user_id' => $uid, 'page_id' => $p['id'], 'cree_le' => Temps::sql()]); }
            Journal::noter('inscription', 'compte', $uid, '', [], $uid);
        });
    }

    /** Réponse toujours identique. Clé WordPress à usage unique, valable 30 minutes. */
    static function oubli(string $email): void {
        Frein::compter('oubli|' . Frein::ip(), 10, 3600);
        $u = get_user_by('email', strtolower(trim($email)));
        if (!$u || Roles::equipe($u->ID) !== (PME_CONTEXTE === 'admin') || get_user_meta($u->ID, 'pme_desactive', true)) { return; }
        if ((Membre::charger($u->ID)['etat'] ?? '') === 'a_confirmer') { self::envoyerInscription($u->user_email); return; } // Jamais confirmé : il reprend l'inscription.
        try { Frein::compter('oubli|c|' . $u->ID, 3, 3600); } catch (Refus) { return; }
        Avis::courriel($u->user_email, 'Choisir un nouveau mot de passe', "Bonjour,\n\nOuvrez ce lien pour choisir un nouveau mot de passe :\n" . self::lienMdp($u) . "\n\nIl est valable 30 minutes et ne sert qu'une fois. Si vous n'avez rien demandé, ignorez ce message.", 'oubli|' . $u->ID . '|' . microtime());
    }
    static function lienMdp(\WP_User $u): string {
        $k = get_password_reset_key($u); if (is_wp_error($k)) { throw new \RuntimeException($k->get_error_code()); }
        // Après le # : la clé ne part ni dans les journaux du serveur, ni dans l'en-tête Referer.
        return (Roles::equipe($u->ID) ? PME_URL_ADMIN . '/nouveau-mot-de-passe' : PME_URL_PUBLIC . '/mot-de-passe/') . '#cle=' . $u->ID . '.' . $k;
    }
    static function reinitialiser(string $cle, string $mdp): void {
        Frein::compter('reinit|' . Frein::ip(), 20, 3600);
        [$uid, $k] = array_pad(explode('.', $cle, 2), 2, ''); $u = ctype_digit($uid) ? get_userdata((int) $uid) : false;
        $non = new Refus('lien_invalide', "Ce lien n'est plus valable. Demandez-en un nouveau.");
        if (!$u || Roles::equipe($u->ID) !== (PME_CONTEXTE === 'admin') || (Membre::charger($u->ID)['etat'] ?? '') === 'a_confirmer' || is_wp_error(check_password_reset_key($k, $u->user_login))) { throw $non; }
        self::mdpValide($mdp, $u->user_email);
        reset_password($u, $mdp); Sessions::revoquer($u->ID); self::annulerAdresse($u->ID);
        Journal::noter('mot_de_passe_change', 'compte', $u->ID, '', [], $u->ID);
        Avis::courriel($u->user_email, 'Votre mot de passe a changé', "Le mot de passe de votre compte vient d'être modifié et tous vos appareils ont été déconnectés.\n\nSi ce n'était pas vous, demandez tout de suite un nouveau mot de passe.", 'mdp|' . $u->ID . '|' . microtime());
    }
    static function changerMdp(string $actuel, string $neuf): void {
        $u = wp_get_current_user(); self::reauth($actuel); self::mdpValide($neuf, $u->user_email);
        wp_set_password($neuf, $u->ID); Sessions::revoquer($u->ID); self::annulerAdresse($u->ID); Sessions::ouvrir(get_userdata($u->ID)); Journal::noter('mot_de_passe_change', 'compte', $u->ID);
    }
    /** Confirmation du mot de passe avant une opération sensible. Ce n'est pas une double authentification. */
    static function reauth(string $mdp): void {
        $u = wp_get_current_user(); $k = 'reauth|' . $u->ID;
        if (Frein::bloque($k, 5)) { throw new Refus('trop_de_demandes', 'Trop de tentatives. Réessayez dans 15 minutes.', 429); }
        if ($mdp === '' || !$u->ID || !wp_check_password($mdp, $u->user_pass, $u->ID)) { try { Frein::compter($k, 5, 900); } catch (Refus) {} throw new Refus('mot_de_passe', 'Mot de passe incorrect.', 403); }
        Frein::oublier($k);
    }

    /** Nouvelle adresse : rien ne change tant que son propriétaire n'a pas ouvert le lien. Réponse identique si elle est déjà prise. */
    static function demanderAdresse(string $mdp, string $email): void {
        $uid = Membre::actif(); $u = wp_get_current_user(); self::reauth($mdp); $email = strtolower(trim($email));
        if ($email === strtolower($u->user_email)) { throw new Refus('adresse', 'Cette adresse est déjà celle de votre compte.'); }
        Frein::compter("adresse|$uid", 5, 3600); Frein::compter('adresse|c|' . $email, 3, 3600);
        if (get_user_by('email', $email)) { Avis::courriel($email, 'Votre adresse est déjà utilisée', "Une personne a voulu utiliser votre adresse pour un autre compte PME-Online. Votre compte n'a pas changé.\n\nSi c'était vous, connectez-vous avec cette adresse. Sinon, ignorez ce message.", 'adrd|' . $email . '|' . gmdate('YmdH')); return; }
        $j = bin2hex(random_bytes(32)); $h = hash('sha256', $j);
        Db::tx(static function () use ($uid, $u, $email, $j, $h): void {
            Db::exec('INSERT INTO {adresses} (user_id,email,empreinte,expire_le,cree_le) VALUES (%d,%s,%s,%s,%s) ON DUPLICATE KEY UPDATE email=VALUES(email), empreinte=VALUES(empreinte), expire_le=VALUES(expire_le), cree_le=VALUES(cree_le)', $uid, $email, $h, Temps::sql(86400), Temps::sql());
            Avis::courriel($email, 'Confirmez votre nouvelle adresse', "Bonjour,\n\nOuvrez ce lien pour utiliser cette adresse avec votre compte PME-Online :\n" . PME_URL_PUBLIC . "/mon-compte/#adresse=$j\n\nIl est valable 24 heures et ne sert qu'une fois. Si vous n'avez rien demandé, ignorez ce message.", 'adr|' . $h);
            Avis::courriel($u->user_email, "Changement d'adresse demandé", "Un changement d'adresse vient d'être demandé pour votre compte PME-Online. Il prendra effet quand la nouvelle adresse sera confirmée.\n\nSi ce n'était pas vous, changez tout de suite votre mot de passe : la demande sera annulée.", 'adra|' . $h);
            Journal::noter('adresse_demandee', 'compte', $uid);
        });
    }
    static function confirmerAdresse(string $j): void {
        Frein::compter('confirmer|' . Frein::ip(), 30, 3600); $non = new Refus('lien_invalide', "Ce lien n'est plus valable. Demandez-en un nouveau.");
        if (!preg_match('/^[a-f0-9]{64}$/D', $j)) { throw $non; }
        Db::tx(static function () use ($j, $non): void {
            $a = Db::ligne('SELECT * FROM {adresses} WHERE empreinte=%s AND expire_le>%s FOR UPDATE', hash('sha256', $j), Temps::sql()) ?? throw $non;
            // Même adresse demandée ailleurs au même instant, ou inscription en cours : ces lignes sont verrouillées avant de vérifier qu'elle est libre.
            Db::exec('DELETE FROM {adresses} WHERE email=%s', $a['email']); Db::exec('DELETE FROM {inscriptions} WHERE email=%s', $a['email']);
            $uid = (int) $a['user_id']; $u = get_userdata($uid); if (!$u || Roles::equipe($uid) || (Membre::charger($uid)['etat'] ?? '') !== 'actif' || get_user_by('email', $a['email'])) { throw $non; }
            $avant = $u->user_email; add_filter('send_email_change_email', '__return_false'); $r = wp_update_user(['ID' => $uid, 'user_email' => $a['email']]); remove_filter('send_email_change_email', '__return_false');
            if (is_wp_error($r)) { throw $non; }
            Journal::noter('adresse_changee', 'compte', $uid, '', [], $uid);
            Avis::courriel($avant, "L'adresse de votre compte a changé", "Votre compte PME-Online utilise maintenant une autre adresse e-mail. Celle-ci ne permet plus de se connecter.\n\nSi ce n'était pas vous, contactez l'équipe PME-Online.", 'adrc|' . $a['empreinte']);
        });
    }
    static function annulerAdresse(int $uid): void { Db::exec('DELETE FROM {adresses} WHERE user_id=%d', $uid); }
    static function adresseEnAttente(int $uid): string { return (string) Db::val('SELECT email FROM {adresses} WHERE user_id=%d AND expire_le>%s', $uid, Temps::sql()); }

    static function suspendre(int $uid, string $motif): void {
        if (Roles::equipe($uid)) { throw Refus::interdit("Un compte d'équipe se gère dans Équipe."); }
        if (Db::exec("UPDATE {membres} SET etat='suspendu', suspendu_motif=%s WHERE user_id=%d AND etat IN ('actif','a_confirmer')", $motif, $uid) !== 1) { throw Refus::conflit(); }
        Journal::noter('compte_suspendu', 'compte', $uid, $motif);
        Avis::envoyer($uid, 'compte', 'Votre compte est suspendu. Vous pouvez lire la décision et déposer un recours.', '/mon-compte/#decisions', 'susp|' . $uid . '|' . microtime(), true);
    }
    static function reactiver(int $uid, string $motif): void {
        if (Db::exec("UPDATE {membres} SET etat='actif', suspendu_motif='' WHERE user_id=%d AND etat='suspendu'", $uid) !== 1) { throw Refus::conflit(); }
        Journal::noter('compte_reactive', 'compte', $uid, $motif); Avis::envoyer($uid, 'compte', 'Votre compte est de nouveau actif.', '/mon-compte/', 'react|' . $uid . '|' . microtime(), true);
    }
    /** Effacement demandé par la personne : identité retirée, contributions gardées sous « ancien membre ». */
    static function effacer(int $uid): void {
        if (Roles::equipe($uid)) { throw Refus::interdit(); }
        Db::tx(static function () use ($uid) {
            foreach (Db::lignes("SELECT entreprise_id FROM {rattachements} WHERE user_id=%d AND etat='actif' AND role='proprietaire'", $uid) as $r) { Entreprises::departProprietaire((int) $r['entreprise_id'], $uid); }
            Db::exec("UPDATE {rattachements} SET etat='retire' WHERE user_id=%d", $uid);
            Db::exec("UPDATE {verifications} SET etat='annulee', decide_le=%s, version=version+1 WHERE user_id=%d AND etat IN (" . Verifications::OUVERTES . ')', Temps::sql(), $uid);
            Db::exec("UPDATE {messages} SET etat='supprime', texte='' WHERE user_id=%d", $uid);
            foreach (['notifications', 'consentements', 'progressions', 'suivis', 'jetons', 'adresses'] as $t) { Db::exec("DELETE FROM {{$t}} WHERE user_id=%d", $uid); }
            Db::exec('DELETE FROM {blocages} WHERE user_id=%d OR bloque_id=%d', $uid, $uid); Db::exec('DELETE FROM {relations} WHERE petit_id=%d OR grand_id=%d', $uid, $uid);
            Db::exec("UPDATE {membres} SET etat='supprime', fonction='', preferences=NULL, visible=0 WHERE user_id=%d", $uid);
            $r = wp_update_user(['ID' => $uid, 'user_email' => 'efface-' . $uid . '@invalid.invalid', 'user_pass' => bin2hex(random_bytes(24)), 'first_name' => '', 'last_name' => '', 'nickname' => 'ancien membre', 'display_name' => 'Ancien membre']);
            if (is_wp_error($r)) { throw new \RuntimeException($r->get_error_code()); }
            Journal::noter('compte_efface', 'compte', $uid);
        });
        Sessions::revoquer($uid);
        foreach (Db::lignes("SELECT id FROM {fichiers} WHERE user_id=%d AND usage_type='verification' AND etat<>'efface'", $uid) as $f) { Fichiers::effacer((int) $f['id']); }
    }
}

/** Ce qu'un membre est et ce qu'il peut faire. */
final class Membre {
    static function charger(int $uid): ?array { return Db::ligne('SELECT * FROM {membres} WHERE user_id=%d', $uid); }
    static function entreprise(int $uid): ?array { return Db::ligne("SELECT e.*, r.role FROM {rattachements} r JOIN {entreprises} e ON e.id=r.entreprise_id WHERE r.user_id=%d AND r.etat='actif' LIMIT 1", $uid); }
    static function actif(): int {
        $uid = get_current_user_id(); if (!$uid) { throw new Refus('connexion_requise', 'Connectez-vous pour continuer.', 401); }
        if ((self::charger($uid)['etat'] ?? '') !== 'actif') { throw Refus::interdit('Votre compte ne permet pas cette action pour le moment.'); } return $uid;
    }
    static function connecte(): int {
        $uid = get_current_user_id(); if (!$uid) { throw new Refus('connexion_requise', 'Connectez-vous pour continuer.', 401); }
        if (!in_array(self::charger($uid)['etat'] ?? '', ['actif', 'suspendu'], true)) { throw Refus::interdit(); } return $uid;
    }
    static function badge(?array $e): bool { return $e && $e['etat'] === 'active' && ($e['source_etat'] ?? '') !== 'retiree' && in_array($e['badge'], ['verifie', 'a_renouveler'], true); }
    /** Entreprise vérifiée du membre, ou refus. */
    static function verifiee(): array { $e = self::entreprise(self::actif()); if (!self::badge($e)) { throw new Refus('badge_requis', 'Réservé aux entreprises vérifiées. Faites vérifier votre entreprise pour continuer.', 403); } return $e; }
    static function proprietaire(int $entreprise): array { $e = self::entreprise(self::actif()); if (!$e || (int) $e['id'] !== $entreprise || $e['role'] !== 'proprietaire') { throw Refus::interdit("Réservé à l'administrateur de l'entreprise."); } return $e; }
    /** Genres d'avis que le membre ne veut pas recevoir par e-mail. */
    static function sansEmail(array $m): array { return array_keys(array_filter((array) (json_decode($m['preferences'] ?: '{}', true)['email'] ?? []), static fn($x) => $x === false)); }
    static function profil(int $uid): array {
        $u = get_userdata($uid); $m = self::charger($uid); $e = self::entreprise($uid);
        return ['id' => $uid, 'nom' => $u->display_name, 'email' => $u->user_email, 'etat' => $m['etat'], 'suspension' => $m['etat'] === 'suspendu' ? $m['suspendu_motif'] : null, 'fonction' => $m['fonction'], 'nom_complet_public' => (bool) $m['nom_complet_public'], 'visible' => (bool) $m['visible'], 'sans_email' => self::sansEmail($m),
            'entreprise' => $e ? ['id' => (int) $e['id'], 'nom' => $e['nom'], 'role' => $e['role'], 'badge' => $e['badge']] : null, 'verifie' => self::badge($e)];
    }
    /** Nom affiché : abrégé pour les visiteurs, sauf choix contraire. */
    static function auteurs(array $ids): array {
        $ids = array_values(array_unique(array_map('intval', $ids))); if (!$ids) { return []; }
        $p = implode(',', $ids); $o = []; $visiteur = !get_current_user_id();
        foreach (Db::lignes("SELECT u.ID id, u.display_name nom, m.etat, m.nom_complet_public c, e.id eid, e.nom enom, e.badge, e.etat eetat, e.source_etat FROM {users} u LEFT JOIN {membres} m ON m.user_id=u.ID LEFT JOIN {rattachements} r ON r.user_id=u.ID AND r.etat='actif' LEFT JOIN {entreprises} e ON e.id=r.entreprise_id WHERE u.ID IN ($p)") as $l) {
            $n = $l['etat'] === 'supprime' ? 'Ancien membre' : $l['nom'];
            if ($visiteur && !$l['c'] && $l['etat'] !== 'supprime') { $x = explode(' ', $n, 2); $n = $x[0] . (isset($x[1]) ? ' ' . mb_substr($x[1], 0, 1) . '.' : ''); }
            $o[(int) $l['id']] = ['id' => (int) $l['id'], 'nom' => $n, 'entreprise' => $l['eid'] ? ['id' => (int) $l['eid'], 'nom' => $l['enom'], 'verifiee' => self::badge(['etat' => $l['eetat'], 'badge' => $l['badge'], 'source_etat' => $l['source_etat']])] : null];
        }
        return $o;
    }
}
