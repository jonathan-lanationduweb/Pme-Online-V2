<?php
declare(strict_types=1);
namespace PME;

/** Ce que le thème et les widgets peuvent demander : adresses, fiche en cours, contact possible, état du visiteur. */
final class Site {
    const PAGES = ['accueil' => '/', 'annuaire' => '/annuaire/', 'connexion' => '/connexion/', 'inscription' => '/inscription/', 'mot-de-passe' => '/mot-de-passe/', 'revendiquer' => '/revendiquer/', 'dossier' => '/mon-dossier/', 'mon-entreprise' => '/mon-entreprise/', 'notifications' => '/notifications/',
        'compte' => '/mon-compte/', 'ma-fiche' => '/ma-fiche/', 'reseau' => '/reseau/', 'messages' => '/messages/', 'forum' => '/forum/', 'nouveau-sujet' => '/nouveau-sujet/', 'signaler' => '/signaler/', 'opportunites' => '/opportunites/', 'devis' => '/devis/', 'mes-devis' => '/mes-devis/',
        'appels' => '/appels-d-offres/', 'publier' => '/publier-un-appel/', 'mes-appels' => '/mes-appels/', 'ressources' => '/ressources/', 'guide' => '/guide/', 'academie' => '/academie/', 'blog' => '/blog/', 'faq' => '/questions-frequentes/'];
    /** Pages de détail : paramètre => [page WordPress, début de l'adresse]. Sans numéro valable, elles répondent 404. */
    const DETAILS = ['pme_sujet' => ['sujet', 'forum'], 'pme_appel' => ['appel-d-offres', 'appels-d-offres'], 'pme_guide' => ['fiche-guide', 'guide'], 'pme_cours' => ['cours', 'academie']];
    /** Pages propres à une personne : jamais proposées aux moteurs de recherche. */
    const PRIVEES = ['mon-compte', 'ma-fiche', 'mon-entreprise', 'mon-dossier', 'notifications', 'messages', 'mes-devis', 'mes-appels', 'publier-un-appel', 'nouveau-sujet', 'signaler', 'reseau', 'appel-d-offres'];
    /** Anciennes adresses du front statique, encore présentes dans des courriels ou des favoris. */
    const ANCIENNES = ['index' => '/', 'annuaire' => '/annuaire/', 'entreprise' => '/annuaire/', 'connexion' => '/connexion/', 'inscription' => '/inscription/', 'recuperation' => '/mot-de-passe/', 'verification' => '/mon-dossier/', 'profil' => '/mon-compte/', 'parametres' => '/mon-compte/', 'notifications' => '/notifications/', 'fil' => '/reseau/', 'reseau' => '/reseau/', 'cercles' => '/reseau/', 'cercle' => '/reseau/', 'messages' => '/messages/', 'forum' => '/forum/', 'sujet' => '/forum/', 'nouveau-sujet' => '/nouveau-sujet/', 'signaler' => '/signaler/', 'opportunites' => '/opportunites/', 'devis' => '/devis/', 'mes-devis' => '/mes-devis/', 'appels-d-offres' => '/appels-d-offres/', 'appel-d-offres' => '/appels-d-offres/', 'publier' => '/publier-un-appel/', 'ressources' => '/ressources/', 'guide' => '/guide/', 'article' => '/guide/', 'academie' => '/academie/', 'cours' => '/academie/', 'blog' => '/blog/', 'faq' => '/questions-frequentes/', 'conditions' => '/conditions/', 'confidentialite' => '/confidentialite/', 'mentions-legales' => '/mentions-legales/'];
    private static ?array $fiche = null; private static ?array $legale = null; private static ?array $detail = null;

    static function brancher(): void {
        add_action('init', [self::class, 'adresses'], 4);
        add_filter('query_vars', static fn(array $v): array => [...$v, 'pme_fiche', 'pme_legale', ...array_keys(self::DETAILS)]);
        add_action('template_redirect', [self::class, 'preparer'], 1);
        add_filter('redirect_canonical', static fn($u) => get_query_var('pme_fiche') || get_query_var('pme_legale') || self::numeroDetail() ? false : $u);
        add_filter('document_title_parts', static function (array $t): array { if (self::$fiche) { $t['title'] = self::$fiche['nom'] . (self::$fiche['ville'] ? ' à ' . self::$fiche['ville'] : ''); } elseif (self::$legale) { $t['title'] = self::$legale['titre']; } elseif (self::$detail && self::$detail['titre'] !== '') { $t['title'] = self::$detail['titre']; } return $t; });
        add_filter('get_canonical_url', static fn($u) => self::$fiche ? self::lienFiche(self::$fiche) : (self::$detail ? self::lien(self::$detail['genre'], self::$detail['id'], self::$detail['titre']) : $u));
        add_filter('wp_robots', static fn(array $r): array => is_page(self::PRIVEES) ? ['noindex' => true, 'nofollow' => true] : $r);
        add_filter('wp_sitemaps_enabled', '__return_false');
    }
    static function adresses(): void {
        add_rewrite_rule('^entreprise/(\d{1,15})(?:-[a-z0-9-]*)?/?$', 'index.php?pagename=entreprise&pme_fiche=$matches[1]', 'top');
        add_rewrite_rule('^(conditions|confidentialite|mentions-legales)/?$', 'index.php?pme_legale=$matches[1]', 'top');
        foreach (self::DETAILS as $v => [$p, $base]) { add_rewrite_rule('^' . $base . '/(\d{1,15})(?:-[a-z0-9-]*)?/?$', "index.php?pagename=$p&$v=\$matches[1]", 'top'); }
    }
    static function url(string $page): string { return PME_URL_PUBLIC . (self::PAGES[$page] ?? '/'); }
    /** Adresse d'un sujet, d'un appel d'offres, d'une fiche du guide ou d'un cours. */
    static function lien(string $genre, int $id, string $titre = ''): string { return PME_URL_PUBLIC . '/' . self::DETAILS["pme_$genre"][1] . '/' . $id . ($titre !== '' && ($s = sanitize_title($titre)) ? '-' . substr($s, 0, 80) : '') . '/'; }
    private static function numeroDetail(): int { foreach (self::DETAILS as $v => $x) { if ($n = (int) get_query_var($v)) { return $n; } } return 0; }
    static function lienFiche(array $f): string { return PME_URL_PUBLIC . '/entreprise/' . (int) $f['id'] . '-' . (sanitize_title($f['nom']) ?: 'fiche') . '/'; }

    /** Une fiche absente, masquée ou retirée répond 404, y compris si la page Elementor existe. */
    static function preparer(): void {
        if (PME_CONTEXTE !== 'public') { return; }
        if (is_404() && preg_match('#^/(?:pages/)?([a-z-]+)\.html$#D', \PME_Separation::chemin(), $m)) {
            if (isset(self::ANCIENNES[$m[1]])) { wp_safe_redirect(PME_URL_PUBLIC . self::ANCIENNES[$m[1]], 301); exit; }
        }
        $id = (int) get_query_var('pme_fiche'); $code = (string) get_query_var('pme_legale');
        try { if ($code !== '') { self::$legale = Legal::publique($code); return; } if ($id) { self::$fiche = Entreprises::fiche($id); } elseif (is_page('entreprise')) { throw Refus::absent(); } self::preparerDetail(); }
        catch (Refus $x) { if ($x->http !== 404) { return; } global $wp_query; $wp_query->set_404(); status_header(404); nocache_headers(); return; }
        if (self::$fiche && \PME_Separation::chemin() !== parse_url(self::lienFiche(self::$fiche), PHP_URL_PATH)) { wp_safe_redirect(self::lienFiche(self::$fiche), 301); exit; }
    }
    /** Contenu demandé. Un appel d'offres garde un titre neutre : il n'est lu que par des membres. */
    private static function preparerDetail(): void {
        foreach (self::DETAILS as $v => [$page]) {
            $n = (int) get_query_var($v); if (!$n) { if (is_page($page)) { throw Refus::absent(); } continue; } $genre = substr($v, 4);
            if ($genre === 'appel') { Appels::lire($n); self::$detail = ['genre' => $genre, 'id' => $n, 'titre' => '']; return; }
            self::$detail = ['genre' => $genre, 'id' => $n, 'titre' => $genre === 'sujet' ? Forum::titre($n) : Editorial::publie($genre === 'guide' ? 'guide' : 'academie', $n)['titre']];
            $u = self::lien($genre, $n, self::$detail['titre']); if (\PME_Separation::chemin() !== parse_url($u, PHP_URL_PATH)) { $q = array_intersect_key($_GET, ['pg' => 1]); wp_safe_redirect($u . ($q ? '?pg=' . absint($q['pg']) : ''), 301); exit; } return;
        }
    }
    static function detail(string $genre): int { return (int) get_query_var("pme_$genre"); }
    /** Compteurs de l'en-tête : avis et conversations non lus. */
    static function compteurs(): array {
        $u = get_current_user_id(); if (!in_array(Membre::charger($u)['etat'] ?? '', ['actif', 'suspendu'], true)) { return ['avis' => 0, 'messages' => 0]; }
        return ['avis' => Db::n('SELECT COUNT(*) FROM {notifications} WHERE user_id=%d AND lu_le IS NULL', $u), 'messages' => Db::n('SELECT COUNT(*) FROM {conversations} c WHERE %d IN (c.petit_id,c.grand_id) AND EXISTS (SELECT 1 FROM {messages} m WHERE m.conversation_id=c.id AND m.user_id<>%d AND m.id>IF(c.petit_id=%d,c.petit_lu,c.grand_lu))', $u, $u, $u)];
    }
    /** Personne qui reçoit les messages d'une entreprise : son administrateur, sinon un membre. 0 si le contact est impossible. */
    static function interlocuteur(int $entreprise): int { return self::contact($entreprise)['message'] ? Db::n("SELECT r.user_id FROM {rattachements} r JOIN {membres} m ON m.user_id=r.user_id AND m.etat='actif' WHERE r.entreprise_id=%d AND r.etat='actif' ORDER BY r.role='membre', r.user_id LIMIT 1", $entreprise) : 0; }
    /** Vrai si le départ de cette personne laisse son entreprise sans administrateur. */
    static function seulAdministrateur(int $uid): bool { $e = Membre::entreprise($uid); return $e && $e['role'] === 'proprietaire' && Membre::badge($e) && !Db::n("SELECT COUNT(*) FROM {rattachements} WHERE entreprise_id=%d AND etat='actif' AND role='proprietaire' AND user_id<>%d", $e['id'], $uid); }
    /** Vitrine modifiable et données du registre, pour l'administrateur de l'entreprise. */
    static function maVitrine(): ?array { $e = Membre::entreprise(Membre::actif()); return $e && $e['role'] === 'proprietaire' ? Entreprises::publique($e) + ['secteur_id' => (int) $e['secteur_id'], 'visible' => (bool) $e['visible'], 'version' => (int) $e['version']] : null; }
    /** Nom et état d'une pièce que la personne a le droit d'ouvrir. */
    static function piece(int $id): ?array { if (!$id) { return null; } try { $f = Fichiers::lire($id); return ['id' => $id, 'nom' => $f['nom'], 'pret' => true]; } catch (Refus $x) { return $x->http === 409 ? ['id' => $id, 'nom' => $x->getMessage(), 'pret' => false] : null; } }
    static function ficheCourante(): ?array { return self::$fiche; }
    static function legaleCourante(): ?array { return self::$legale; }
    /** Pages légales réellement publiées. */
    static function legales(): array { $o = []; foreach (Db::lignes("SELECT code,titre FROM {pages} WHERE etat='publiee'") as $p) { $o[$p['code']] = $p['titre']; } return $o; }

    /** État du visiteur, pour l'affichage seulement : chaque service recontrôle les droits. */
    static function visiteur(): array {
        $u = get_current_user_id(); $m = $u ? Membre::charger($u) : null; if (!$m) { return ['connecte' => false, 'id' => 0, 'actif' => false, 'verifie' => false, 'nom' => '', 'entreprise' => null, 'demande' => null]; }
        return ['connecte' => true, 'id' => $u, 'actif' => $m['etat'] === 'actif', 'verifie' => $m['etat'] === 'actif' && Membre::badge(Membre::entreprise($u)), 'nom' => get_userdata($u)->display_name, 'entreprise' => Membre::entreprise($u), 'demande' => Db::ligne("SELECT r.entreprise_id, e.nom, e.siren, (" . Entreprises::PUBLIEE . ") publiee, EXISTS(SELECT 1 FROM {verifications} v WHERE v.entreprise_id=r.entreprise_id AND v.user_id=r.user_id AND v.revendication=1 AND v.etat IN (" . Verifications::OUVERTES . ")) revendication FROM {rattachements} r JOIN {entreprises} e ON e.id=r.entreprise_id WHERE r.user_id=%d AND r.etat='demande'", $u)];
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
    /** Nombres affichés aux visiteurs : toujours comptés dans la base, jamais écrits à la main. */
    static function chiffres(): array {
        static $c = null; if ($c !== null) { return $c; } $p = "FROM {sujets} s JOIN {categories} c ON c.id=s.categorie_id WHERE s.etat='publie' AND c.actif=1"; $n = static fn(string $t): int => (int) (wp_count_posts($t)->publish ?? 0);
        return $c = ['entreprises' => Db::n('SELECT COUNT(*) FROM {entreprises} e WHERE ' . Entreprises::PUBLIEE), 'verifiees' => Db::n('SELECT COUNT(*) FROM {entreprises} e WHERE ' . Entreprises::VERIFIEE), 'sujets' => Db::n("SELECT COUNT(*) $p"), 'resolus' => Db::n("SELECT COUNT(*) $p AND s.solution_id>0"), 'sans_reponse' => Db::n("SELECT COUNT(*) $p AND s.reponses=0"),
            'reponses' => Db::n("SELECT COALESCE(SUM(s.reponses),0) $p"), 'appels' => Db::n("SELECT COUNT(*) FROM {appels} a JOIN {entreprises} e ON e.id=a.entreprise_id WHERE a.etat='publie' AND a.masque=0 AND a.limite_le>%s AND e.etat='active'", Temps::sql()), 'fiches' => $n(Editorial::TYPES['guide']), 'cours' => $n(Editorial::TYPES['academie']), 'articles' => $n('post')];
    }
    static function secteurs(): array { return array_column(Db::lignes('SELECT id,nom FROM {secteurs} WHERE actif=1 ORDER BY position,nom'), 'nom', 'id'); }
    /** Dossiers du membre connecté, avec leurs pièces (nom et état, jamais le contenu). */
    static function dossiers(): array {
        $u = Membre::connecte(); $l = Db::lignes('SELECT v.id,v.methode,v.etat,v.message,v.motif,v.revendication,v.cree_le,v.decide_le,v.entreprise_id,e.nom,e.badge,e.badge_le,e.badge_fin,e.badge_motif,e.etat ent_etat,e.source_etat FROM {verifications} v JOIN {entreprises} e ON e.id=v.entreprise_id WHERE v.user_id=%d ORDER BY v.id DESC LIMIT 20', $u);
        foreach ($l as &$v) { $v['pieces'] = Db::lignes("SELECT id,nom,taille,etat,cree_le FROM {fichiers} WHERE usage_type='verification' AND usage_id=%d AND user_id=%d ORDER BY id", $v['id'], $u); } return $l;
    }
}
