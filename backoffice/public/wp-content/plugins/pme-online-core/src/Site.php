<?php
declare(strict_types=1);
namespace PME;

/** Ce que le thème et les widgets peuvent demander : adresses, fiche en cours, contact possible, état du visiteur. */
final class Site {
    const PAGES = ['accueil' => '/', 'annuaire' => '/annuaire/', 'connexion' => '/connexion/', 'inscription' => '/inscription/', 'mot-de-passe' => '/mot-de-passe/', 'revendiquer' => '/revendiquer/', 'dossier' => '/mon-dossier/', 'mon-entreprise' => '/mon-entreprise/', 'notifications' => '/notifications/'];
    /** Anciennes adresses du front statique, encore présentes dans des courriels ou des favoris. */
    const ANCIENNES = ['index' => '/', 'annuaire' => '/annuaire/', 'entreprise' => '/annuaire/', 'connexion' => '/connexion/', 'inscription' => '/inscription/', 'recuperation' => '/mot-de-passe/', 'verification' => '/mon-dossier/', 'profil' => '/mon-dossier/', 'conditions' => '/conditions/', 'confidentialite' => '/confidentialite/', 'mentions-legales' => '/mentions-legales/'];
    /** Adresses déjà écrites dans des avis envoyés. Redirection provisoire : ces écrans auront leur propre page. */
    const AVIS = ['reseau', 'messages', 'sujet', 'devis', 'opportunites', 'parametres', 'notifications'];
    private static ?array $fiche = null; private static ?array $legale = null;

    static function brancher(): void {
        add_action('init', [self::class, 'adresses'], 4);
        add_filter('query_vars', static fn(array $v): array => [...$v, 'pme_fiche', 'pme_legale', 'pme_avis']);
        add_action('template_redirect', [self::class, 'preparer'], 1);
        add_filter('redirect_canonical', static fn($u) => get_query_var('pme_fiche') || get_query_var('pme_legale') || get_query_var('pme_avis') ? false : $u);
        add_filter('document_title_parts', static function (array $t): array { if (self::$fiche) { $t['title'] = self::$fiche['nom'] . (self::$fiche['ville'] ? ' à ' . self::$fiche['ville'] : ''); } elseif (self::$legale) { $t['title'] = self::$legale['titre']; } elseif (get_query_var('pme_avis')) { $t['title'] = 'Notifications'; } return $t; });
        add_filter('get_canonical_url', static fn($u) => self::$fiche ? self::lienFiche(self::$fiche) : $u);
        add_filter('wp_sitemaps_enabled', '__return_false');
    }
    static function adresses(): void {
        add_rewrite_rule('^entreprise/(\d{1,15})(?:-[a-z0-9-]*)?/?$', 'index.php?pagename=entreprise&pme_fiche=$matches[1]', 'top');
        add_rewrite_rule('^(conditions|confidentialite|mentions-legales)/?$', 'index.php?pme_legale=$matches[1]', 'top');
        add_rewrite_rule('^notifications/?$', 'index.php?pme_avis=1', 'top');
    }
    static function url(string $page): string { return PME_URL_PUBLIC . (self::PAGES[$page] ?? '/'); }
    static function lienFiche(array $f): string { return PME_URL_PUBLIC . '/entreprise/' . (int) $f['id'] . '-' . (sanitize_title($f['nom']) ?: 'fiche') . '/'; }

    /** Une fiche absente, masquée ou retirée répond 404, y compris si la page Elementor existe. */
    static function preparer(): void {
        if (PME_CONTEXTE !== 'public') { return; }
        if (is_404() && preg_match('#^/(?:pages/)?([a-z-]+)\.html$#D', \PME_Separation::chemin(), $m)) {
            if (isset(self::ANCIENNES[$m[1]])) { wp_safe_redirect(PME_URL_PUBLIC . self::ANCIENNES[$m[1]], 301); exit; }
            if (in_array($m[1], self::AVIS, true)) { wp_safe_redirect(self::url('notifications'), 302); exit; }
        }
        $id = (int) get_query_var('pme_fiche'); $code = (string) get_query_var('pme_legale');
        try { if ($code !== '') { self::$legale = Legal::publique($code); return; } if ($id) { self::$fiche = Entreprises::fiche($id); } elseif (is_page('entreprise')) { throw Refus::absent(); } }
        catch (Refus) { global $wp_query; $wp_query->set_404(); status_header(404); nocache_headers(); return; }
        if (self::$fiche && \PME_Separation::chemin() !== parse_url(self::lienFiche(self::$fiche), PHP_URL_PATH)) { wp_safe_redirect(self::lienFiche(self::$fiche), 301); exit; }
    }
    /** Page des notifications : celles du membre connecté, jamais d'une autre personne. Rien pour un visiteur. */
    static function notifications(): ?array {
        $m = ($u = get_current_user_id()) ? Membre::charger($u) : null; if (!in_array($m['etat'] ?? '', ['actif', 'suspendu'], true)) { return null; }
        $r = Avis::liste(max(1, min(1000, absint($_GET['n'] ?? 1)))); $noms = ['masquage' => 'Contenu masqué', 'avertissement' => 'Avertissement', 'suspension' => 'Compte suspendu'];
        return ['suspension' => $m['etat'] === 'suspendu' ? (string) $m['suspendu_motif'] : null, 'page' => $r['page'], 'pages' => $r['pages'],
            'elements' => array_map(static fn($n) => ['titre' => $n['titre'], 'date' => Temps::fr($n['cree_le']), 'lien' => $n['lien'] === '/mon-dossier/' ? self::url('dossier') : ''], $r['elements']),
            'decisions' => array_map(static fn($d) => ['texte' => ($noms[$d['decision']] ?? 'Décision') . '. Motif : ' . rtrim($d['motif'], '. ') . '.' . ($d['recours'] ? ' ' . ['depose' => 'Recours en cours.', 'accepte' => 'Recours accepté : ', 'rejete' => 'Recours rejeté : '][$d['recours']] . $d['recours_motif'] : ''), 'date' => Temps::fr($d['decide_le'])], Moderation::decisions())];
    }
    static function ficheCourante(): ?array { return self::$fiche; }
    static function legaleCourante(): ?array { return self::$legale; }
    /** Pages légales réellement publiées. */
    static function legales(): array { $o = []; foreach (Db::lignes("SELECT code,titre FROM {pages} WHERE etat='publiee'") as $p) { $o[$p['code']] = $p['titre']; } return $o; }

    /** État du visiteur, pour l'affichage seulement : chaque service recontrôle les droits. */
    static function visiteur(): array {
        $u = get_current_user_id(); $m = $u ? Membre::charger($u) : null; if (!$m) { return ['connecte' => false, 'actif' => false, 'nom' => '', 'entreprise' => null, 'demande' => null]; }
        return ['connecte' => true, 'actif' => $m['etat'] === 'actif', 'nom' => get_userdata($u)->display_name, 'entreprise' => Membre::entreprise($u), 'demande' => Db::ligne("SELECT r.entreprise_id, e.nom, e.siren, (" . Entreprises::PUBLIEE . ") publiee, EXISTS(SELECT 1 FROM {verifications} v WHERE v.entreprise_id=r.entreprise_id AND v.user_id=r.user_id AND v.revendication=1 AND v.etat IN (" . Verifications::OUVERTES . ")) revendication FROM {rattachements} r JOIN {entreprises} e ON e.id=r.entreprise_id WHERE r.user_id=%d AND r.etat='demande'", $u)];
    }
    /** Message et devis : seulement s'il existe un destinataire vérifié, et si le visiteur y a droit. */
    static function contact(int $entreprise): array {
        $e = Db::ligne('SELECT * FROM {entreprises} e WHERE e.id=%d AND ' . Entreprises::PUBLIEE, $entreprise); $non = static fn(string $m) => ['message' => false, 'devis' => false, 'motif' => $m];
        if (!$e || !Membre::badge($e) || !Entreprises::membres($entreprise)) { return $non('sans_destinataire'); }
        $v = self::visiteur(); if (!$v['connecte']) { return $non('connexion'); } if (!$v['actif']) { return $non('compte'); } if ($v['entreprise'] && (int) $v['entreprise']['id'] === $entreprise) { return $non('la_mienne'); }
        return ['message' => true, 'devis' => true, 'motif' => ''];
    }
    /** Où en est la fiche pour une revendication : libre, revendiquee, en_cours, suspendue (source en panne). */
    static function revendication(int $entreprise): string {
        if (Db::n("SELECT COUNT(*) FROM {rattachements} WHERE entreprise_id=%d AND etat='actif'", $entreprise)) { return 'revendiquee'; }
        if (Db::n('SELECT COUNT(*) FROM {verifications} WHERE entreprise_id=%d AND etat IN (' . Verifications::OUVERTES . ')', $entreprise)) { return 'en_cours'; }
        $e = Entreprises::charger($entreprise); return $e['provenance'] === Sources::AFG && !Sources::disponible() ? 'suspendue' : 'libre';
    }
    /** Entreprise du membre connecté : son rôle, sa publication, et s'il peut déposer un justificatif. */
    static function monEntreprise(): ?array {
        $u = Membre::connecte(); $e = Db::ligne("SELECT e.*, r.role, (" . Entreprises::PUBLIEE . ") publiee FROM {rattachements} r JOIN {entreprises} e ON e.id=r.entreprise_id WHERE r.user_id=%d AND r.etat='actif'", $u); if (!$e) { return null; }
        $ouvert = Db::ligne('SELECT user_id FROM {verifications} WHERE entreprise_id=%d AND etat IN (' . Verifications::OUVERTES . ') LIMIT 1', $e['id']); $badge = Membre::badge($e);
        return ['id' => (int) $e['id'], 'nom' => $e['nom'], 'siren' => $e['siren'], 'ville' => trim($e['code_postal'] . ' ' . $e['ville']), 'role' => $e['role'], 'publiee' => (bool) $e['publiee'], 'badge' => $badge, 'active' => $e['etat'] === 'active' && $e['source_etat'] !== 'retiree', 'dossier' => $ouvert ? ((int) $ouvert['user_id'] === $u ? 'le_mien' : 'collegue') : ''];
    }
    /** Fiches publiques qui répondent à la recherche, avec ce que le membre peut faire de chacune. */
    static function trouver(string $q): array {
        $d = Saisie::lire(['q' => $q], Entreprises::RECHERCHE); $r = Entreprises::chercher($d, 1, 8);
        return ['total' => $r['total'], 'elements' => array_map(static fn($f) => $f + ['etat' => self::revendication((int) $f['id'])], $r['elements'])];
    }
    static function secteurs(): array { return array_column(Db::lignes('SELECT id,nom FROM {secteurs} WHERE actif=1 ORDER BY position,nom'), 'nom', 'id'); }
    /** Dossiers du membre connecté, avec leurs pièces (nom et état, jamais le contenu). */
    static function dossiers(): array {
        $u = Membre::connecte(); $l = Db::lignes('SELECT v.id,v.methode,v.etat,v.message,v.motif,v.revendication,v.cree_le,v.decide_le,v.entreprise_id,e.nom,e.badge,e.badge_le,e.badge_fin,e.badge_motif,e.etat ent_etat,e.source_etat FROM {verifications} v JOIN {entreprises} e ON e.id=v.entreprise_id WHERE v.user_id=%d ORDER BY v.id DESC LIMIT 20', $u);
        foreach ($l as &$v) { $v['pieces'] = Db::lignes("SELECT id,nom,taille,etat,cree_le FROM {fichiers} WHERE usage_type='verification' AND usage_id=%d AND user_id=%d ORDER BY id", $v['id'], $u); } return $l;
    }
}
