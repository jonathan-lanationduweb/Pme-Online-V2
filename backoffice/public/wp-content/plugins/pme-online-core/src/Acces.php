<?php
declare(strict_types=1);
namespace PME;

/** Rôles de l'équipe et capacités. Un compte d'équipe n'est jamais un compte membre. */
final class Roles {
    const VERSION = '3';
    const CAPS = [
        'pme_acces_admin' => "Ouvrir l'administration", 'pme_entreprises' => 'Gérer les entreprises et les secteurs', 'pme_verifier' => 'Traiter les vérifications et les badges',
        'pme_pieces' => 'Ouvrir les justificatifs', 'pme_membres' => 'Gérer les comptes membres', 'pme_moderer' => 'Traiter les signalements et masquer', 'pme_recours' => 'Traiter les recours',
        'pme_forum' => 'Gérer les catégories du forum', 'pme_echanges' => "Suivre devis et appels d'offres", 'pme_rediger' => 'Rédiger guide et Académie', 'pme_publier' => 'Publier guide et Académie',
        'pme_legal' => 'Gérer les pages légales', 'pme_pages' => 'Mettre en page le site (Elementor)', 'pme_sources' => "Suivre les sources d'entreprises", 'pme_equipe' => "Gérer l'équipe et les rôles", 'pme_technique' => 'Suivre les tâches et les courriels', 'pme_journal' => 'Lire le journal',
        'pme_view_apis' => 'Voir le registre API', 'pme_manage_apis' => 'Gérer le registre API'];
    const EQUIPE = [
        'administrator' => ['Responsable de la plateforme', '*'],
        'pme_verificateur' => ['Vérification', ['pme_entreprises', 'pme_verifier', 'pme_pieces', 'pme_sources']],
        'pme_moderateur' => ['Modération', ['pme_moderer', 'pme_forum']],
        'pme_redacteur' => ['Rédaction', ['pme_rediger', 'pme_publier']],
        'pme_integrateur' => ['Mise en page', ['pme_pages']],
        'pme_support' => ['Support', ['pme_membres', 'pme_echanges']],
        'pme_api' => ['Gestion des API', ['pme_view_apis', 'pme_manage_apis', 'pme_technique']],
        'pme_audit' => ['Audit (lecture)', ['pme_journal', 'pme_view_apis']],
        // Rôles d'origine de WordPress : leurs droits natifs, sans aucun droit métier.
        'editor' => ['Éditeur WordPress', []], 'author' => ['Auteur WordPress', []], 'contributor' => ['Contributeur WordPress', []]];
    const NATIFS = ['editor', 'author', 'contributor', 'subscriber'];

    /** Droits WordPress du seul rôle « Mise en page » : pages et médias, rien d'autre. */
    // publish_posts : Elementor le demande même pour une page. Sans lui, il remet la page « en attente » et elle quitte le site. Les articles restent fermés par PME_Separation.
    const PAGES_WP = ['edit_pages', 'edit_others_pages', 'edit_published_pages', 'publish_pages', 'upload_files', 'edit_posts', 'publish_posts'];

    static function installer(): void {
        // Un rôle natif absent est recréé avec les droits prévus par WordPress. Aucun compte existant ne change de rôle.
        if (array_filter(self::NATIFS, static fn($r) => !get_role($r))) { require_once ABSPATH . 'wp-admin/includes/schema.php'; populate_roles(); wp_roles()->for_site(); }
        foreach (self::EQUIPE as $role => [$nom, $caps]) {
            $r = get_role($role) ?? add_role($role, $nom, ['read' => true]);
            $veut = $caps === '*' ? array_keys(self::CAPS) : array_merge(['pme_acces_admin'], $caps);
            foreach (array_keys(self::CAPS) as $c) { in_array($c, $veut, true) ? $r->add_cap($c) : $r->remove_cap($c); }
        }
        foreach (self::PAGES_WP as $c) { get_role('pme_integrateur')->add_cap($c); }
        if (!get_role('pme_membre')) { add_role('pme_membre', 'Membre', ['read' => true]); }
        update_option('pme_roles', self::VERSION, false);
    }
    static function equipe(int $uid): bool { return $uid > 0 && user_can($uid, 'pme_acces_admin'); }
    static function exiger(string $cap): void { if (!current_user_can($cap)) { throw Refus::interdit(); } }
    static function dernierResponsable(int $uid): bool {
        if (!user_can($uid, 'manage_options')) { return false; }
        $autres = get_users(['role' => 'administrator', 'exclude' => [$uid], 'fields' => 'ID', 'meta_query' => [['key' => 'pme_desactive', 'compare' => 'NOT EXISTS']]]);
        return !$autres;
    }
    static function nom(int $uid): string { foreach ((array) (get_userdata($uid)->roles ?? []) as $r) { if (isset(self::EQUIPE[$r])) { return self::EQUIPE[$r][0]; } } return 'Membre'; }
}

/** Sessions : liées à un hôte, limitées en durée et en inactivité, révocables. */
final class Sessions {
    const EQUIPE_MAX = 8 * 3600, EQUIPE_INACTIF = 1800, MEMBRE_MAX = 2 * 86400, MEMBRE_INACTIF = 86400;

    static function brancher(): void {
        self::cookies();
        add_filter('session_token_manager', static fn(): string => TableSessions::class);
        add_filter('determine_current_user', [self::class, 'verifier'], 99);
        add_filter('auth_cookie_expiration', static fn(int $d, int $uid): int => Roles::equipe($uid) ? self::EQUIPE_MAX : self::MEMBRE_MAX, 99, 2);
        add_action('set_user_role', static function (int $uid, string $role, array $avant): void {
            if ($role !== 'administrator') { (new \WP_User($uid))->remove_cap('pme_extensions'); }
            if (!$avant || $avant === [$role]) { return; }
            self::revoquer($uid); Journal::noter('role_change', 'compte', $uid, '', ['avant' => implode(',', $avant), 'apres' => $role]);
        }, 10, 3);
        // Le dernier responsable actif ne peut être ni rétrogradé ni supprimé, même depuis wp-admin.
        add_filter('map_meta_cap', static function (array $caps, string $cap, int $uid, array $args): array {
            return in_array($cap, ['delete_user', 'promote_user', 'remove_user'], true) && !empty($args[0]) && Roles::dernierResponsable((int) $args[0]) ? ['do_not_allow'] : $caps;
        }, 10, 4);
        // Aucun autre chemin de connexion que nos deux écrans.
        add_filter('authenticate', static function ($u) { return Comptes::$enCours ? $u : new \WP_Error('ferme', 'Connexion refusée.'); }, 999);
        add_filter('password_reset_expiration', static fn(): int => 1800);
        // Pas de lien wp-login dans un courriel, ni d'e-mail WordPress par défaut aux membres.
        foreach (['send_password_change_email', 'send_email_change_email', 'wp_send_new_user_notification_to_user', 'wp_send_new_user_notification_to_admin'] as $f) { add_filter($f, '__return_false'); }
    }

    static function verifier(mixed $uid): mixed {
        $uid = (int) $uid;
        if ($uid < 1 || PHP_SAPI === 'cli') { return $uid ?: false; }
        $jeton = wp_get_session_token(); $gestion = \WP_Session_Tokens::get_instance($uid); $s = $jeton !== '' ? $gestion->get($jeton) : null;
        $equipe = Roles::equipe($uid); $t = time();
        $ok = $s && ($s['pme_contexte'] ?? '') === PME_CONTEXTE && $equipe === (PME_CONTEXTE === 'admin') && $t - (int) ($s['pme_vu'] ?? 0) < ($equipe ? self::EQUIPE_INACTIF : self::MEMBRE_INACTIF)
            && !get_user_meta($uid, 'pme_desactive', true);
        if (!$ok) { if ($s) { $gestion->destroy($jeton); } return false; }
        // Un onglet oublié ne garde pas la session ouverte : le battement de WordPress ne compte que si la personne est active.
        $battement = defined('DOING_AJAX') && DOING_AJAX && ($_POST['action'] ?? '') === 'heartbeat' && ($_POST['has_focus'] ?? '') !== 'true';
        if (!$battement && $t - (int) $s['pme_vu'] > 60) { TableSessions::toucher($uid, $jeton); }
        return $uid;
    }
    static function revoquer(int $uid): void { \WP_Session_Tokens::get_instance($uid)->destroy_all(); }
    /** Cookies posés ici et non par WordPress, pour leur ajouter SameSite. Admin : Strict. Membres : Lax. */
    private static function cookie(string $nom, string $valeur, string $chemin = '/'): void {
        setcookie($nom, $valeur, ['expires' => $valeur === '' ? time() - 86400 : 0, 'path' => $chemin, 'secure' => true, 'httponly' => true, 'samesite' => PME_CONTEXTE === 'admin' ? 'Strict' : 'Lax']);
    }
    static function ouvrir(\WP_User $u): void {
        // Le jeton de session est toujours neuf : rien de ce que le navigateur avait avant n'est repris.
        wp_set_current_user($u->ID); wp_set_auth_cookie($u->ID, false, true); wp_set_current_user($u->ID);
    }
    static function cookies(): void {
        add_filter('send_auth_cookies', '__return_false');
        add_action('set_logged_in_cookie', static function (string $c): void { self::cookie(LOGGED_IN_COOKIE, $c); $_COOKIE[LOGGED_IN_COOKIE] = $c; });
        add_action('set_auth_cookie', static function (string $c): void { if (PME_CONTEXTE === 'admin') { self::cookie(SECURE_AUTH_COOKIE, $c, '/wp-admin'); } });
    }
    static function fermer(): void {
        $uid = get_current_user_id(); if ($uid) { \WP_Session_Tokens::get_instance($uid)->destroy(wp_get_session_token()); }
        self::cookie(LOGGED_IN_COOKIE, ''); self::cookie(SECURE_AUTH_COOKIE, '', '/wp-admin'); unset($_COOKIE[LOGGED_IN_COOKIE]); wp_set_current_user(0);
    }
}

final class TableSessions extends \WP_Session_Tokens {
    private static function lire(array $l): array { return ['expiration' => (int) $l['expire'], 'pme_vu' => (int) $l['vu']] + (json_decode($l['donnees'], true) ?: []); }
    protected function get_sessions() { $o = []; foreach (Db::lignes('SELECT * FROM {sessions} WHERE user_id=%d AND expire>%d', $this->user_id, time()) as $l) { $o[$l['verificateur']] = self::lire($l); } return $o; }
    protected function get_session($verifier) { $l = Db::ligne('SELECT * FROM {sessions} WHERE user_id=%d AND verificateur=%s AND expire>%d', $this->user_id, $verifier, time()); return $l ? self::lire($l) : null; }
    protected function update_session($verifier, $session = null) {
        if (!$session) { Db::exec('DELETE FROM {sessions} WHERE user_id=%d AND verificateur=%s', $this->user_id, $verifier); return; }
        Db::exec('INSERT INTO {sessions} (user_id,verificateur,expire,vu,donnees) VALUES (%d,%s,%d,%d,%s) ON DUPLICATE KEY UPDATE expire=VALUES(expire), vu=VALUES(vu), donnees=VALUES(donnees)', $this->user_id, $verifier, $session['expiration'], $session['pme_vu'] ?? time(), wp_json_encode($session));
    }
    /** Ne fait que modifier : une session supprimée entre-temps reste supprimée. */
    static function toucher(int $uid, string $jeton): void { Db::exec('UPDATE {sessions} SET vu=%d WHERE user_id=%d AND verificateur=%s', time(), $uid, hash('sha256', $jeton)); }
    protected function destroy_other_sessions($verifier) { Db::exec('DELETE FROM {sessions} WHERE user_id=%d AND verificateur<>%s', $this->user_id, $verifier); }
    protected function destroy_all_sessions() { Db::exec('DELETE FROM {sessions} WHERE user_id=%d', $this->user_id); }
    /** Appareils connectés d'un compte. L'empreinte de session ne sort jamais : un numéro court suffit à les distinguer. */
    static function appareils(int $uid): array {
        $moi = hash('sha256', wp_get_session_token()); $o = [];
        foreach (Db::lignes('SELECT * FROM {sessions} WHERE user_id=%d AND expire>%d ORDER BY vu DESC', $uid, time()) as $l) {
            $ua = (string) (json_decode($l['donnees'], true)['ua'] ?? ''); $nav = $sys = '';
            foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari'] as $k => $n) { if (str_contains($ua, $k)) { $nav = $n; break; } }
            foreach (['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS' => 'Mac', 'Linux' => 'Linux'] as $k => $n) { if (str_contains($ua, $k)) { $sys = $n; break; } }
            $o[] = ['id' => self::numero($l['verificateur']), 'nom' => $nav && $sys ? "$nav sur $sys" : ($nav ?: $sys ?: 'Appareil non reconnu'), 'vu_le' => gmdate('Y-m-d\TH:i:s\Z', (int) $l['vu']), 'actuel' => hash_equals($l['verificateur'], $moi)];
        } return $o;
    }
    private static function numero(string $v): string { return 'a' . substr(hash_hmac('sha256', $v, wp_salt('nonce')), 0, 16); }
    static function fermerAppareil(int $uid, string $id): void {
        foreach (Db::lignes('SELECT verificateur FROM {sessions} WHERE user_id=%d', $uid) as $l) { if (hash_equals(self::numero($l['verificateur']), $id)) { Db::exec('DELETE FROM {sessions} WHERE user_id=%d AND verificateur=%s', $uid, $l['verificateur']); return; } } throw Refus::absent('Appareil introuvable.');
    }
    public static function drop_sessions() { Db::exec('DELETE FROM {sessions}'); }
}
