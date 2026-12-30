<?php
declare(strict_types=1);
namespace PME;

/** Administration : routage, connexion, mise en page et formulaires. Rendu côté serveur, sans script intégré à la page. */
final class Admin {
    static string $titre = ''; static array $fil = []; private static array $flash = []; private static string $chemin = '/';

    static function servir(): void {
        if (PHP_SAPI === 'cli' || PME_CONTEXTE !== 'admin' || is_admin() || wp_doing_cron()) { return; }
        self::$chemin = rtrim(\PME_Separation::chemin(), '/') ?: '/'; if (str_starts_with(strtolower(self::$chemin), '/wp-')) { if (!str_starts_with(self::$chemin, '/wp-json')) { \PME_Separation::refuser(); } return; }
        $m = $_SERVER['REQUEST_METHOD'] ?? 'GET'; if (!in_array($m, ['GET', 'HEAD', 'POST'], true)) { \PME_Separation::refuser(405); }
        try {
            if ($m === 'POST' && ($_SERVER['HTTP_ORIGIN'] ?? '') !== PME_URL_ADMIN) { throw Refus::interdit('Origine refusée.'); }
            if (self::$chemin === '/connexion') { self::aller('/acces-equipe/'); } // Ancienne adresse.
            if (self::$chemin === '/deconnexion' && is_user_logged_in()) { if ($m !== 'GET' || !wp_verify_nonce(self::get('_wpnonce'), 'log-out')) { self::aller('/wp-admin/'); } Journal::noter('deconnexion', 'compte', get_current_user_id()); Sessions::fermer(); self::aller('/acces-equipe/'); }
            $porte = in_array(self::$chemin, ['/acces-equipe', '/oubli', '/nouveau-mot-de-passe'], true);
            if (!is_user_logged_in()) { if ($porte) { self::porte($m); } self::aller('/acces-equipe/' . (self::$chemin !== '/' && $m === 'GET' ? '?retour=' . rawurlencode(self::$chemin) : '')); }
            if ($porte) { self::aller('/'); }
            if ($m === 'GET' && \PME_Separation::apercu()) { if (!current_user_can('edit_posts')) { Roles::exiger('pme_pages'); } return; } // Aperçu Elementor ou WordPress : le thème s'affiche ici, pour les personnes autorisées.
            Roles::exiger('pme_acces_admin'); if (self::$chemin === '/' && $m !== 'POST') { self::aller('/wp-admin/'); } // L'accueil est le tableau de bord de WordPress.
            if (!self::ancienne()) { foreach (Ecrans::carte() as [$re]) { if ($m !== 'POST' && preg_match('#^' . $re . '$#D', self::$chemin)) { self::aller(Natif::url(self::$chemin . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''))); } } throw Refus::absent('Cette page n\'existe pas.'); }
            self::$flash = self::prendreFlash();
            if ($m === 'POST') { self::poster(); }
            foreach (Ecrans::carte() as [$re, $cap, $f]) { if (preg_match('#^' . $re . '$#D', self::$chemin, $x)) { if ($cap) { Roles::exiger($cap); } $h = Ecrans::$f(...array_map('intval', array_slice($x, 1))); self::page($h); } }
            throw Refus::absent('Cette page n\'existe pas.');
        } catch (Refus $e) { status_header($e->http); self::erreur($e->getMessage(), $e->http); }
        catch (\Throwable $e) { $n = bin2hex(random_bytes(4)); error_log("PME admin $n " . self::$chemin . ' : ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine()); status_header(500); self::erreur("Une erreur est survenue. Votre action n'a peut-être pas été enregistrée. Référence : $n.", 500); }
    }
    /** L'ancienne interface répond encore à ses adresses tant que l'option n'est pas à 0. À 0, elles mènent aux écrans de wp-admin. */
    static function ancienne(): bool { return get_option('pme_ancienne_interface', '1') === '1'; }
    /** Même écran, mêmes droits et mêmes actions, rendus pour wp-admin. */
    static function natif(string $chemin): string {
        self::$chemin = $chemin; $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($m === 'POST' && ($_SERVER['HTTP_ORIGIN'] ?? '') !== PME_URL_ADMIN) { throw Refus::interdit('Origine refusée.'); }
        Roles::exiger('pme_acces_admin'); self::$flash = self::prendreFlash(); if ($m === 'POST') { self::poster(); }
        foreach (Ecrans::carte() as [$re, $cap, $f]) { if (preg_match('#^' . $re . '$#D', $chemin, $x)) {
            if ($cap) { Roles::exiger($cap); } $h = Ecrans::$f(...array_map('intval', array_slice($x, 1))); $o = '';
            foreach (self::$fil as $c => $l) { $o .= '<p class="fil"><a href="' . esc_attr(self::url($c)) . '">' . esc_html($l) . '</a></p>'; }
            return $o . '<h1>' . esc_html(self::$titre) . '</h1><hr class="wp-header-end">' . (self::$flash ? '<div class="notice notice-' . (self::$flash['type'] === 'ok' ? 'success' : 'error') . '"><p class="avis ' . (self::$flash['type'] === 'ok' ? 'ok" role="status' : 'erreur" role="alert') . '">' . esc_html(self::$flash['texte']) . '</p></div>' : '') . $h;
        } }
        throw Refus::absent('Cette page n\'existe pas.');
    }
    static function url(string $c): string { return Natif::$actif ? Natif::url($c) : $c; }
    static function aller(string $c): never { header('Location: ' . PME_URL_ADMIN . self::url($c), true, 303); exit; }
    /** Retour après connexion : chemin interne seulement. */
    static function interne(string $c): string { return preg_match('#^/(?!/)[A-Za-z0-9/_.?=&%-]*$#D', $c) && !str_contains($c, '\\') ? $c : '/'; }

    // --- Actions -----------------------------------------------------------
    private static function poster(): never {
        $src = wp_unslash($_POST); $nom = is_string($src['_action'] ?? null) ? $src['_action'] : ''; $a = Ecrans::actions()[$nom] ?? throw Refus::absent('Action inconnue.');
        if (!wp_verify_nonce(is_string($src['_jeton'] ?? null) ? $src['_jeton'] : '', 'pme|' . $nom)) { throw Refus::interdit('Votre page a expiré. Revenez en arrière, rechargez puis recommencez.'); }
        [$cap, $champs, $f] = $a; $mdp = !empty($a[3]); if ($cap) { Roles::exiger($cap); }
        $retour = self::$chemin; $saisie = array_diff_key($src, array_flip(['_action', '_jeton', '_mdp', 'mot_de_passe', 'actuel', 'token']));
        if ($i = array_diff(array_keys($src), ['_action', '_jeton', '_mdp'], array_keys($champs))) { throw new Refus('champ_inconnu', 'Champ non accepté : ' . sanitize_key((string) reset($i)) . '.', 400); }
        try {
            $d = Saisie::lire($src, $champs); if ($mdp) { Comptes::reauth(is_string($src['_mdp'] ?? null) ? $src['_mdp'] : ''); }
            $r = $f($d); $r = is_array($r) ? $r : ['', $r]; self::flash('ok', $r[1] ?: 'Modification enregistrée.'); $retour = $r[0] ?: $retour;
        } catch (Refus $e) { if ($e->http === 403 && $e->motif === 'interdit' && $cap && !current_user_can($cap)) { throw $e; } self::flash('erreur', $e->getMessage(), [$nom => $saisie]); }
        self::aller($retour);
    }
    private static function cleFlash(): string { return 'pme_flash_' . substr(hash('sha256', wp_get_session_token()), 0, 40); }
    static function flash(string $type, string $texte, array $saisie = []): void { set_transient(self::cleFlash(), compact('type', 'texte', 'saisie'), 300); }
    private static function prendreFlash(): array { if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') { return []; } $f = get_transient(self::cleFlash()); if ($f) { delete_transient(self::cleFlash()); } return is_array($f) ? $f : []; }

    // --- Porte d'entrée ----------------------------------------------------
    private static function pre(): string {
        $c = $_COOKIE['__Host-pme_pre'] ?? ''; if (!is_string($c) || !preg_match('/^[a-f0-9]{64}$/D', $c)) { $c = bin2hex(random_bytes(32)); $_COOKIE['__Host-pme_pre'] = $c; setcookie('__Host-pme_pre', $c, ['expires' => 0, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']); }
        return hash_hmac('sha256', $c, wp_salt('nonce'));
    }
    private static function porte(string $m): never {
        $msg = $ok = $id = ''; $c = self::$chemin; $jeton = self::pre();
        if ($m === 'POST') {
            $s = array_map(static fn($v) => is_string($v) ? wp_unslash($v) : '', $_POST);
            try {
                if (!hash_equals($jeton, $s['_jeton'] ?? '')) { throw new Refus('jeton', 'Votre page a expiré. Recommencez.', 403); }
                if ($c === '/acces-equipe') { $id = mb_substr($s['identifiant'] ?? '', 0, 100); $u = Comptes::authentifier($id, (string) substr($s['mot_de_passe'] ?? '', 0, 4096)); Sessions::ouvrir($u); setcookie('__Host-pme_pre', '', ['expires' => 1, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']); Journal::noter('connexion', 'compte', $u->ID, '', [], $u->ID); self::aller(self::interne($s['retour'] ?? '/')); }
                if ($c === '/oubli') { Comptes::oubli($s['email'] ?? ''); $ok = 'Si un compte correspond à cette adresse, un lien vient de lui être envoyé. Il est valable 30 minutes.'; }
                else { if (($s['mot_de_passe'] ?? '') !== ($s['confirmation'] ?? null)) { throw new Refus('mot_de_passe', 'Les deux mots de passe sont différents.'); } Comptes::reinitialiser($s['cle'] ?? '', $s['mot_de_passe']); $c = '/acces-equipe'; $ok = 'Votre mot de passe est enregistré. Connectez-vous.'; }
            } catch (Refus $e) { $msg = $e->getMessage(); status_header($e->http); }
        }
        $j = '<input type="hidden" name="_jeton" value="' . $jeton . '">'; $mdp = static fn($n, $l, $ac) => '<div class="champ"><label for="' . $n . '">' . $l . '</label><div class="secret"><input id="' . $n . '" name="' . $n . '" type="password" autocomplete="' . $ac . '" required maxlength="4096"><button type="button" class="voir" data-voir="' . $n . '" aria-pressed="false">Afficher</button></div></div>';
        $avis = $msg ? '<p class="avis erreur" role="alert">' . esc_html($msg) . '</p>' : ($ok ? '<p class="avis ok" role="status">' . esc_html($ok) . '</p>' : '');
        $local = PME_ENV === 'local' ? '<p class="note">Environnement local</p>' : '';
        if ($c === '/acces-equipe') { self::$titre = 'Administration'; $retour = self::interne(is_string($_GET['retour'] ?? null) ? wp_unslash($_GET['retour']) : ($_POST['retour'] ?? '/')); $f = '<form method="post" action="/acces-equipe/">' . $j . '<input type="hidden" name="retour" value="' . esc_attr($retour) . '"><div class="champ"><label for="identifiant">Identifiant ou e-mail</label><input id="identifiant" name="identifiant" autocomplete="username" autocapitalize="none" spellcheck="false" required maxlength="100" value="' . esc_attr($id) . '"' . ($id === '' ? ' autofocus' : '') . '></div>' . $mdp('mot_de_passe', 'Mot de passe', 'current-password') . '<button class="bouton plein">Se connecter</button></form><p class="lien"><a href="/oubli">Mot de passe oublié</a></p>'; }
        elseif ($c === '/oubli') { self::$titre = 'Mot de passe oublié'; $f = '<form method="post" action="/oubli">' . $j . '<div class="champ"><label for="email">Adresse e-mail du compte</label><input id="email" name="email" type="email" autocomplete="email" required maxlength="100" autofocus></div><button class="bouton plein">Recevoir un lien</button></form><p class="lien"><a href="/acces-equipe/">Retour à la connexion</a></p>'; }
        else { self::$titre = 'Nouveau mot de passe'; $f = '<form method="post" action="/nouveau-mot-de-passe" data-cle>' . $j . '<input type="hidden" name="cle" value="' . esc_attr(is_string($_POST['cle'] ?? null) ? wp_unslash($_POST['cle']) : '') . '"><p class="aide">12 caractères au moins.</p>' . $mdp('mot_de_passe', 'Nouveau mot de passe', 'new-password') . $mdp('confirmation', 'Confirmer le mot de passe', 'new-password') . '<button class="bouton plein">Enregistrer</button></form><p class="lien"><a href="/oubli">Demander un nouveau lien</a></p>'; }
        self::tete('porte'); echo '<main class="porte-page"><section class="porte-boite"><p class="marque">PME<span>Online</span></p><h1>' . esc_html(self::$titre) . '</h1>' . $avis . $f . $local . '</section></main></body></html>'; exit;
    }

    // --- Mise en page ------------------------------------------------------
    private static function tete(string $classe): void {
        header('Content-Type: text/html; charset=utf-8'); $u = plugins_url('assets/', __DIR__); $v = static fn($f) => esc_url($u . $f . '?v=' . filemtime(dirname(__DIR__) . '/assets/' . $f));
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>' . esc_html((self::$titre ?: 'Administration') . ' · PME-Online') . '</title><link rel="icon" href="' . $v('icone.svg') . '"><link rel="stylesheet" href="' . $v('admin.css') . '"><script src="' . $v('admin.js') . '" defer></script></head><body class="' . $classe . '">';
    }
    private static function page(string $h): never {
        $u = wp_get_current_user(); $nb = Ecrans::compteurs(); self::tete('admin');
        echo '<a class="saut" href="#contenu">Aller au contenu</a><aside class="cote" id="menu"><p class="marque"><a href="/">PME<span>Online</span></a><small>Administration</small></p><nav aria-label="Menu principal">';
        foreach (Ecrans::menu() as $groupe => $liens) {
            $o = ''; foreach ($liens as [$c, $l, $cap]) { if ($cap && !current_user_can($cap)) { continue; } $ici = self::$chemin === $c || ($c !== '/' && str_starts_with(self::$chemin, $c . '/')); $o .= '<li><a href="' . $c . '"' . ($ici ? ' aria-current="page"' : '') . '>' . esc_html($l) . (!empty($nb[$c]) ? '<span class="nb">' . (int) $nb[$c] . '<span class="invisible"> à traiter</span></span>' : '') . '</a></li>'; }
            if ($o) { echo ($groupe ? '<h2>' . esc_html($groupe) . '</h2>' : '') . '<ul>' . $o . '</ul>'; }
        }
        echo '</nav></aside><div class="corps"><header class="haut"><button type="button" class="menu-bouton" aria-expanded="false" aria-controls="menu">Menu</button><form class="chercher" action="/recherche" role="search"><label class="invisible" for="q-haut">Rechercher</label><input id="q-haut" type="search" name="q" maxlength="80" placeholder="Entreprise, membre, sujet" value="' . (self::$chemin === '/recherche' ? esc_attr(self::get('q')) : '') . '"></form><div class="compte"><a href="/mon-compte"><strong>' . esc_html($u->display_name) . '</strong><small>' . esc_html(Roles::nom($u->ID)) . '</small></a>' . self::bouton('deconnexion', 'Se déconnecter', [], 'discret') . '</div></header><main id="contenu" tabindex="-1">';
        if (self::$fil) { echo '<nav class="fil" aria-label="Fil d\'Ariane"><ol><li><a href="/">Accueil</a></li>'; foreach (self::$fil as $c => $l) { echo '<li><a href="' . esc_attr($c) . '">' . esc_html($l) . '</a></li>'; } echo '<li aria-current="page">' . esc_html(self::$titre) . '</li></ol></nav>'; }
        echo '<h1>' . esc_html(self::$titre) . '</h1>'; if (self::$flash) { echo '<p class="avis ' . (self::$flash['type'] === 'ok' ? 'ok" role="status' : 'erreur" role="alert') . '">' . esc_html(self::$flash['texte']) . '</p>'; }
        echo $h . '</main></div></body></html>'; exit;
    }
    private static function erreur(string $m, int $code): never { self::$titre = $code === 403 ? 'Accès refusé' : ($code === 404 ? 'Page introuvable' : 'Action impossible'); self::tete('porte'); echo '<main class="porte-page"><section class="porte-boite"><p class="marque">PME<span>Online</span></p><h1>' . esc_html(self::$titre) . '</h1><p>' . esc_html($m) . '</p><p class="lien"><a href="/">Retour à l\'accueil</a></p></section></main></body></html>'; exit; }

    // --- Briques d'écran ---------------------------------------------------
    static function get(string $k, string $defaut = ''): string { return isset($_GET[$k]) && is_string($_GET[$k]) ? mb_substr(sanitize_text_field(wp_unslash($_GET[$k])), 0, 80) : $defaut; }
    static function choix(string $k, array $parmi): string { $v = self::get($k); return isset($parmi[$v]) ? $v : ''; }
    static function p(): int { return max(1, min(100000, (int) self::get(Natif::$actif ? 'paged' : 'page', '1'))); }
    static function etat(string $code, string $texte): string { return '<span class="etat e-' . esc_attr($code) . '">' . esc_html($texte) . '</span>'; }
    static function lien(string $c, string $t): string { return '<a href="' . esc_attr(self::url($c)) . '">' . esc_html($t) . '</a>'; }
    static function externe(string $u, string $t): string { return preg_match('#^https?://#i', $u) ? '<a href="' . esc_url($u) . '" target="_blank" rel="noopener noreferrer nofollow">' . esc_html($t) . '</a>' : esc_html($t); }
    static function table(array $cols, array $lignes, string $vide): string {
        if (!$lignes) { return '<p class="vide">' . esc_html($vide) . '</p>'; }
        $o = '<div class="tableau" tabindex="0" role="region" aria-label="Tableau"><table class="widefat striped"><thead><tr>'; foreach ($cols as $c) { $o .= '<th scope="col">' . esc_html($c) . '</th>'; } $o .= '</tr></thead><tbody>';
        foreach ($lignes as $l) { $o .= '<tr>'; foreach (array_values($l) as $i => $v) { $o .= '<td data-col="' . esc_attr($cols[$i]) . '">' . $v . '</td>'; } $o .= '</tr>'; } return $o . '</tbody></table></div>';
    }
    static function pages(array $r): string {
        $o = '<div class="pages"><p>' . number_format_i18n($r['total']) . ($r['total'] > 1 ? ' résultats' : ' résultat') . '</p>'; if ($r['pages'] < 2) { return $o . '</div>'; }
        $g = array_filter(array_map(static fn($v) => is_string($v) ? wp_unslash($v) : '', $_GET), 'strlen'); if (Natif::$actif) { unset($g['page'], $g['id']); } $u = static fn($n) => esc_attr(self::url(self::$chemin . '?' . http_build_query([Natif::$actif ? 'paged' : 'page' => $n] + $g)));
        return $o . '<nav aria-label="Pagination">' . ($r['page'] > 1 ? '<a href="' . $u($r['page'] - 1) . '">Précédent</a>' : '') . '<span>Page ' . $r['page'] . ' sur ' . $r['pages'] . '</span>' . ($r['page'] < $r['pages'] ? '<a href="' . $u($r['page'] + 1) . '">Suivant</a>' : '') . '</nav></div>';
    }
    /** $f : nom => [libellé, options] ; sans options, un champ de recherche. */
    static function filtres(array $f): string {
        $o = '<form class="filtres" method="get">' . (Natif::$actif ? self::caches(['page' => self::get('page')]) : ''); $actif = false;
        foreach ($f as $n => [$l, $opts]) { $v = self::get($n); $actif = $actif || $v !== ''; $o .= '<div class="champ"><label for="f-' . $n . '">' . esc_html($l) . '</label>'; if ($opts === null) { $o .= '<input id="f-' . $n . '" type="search" name="' . $n . '" maxlength="80" value="' . esc_attr($v) . '">'; } else { $o .= '<select id="f-' . $n . '" name="' . $n . '"><option value="">Tous</option>'; foreach ($opts as $k => $t) { $o .= '<option value="' . esc_attr((string) $k) . '"' . ((string) $k === $v ? ' selected' : '') . '>' . esc_html($t) . '</option>'; } $o .= '</select>'; } $o .= '</div>'; }
        return $o . '<button class="bouton second button">Filtrer</button>' . ($actif ? '<a class="effacer" href="' . esc_attr(self::url(self::$chemin)) . '">Effacer les filtres</a>' : '') . '</form>';
    }
    static function jeton(string $action): string { return '<input type="hidden" name="_action" value="' . esc_attr($action) . '"><input type="hidden" name="_jeton" value="' . wp_create_nonce('pme|' . $action) . '">'; }
    static function caches(array $c): string { $o = ''; foreach ($c as $k => $v) { $o .= '<input type="hidden" name="' . esc_attr($k) . '" value="' . esc_attr((string) $v) . '">'; } return $o; }
    static function bouton(string $action, string $texte, array $caches = [], string $classe = 'bouton second'): string { return '<form method="post" class="ligne">' . self::jeton($action) . self::caches($caches) . '<button class="' . $classe . ($classe === 'bouton second' ? ' button' : ' button button-primary') . '">' . esc_html($texte) . '</button></form>'; }
    /** $champs : nom => [libellé, type, valeur, options/aide…]. En cas de refus, la saisie est remise en place. */
    static function form(string $action, array $champs, string $bouton, array $caches = [], array $o = []): string {
        static $n = 0; $n++; $avant = self::$flash['saisie'][$action] ?? []; foreach ($caches as $k => $v) { if ($k !== 'version' && $avant && (string) ($avant[$k] ?? '') !== (string) $v) { $avant = []; } }
        $h = '<form method="post" class="formulaire">' . self::jeton($action) . self::caches($caches);
        foreach ($champs as $nom => $c) {
            [$l, $t, $v] = $c + [2 => '']; $id = "c$n-$nom"; $x = $c['o'] ?? []; if (array_key_exists($nom, $avant)) { $v = $avant[$nom]; } elseif ($avant && $t === 'case') { $v = 0; }
            $a = 'id="' . $id . '" name="' . $nom . ($t === 'cases' ? '[]' : '') . '"' . (!empty($c['r']) ? ' required' : '') . (isset($c['max']) ? ' maxlength="' . (int) $c['max'] . '"' : '') . (isset($c['aide']) ? ' aria-describedby="' . $id . '-a"' : ''); $aide = isset($c['aide']) ? '<p class="aide" id="' . $id . '-a">' . esc_html($c['aide']) . '</p>' : '';
            if ($t === 'case') { $h .= '<div class="champ coche"><input type="checkbox" value="1" ' . $a . ($v ? ' checked' : '') . '><label for="' . $id . '">' . esc_html($l) . '</label>' . $aide . '</div>'; continue; }
            if ($t === 'cases') { $h .= '<fieldset class="champ"><legend>' . esc_html($l) . '</legend>'; foreach ($x as $k => $lib) { $h .= '<label class="option"><input type="checkbox" name="' . $nom . '[]" value="' . esc_attr($k) . '"' . (in_array($k, (array) $v, true) ? ' checked' : '') . '> ' . esc_html($lib) . '</label>'; } $h .= '</fieldset>'; continue; }
            $h .= '<div class="champ"><label for="' . $id . '">' . esc_html($l) . (empty($c['r']) && $t !== 'liste' ? ' <span class="facultatif">(facultatif)</span>' : '') . '</label>' . $aide; $v = is_scalar($v) || $v === null ? (string) $v : '';
            if ($t === 'liste') { $h .= '<select ' . $a . '>'; foreach ($x as $k => $lib) { $h .= '<option value="' . esc_attr((string) $k) . '"' . ((string) $k === $v ? ' selected' : '') . '>' . esc_html($lib) . '</option>'; } $h .= '</select>'; }
            elseif ($t === 'long') { $h .= '<textarea ' . $a . ' rows="' . ($c['lignes'] ?? 5) . '">' . "\n" . esc_textarea($v) . '</textarea>'; } else { $h .= '<input type="' . $t . '" ' . $a . ' value="' . ($t === 'password' ? '' : esc_attr($v)) . '"' . ($t === 'password' ? ' autocomplete="' . ($c['ac'] ?? 'new-password') . '"' : '') . '>'; } $h .= '</div>';
        }
        if (!empty($o['mdp'])) { $h .= '<div class="champ"><label for="m' . $n . '">Votre mot de passe</label><p class="aide" id="m' . $n . '-a">Demandé pour confirmer cette opération.</p><input id="m' . $n . '" type="password" name="_mdp" autocomplete="current-password" required aria-describedby="m' . $n . '-a"></div>'; }
        return $h . '<button class="bouton button button-primary' . (!empty($o['danger']) ? ' danger' : '') . '">' . esc_html($bouton) . '</button></form>';
    }
    /** Opération à confirmer : le formulaire n'apparaît qu'après un premier clic. */
    static function replie(string $titre, string $contenu, bool $danger = false): string { return '<details class="replie' . ($danger ? ' risque' : '') . '"' . '><summary>' . esc_html($titre) . '</summary><div>' . $contenu . '</div></details>'; }
    static function motif(string $aide = 'Écrit dans le journal.'): array { return ['motif' => ['Motif', 'long', '', 'r' => 1, 'max' => 500, 'lignes' => 3, 'aide' => $aide]]; }
    static function bloc(string $titre, string $h): string { return '<section class="bloc"><h2>' . esc_html($titre) . '</h2>' . $h . '</section>'; }
    static function fiche(array $d): string { $o = '<dl class="fiche">'; foreach ($d as $k => $v) { $o .= '<div><dt>' . esc_html($k) . '</dt><dd>' . ($v === '' ? '<span class="rien">Non renseigné</span>' : $v) . '</dd></div>'; } return $o . '</dl>'; }
    static function historique(string $objet, int $id): string {
        $l = Db::lignes('SELECT j.*, u.display_name FROM {journal} j LEFT JOIN {users} u ON u.ID=j.acteur_id WHERE j.objet=%s AND j.objet_id=%d ORDER BY j.id DESC LIMIT 30', $objet, $id);
        return self::bloc('Historique', self::table(['Date', 'Action', 'Par', 'Motif'], array_map(static fn($x) => [esc_html(Temps::fr($x['cree_le'])), esc_html(Ecrans::action($x['action'])), esc_html($x['display_name'] ?? 'Système'), esc_html($x['motif'])], $l), 'Aucune action enregistrée.'));
    }
}
