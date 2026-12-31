<?php
declare(strict_types=1);
namespace PME;

/** Notifications et courriels. Une même clé n'est jamais envoyée deux fois. */
final class Avis {
    private static bool $envoi = false;
    /** Un courriel préparé par WordPress ou une extension passe par la même file, chiffré, que les nôtres. */
    static function natif($r, array $a) {
        if ($r !== null || self::$envoi || !empty($a['attachments'])) { return $r; }
        foreach (is_array($a['to']) ? $a['to'] : explode(',', (string) $a['to']) as $x) { self::courriel(trim($x), mb_substr(wp_specialchars_decode((string) $a['subject'], ENT_QUOTES), 0, 190), trim(wp_strip_all_tags((string) $a['message'])), 'wp|' . $x . '|' . microtime()); }
        return true;
    }
    const GENRES = ['message' => 'Messages', 'reseau' => 'Réseau', 'forum' => 'Forum', 'devis' => 'Devis', 'appel' => "Appels d'offres", 'entreprise' => 'Entreprise', 'verification' => 'Vérification', 'moderation' => 'Modération', 'compte' => 'Compte'];
    private static function sceller(string $t): string { $n = random_bytes(24); return base64_encode($n . sodium_crypto_secretbox($t, $n, base64_decode(PME_CLE_FICHIERS, true))); }
    private static function ouvrir(string $t): string { $b = (string) base64_decode($t, true); $o = strlen($b) > 24 ? sodium_crypto_secretbox_open(substr($b, 24), substr($b, 0, 24), base64_decode(PME_CLE_FICHIERS, true)) : false; if ($o === false) { throw new \RuntimeException('courriel_illisible'); } return $o; }

    static function envoyer(int $uid, string $genre, string $titre, string $lien, string $cle, bool $important = false, bool $courriel = true): void {
        $m = Membre::charger($uid); if (!$m || $m['etat'] === 'supprime') { return; }
        if (Db::exec('INSERT IGNORE INTO {notifications} (user_id,genre,titre,lien,cle,cree_le) VALUES (%d,%s,%s,%s,%s,%s)', $uid, $genre, $titre, $lien, sha1($cle), Temps::sql()) !== 1 || !$courriel) { return; }
        $p = json_decode($m['preferences'] ?: '{}', true); if (!$important && ($p['email'][$genre] ?? true) === false) { return; }
        self::courriel((string) get_userdata($uid)->user_email, $titre, "Bonjour,\n\n$titre\n\nConnectez-vous pour le consulter :\n" . PME_URL_PUBLIC . $lien, "avis|$uid|$cle");
    }
    /** Le texte est chiffré en base puis effacé après l'envoi : il peut contenir un lien personnel. */
    static function courriel(string $a, string $sujet, string $texte, string $cle): int {
        if (!is_email($a)) { return 0; }
        Db::exec('INSERT IGNORE INTO {courriels} (cle,destinataire,sujet,texte,cree_le) VALUES (%s,%s,%s,%s,%s)', sha1($cle), $a, $sujet, self::sceller($texte . "\n\nPME-Online"), Temps::sql());
        return Db::n('SELECT id FROM {courriels} WHERE cle=%s', sha1($cle));
    }
    /** Alertes du registre API. Une référence n'est rendue que si le courriel est relu en base : la mise en file est donc confirmée. */
    static function alerteApi(array $a): array {
        $t = strtr(\PME_API_Manager::label($a['kind']), ['’' => "'"]) . ' : ' . mb_substr($a['name'], 0, 80); $n = 0; $refs = [];
        foreach (get_users(['capability' => 'pme_manage_apis']) as $u) {
            if (get_user_meta($u->ID, 'pme_desactive', true) || !is_email($u->user_email)) { continue; }
            $n++; $refs[] = self::courriel($u->user_email, $t, "$t.\n\nSignalé le " . Temps::fr(gmdate('Y-m-d H:i:s', (int) $a['created_at']), 'd/m/Y à H:i') . ".\n\nConsultez sa fiche : " . PME_URL_ADMIN . Natif::url('/api/' . $a['api_id']), "api|{$a['uid']}|{$u->ID}");
        }
        return ['recipients' => $n, 'refs' => array_filter($refs)];
    }
    /** Ce que sont devenus les courriels d'une alerte. Un courriel en échec peut repartir. */
    static function suiviAlerte(array $refs, bool $relancer): array {
        $o = ['sent' => 0, 'waiting' => 0, 'failed' => 0]; if (!$refs) { return $o; } $in = implode(',', array_map('intval', $refs));
        if ($relancer) { Db::exec("UPDATE {courriels} SET etat='a_envoyer', essais=0, prochain=0 WHERE etat='echec' AND id IN ($in)"); }
        foreach (Db::lignes("SELECT etat, COUNT(*) n FROM {courriels} WHERE id IN ($in) GROUP BY etat") as $l) { $o[['envoye' => 'sent', 'a_envoyer' => 'waiting', 'echec' => 'failed'][$l['etat']]] = (int) $l['n']; }
        $o['failed'] += count($refs) - array_sum($o); return $o;
    }
    static function expedier(int $max = 20): string {
        if (PME_SMTP === '') { return 'Aucun serveur de messagerie configuré : les courriels attendent.'; }
        [$h, $p] = array_pad(explode(':', PME_SMTP), 2, '25'); $ok = $ko = 0;
        $regler = static function ($m) use ($h, $p): void { $m->isSMTP(); $m->Host = $h; $m->Port = (int) $p; $m->SMTPAuth = false; $m->SMTPAutoTLS = false; $m->Timeout = 5; };
        add_action('phpmailer_init', $regler); add_filter('wp_mail_from', $de = static fn() => 'ne-pas-repondre@pme-online.local'); add_filter('wp_mail_from_name', $nom = static fn() => 'PME-Online');
        foreach (Db::lignes("SELECT * FROM {courriels} WHERE etat='a_envoyer' AND prochain<=%d ORDER BY id LIMIT %d", time(), $max) as $c) {
            // Réservé avant l'envoi : deux passages simultanés n'envoient pas deux fois.
            if (Db::exec('UPDATE {courriels} SET essais=essais+1, prochain=%d WHERE id=%d AND essais=%d AND etat=%s', time() + min(3600, 60 * 2 ** (int) $c['essais']), $c['id'], $c['essais'], 'a_envoyer') !== 1) { continue; }
            self::$envoi = true;
            if (wp_mail($c['destinataire'], $c['sujet'], self::ouvrir($c['texte']), ['Content-Type: text/plain; charset=UTF-8'])) { Db::modifier('courriels', ['etat' => 'envoye', 'texte' => '', 'envoye_le' => Temps::sql()], ['id' => $c['id']]); $ok++; }
            else { $ko++; if ((int) $c['essais'] >= 5) { Db::modifier('courriels', ['etat' => 'echec'], ['id' => $c['id']]); } if ($ko >= 3 && !$ok) { break; } } // serveur injoignable : on n'insiste pas
        }
        self::$envoi = false; remove_action('phpmailer_init', $regler); remove_filter('wp_mail_from', $de); remove_filter('wp_mail_from_name', $nom); return "$ok envoyé(s), $ko échec(s)";
    }
    static function relancer(int $id): void { if (Db::exec("UPDATE {courriels} SET etat='a_envoyer', essais=0, prochain=0 WHERE id=%d AND etat='echec'", $id) !== 1) { throw Refus::conflit(); } Journal::noter('courriel_relance', 'courriel', $id); }
    static function liste(int $page): array { $uid = Membre::connecte(); return Liste::page('id,genre,titre,lien,lu_le,cree_le', 'FROM {notifications} WHERE user_id=%d', [$uid], $page, 30) + ['non_lues' => Db::n('SELECT COUNT(*) FROM {notifications} WHERE user_id=%d AND lu_le IS NULL', $uid)]; }
    static function lues(int $id): void { Db::exec('UPDATE {notifications} SET lu_le=%s WHERE user_id=%d AND lu_le IS NULL' . ($id ? ' AND id=' . $id : ''), Temps::sql(), Membre::connecte()); }
}

/** Mise en forme volontairement réduite : titres « ## », listes « - » ou « 1. », paragraphes. Aucun HTML accepté. */
final class Texte {
    static function html(string $t): string {
        $o = '';
        foreach (preg_split('/\n\s*\n/', str_replace("\r", '', trim($t))) as $b) {
            $l = array_values(array_filter(array_map('trim', explode("\n", $b)), static fn($x) => $x !== '')); if (!$l) { continue; }
            if (str_starts_with($l[0], '## ')) { $o .= '<h2>' . esc_html(substr(array_shift($l), 3)) . '</h2>'; if (!$l) { continue; } }
            if (!array_filter($l, static fn($x) => !preg_match('/^\d{1,2}\. /', $x))) { $o .= '<ol>' . implode('', array_map(static fn($x) => '<li>' . esc_html(preg_replace('/^\d{1,2}\. /', '', $x)) . '</li>', $l)) . '</ol>'; continue; }
            $o .= !array_filter($l, static fn($x) => !str_starts_with($x, '- ')) ? '<ul>' . implode('', array_map(static fn($x) => '<li>' . esc_html(substr($x, 2)) . '</li>', $l)) . '</ul>' : '<p>' . implode('<br>', array_map('esc_html', $l)) . '</p>';
        } return $o;
    }
    /** Ancre chaque titre et renvoie le sommaire : [texte, [ancre => titre]]. $article : numéroter « Article 1 ». */
    static function plan(string $h, bool $article = false): array {
        $t = []; $h = (string) preg_replace_callback('~<h2\b([^>]*)>(.*?)</h2>~s', static function (array $m) use (&$t, $article): string { $n = count($t) + 1; $id = preg_match('/\bid="([\w-]+)"/', $m[1], $x) ? $x[1] : "s$n"; $t[$id] = trim(wp_strip_all_tags($m[2])); return '<h2' . ($x ? $m[1] : ' id="' . $id . '"' . $m[1]) . '>' . ($article ? '<span class="gj-num">Article ' . $n . '</span>' : '') . $m[2] . '</h2>'; }, $h); return [$h, $t];
    }
}

/** Fiches du guide et cours de l'Académie : contenus WordPress, avec ses révisions. */
final class Editorial {
    const TYPES = ['guide' => 'pme_guide', 'academie' => 'pme_cours'];
    const ETATS = ['draft' => 'Brouillon', 'pending' => 'À relire', 'publish' => 'Publié', 'trash' => 'Retiré'];
    static function enregistrer(): void { foreach (self::TYPES as $t) { register_post_type($t, ['public' => false, 'show_ui' => false, 'show_in_rest' => false, 'supports' => ['title', 'editor', 'excerpt', 'revisions', 'author'], 'capability_type' => 'post', 'can_export' => true]); } }
    static function champs(string $genre): array {
        return ['titre' => ['requis' => true, 'min' => 5], 'resume' => ['max' => 300, 'requis' => true, 'nom' => 'résumé'], 'texte' => ['type' => 'long', 'max' => 60000, 'requis' => true, 'min' => 20], 'theme' => ['max' => 60, 'defaut' => '', 'nom' => 'thème']]
            + ($genre === 'guide' ? ['sources' => ['type' => 'long', 'max' => 2000, 'defaut' => ''], 'verifie_le' => ['type' => 'date', 'defaut' => '', 'nom' => 'date de vérification']] : ['niveau' => ['type' => 'choix', 'parmi' => ['debutant', 'intermediaire', 'avance'], 'defaut' => 'debutant'], 'duree' => ['type' => 'entier', 'min' => 1, 'max' => 6000, 'defaut' => 30, 'nom' => 'durée'], 'modules' => ['type' => 'long', 'max' => 60000, 'requis' => true]]);
    }
    static function charger(string $genre, int $id): \WP_Post { $p = get_post($id); if (!$p || $p->post_type !== self::TYPES[$genre]) { throw Refus::absent(); } return $p; }
    static function sauver(string $genre, int $id, array $d, string $version): int {
        if ($id) { $p = self::charger($genre, $id); if ($p->post_modified_gmt !== $version) { throw Refus::conflit(); } if ($p->post_status === 'publish') { Roles::exiger('pme_publier'); } }
        if ($genre === 'guide') { foreach (array_filter(array_map('trim', explode("\n", $d['sources']))) as $u) { if (!preg_match('#^https://[^\s<>"\']+$#D', $u)) { throw new Refus('champ_invalide', 'Sources : une adresse https par ligne.'); } } }
        else { if (!self::modules($d['modules'])) { throw new Refus('champ_invalide', 'Modules : commencez chaque module par une ligne « # Titre ».'); } }
        $r = wp_insert_post(wp_slash(['ID' => $id, 'post_type' => self::TYPES[$genre], 'post_title' => $d['titre'], 'post_excerpt' => $d['resume'], 'post_content' => $d['texte'], 'post_status' => $id ? $p->post_status : 'draft', 'post_author' => $id ? $p->post_author : get_current_user_id()]), true);
        if (is_wp_error($r)) { throw new \RuntimeException($r->get_error_code()); }
        foreach (array_diff_key($d, array_flip(['titre', 'resume', 'texte'])) as $k => $v) { update_post_meta($r, '_pme_' . $k, wp_slash((string) $v)); }
        Journal::noter($id ? 'contenu_modifie' : 'contenu_cree', $genre, $r); return $r;
    }
    static function etat(string $genre, int $id, string $etat): void {
        $p = self::charger($genre, $id); $de = ['pending' => ['draft'], 'publish' => ['draft', 'pending'], 'draft' => ['pending', 'publish', 'trash'], 'trash' => ['draft', 'pending', 'publish']][$etat] ?? throw Refus::interdit();
        if (!in_array($p->post_status, $de, true)) { throw Refus::conflit(); } if ($etat !== 'pending' || $p->post_status !== 'draft') { Roles::exiger('pme_publier'); }
        if ($etat === 'publish' && $genre === 'guide' && !get_post_meta($id, '_pme_verifie_le', true)) { throw new Refus('verification', 'Indiquez la date de vérification avant de publier.'); }
        $r = wp_update_post(['ID' => $id, 'post_status' => $etat], true); if (is_wp_error($r)) { throw new \RuntimeException($r->get_error_code()); } Journal::noter('contenu_' . $etat, $genre, $id);
    }
    static function modules(string $t): array { $o = []; foreach (preg_split('/^# +/m', "\n" . str_replace("\r", '', $t)) as $i => $b) { if ($i === 0 || trim($b) === '') { continue; } [$titre, $texte] = array_pad(explode("\n", $b, 2), 2, ''); $o[] = ['code' => 'm' . (count($o) + 1), 'titre' => trim($titre), 'texte' => trim($texte)]; } return $o; }
    static function vue(\WP_Post $p, bool $complet): array {
        $g = array_search($p->post_type, self::TYPES, true); $m = static fn($k) => (string) get_post_meta($p->ID, '_pme_' . $k, true);
        $o = ['id' => $p->ID, 'titre' => $p->post_title, 'resume' => $p->post_excerpt, 'theme' => $m('theme'), 'modifie_le' => Temps::iso($p->post_modified_gmt)];
        $o += $g === 'guide' ? ['verifie_le' => $m('verifie_le'), 'minutes' => max(1, (int) ceil(count(preg_split('/\s+/', trim($p->post_content))) / 180))] : ['niveau' => $m('niveau'), 'duree' => (int) $m('duree'), 'modules' => array_map(static fn($x) => $complet ? ['code' => $x['code'], 'titre' => $x['titre'], 'html' => Texte::html($x['texte'])] : ['code' => $x['code'], 'titre' => $x['titre']], self::modules($m('modules')))];
        return $complet ? $o + ['html' => Texte::html($p->post_content)] + ($g === 'guide' ? ['sources' => array_values(array_filter(array_map('trim', explode("\n", $m('sources')))))] : []) : $o;
    }
    /** Cours : modules déjà terminés par le membre connecté. */
    static function faits(int $cours): array { $u = get_current_user_id(); return $u ? array_column(Db::lignes('SELECT module FROM {progressions} WHERE user_id=%d AND cours_id=%d', $u, $cours), 'module') : []; }
    static function publies(string $genre, int $page, string $q, string $theme = '', int $par = 20): array { $w = new \WP_Query(['post_type' => self::TYPES[$genre], 'post_status' => 'publish', 'posts_per_page' => $par, 'paged' => $page, 's' => $q, 'orderby' => ['date' => 'DESC', 'ID' => 'DESC']] + ($theme === '' ? [] : ['meta_key' => '_pme_theme', 'meta_value' => $theme])); return ['elements' => array_map(static fn($p) => self::vue($p, false), $w->posts), 'total' => $w->found_posts, 'page' => $page, 'pages' => max(1, $w->max_num_pages)]; }
    /** Thèmes des contenus publiés, avec leur nombre. */
    static function themes(string $genre): array { static $o = []; if (isset($o[$genre])) { return $o[$genre]; } global $wpdb; $t = []; foreach ($wpdb->get_results($wpdb->prepare("SELECT m.meta_value t, COUNT(*) n FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID=m.post_id WHERE m.meta_key='_pme_theme' AND m.meta_value<>'' AND p.post_type=%s AND p.post_status='publish' GROUP BY m.meta_value ORDER BY MIN(p.ID)", self::TYPES[$genre])) as $x) { $t[$x->t] = (int) $x->n; } return $o[$genre] = $t; }
    static function publie(string $genre, int $id): array { $p = self::charger($genre, $id); if ($p->post_status !== 'publish') { throw Refus::absent(); } return self::vue($p, true); }
    static function progresser(int $cours, string $module, bool $fait): array {
        $uid = Membre::actif(); $c = self::publie('academie', $cours); if (!in_array($module, array_column($c['modules'], 'code'), true)) { throw Refus::absent('Module introuvable.'); }
        $fait ? Db::exec('INSERT IGNORE INTO {progressions} VALUES (%d,%d,%s,%s)', $uid, $cours, $module, Temps::sql()) : Db::exec('DELETE FROM {progressions} WHERE user_id=%d AND cours_id=%d AND module=%s', $uid, $cours, $module);
        return ['faits' => array_column(Db::lignes('SELECT module FROM {progressions} WHERE user_id=%d AND cours_id=%d', $uid, $cours), 'module'), 'total' => count($c['modules'])];
    }
}

/** Pages légales : une version publiée n'est plus jamais modifiée. */
final class Legal {
    const CODES = ['conditions' => "Conditions d'utilisation", 'confidentialite' => 'Politique de confidentialité', 'mentions-legales' => 'Mentions légales'];
    static function brouillon(string $code, string $titre, string $texte, int $id, string $empreinte): int {
        if (!isset(self::CODES[$code])) { throw Refus::absent(); }
        return Db::tx(static function () use ($code, $titre, $texte, $id, $empreinte) {
            if ($id) { $p = Db::ligne("SELECT * FROM {pages} WHERE id=%d AND code=%s AND etat='brouillon' FOR UPDATE", $id, $code) ?? throw Refus::conflit(); if (sha1($p['titre'] . $p['texte']) !== $empreinte) { throw Refus::conflit(); } Db::modifier('pages', ['titre' => $titre, 'texte' => $texte], ['id' => $id]); }
            else { if (Db::n("SELECT COUNT(*) FROM {pages} WHERE code=%s AND etat='brouillon' FOR UPDATE", $code)) { throw Refus::conflit('Un brouillon existe déjà pour cette page.'); } $id = Db::inserer('pages', ['code' => $code, 'numero' => 1 + Db::n('SELECT COALESCE(MAX(numero),0) FROM {pages} WHERE code=%s', $code), 'titre' => $titre, 'texte' => $texte, 'cree_par' => get_current_user_id(), 'cree_le' => Temps::sql()]); }
            Journal::noter('page_legale_brouillon', 'page', $id, '', ['page' => $code]); return $id;
        });
    }
    static function publier(int $id): void {
        Db::tx(static function () use ($id) {
            $p = Db::ligne("SELECT * FROM {pages} WHERE id=%d AND etat='brouillon' FOR UPDATE", $id) ?? throw Refus::conflit();
            Db::exec("UPDATE {pages} SET etat='archivee' WHERE code=%s AND etat='publiee'", $p['code']); Db::modifier('pages', ['etat' => 'publiee', 'publie_par' => get_current_user_id(), 'publie_le' => Temps::sql()], ['id' => $id]);
            Journal::noter('page_legale_publiee', 'page', $id, '', ['page' => $p['code'], 'version' => (int) $p['numero']]);
        });
    }
    static function publique(string $code): array { $p = Db::ligne("SELECT * FROM {pages} WHERE code=%s AND etat='publiee'", $code) ?? throw Refus::absent('Page non publiée.'); return ['code' => $code, 'version' => (int) $p['numero'], 'titre' => $p['titre'], 'html' => Texte::html($p['texte']), 'publie_le' => Temps::iso($p['publie_le'])]; }
}

/** Droits des personnes : copie des données d'un compte. */
final class Donnees {
    static function exporter(int $uid): array {
        $o = ['compte' => Membre::profil($uid), 'exporte_le' => gmdate('c')];
        foreach (['publications' => 'user_id', 'sujets' => 'user_id', 'reponses' => 'user_id', 'messages' => 'user_id', 'devis' => 'user_id', 'offres' => 'user_id', 'notifications' => 'user_id', 'consentements' => 'user_id', 'progressions' => 'user_id', 'verifications' => 'user_id', 'signalements' => 'user_id'] as $t => $c) { $o[$t] = array_map(static function ($l) { unset($l['agent_id'], $l['decide_par'], $l['cle']); return $l; }, Db::lignes("SELECT * FROM {{$t}} WHERE $c=%d", $uid)); }
        $o['fichiers'] = Db::lignes('SELECT id,usage_type,nom,taille,etat,cree_le FROM {fichiers} WHERE user_id=%d', $uid); return $o;
    }
}

/** Tâches de fond, lancées chaque minute par le planificateur de Windows, sans dépendre des visites. */
final class Taches {
    static function liste(): array {
        return ['courriels' => ['Envoi des courriels', 60, static fn() => Avis::expedier()], 'antivirus' => ['Analyse des pièces', 60, static fn() => Fichiers::analyser()],
            'echeances' => ['Fin des devis, appels et badges', 300, static fn() => self::echeances()], 'menage' => ['Ménage technique', 3600, static fn() => self::menage()],
            'source' => ['Fiches Annuaire France Gratuit', 3600, static fn() => Sources::synchroniser()],
            'api' => ['Contrôle des API', 60, static fn() => class_exists('PME_API_Manager') ? self::api() : 'Extension absente']];
    }
    private static function api(): string { \PME_API_Manager::run(); return 'Registre contrôlé'; }
    static function echeances(): string {
        $t = Temps::sql(); $d = Db::exec("UPDATE {devis} SET etat='expiree', version=version+1 WHERE etat='envoyee' AND expire_le<=%s", $t); $a = Db::exec("UPDATE {appels} SET etat='clos', version=version+1 WHERE etat='publie' AND limite_le<=%s", $t); $b = 0;
        foreach (Db::lignes("SELECT id FROM {entreprises} WHERE badge='verifie' AND badge_fin<=%s", Temps::sql(30 * 86400)) as $e) { if (Db::exec("UPDATE {entreprises} SET badge='a_renouveler' WHERE id=%d AND badge='verifie'", $e['id'])) { $b++; foreach (Entreprises::membres((int) $e['id']) as $u) { Avis::envoyer($u, 'verification', 'Le badge de votre entreprise arrive à échéance : pensez à le renouveler.', '/mon-dossier/', 'fin|' . $e['id'] . '|' . gmdate('Ym'), true); } } }
        foreach (Db::lignes("SELECT id FROM {entreprises} WHERE badge='a_renouveler' AND badge_fin<=%s", Temps::sql(-30 * 86400)) as $e) { Entreprises::retirerBadge((int) $e['id'], 'Vérification non renouvelée.'); }
        return "$d devis, $a appel(s), $b badge(s)";
    }
    /** Données purement techniques seulement. Aucune durée de conservation métier n'est appliquée tant qu'elle n'est pas validée. */
    static function menage(): string {
        $n = Db::exec('DELETE FROM {freins} WHERE fin<%d', time() - 86400) + Db::exec('DELETE FROM {sessions} WHERE expire<%d', time()) + Db::exec('DELETE FROM {idempotence} WHERE cree_le<%d', time() - 86400) + Db::exec('DELETE FROM {jetons} WHERE expire_le<%s', Temps::sql(-7 * 86400)) + Db::exec('DELETE FROM {inscriptions} WHERE expire_le<%s', Temps::sql()) + Db::exec('DELETE FROM {adresses} WHERE expire_le<%s', Temps::sql());
        foreach (Db::lignes("SELECT id FROM {fichiers} WHERE usage_id=0 AND etat<>'efface' AND cree_le<%s LIMIT 100", Temps::sql(-86400)) as $f) { Fichiers::effacer((int) $f['id']); $n++; } return "$n élément(s)";
    }
    /** Un verrou MySQL par tâche : un passage trop long n'est jamais doublé. */
    static function lancer(string $une = ''): array {
        $o = [];
        foreach (self::liste() as $nom => [, $delai, $f]) {
            if ($une !== '' && $une !== $nom) { continue; }
            $l = Db::ligne('SELECT * FROM {taches} WHERE nom=%s', $nom); if ($une === '' && $l && $l['debut'] && strtotime($l['debut'] . ' UTC') > time() - $delai + 5) { continue; }
            $v = substr('pme_' . DB_NAME . '_' . $nom, 0, 64); if (!Db::n('SELECT GET_LOCK(%s,0)', $v)) { $o[$nom] = 'déjà en cours'; continue; }
            Db::exec('INSERT INTO {taches} (nom,debut) VALUES (%s,%s) ON DUPLICATE KEY UPDATE debut=VALUES(debut)', $nom, Temps::sql());
            try { $b = $f(); Db::exec("UPDATE {taches} SET succes=%s, echecs=0, bilan=%s WHERE nom=%s", Temps::sql(), $b, $nom); $o[$nom] = $b; }
            catch (\Throwable $e) { $c = preg_match('/^[a-z_0-9]+$/', $e->getMessage()) ? $e->getMessage() : get_class($e); error_log("PME tâche $nom : " . $e->getMessage()); Db::exec("UPDATE {taches} SET echec=%s, echecs=echecs+1, bilan=%s WHERE nom=%s", Temps::sql(), "Échec ($c)", $nom); $o[$nom] = "ÉCHEC $c"; }
            finally { Db::val('SELECT RELEASE_LOCK(%s)', $v); }
        } return $o;
    }
}
