<?php
declare(strict_types=1);
namespace PME;
use PME\Admin as A;

/** Écrans métier dans l'administration WordPress d'origine : menus, tableau de bord, règles sur les comptes et journal. */
final class Natif {
    static bool $actif = false; private static string $html = ''; private static array $caches = []; private static ?Refus $email = null;
    /** Menu => [titre, icône, position, écrans]. Un menu natif (users.php, tools.php, index.php) reçoit seulement des sous-menus. Écran => [libellé, droit, affiché]. */
    private static function menus(): array {
        return [
            'index.php' => ['', '', 0, ['recherche' => ['Rechercher', 'pme_acces_admin', 1], 'pieces' => ['Justificatif', 'pme_acces_admin', 0]]],
            'entreprises' => ['Entreprises', 'dashicons-building', 26, ['entreprises' => ['Toutes les entreprises', 'pme_entreprises', 1], 'verifications' => ['Vérifications', 'pme_verifier', 1], 'secteurs' => ['Secteurs', 'pme_entreprises', 1], 'sources' => ["Sources d'entreprises", 'pme_sources', 1]]],
            'communaute' => ['Communauté', 'dashicons-groups', 27, ['reseau' => ['Réseau', 'pme_moderer', 1], 'forum' => ['Forum', 'pme_forum', 1], 'forum-categories' => ['Catégories du forum', 'pme_forum', 1], 'messagerie' => ['Messagerie', 'pme_moderer', 1], 'signalements' => ['Signalements', 'pme_moderer', 1], 'recours' => ['Recours', 'pme_recours', 1]]],
            'devis' => ["Devis et appels", 'dashicons-clipboard', 28, ['devis' => ['Devis', 'pme_echanges', 1], 'appels' => ["Appels d'offres", 'pme_echanges', 1], 'offres' => ['Offres et priorité', 'pme_equipe', 1]]],
            'contenus' => ['Contenus PME', 'dashicons-welcome-learn-more', 29, ['guide' => ['Guide', 'pme_rediger', 1], 'guide-nouveau' => ['Nouvelle fiche', 'pme_rediger', 0], 'academie' => ['Académie', 'pme_rediger', 1], 'academie-nouveau' => ['Nouveau cours', 'pme_rediger', 0], 'pages-du-site' => ['Pages du site', 'pme_pages', 1], 'pages-legales' => ['Pages légales', 'pme_legal', 1]]],
            'plateforme' => ['API et services', 'dashicons-rest-api', 30, ['api' => ['Registre des API', 'pme_view_apis', 1], 'api-nouvelle' => ['Ajouter une API', 'pme_manage_apis', 0], 'courriels' => ['Courriels', 'pme_technique', 1], 'taches' => ['Tâches planifiées', 'pme_technique', 1]]],
            'users.php' => ['', '', 0, ['membres' => ['Membres PME', 'pme_membres', 1], 'equipe' => ['Équipe', 'pme_equipe', 1], 'mon-compte' => ['Ma connexion', 'pme_acces_admin', 1]]],
            'tools.php' => ['', '', 0, ['journal' => ['Journal PME-Online', 'pme_journal', 1]]]];
    }
    /** Adresse interne (/entreprises/5?etat=active) => adresse dans wp-admin. Les autres adresses passent telles quelles. */
    static function url(string $c): string {
        [$p, $q] = array_pad(explode('?', $c, 2), 2, ''); $q = $q === '' ? '' : '&' . $q; $p = rtrim($p, '/');
        if ($p === '') { return '/wp-admin/'; } if (preg_match('#^/(wp-|acces-equipe|oubli|nouveau-mot-de-passe)#', $p)) { return $c; }
        if (preg_match('#^/([a-z-]+)/(\d+)(/export)?$#D', $p, $x)) { return "/wp-admin/admin.php?page=pme-$x[1]&id=$x[2]" . (isset($x[3]) ? '&export=1' : '') . $q; }
        return '/wp-admin/admin.php?page=pme-' . str_replace('/', '-', substr($p, 1)) . $q;
    }
    private static function chemin(string $ecran): string {
        $c = '/' . preg_replace('/-(categories|nouveau|nouvelle)$/', '/$1', $ecran);
        if (isset($_GET['id'])) { $i = is_string($_GET['id']) ? $_GET['id'] : ''; if (!preg_match('/^[1-9]\d{0,14}$/D', $i)) { return '/introuvable'; } $c .= "/$i" . (isset($_GET['export']) ? '/export' : ''); }
        return $c;
    }

    static function brancher(): void {
        if (PHP_SAPI === 'cli' || PME_CONTEXTE !== 'admin') { return; }
        add_action('admin_menu', [self::class, 'menu'], 9);
        add_action('admin_head', static function (): void { foreach (self::$caches as [$parent, $slug]) { remove_submenu_page($parent, $slug); } });
        add_action('wp_dashboard_setup', [self::class, 'tableauDeBord']);
        add_action('admin_enqueue_scripts', static function (string $h): void {
            $f = static fn($n) => [plugins_url("assets/$n", __DIR__), [], (string) filemtime(dirname(__DIR__) . "/assets/$n")];
            if (self::$actif || $h === 'index.php') { wp_enqueue_style('pme-natif', ...$f('natif.css')); } if (self::$actif && $h !== 'index.php') { wp_enqueue_script('pme-admin', ...[...$f('admin.js'), true]); }
        });
        // Déconnexion, fenêtre de session expirée et liens « voir le site » : nos adresses, sans wp-login.php.
        add_filter('logout_url', static fn(): string => PME_URL_ADMIN . '/deconnexion?_wpnonce=' . wp_create_nonce('log-out'));
        add_filter('wp_auth_check_same_domain', '__return_false');
        add_action('admin_bar_menu', static function (\WP_Admin_Bar $b): void { foreach (['site-name', 'view-site'] as $n) { if ($x = $b->get_node($n)) { $x->href = PME_URL_PUBLIC . '/'; $b->add_node((array) $x); } } }, 999);
        self::comptes(); self::extensions(); self::journal();
    }

    // --- Menus et écrans -----------------------------------------------------
    static function menu(): void {
        $nb = Ecrans::compteurs(); $page = is_string($_GET['page'] ?? null) ? $_GET['page'] : '';
        // Un écran sans le droit n'est pas déclaré : on le refuse ici clairement, au lieu du « introuvable » de WordPress.
        foreach (self::menus() as $m) { foreach ($m[3] as $k => $e) { if ($page === 'pme-' . $k && !current_user_can($e[1])) { wp_die('Vous n\'avez pas accès à cet écran.', 'Accès refusé', ['response' => 403, 'back_link' => true]); } } }
        foreach (self::menus() as $cle => [$titre, $icone, $pos, $ecrans]) {
            $ecrans = array_filter($ecrans, static fn($e) => current_user_can($e[1])); if (!$ecrans) { continue; }
            $slug = static fn($k) => 'pme-' . $k; $total = array_sum(array_map(static fn($k) => $nb['/' . $k] ?? 0, array_keys($ecrans))); $bulle = static fn(int $n): string => $n ? ' <span class="awaiting-mod"><span class="pending-count">' . $n . '</span></span>' : '';
            if ($titre !== '') { $un = array_key_first($ecrans); $parent = $slug($un); add_menu_page($titre, esc_html($titre) . $bulle($total), $ecrans[$un][1], $parent, [self::class, 'afficher'], $icone, $pos); }
            else { $parent = $cle === 'users.php' && !current_user_can('edit_users') ? 'profile.php' : $cle; }
            foreach ($ecrans as $k => [$l, $cap, $vu]) {
                $h = add_submenu_page($parent, $l, esc_html($l) . $bulle($nb['/' . $k] ?? 0), $cap, $slug($k), [self::class, 'afficher']);
                if ($h) { add_action("load-$h", static function () use ($k, $vu, $parent, $slug): void { self::preparer($k); if (!$vu) { $mere = strstr($k, '-', true); add_filter('submenu_file', static fn($f) => $mere ? $slug($mere) : $f); } }); }
                if (!$vu) { self::$caches[] = [$parent, $slug($k)]; }
            }
        }
    }
    /** Avant tout affichage : actions, refus avec leur vrai code HTTP, téléchargements. */
    private static function preparer(string $ecran): void {
        self::$actif = true;
        try { self::$html = A::natif(self::chemin($ecran)); $GLOBALS['title'] = A::$titre; }
        catch (Refus $e) { wp_die(esc_html($e->getMessage()), esc_html($e->http === 403 ? 'Accès refusé' : ($e->http === 404 ? 'Page introuvable' : 'Action impossible')), ['response' => $e->http, 'back_link' => true]); }
        catch (\Throwable $e) { $n = bin2hex(random_bytes(4)); error_log("PME admin $n $ecran : " . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()); wp_die("Une erreur est survenue. Votre action n'a peut-être pas été enregistrée. Référence : $n.", 'Erreur', ['response' => 500, 'back_link' => true]); }
    }
    static function afficher(): void { echo '<div class="wrap pme">' . self::$html . '</div>'; }
    static function tableauDeBord(): void {
        self::$actif = true;
        foreach (Ecrans::encarts() as $k => [$t, $h]) { wp_add_dashboard_widget('pme_' . $k, 'PME-Online : ' . $t, static function () use ($h): void { echo '<div class="pme">' . $h . '</div>'; }, null, null, $k === 'a_traiter' ? 'normal' : 'side', $k === 'a_traiter' ? 'high' : 'default'); }
    }

    // --- Comptes ---------------------------------------------------------------
    /** Un membre se gère dans « Membres PME » : ni rôle, ni suppression, ni changement d'identité par les écrans natifs. */
    private static function comptes(): void {
        add_filter('map_meta_cap', static function (array $caps, string $cap, int $uid, array $args): array {
            return in_array($cap, ['delete_user', 'remove_user', 'promote_user', 'edit_user'], true) && !empty($args[0]) && (int) $args[0] !== $uid && Membre::charger((int) $args[0]) ? ['do_not_allow'] : $caps;
        }, 11, 4);
        add_filter('editable_roles', static function (array $r): array { unset($r['pme_membre']); return $r; });
        add_filter('user_row_actions', static function (array $a, \WP_User $u): array {
            if (Membre::charger($u->ID)) { return current_user_can('pme_membres') ? ['pme' => '<a href="' . esc_url(self::url('/membres/' . $u->ID)) . '">Fiche du membre</a>'] : []; }
            if (Roles::equipe($u->ID) && current_user_can('pme_equipe')) { $a['pme'] = '<a href="' . esc_url(self::url('/equipe/' . $u->ID)) . '">Accès PME-Online</a>'; } return $a;
        }, 20, 2);
        // Mot de passe ou e-mail changé depuis un écran natif : mêmes règles que chez nous, et confirmation par son propre mot de passe.
        $champ = static function (): void { echo '<h2>Confirmation</h2><table class="form-table" role="presentation"><tr><th><label for="pme_actuel">Votre mot de passe actuel</label></th><td><input type="password" name="pme_actuel" id="pme_actuel" class="regular-text" autocomplete="current-password" maxlength="4096"><p class="description">Demandé seulement pour changer un mot de passe ou une adresse e-mail, ou pour créer un compte.</p></td></tr></table>'; };
        foreach (['show_user_profile', 'edit_user_profile', 'user_new_form'] as $h) { add_action($h, $champ); }
        // Elementor charge sa police d'administration chez Google : on garde celle du système.
        add_filter('style_loader_src', static fn($src) => is_string($src) && str_contains($src, 'fonts.googleapis.com') ? false : $src, 99);
        // WordPress envoie le lien de confirmation d'un nouvel e-mail avant toute vérification : on contrôle donc le mot de passe juste avant.
        add_action('personal_options_update', static function (int $id): void {
            $u = get_userdata($id); if (!isset($_POST['email']) || strtolower(trim((string) wp_unslash($_POST['email']))) === strtolower($u->user_email)) { return; }
            try { Comptes::reauth(is_string($_POST['pme_actuel'] ?? null) ? wp_unslash($_POST['pme_actuel']) : ''); } catch (Refus $x) { self::$email = $x; $_POST['email'] = wp_slash($u->user_email); }
        }, 1);
        add_action('user_profile_update_errors', static function (\WP_Error $e, bool $maj, $u): void {
            if (self::$email) { $e->add('pme_email', '<strong>Erreur :</strong> ' . esc_html(self::$email->getMessage())); return; }
            $avant = $maj ? get_userdata((int) $u->ID) : null; $mdp = !empty($u->user_pass); if ($maj && !$mdp && strtolower((string) ($u->user_email ?? $avant->user_email)) === strtolower($avant->user_email)) { return; }
            try { if ($mdp) { Comptes::mdpValide((string) $u->user_pass, (string) ($u->user_email ?? '')); } Comptes::reauth(is_string($_POST['pme_actuel'] ?? null) ? wp_unslash($_POST['pme_actuel']) : ''); }
            catch (Refus $x) { $e->add('pme_' . $x->motif, '<strong>Erreur :</strong> ' . esc_html($x->getMessage())); }
        }, 10, 3);
        // Liens de mot de passe : les nôtres, valables 30 minutes. Celui de WordPress mène à wp-login.php, fermé.
        add_filter('send_retrieve_password_email', static function (bool $x, string $login, \WP_User $u): bool { if (Roles::equipe($u->ID)) { Equipe::inviter($u); } return false; }, 10, 3);
        add_action('user_register', static function (int $id): void { if (self::natif() && Roles::equipe($id)) { Equipe::inviter(get_userdata($id)); } }, 20);
    }

    // --- Extensions et thèmes ----------------------------------------------------
    const EXTENSIONS = ['install_plugins', 'upload_plugins', 'activate_plugins', 'activate_plugin', 'deactivate_plugins', 'deactivate_plugin', 'update_plugins', 'delete_plugins', 'edit_plugins', 'resume_plugins', 'resume_plugin', 'install_themes', 'upload_themes', 'update_themes', 'delete_themes', 'switch_themes', 'edit_themes', 'resume_themes', 'resume_theme', 'update_core', 'install_languages', 'update_languages'];
    private static function extensions(): void {
        // Être responsable ne suffit pas : l'autorisation est donnée personne par personne, dans Équipe.
        add_filter('map_meta_cap', static fn(array $caps, string $cap): array => in_array($cap, self::EXTENSIONS, true) ? [...$caps, 'pme_extensions'] : $caps, 12, 2);
        $grand = static fn(): bool => in_array($GLOBALS['pagenow'] ?? '', ['plugin-install.php', 'theme-install.php', 'update.php'], true) && current_user_can('pme_extensions');
        add_filter('upload_size_limit', static fn(int $o): int => $grand() ? $o : min($o, 9 * MB_IN_BYTES));
        add_filter('wp_handle_upload_prefilter', static function (array $f) use ($grand): array { if (!$grand() && (int) ($f['size'] ?? 0) > 9 * MB_IN_BYTES) { $f['error'] = 'Ce fichier dépasse 9 Mo.'; } return $f; });
    }

    // --- Journal des actions natives -----------------------------------------------
    /** Vrai dans un écran natif ou une route REST native : nos propres actions s'écrivent déjà au journal. */
    private static function natif(): bool { return !self::$actif && (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)); }
    private static function journal(): void {
        $n = static function (string $action, string $objet, int $id = 0, array $d = []): void { if (self::natif()) { Journal::noter($action, $objet, $id, '', $d); } };
        add_action('user_register', static fn(int $id) => $n('compte_cree_wp', 'compte', $id, ['role' => implode(',', get_userdata($id)->roles)]));
        add_action('deleted_user', static fn(int $id, $r, $u) => $n('compte_supprime_wp', 'compte', $id, ['identifiant' => $u->user_login ?? '']), 10, 3);
        add_action('profile_update', static function (int $id, \WP_User $avant) use ($n): void {
            $u = get_userdata($id); $c = array_keys(array_filter(['e-mail' => $u->user_email !== $avant->user_email, 'mot de passe' => $u->user_pass !== $avant->user_pass, 'nom' => $u->display_name !== $avant->display_name]));
            if ($c) { $n('compte_modifie_wp', 'compte', $id, ['champs' => implode(', ', $c)]); } if (in_array('mot de passe', $c, true) && $id !== get_current_user_id() && self::natif()) { Sessions::revoquer($id); }
        }, 10, 2);
        add_action('activated_plugin', static fn(string $p) => $n('extension_activee', 'extension', 0, ['nom' => $p])); add_action('deactivated_plugin', static fn(string $p) => $n('extension_desactivee', 'extension', 0, ['nom' => $p]));
        add_action('deleted_plugin', static fn(string $p, bool $ok) => $n($ok ? 'extension_supprimee' : 'extension_suppression_echouee', 'extension', 0, ['nom' => $p]), 10, 2); add_action('deleted_theme', static fn(string $t) => $n('theme_supprime', 'theme', 0, ['nom' => $t])); add_action('switch_theme', static fn(string $t) => $n('theme_change', 'theme', 0, ['nom' => $t]));
        add_action('upgrader_process_complete', static fn($x, array $h) => $n('extension_installee', (string) ($h['type'] ?? 'extension'), 0, ['action' => (string) ($h['action'] ?? ''), 'nom' => implode(', ', (array) ($h['plugins'] ?? $h['themes'] ?? $h['plugin'] ?? $h['theme'] ?? ($x->result['destination_name'] ?? '')))]), 10, 2);
        add_action('updated_option', static function (string $o, $a, $b) use ($n): void { if (in_array($o, ['blogname', 'blogdescription', 'admin_email', 'new_admin_email', 'permalink_structure', 'show_on_front', 'page_on_front', 'page_for_posts', 'blog_public', 'WPLANG', 'timezone_string', 'default_comment_status', 'wp_page_for_privacy_policy'], true)) { $n('reglage_modifie', 'reglage', 0, ['nom' => $o]); } }, 10, 3);
        add_action('transition_post_status', static function (string $apres, string $avant, \WP_Post $p) use ($n): void { if (in_array($p->post_type, ['page', 'post'], true) && $apres !== $avant && array_intersect(['publish', 'trash'], [$apres, $avant])) { $n('page_' . $apres, $p->post_type, $p->ID, ['titre' => $p->post_title]); } }, 10, 3);
        add_action('before_delete_post', static function (int $id, \WP_Post $p) use ($n): void { if (in_array($p->post_type, ['page', 'post', 'attachment'], true)) { $n('page_supprimee', $p->post_type, $id, ['titre' => $p->post_title]); } }, 10, 2);
        add_action('export_wp', static fn() => $n('export_wp', 'outil'));
    }
}
