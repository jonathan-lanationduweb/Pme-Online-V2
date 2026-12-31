<?php
declare(strict_types=1);
namespace PME;

/** Pagination et textes communs. */
final class Liste {
    static function page(string $select, string $corps, array $args, int $page, int $par = 20, string $ordre = 'id DESC'): array {
        $total = Db::n("SELECT COUNT(*) $corps", ...$args); $page = max(1, min($page, max(1, (int) ceil($total / $par))));
        return ['elements' => Db::lignes("SELECT $select $corps ORDER BY $ordre LIMIT %d OFFSET %d", ...[...$args, $par, ($page - 1) * $par]), 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / $par))];
    }
    static function secteurs(): array { return Db::lignes('SELECT id,code,nom FROM {secteurs} WHERE actif=1 ORDER BY position,nom'); }
    static function comme(string $q): string { global $wpdb; return '%' . $wpdb->esc_like($q) . '%'; }
}

final class Reseau {
    static function publier(string $texte, ?int $parent): int {
        $e = Membre::verifiee(); $uid = get_current_user_id(); Frein::compter("publier|$uid", 20, 3600);
        if ($parent) {
            $p = Db::ligne("SELECT * FROM {publications} WHERE id=%d AND etat='publie' AND parent_id IS NULL", $parent) ?? throw Refus::absent('Publication introuvable.');
            if (self::bloques($uid, (int) $p['user_id'])) { throw Refus::absent('Publication introuvable.'); }
        }
        $id = Db::inserer('publications', ['parent_id' => $parent, 'user_id' => $uid, 'entreprise_id' => $e['id'], 'texte' => $texte, 'cree_le' => Temps::sql()]);
        if ($parent && (int) $p['user_id'] !== $uid) { Avis::envoyer((int) $p['user_id'], 'reseau', 'Nouveau commentaire sur votre publication.', "/reseau/?pub=$parent#publication", "com|$id"); }
        return $id;
    }
    static function modifier(int $id, string $texte): void {
        $uid = Membre::actif(); Membre::verifiee();
        Db::tx(static function () use ($id, $texte, $uid) {
            $p = Db::ligne("SELECT * FROM {publications} WHERE id=%d AND user_id=%d AND etat='publie' FOR UPDATE", $id, $uid) ?? throw Refus::absent();
            Db::inserer('revisions', ['objet' => 'publication', 'objet_id' => $id, 'user_id' => $uid, 'texte' => $p['texte'], 'cree_le' => Temps::sql()]);
            Db::modifier('publications', ['texte' => $texte, 'modifie_le' => Temps::sql()], ['id' => $id]);
        });
    }
    static function supprimer(int $id): void { if (Db::exec("UPDATE {publications} SET etat='supprime' WHERE id=%d AND user_id=%d AND etat='publie'", $id, Membre::actif()) !== 1) { throw Refus::absent(); } }
    /** $vue « suivis » : mes publications, celles de mes relations et des entreprises que je suis. $seule : une publication précise. */
    static function fil(int $page, ?int $parent = null, string $vue = '', int $seule = 0): array {
        $uid = Membre::actif();
        if ($parent && !Db::n("SELECT COUNT(*) FROM {publications} WHERE id=%d AND etat='publie'", $parent)) { throw Refus::absent(); }
        $r = Liste::page("p.*, (SELECT COUNT(*) FROM {publications} c WHERE c.parent_id=p.id AND c.etat='publie') commentaires", "FROM {publications} p JOIN {entreprises} e ON e.id=p.entreprise_id AND e.etat='active' WHERE p.etat='publie' AND " . ($parent ? 'p.parent_id=' . $parent : 'p.parent_id IS NULL') . ($seule ? ' AND p.id=' . $seule : '') . ($vue === 'suivis' ? " AND (p.user_id=$uid OR p.entreprise_id IN (SELECT entreprise_id FROM {suivis} WHERE user_id=$uid) OR EXISTS (SELECT 1 FROM {relations} r WHERE r.etat='acceptee' AND r.petit_id=LEAST(p.user_id,$uid) AND r.grand_id=GREATEST(p.user_id,$uid)))" : '') . ' AND NOT EXISTS (SELECT 1 FROM {blocages} b WHERE (b.user_id=%d AND b.bloque_id=p.user_id) OR (b.bloque_id=%d AND b.user_id=p.user_id))', [$uid, $uid], $page, 20, 'p.id DESC');
        $a = Membre::auteurs(array_column($r['elements'], 'user_id'));
        $r['elements'] = array_map(static fn($p) => ['id' => (int) $p['id'], 'texte' => $p['texte'], 'auteur' => $a[(int) $p['user_id']] ?? null, 'cree_le' => Temps::iso($p['cree_le']), 'modifiee' => (bool) $p['modifie_le'], 'a_moi' => (int) $p['user_id'] === $uid, 'commentaires' => (int) $p['commentaires']], $r['elements']);
        return $r;
    }
    /** Jours d'attente avant de solliciter de nouveau une personne qui a refusé. */
    const DELAI_INVITATION = 30;
    static function bloques(int $a, int $b): bool { return Db::n('SELECT COUNT(*) FROM {blocages} WHERE (user_id=%d AND bloque_id=%d) OR (user_id=%d AND bloque_id=%d)', $a, $b, $b, $a) > 0; }
    static function bloquer(int $autre, bool $oui): void {
        $uid = Membre::actif(); if ($autre === $uid || !Membre::charger($autre)) { throw Refus::absent('Membre introuvable.'); }
        if (!$oui) { Db::exec('DELETE FROM {blocages} WHERE user_id=%d AND bloque_id=%d', $uid, $autre); return; }
        Db::tx(static function () use ($uid, $autre) {
            Db::exec('INSERT IGNORE INTO {blocages} VALUES (%d,%d,%s)', $uid, $autre, Temps::sql());
            // Bloquer n'efface pas un refus, et clôt une invitation en attente : bloquer puis débloquer ne contourne pas le délai.
            Db::exec("DELETE FROM {relations} WHERE petit_id=%d AND grand_id=%d AND etat='acceptee'", min($uid, $autre), max($uid, $autre));
            Db::exec("UPDATE {relations} SET etat='refusee', repondu_le=%s WHERE petit_id=%d AND grand_id=%d AND etat='invitee'", Temps::sql(), min($uid, $autre), max($uid, $autre));
        });
    }
    static function inviter(int $autre): void {
        $uid = Membre::actif(); $m = Membre::charger($autre);
        if ($autre === $uid || !$m || $m['etat'] !== 'actif' || self::bloques($uid, $autre)) { throw Refus::absent('Membre introuvable.'); }
        Frein::compter("inviter|$uid", 30, 86400);
        Db::tx(static function () use ($uid, $autre) {
            $p = min($uid, $autre); $g = max($uid, $autre); $n = Temps::sql();
            // « ON DUPLICATE » verrouille la ligne en écriture d'emblée : deux demandes simultanées attendent au lieu de s'interbloquer.
            if (Db::exec('INSERT INTO {relations} (petit_id,grand_id,demandeur_id,cree_le) VALUES (%d,%d,%d,%s) ON DUPLICATE KEY UPDATE id=id', $p, $g, $uid, $n) !== 1) {
                $r = Db::ligne('SELECT * FROM {relations} WHERE petit_id=%d AND grand_id=%d FOR UPDATE', $p, $g);
                if (!$r || $r['etat'] !== 'refusee') { throw Refus::conflit('Une invitation existe déjà entre vous.'); }
                // Un refus n'est pas un blocage. La personne qui a refusé peut inviter quand elle veut ; l'autre attend.
                $fin = (int) strtotime($r['repondu_le'] . ' UTC') + self::DELAI_INVITATION * 86400;
                if ((int) $r['demandeur_id'] === $uid && $fin > time()) { throw new Refus('invitation_delai', "Votre invitation n'a pas été acceptée. Vous pourrez en envoyer une nouvelle à partir du " . wp_date('d/m/Y', $fin + 86399) . '.', 409); }
                Db::modifier('relations', ['etat' => 'invitee', 'demandeur_id' => $uid, 'cree_le' => $n, 'repondu_le' => null], ['id' => $r['id']]);
            }
            Avis::envoyer($autre, 'reseau', 'Vous avez reçu une invitation.', '/reseau/#relations', "inv|$uid|$autre|" . microtime());
        });
    }
    static function repondre(int $autre, bool $oui): void {
        $uid = Membre::actif();
        if (Db::exec("UPDATE {relations} SET etat=%s, repondu_le=%s WHERE petit_id=%d AND grand_id=%d AND demandeur_id=%d AND etat='invitee'", $oui ? 'acceptee' : 'refusee', Temps::sql(), min($uid, $autre), max($uid, $autre), $autre) !== 1) { throw Refus::absent('Invitation introuvable.'); }
        if ($oui) { Avis::envoyer($autre, 'reseau', 'Votre invitation est acceptée.', '/reseau/#relations', "invok|$uid|$autre|" . microtime()); }
    }
    static function relations(): array {
        $uid = Membre::actif(); $l = Db::lignes("SELECT * FROM {relations} WHERE (petit_id=%d OR grand_id=%d) AND etat<>'refusee' ORDER BY id DESC LIMIT 200", $uid, $uid);
        $autre = static fn($r) => (int) ($r['petit_id'] == $uid ? $r['grand_id'] : $r['petit_id']); $a = Membre::auteurs(array_map($autre, $l));
        return array_map(static fn($r) => ['membre' => $a[$autre($r)] ?? null, 'etat' => $r['etat'], 'recue' => (int) $r['demandeur_id'] !== $uid], $l);
    }
    /** Retirer une relation, ou reprendre une invitation. Une invitation reprise compte comme refusée : la renvoyer aussitôt contournerait le délai. */
    static function retirer(int $autre): void {
        $uid = Membre::actif(); $p = min($uid, $autre); $g = max($uid, $autre);
        if (Db::exec("DELETE FROM {relations} WHERE petit_id=%d AND grand_id=%d AND etat='acceptee'", $p, $g) === 1) { return; }
        if (Db::exec("UPDATE {relations} SET etat='refusee', repondu_le=%s WHERE petit_id=%d AND grand_id=%d AND etat='invitee' AND demandeur_id=%d", Temps::sql(), $p, $g, $uid) !== 1) { throw Refus::absent('Relation introuvable.'); }
    }
    static function mesBlocages(): array { $l = Db::lignes('SELECT bloque_id, cree_le FROM {blocages} WHERE user_id=%d ORDER BY cree_le DESC LIMIT 200', Membre::connecte()); $a = Membre::auteurs(array_column($l, 'bloque_id')); return array_map(static fn($b) => ['membre' => $a[(int) $b['bloque_id']] ?? null, 'cree_le' => Temps::iso($b['cree_le'])], $l); }
    /** Personnes visibles d'entreprises vérifiées du même métier ou du même département. Jamais une personne bloquée ou déjà sollicitée. */
    static function suggestions(): array {
        $uid = Membre::actif(); $e = Membre::entreprise($uid); if (!$e) { return []; }
        $l = array_column(Db::lignes("SELECT m.user_id FROM {membres} m JOIN {rattachements} t ON t.user_id=m.user_id AND t.etat='actif' JOIN {entreprises} e ON e.id=t.entreprise_id AND " . Entreprises::VERIFIEE . " WHERE m.visible=1 AND m.etat='actif' AND e.id<>%d AND (e.secteur_id=%d OR (%s<>'' AND LEFT(e.code_postal,2)=%s))
            AND NOT EXISTS (SELECT 1 FROM {blocages} b WHERE (b.user_id=%d AND b.bloque_id=m.user_id) OR (b.bloque_id=%d AND b.user_id=m.user_id)) AND NOT EXISTS (SELECT 1 FROM {relations} r WHERE r.petit_id=LEAST(m.user_id,%d) AND r.grand_id=GREATEST(m.user_id,%d)) ORDER BY m.user_id DESC LIMIT 6",
            $e['id'], (int) $e['secteur_id'], substr($e['code_postal'], 0, 2), substr($e['code_postal'], 0, 2), $uid, $uid, $uid, $uid), 'user_id');
        return array_values(Membre::auteurs($l));
    }
    static function suivi(int $entreprise): bool { return ($u = get_current_user_id()) && Db::n('SELECT COUNT(*) FROM {suivis} WHERE user_id=%d AND entreprise_id=%d', $u, $entreprise) > 0; }
    static function suivre(int $entreprise, bool $oui): void {
        $uid = Membre::actif();
        if (!$oui) { Db::exec('DELETE FROM {suivis} WHERE user_id=%d AND entreprise_id=%d', $uid, $entreprise); return; }
        if (!Db::n('SELECT COUNT(*) FROM {entreprises} e WHERE e.id=%d AND ' . Entreprises::PUBLIEE, $entreprise)) { throw Refus::absent('Entreprise introuvable.'); }
        Db::exec('INSERT IGNORE INTO {suivis} VALUES (%d,%d,%s)', $uid, $entreprise, Temps::sql());
    }
}

final class Messagerie {
    /** Lu sous verrou : une suspension prononcée au même instant attend, ou bien elle est vue ici. */
    private static function joignables(int $uid, int $autre): void {
        $l = array_column(Db::lignes('SELECT user_id, etat FROM {membres} WHERE user_id IN (%d,%d) ORDER BY user_id FOR SHARE', $uid, $autre), 'etat', 'user_id');
        if (($l[$uid] ?? '') !== 'actif') { throw Refus::interdit('Votre compte ne permet pas cette action pour le moment.'); }
        if (($l[$autre] ?? '') !== 'actif') { throw new Refus('destinataire_indisponible', 'Ce membre ne peut pas recevoir de message.', 409); }
    }
    private static function mienne(int $id, int $uid, bool $verrou = false): array { return Db::ligne('SELECT * FROM {conversations} WHERE id=%d AND %d IN (petit_id,grand_id)' . ($verrou ? ' FOR UPDATE' : ''), $id, $uid) ?? throw Refus::absent('Conversation introuvable.'); }
    static function autre(array $c, int $uid): int { return (int) ($c['petit_id'] == $uid ? $c['grand_id'] : $c['petit_id']); }
    /** Premier contact : un seul message, tant que la personne n'a pas accepté. */
    static function ouvrir(int $autre, string $texte): int {
        $uid = Membre::actif(); $absent = Refus::absent('Ce membre ne peut pas recevoir de message.');
        if ($autre === $uid || (Membre::charger($autre)['etat'] ?? '') !== 'actif' || !Membre::badge(Membre::entreprise($autre)) || Reseau::bloques($uid, $autre)) { throw $absent; }
        Frein::compter("ouvrir|$uid", 20, 86400);
        return Db::tx(static function () use ($uid, $autre, $texte) {
            self::joignables($uid, $autre); $lies = Db::n("SELECT COUNT(*) FROM {relations} WHERE petit_id=%d AND grand_id=%d AND etat='acceptee'", min($uid, $autre), max($uid, $autre)) > 0;
            if (Db::exec('INSERT IGNORE INTO {conversations} (petit_id,grand_id,ouvert_par,etat,cree_le,actif_le) VALUES (%d,%d,%d,%s,%s,%s)', min($uid, $autre), max($uid, $autre), $uid, $lies ? 'ouverte' : 'demande', Temps::sql(), Temps::sql()) !== 1) { throw Refus::conflit('Une conversation existe déjà avec ce membre.'); }
            $id = Db::n('SELECT id FROM {conversations} WHERE petit_id=%d AND grand_id=%d', min($uid, $autre), max($uid, $autre));
            Db::inserer('messages', ['conversation_id' => $id, 'user_id' => $uid, 'texte' => $texte, 'cree_le' => Temps::sql()]);
            Avis::envoyer($autre, 'message', 'Vous avez reçu un message.', "/messages/?c=$id", "conv|$id"); return $id;
        });
    }
    /** Numéro de la conversation déjà ouverte avec cette personne, ou 0. */
    static function avec(int $autre): int { $u = Membre::actif(); return Db::n('SELECT id FROM {conversations} WHERE petit_id=%d AND grand_id=%d', min($u, $autre), max($u, $autre)); }
    static function envoyer(int $id, string $texte, int $fichier = 0): int {
        $uid = Membre::actif(); Frein::compter("message|$uid", 60, 600);
        return Db::tx(static function () use ($id, $uid, $texte, $fichier) {
            $c = self::mienne($id, $uid, true); $autre = self::autre($c, $uid);
            if (Reseau::bloques($uid, $autre) || $c['etat'] !== 'ouverte') { throw new Refus('conversation_fermee', $c['etat'] === 'demande' ? 'Attendez que la demande soit acceptée.' : 'Cette conversation est fermée.', 409); }
            self::joignables($uid, $autre);
            // Un avis par message. Un seul courriel par jour tant que la conversation n'est pas lue.
            $deja = Db::n('SELECT COUNT(*) FROM {messages} WHERE conversation_id=%d AND user_id=%d AND id>%d AND cree_le>=%s', $id, $uid, (int) ($c['petit_id'] == $autre ? $c['petit_lu'] : $c['grand_lu']), gmdate('Y-m-d 00:00:00'));
            $m = Db::inserer('messages', ['conversation_id' => $id, 'user_id' => $uid, 'texte' => $texte, 'fichier_id' => $fichier, 'cree_le' => Temps::sql()]);
            if ($fichier) { Fichiers::joindre($fichier, 'message', $m, $uid); }
            Db::modifier('conversations', ['actif_le' => Temps::sql()], ['id' => $id]);
            Avis::envoyer($autre, 'message', 'Vous avez reçu un message.', "/messages/?c=$id", "msg|$m", false, !$deja); return $m;
        });
    }
    static function decider(int $id, bool $oui): void {
        $uid = Membre::actif(); self::mienne($id, $uid);
        if (Db::exec("UPDATE {conversations} SET etat=%s WHERE id=%d AND etat='demande' AND ouvert_par<>%d", $oui ? 'ouverte' : 'refusee', $id, $uid) !== 1) { throw Refus::conflit(); }
    }
    static function liste(int $page): array {
        $uid = Membre::actif();
        $r = Liste::page('c.*, (SELECT COUNT(*) FROM {messages} m WHERE m.conversation_id=c.id AND m.user_id<>' . $uid . ' AND m.id>IF(c.petit_id=' . $uid . ',c.petit_lu,c.grand_lu)) non_lus', 'FROM {conversations} c WHERE %d IN (c.petit_id,c.grand_id)', [$uid], $page, 30, 'c.actif_le DESC, c.id DESC');
        $a = Membre::auteurs(array_map(static fn($c) => self::autre($c, $uid), $r['elements']));
        $r['elements'] = array_map(static fn($c) => ['id' => (int) $c['id'], 'avec' => $a[self::autre($c, $uid)] ?? null, 'etat' => $c['etat'], 'recue' => (int) $c['ouvert_par'] !== $uid, 'non_lus' => (int) $c['non_lus'], 'actif_le' => Temps::iso($c['actif_le'])], $r['elements']);
        return $r;
    }
    /** Lecture par curseur : les messages après $apres, les 50 d'avant $avant, ou les 50 derniers. */
    static function lire(int $id, int $apres = 0, int $avant = 0): array {
        $uid = Membre::actif(); $c = self::mienne($id, $uid);
        $l = $apres ? Db::lignes('SELECT * FROM {messages} WHERE conversation_id=%d AND id>%d ORDER BY id LIMIT 100', $id, $apres) : array_reverse(Db::lignes('SELECT * FROM {messages} WHERE conversation_id=%d' . ($avant ? ' AND id<' . $avant : '') . ' ORDER BY id DESC LIMIT 50', $id));
        if ($l) { $col = $c['petit_id'] == $uid ? 'petit_lu' : 'grand_lu'; Db::exec("UPDATE {conversations} SET $col=GREATEST($col,%d) WHERE id=%d", end($l)['id'], $id); }
        $autre = self::autre($c, $uid);
        return ['etat' => $c['etat'], 'recue' => (int) $c['ouvert_par'] !== $uid, 'avec' => Membre::auteurs([$autre])[$autre] ?? null, 'plus' => !$apres && $l && Db::n('SELECT COUNT(*) FROM {messages} WHERE conversation_id=%d AND id<%d', $id, $l[0]['id']) > 0, 'messages' => array_map(static fn($m) => ['id' => (int) $m['id'], 'a_moi' => (int) $m['user_id'] === $uid, 'texte' => $m['etat'] === 'publie' ? $m['texte'] : null, 'etat' => $m['etat'], 'fichier_id' => $m['etat'] === 'publie' ? (int) $m['fichier_id'] : 0, 'cree_le' => Temps::iso($m['cree_le'])], $l)];
    }
}

final class Forum {
    static function titre(int $id): string { return (string) (Db::val("SELECT titre FROM {sujets} WHERE id=%d AND etat='publie'", $id) ?? throw Refus::absent('Sujet introuvable.')); }
    static function categories(): array { return Db::lignes("SELECT c.id,c.code,c.nom,c.description,(SELECT COUNT(*) FROM {sujets} s WHERE s.categorie_id=c.id AND s.etat='publie') sujets FROM {categories} c WHERE c.actif=1 ORDER BY c.position,c.nom"); }
    /** Catégories avec leurs réponses et leur dernier sujet actif, pour l'accueil du forum. */
    static function index(): array {
        $d = []; foreach (Db::lignes("SELECT s.categorie_id c, COUNT(*) n, SUM(s.reponses) r, CAST(SUBSTRING_INDEX(GROUP_CONCAT(s.id ORDER BY s.actif_le DESC, s.id DESC),',',1) AS UNSIGNED) der FROM {sujets} s WHERE s.etat='publie' GROUP BY s.categorie_id") as $x) { $d[(int) $x['c']] = $x; }
        $t = []; if ($d) { foreach (Db::lignes('SELECT id,titre,actif_le FROM {sujets} WHERE id IN (' . implode(',', array_map('intval', array_column($d, 'der'))) . ')') as $x) { $t[(int) $x['id']] = ['id' => (int) $x['id'], 'titre' => $x['titre'], 'actif_le' => Temps::iso($x['actif_le'])]; } }
        return array_map(static fn($c) => $c + ['reponses' => (int) ($d[(int) $c['id']]['r'] ?? 0), 'dernier' => $t[(int) ($d[(int) $c['id']]['der'] ?? 0)] ?? null], self::categories());
    }
    static function creer(int $categorie, string $titre, string $texte): int {
        Membre::verifiee(); $uid = get_current_user_id(); Frein::compter("sujet|$uid", 10, 3600);
        if (!Db::n('SELECT COUNT(*) FROM {categories} WHERE id=%d AND actif=1', $categorie)) { throw new Refus('categorie', 'Catégorie non reconnue.'); }
        return Db::inserer('sujets', ['categorie_id' => $categorie, 'user_id' => $uid, 'titre' => $titre, 'texte' => $texte, 'cree_le' => Temps::sql(), 'actif_le' => Temps::sql()]);
    }
    static function repondre(int $sujet, string $texte): int {
        Membre::verifiee(); $uid = get_current_user_id(); Frein::compter("reponse|$uid", 40, 3600);
        return Db::tx(static function () use ($sujet, $texte, $uid) {
            $s = Db::ligne("SELECT * FROM {sujets} WHERE id=%d AND etat='publie' FOR UPDATE", $sujet) ?? throw Refus::absent('Sujet introuvable.');
            if ($s['verrouille']) { throw new Refus('verrouille', 'Ce sujet est fermé aux réponses.', 409); }
            $id = Db::inserer('reponses', ['sujet_id' => $sujet, 'user_id' => $uid, 'texte' => $texte, 'cree_le' => Temps::sql()]); self::compter($sujet, true);
            if ((int) $s['user_id'] !== $uid) { Avis::envoyer((int) $s['user_id'], 'forum', 'Nouvelle réponse à votre sujet.', "/forum/$sujet/", "rep|$id"); } return $id;
        });
    }
    static function compter(int $sujet, bool $actif = false): void { Db::exec("UPDATE {sujets} SET reponses=(SELECT COUNT(*) FROM {reponses} WHERE sujet_id=%d AND etat='publie')" . ($actif ? ", actif_le='" . Temps::sql() . "'" : '') . ' WHERE id=%d', $sujet, $sujet); }
    static function modifier(string $objet, int $id, string $texte): void {
        $t = ['sujet' => 'sujets', 'reponse' => 'reponses'][$objet]; $uid = Membre::actif(); Membre::verifiee(); if ($objet === 'reponse' && mb_strlen($texte) > 5000) { throw new Refus('champ_invalide', 'Texte : trop long (5000 caractères au plus).'); }
        Db::tx(static function () use ($objet, $t, $id, $texte, $uid) {
            $o = Db::ligne("SELECT * FROM {{$t}} WHERE id=%d AND user_id=%d AND etat='publie' FOR UPDATE", $id, $uid) ?? throw Refus::absent();
            Db::inserer('revisions', ['objet' => $objet, 'objet_id' => $id, 'user_id' => $uid, 'texte' => $o['texte'], 'cree_le' => Temps::sql()]);
            Db::modifier($t, ['texte' => $texte, 'modifie_le' => Temps::sql()], ['id' => $id]);
        });
    }
    /** Un sujet auquel d'autres ont répondu reste en ligne. */
    static function supprimable(int $id, int $uid): bool { return !Db::n("SELECT COUNT(*) FROM {reponses} WHERE sujet_id=%d AND user_id<>%d AND etat='publie'", $id, $uid); }
    static function supprimer(string $objet, int $id): void {
        $t = ['sujet' => 'sujets', 'reponse' => 'reponses'][$objet]; $uid = Membre::actif();
        if ($objet === 'sujet' && !self::supprimable($id, $uid)) { throw Refus::conflit("Ce sujet a déjà des réponses : il ne peut plus être supprimé."); }
        if (Db::exec("UPDATE {{$t}} SET etat='supprime' WHERE id=%d AND user_id=%d AND etat='publie'", $id, $uid) !== 1) { throw Refus::absent(); }
        if ($objet === 'reponse') { self::compter(Db::n('SELECT sujet_id FROM {reponses} WHERE id=%d', $id)); }
    }
    static function solution(int $sujet, int $reponse): void {
        $uid = Membre::actif();
        if ($reponse && !Db::n("SELECT COUNT(*) FROM {reponses} WHERE id=%d AND sujet_id=%d AND etat='publie'", $reponse, $sujet)) { throw Refus::absent('Réponse introuvable.'); }
        if (!Db::n("SELECT COUNT(*) FROM {sujets} WHERE id=%d AND user_id=%d AND etat='publie'", $sujet, $uid)) { throw Refus::absent('Sujet introuvable.'); }
        Db::modifier('sujets', ['solution_id' => $reponse], ['id' => $sujet]);
    }
    static function reglage(int $sujet, string $champ, bool $oui): void {
        if (!in_array($champ, ['verrouille', 'epingle'], true)) { throw Refus::interdit(); }
        if (Db::modifier('sujets', [$champ => (int) $oui], ['id' => $sujet]) !== 1) { throw Refus::conflit(); } Journal::noter('sujet_' . $champ, 'sujet', $sujet, '', ['actif' => $oui]);
    }
    static function liste(int $page, int $categorie = 0, string $q = '', string $filtre = ''): array {
        $ou = "s.etat='publie' AND c.actif=1"; $a = [];
        if ($categorie) { $ou .= ' AND s.categorie_id=%d'; $a[] = $categorie; }
        if ($q !== '') { $ou .= ' AND (s.titre LIKE %s OR s.texte LIKE %s)'; array_push($a, Liste::comme($q), Liste::comme($q)); }
        $ou .= ['sans-reponse' => ' AND s.reponses=0', 'resolus' => ' AND s.solution_id>0'][$filtre] ?? '';
        $r = Liste::page('s.*, c.nom categorie', "FROM {sujets} s JOIN {categories} c ON c.id=s.categorie_id WHERE $ou", $a, $page, 20, 's.epingle DESC, s.actif_le DESC, s.id DESC');
        $au = Membre::auteurs(array_column($r['elements'], 'user_id')); $r['elements'] = array_map(static fn($s) => self::vue($s, $au), $r['elements']); return $r;
    }
    private static function vue(array $s, array $au): array { return ['id' => (int) $s['id'], 'titre' => $s['titre'], 'extrait' => wp_html_excerpt($s['texte'], 200), 'categorie' => $s['categorie'] ?? null, 'categorie_id' => (int) $s['categorie_id'], 'modifiee' => (bool) $s['modifie_le'], 'a_moi' => get_current_user_id() && (int) $s['user_id'] === get_current_user_id(), 'auteur' => $au[(int) $s['user_id']] ?? null, 'reponses' => (int) $s['reponses'], 'resolu' => (int) $s['solution_id'] > 0, 'epingle' => (bool) $s['epingle'], 'verrouille' => (bool) $s['verrouille'], 'cree_le' => Temps::iso($s['cree_le']), 'actif_le' => Temps::iso($s['actif_le'])]; }
    static function lire(int $id, int $page): array {
        $s = Db::ligne("SELECT s.*, c.nom categorie FROM {sujets} s JOIN {categories} c ON c.id=s.categorie_id WHERE s.id=%d AND s.etat='publie'", $id) ?? throw Refus::absent('Sujet introuvable.');
        $r = Liste::page('*', 'FROM {reponses} WHERE sujet_id=%d', [$id], $page, 30, 'id'); $au = Membre::auteurs([(int) $s['user_id'], ...array_column($r['elements'], 'user_id')]);
        $r['elements'] = array_map(static fn($x) => ['id' => (int) $x['id'], 'etat' => $x['etat'], 'texte' => $x['etat'] === 'publie' ? $x['texte'] : null, 'auteur' => $x['etat'] === 'publie' ? $au[(int) $x['user_id']] ?? null : null, 'solution' => $x['etat'] === 'publie' && $x['id'] == $s['solution_id'], 'cree_le' => Temps::iso($x['cree_le']), 'modifiee' => (bool) $x['modifie_le'], 'a_moi' => $x['etat'] === 'publie' && get_current_user_id() && (int) $x['user_id'] === get_current_user_id()], $r['elements']);
        return ['sujet' => self::vue($s, $au) + ['texte' => $s['texte']], 'reponses' => $r];
    }
}

/** Devis : visible du demandeur et des entreprises sollicitées, jamais de l'équipe (règle Q-07). */
final class Devis {
    const MAX = 5, JOURS = 30;
    const CHAMPS = ['titre' => ['requis' => true, 'min' => 5], 'besoin' => ['type' => 'long', 'requis' => true, 'min' => 20, 'max' => 5000], 'secteur_id' => ['type' => 'entier', 'min' => 1, 'defaut' => null, 'nom' => 'secteur'], 'lieu' => ['max' => 120, 'defaut' => ''], 'budget' => ['max' => 80, 'defaut' => ''], 'echeance' => ['type' => 'date', 'defaut' => null, 'nom' => 'échéance']];
    private static function mien(int $id, bool $verrou = false): array { return Db::ligne('SELECT * FROM {devis} WHERE id=%d AND user_id=%d' . ($verrou ? ' FOR UPDATE' : ''), $id, Membre::actif()) ?? throw Refus::absent('Demande introuvable.'); }
    static function creer(array $d, int $fichier = 0): int {
        $uid = Membre::actif(); Frein::compter("devis|$uid", 20, 86400);
        return Db::tx(static function () use ($d, $fichier, $uid) { $id = Db::inserer('devis', $d + ['user_id' => $uid, 'fichier_id' => $fichier, 'cree_le' => Temps::sql()]); if ($fichier) { Fichiers::joindre($fichier, 'devis', $id, $uid); } return $id; });
    }
    static function modifier(int $id, int $version, array $d): void { self::mien($id); if (Db::modifier('devis', $d + ['version' => $version + 1], ['id' => $id, 'version' => $version, 'etat' => 'brouillon']) !== 1) { throw Refus::conflit(); } }
    static function envoyer(int $id, array $entreprises): void {
        $entreprises = array_values(array_unique($entreprises)); if (!$entreprises || count($entreprises) > self::MAX) { throw new Refus('destinataires', 'Choisissez de 1 à ' . self::MAX . ' entreprises.'); }
        Db::tx(static function () use ($id, $entreprises) {
            self::mien($id, true); $moi = (int) (Membre::entreprise(get_current_user_id())['id'] ?? 0);
            foreach ($entreprises as $e) {
                if ($e === $moi || !Db::n('SELECT COUNT(*) FROM {entreprises} e WHERE e.id=%d AND ' . Entreprises::VERIFIEE, $e)) { throw new Refus('destinataires', 'Une des entreprises choisies ne peut pas recevoir de demande.'); }
                Db::inserer('devis_reponses', ['devis_id' => $id, 'entreprise_id' => $e, 'message' => '']);
            }
            if (Db::exec("UPDATE {devis} SET etat='envoyee', envoye_le=%s, expire_le=%s, version=version+1 WHERE id=%d AND etat='brouillon'", Temps::sql(), Temps::sql(self::JOURS * 86400), $id) !== 1) { throw Refus::conflit(); }
            foreach ($entreprises as $e) { foreach (Entreprises::membres($e) as $u) { Avis::envoyer($u, 'devis', 'Vous avez reçu une demande de devis.', "/mes-devis/?id=$id", "dev|$id"); } }
        });
    }
    static function repondre(int $id, bool $oui, ?int $montant, string $delai, string $message, int $fichier = 0): void {
        $e = Membre::verifiee(); $uid = get_current_user_id();
        Db::tx(static function () use ($id, $oui, $montant, $delai, $message, $fichier, $e, $uid) {
            $d = Db::ligne("SELECT * FROM {devis} WHERE id=%d AND etat<>'brouillon' FOR UPDATE", $id); $r = Db::ligne('SELECT * FROM {devis_reponses} WHERE devis_id=%d AND entreprise_id=%d FOR UPDATE', $id, $e['id']);
            if (!$d || !$r) { throw Refus::absent('Demande introuvable.'); }
            if ($d['etat'] !== 'envoyee' || $d['expire_le'] <= Temps::sql() || $r['etat'] !== 'en_attente') { throw Refus::conflit("Cette demande n'attend plus de réponse."); }
            if ($oui && ($montant === null || $message === '')) { throw new Refus('champ_requis', 'Indiquez un montant et un message.'); }
            Db::modifier('devis_reponses', ['etat' => $oui ? 'repondue' : 'declinee', 'montant' => $oui ? $montant : null, 'delai' => $delai, 'message' => $message, 'fichier_id' => $fichier, 'repondu_par' => $uid, 'repondu_le' => Temps::sql()], ['id' => $r['id']]);
            if ($fichier) { Fichiers::joindre($fichier, 'devis_reponse', (int) $r['id'], $uid); }
            Avis::envoyer((int) $d['user_id'], 'devis', $oui ? 'Vous avez reçu une réponse à votre demande de devis.' : 'Une entreprise a décliné votre demande de devis.', "/mes-devis/?id=$id", 'devr|' . $r['id']);
        });
    }
    static function choisir(int $id, int $entreprise): void {
        Db::tx(static function () use ($id, $entreprise) {
            $d = self::mien($id, true);
            if ($d['etat'] !== 'envoyee' || Db::exec("UPDATE {devis_reponses} SET etat='retenue' WHERE devis_id=%d AND entreprise_id=%d AND etat='repondue'", $id, $entreprise) !== 1) { throw Refus::conflit(); }
            Db::exec("UPDATE {devis} SET etat='choisie', clos_le=%s, version=version+1 WHERE id=%d", Temps::sql(), $id);
            foreach (Entreprises::membres($entreprise) as $u) { Avis::envoyer($u, 'devis', 'Votre devis est retenu.', "/mes-devis/?id=$id", "devc|$id"); }
        });
    }
    static function clore(int $id): void { self::mien($id); if (Db::exec("UPDATE {devis} SET etat='close', clos_le=%s, version=version+1 WHERE id=%d AND etat IN ('brouillon','envoyee')", Temps::sql(), $id) !== 1) { throw Refus::conflit(); } }
    static function envoyees(int $page): array { return Liste::page('id,titre,etat,version,cree_le,envoye_le,expire_le', 'FROM {devis} WHERE user_id=%d', [Membre::actif()], $page); }
    static function recues(int $page): array { $e = Membre::verifiee(); return Liste::page('d.id, d.titre, r.etat, d.etat etat_demande, d.envoye_le, d.expire_le', "FROM {devis_reponses} r JOIN {devis} d ON d.id=r.devis_id WHERE r.entreprise_id=%d AND d.etat<>'brouillon'", [$e['id']], $page, 20, 'd.id DESC'); }
    static function lire(int $id): array {
        $uid = Membre::actif(); $d = Db::ligne('SELECT * FROM {devis} WHERE id=%d', $id) ?? throw Refus::absent('Demande introuvable.'); $sien = (int) $d['user_id'] === $uid; $e = Membre::entreprise($uid); $eid = Membre::badge($e) ? (int) $e['id'] : 0;
        $r = Db::lignes('SELECT r.*, e.nom FROM {devis_reponses} r JOIN {entreprises} e ON e.id=r.entreprise_id WHERE r.devis_id=%d' . ($sien ? '' : ' AND r.entreprise_id=' . $eid) . ' ORDER BY r.id', $id);
        if (!$sien && (!$r || $d['etat'] === 'brouillon')) { throw Refus::absent('Demande introuvable.'); }
        unset($d['user_id']); return ['demande' => $d + ['demandeur' => Membre::auteurs([$sien ? $uid : Db::n('SELECT user_id FROM {devis} WHERE id=%d', $id)])], 'reponses' => $r];
    }
}

final class Appels {
    const DELAI_MIN = 10;
    const CHAMPS = ['titre' => ['requis' => true, 'min' => 5], 'texte' => ['type' => 'long', 'requis' => true, 'min' => 30, 'max' => 10000, 'nom' => 'description'], 'secteur_id' => ['type' => 'entier', 'min' => 1, 'defaut' => null, 'nom' => 'secteur'], 'zone' => ['max' => 120, 'defaut' => ''], 'budget_min' => ['type' => 'montant', 'defaut' => null, 'nom' => 'budget minimum'], 'budget_max' => ['type' => 'montant', 'defaut' => null, 'nom' => 'budget maximum'], 'limite' => ['type' => 'date', 'requis' => true, 'nom' => 'date limite'], 'visibilite' => ['type' => 'choix', 'parmi' => ['membres', 'verifiees'], 'defaut' => 'membres', 'nom' => 'visibilité']];
    private static function champs(array $d): array {
        if ($d['budget_min'] !== null && $d['budget_max'] !== null && $d['budget_min'] > $d['budget_max']) { throw new Refus('champ_invalide', 'Le budget minimum dépasse le maximum.'); }
        $d['limite_le'] = get_gmt_from_date($d['limite'] . ' 23:59:59'); unset($d['limite']); return $d;
    }
    static function visible(array $a, ?array $e): bool {
        if ($e && (int) $a['entreprise_id'] === (int) $e['id']) { return true; }
        if ($a['masque'] || in_array($a['etat'], ['brouillon', 'annule'], true)) { return false; }
        return $a['visibilite'] === 'membres' || Membre::badge($e);
    }
    private static function mien(int $id, bool $verrou = false): array { $e = Membre::verifiee(); return Db::ligne('SELECT * FROM {appels} WHERE id=%d AND entreprise_id=%d' . ($verrou ? ' FOR UPDATE' : ''), $id, $e['id']) ?? throw Refus::absent("Appel d'offres introuvable."); }
    static function creer(array $d, int $fichier = 0): int {
        $e = Membre::verifiee(); $uid = get_current_user_id(); Frein::compter("appel|$uid", 10, 86400); $d = self::champs($d);
        return Db::tx(static function () use ($d, $fichier, $e, $uid) { $id = Db::inserer('appels', $d + ['entreprise_id' => $e['id'], 'user_id' => $uid, 'fichier_id' => $fichier, 'cree_le' => Temps::sql()]); if ($fichier) { Fichiers::joindre($fichier, 'appel', $id, $uid); } return $id; });
    }
    static function modifier(int $id, int $version, array $d): void { self::mien($id); if (Db::modifier('appels', self::champs($d) + ['version' => $version + 1], ['id' => $id, 'version' => $version, 'etat' => 'brouillon']) !== 1) { throw Refus::conflit('Seul un brouillon à jour peut être modifié.'); } }
    static function publier(int $id): void {
        $a = self::mien($id); if ($a['limite_le'] < Temps::sql(self::DELAI_MIN * 86400)) { throw new Refus('delai', 'Laissez au moins ' . self::DELAI_MIN . ' jours aux entreprises pour répondre.'); }
        if (Db::exec("UPDATE {appels} SET etat='publie', publie_le=%s, version=version+1 WHERE id=%d AND etat='brouillon'", Temps::sql(), $id) !== 1) { throw Refus::conflit(); } Journal::noter('appel_publie', 'appel', $id);
    }
    static function finir(int $id, string $etat): void {
        self::mien($id); $de = $etat === 'annule' ? "'brouillon','publie','clos'" : "'publie'";
        if (Db::exec("UPDATE {appels} SET etat=%s, version=version+1 WHERE id=%d AND etat IN ($de)", $etat, $id) !== 1) { throw Refus::conflit(); } Journal::noter('appel_' . $etat, 'appel', $id);
        foreach (Db::lignes("SELECT user_id FROM {offres} WHERE appel_id=%d AND etat IN ('envoyee','preselection')", $id) as $o) { Avis::envoyer((int) $o['user_id'], 'appel', $etat === 'annule' ? "Un appel d'offres auquel vous avez répondu est annulé." : "Un appel d'offres auquel vous avez répondu est clos.", "/appels-d-offres/$id/", "ao|$id|$etat"); }
    }
    static function offrir(int $id, string $proposition, ?int $montant, bool $envoyer, int $fichier = 0): int {
        $e = Membre::verifiee(); $uid = get_current_user_id();
        return Db::tx(static function () use ($id, $proposition, $montant, $envoyer, $fichier, $e, $uid) {
            $a = Db::ligne('SELECT * FROM {appels} WHERE id=%d FOR UPDATE', $id); if (!$a || !self::visible($a, $e)) { throw Refus::absent("Appel d'offres introuvable."); }
            if ((int) $a['entreprise_id'] === (int) $e['id']) { throw Refus::interdit('Vous ne pouvez pas répondre à votre propre appel d\'offres.'); }
            if ($a['etat'] !== 'publie' || $a['limite_le'] <= Temps::sql()) { throw Refus::conflit("La date limite est passée : cet appel d'offres n'accepte plus de réponse."); }
            $o = Db::ligne('SELECT * FROM {offres} WHERE appel_id=%d AND entreprise_id=%d FOR UPDATE', $id, $e['id']);
            if ($o && !in_array($o['etat'], ['brouillon', 'envoyee', 'retiree'], true)) { throw Refus::conflit('Votre réponse est déjà en cours d\'étude.'); }
            $d = ['proposition' => $proposition, 'montant' => $montant, 'etat' => $envoyer ? 'envoyee' : 'brouillon', 'user_id' => $uid, 'modifie_le' => Temps::sql()];
            if ($o) { Db::modifier('offres', $d, ['id' => $o['id']]); $oid = (int) $o['id']; } else { $oid = Db::inserer('offres', $d + ['appel_id' => $id, 'entreprise_id' => $e['id'], 'cree_le' => Temps::sql()]); }
            if ($fichier) { Fichiers::joindre($fichier, 'offre', $oid, $uid); Db::modifier('offres', ['fichier_id' => $fichier], ['id' => $oid]); }
            if ($envoyer) { Avis::envoyer((int) $a['user_id'], 'appel', "Nouvelle réponse à votre appel d'offres.", "/appels-d-offres/$id/", "of|$oid"); } return $oid;
        });
    }
    static function retirerOffre(int $id): void { $e = Membre::verifiee(); if (Db::exec("UPDATE {offres} o JOIN {appels} a ON a.id=o.appel_id SET o.etat='retiree', o.modifie_le=%s WHERE o.appel_id=%d AND o.entreprise_id=%d AND o.etat IN ('brouillon','envoyee','preselection') AND a.etat='publie'", Temps::sql(), $id, $e['id']) !== 1) { throw Refus::conflit(); } }
    /** Comparaison : réservée à l'entreprise qui a publié. */
    static function offres(int $id): array { self::mien($id); return Db::lignes("SELECT o.id,o.entreprise_id,e.nom entreprise,o.proposition,o.montant,o.fichier_id,o.etat,o.modifie_le FROM {offres} o JOIN {entreprises} e ON e.id=o.entreprise_id WHERE o.appel_id=%d AND o.etat NOT IN ('brouillon','retiree') ORDER BY o.montant IS NULL, o.montant, o.id", $id); }
    static function trier(int $id, int $offre, string $choix): void {
        Db::tx(static function () use ($id, $offre, $choix) {
            $a = self::mien($id, true); if (!in_array($a['etat'], ['publie', 'clos'], true)) { throw Refus::conflit(); }
            $o = Db::ligne("SELECT * FROM {offres} WHERE id=%d AND appel_id=%d AND etat IN ('envoyee','preselection')", $offre, $id) ?? throw Refus::absent('Réponse introuvable.');
            if ($choix === 'retenue') {
                Db::exec("UPDATE {offres} SET etat=IF(id=%d,'retenue','non_retenue'), modifie_le=%s WHERE appel_id=%d AND etat IN ('envoyee','preselection')", $offre, Temps::sql(), $id);
                Db::exec("UPDATE {appels} SET etat='attribue', version=version+1 WHERE id=%d", $id); Journal::noter('appel_attribue', 'appel', $id);
                foreach (Db::lignes("SELECT user_id,etat FROM {offres} WHERE appel_id=%d AND etat IN ('retenue','non_retenue')", $id) as $x) { Avis::envoyer((int) $x['user_id'], 'appel', $x['etat'] === 'retenue' ? "Votre réponse à l'appel d'offres est retenue." : "Votre réponse à l'appel d'offres n'est pas retenue.", "/appels-d-offres/$id/", "aores|$id"); }
            } else { Db::modifier('offres', ['etat' => $choix === 'preselection' ? 'preselection' : 'non_retenue', 'modifie_le' => Temps::sql()], ['id' => $offre]); }
        });
    }
    static function liste(int $page, int $secteur, string $q): array {
        $e = Membre::entreprise(Membre::actif()); $ou = "a.etat='publie' AND a.masque=0 AND a.limite_le>%s AND e.etat='active'"; $p = [Temps::sql()];
        if (!Membre::badge($e)) { $ou .= " AND a.visibilite='membres'"; } if ($secteur) { $ou .= ' AND a.secteur_id=%d'; $p[] = $secteur; } if ($q !== '') { $ou .= ' AND (a.titre LIKE %s OR a.texte LIKE %s)'; array_push($p, Liste::comme($q), Liste::comme($q)); }
        return Liste::page('a.id,a.titre,a.zone,a.budget_min,a.budget_max,a.limite_le,a.entreprise_id,e.nom entreprise', "FROM {appels} a JOIN {entreprises} e ON e.id=a.entreprise_id WHERE $ou", $p, $page, 20, 'a.id DESC');
    }
    /** Ce qu'un visiteur peut lire : le résumé, jamais le nom de l'acheteur ni le dossier. Un appel réservé aux entreprises vérifiées n'y figure pas. */
    static function resumes(int $page, int $secteur = 0, string $q = '', int $par = 20): array {
        $ou = "a.etat='publie' AND a.masque=0 AND a.limite_le>%s AND a.visibilite='membres' AND e.etat='active'"; $p = [Temps::sql()]; if ($secteur) { $ou .= ' AND a.secteur_id=%d'; $p[] = $secteur; } if ($q !== '') { $ou .= ' AND a.titre LIKE %s'; $p[] = Liste::comme($q); }
        return Liste::page('a.id,a.titre,a.zone,a.secteur_id,a.budget_min,a.budget_max,a.limite_le,a.publie_le', "FROM {appels} a JOIN {entreprises} e ON e.id=a.entreprise_id WHERE $ou", $p, $page, $par, 'a.limite_le, a.id');
    }
    static function miens(int $page): array { $e = Membre::verifiee(); return Liste::page("a.id,a.titre,a.etat,a.masque,a.version,a.limite_le,(SELECT COUNT(*) FROM {offres} o WHERE o.appel_id=a.id AND o.etat NOT IN ('brouillon','retiree')) reponses", 'FROM {appels} a WHERE a.entreprise_id=%d', [$e['id']], $page); }
    static function lire(int $id): array {
        $e = Membre::entreprise(Membre::actif()); $a = Db::ligne('SELECT a.*, e.nom entreprise FROM {appels} a JOIN {entreprises} e ON e.id=a.entreprise_id WHERE a.id=%d', $id); if (!$a || !self::visible($a, $e)) { throw Refus::absent("Appel d'offres introuvable."); }
        $o = $e ? Db::ligne('SELECT id,proposition,montant,fichier_id,etat FROM {offres} WHERE appel_id=%d AND entreprise_id=%d', $id, $e['id']) : null; unset($a['user_id'], $a['masque']); return ['appel' => $a, 'ma_reponse' => $o];
    }
}

final class Moderation {
    const MOTIFS = ['illegal' => 'Contenu illégal', 'arnaque' => 'Arnaque ou fraude', 'usurpation' => "Usurpation d'identité", 'hameconnage' => 'Hameçonnage', 'demarchage' => 'Démarchage abusif ou spam', 'harcelement' => 'Harcèlement ou injures', 'donnees' => 'Données personnelles', 'hors_sujet' => 'Hors sujet', 'autre' => 'Autre'];
    const OBJETS = ['publication' => 'publications', 'sujet' => 'sujets', 'reponse' => 'reponses', 'message' => 'messages', 'appel' => 'appels', 'entreprise' => 'entreprises', 'compte' => 'membres'];
    const DECISIONS = ['rejet' => 'Classer sans suite', 'masquage' => 'Masquer le contenu', 'avertissement' => "Avertir l'auteur", 'suspension' => "Suspendre le compte de l'auteur"];
    const RECOURS_JOURS = 30;
    private static function cible(string $objet, int $id): ?array {
        $t = self::OBJETS[$objet] ?? throw new Refus('objet', 'Contenu non reconnu.');
        return match ($objet) { 'compte' => Db::ligne("SELECT user_id, '' texte, etat FROM {membres} WHERE user_id=%d", $id), 'entreprise' => Db::ligne('SELECT cree_par user_id, presentation texte, etat, nom FROM {entreprises} WHERE id=%d', $id),
            'appel' => Db::ligne('SELECT user_id, texte, titre, IF(masque,"masque",etat) etat FROM {appels} WHERE id=%d', $id), 'sujet' => Db::ligne('SELECT user_id, texte, titre, etat FROM {sujets} WHERE id=%d', $id), default => Db::ligne("SELECT * FROM {{$t}} WHERE id=%d", $id) };
    }
    static function signaler(string $objet, int $id, string $motif, string $description, string $email = '', int $fichier = 0): int {
        $uid = get_current_user_id(); if (!$uid && $email === '') { throw new Refus('champ_requis', 'Indiquez votre adresse e-mail pour recevoir la décision.'); }
        Frein::compter('signaler|' . ($uid ?: Frein::ip()), $uid ? 20 : 5, 3600);
        $c = self::cible($objet, $id); $absent = Refus::absent('Contenu introuvable.'); if (!$c || in_array($c['etat'], ['supprime', 'brouillon'], true)) { throw $absent; }
        // Un message ou un appel d'offres ne peut être signalé que par quelqu'un qui le voit.
        if ($objet === 'message' && (!$uid || !Db::n('SELECT COUNT(*) FROM {messages} m JOIN {conversations} c ON c.id=m.conversation_id WHERE m.id=%d AND %d IN (c.petit_id,c.grand_id)', $id, $uid))) { throw $absent; }
        if ($objet === 'appel' && (!$uid || !Appels::visible(Db::ligne('SELECT * FROM {appels} WHERE id=%d', $id), Membre::entreprise($uid)))) { throw $absent; }
        if (in_array($objet, ['publication', 'compte'], true) && !$uid) { throw $absent; }
        if ($uid && Db::n("SELECT COUNT(*) FROM {signalements} WHERE user_id=%d AND objet=%s AND objet_id=%d AND etat<>'traite'", $uid, $objet, $id)) { throw Refus::conflit('Vous avez déjà signalé ce contenu. Il est en cours de traitement.'); }
        return Db::tx(static function () use ($uid, $email, $objet, $id, $c, $motif, $description, $fichier) {
            $s = Db::inserer('signalements', ['user_id' => $uid, 'email' => $uid ? '' : $email, 'objet' => $objet, 'objet_id' => $id, 'auteur_id' => (int) $c['user_id'], 'motif' => $motif, 'description' => $description, 'fichier_id' => $fichier, 'cree_le' => Temps::sql()]);
            if ($fichier) { Fichiers::joindre($fichier, 'signalement', $s, $uid); } return $s;
        });
    }
    static function prendre(int $id): void { if (Db::exec("UPDATE {signalements} SET etat='en_cours', agent_id=%d, version=version+1 WHERE id=%d AND etat='nouveau'", get_current_user_id(), $id) !== 1) { throw Refus::conflit('Ce signalement est déjà pris en charge.'); } Journal::noter('signalement_pris', 'signalement', $id); }
    /** Contenu du dossier. L'ouverture d'un message privé est toujours inscrite au journal. */
    static function dossier(array $s): ?array {
        $c = self::cible($s['objet'], (int) $s['objet_id']);
        if ($s['objet'] === 'message' && $c) {
            if ((int) $s['agent_id'] !== get_current_user_id()) { return ['texte' => null, 'prive' => true, 'etat' => $c['etat'], 'user_id' => $c['user_id']]; }
            Journal::noter('message_prive_lu', 'signalement', (int) $s['id'], '', ['numero' => (int) $s['objet_id']]);
        }
        return $c;
    }
    private static function masquer(string $objet, int $id, bool $oui): void {
        if ($objet === 'appel') { Db::modifier('appels', ['masque' => (int) $oui], ['id' => $id]); return; }
        if ($objet === 'entreprise') { Db::exec('UPDATE {entreprises} SET etat=%s, version=version+1 WHERE id=%d', $oui ? 'suspendue' : 'active', $id); return; }
        if ($objet === 'compte') { throw new Refus('decision', 'Un compte ne se masque pas : choisissez une autre décision.'); }
        $t = self::OBJETS[$objet]; Db::exec("UPDATE {{$t}} SET etat=%s WHERE id=%d AND etat=%s", $oui ? 'masque' : 'publie', $id, $oui ? 'publie' : 'masque');
        if ($objet === 'reponse') { Forum::compter(Db::n('SELECT sujet_id FROM {reponses} WHERE id=%d', $id)); }
    }
    static function decider(int $id, string $decision, string $motif): void {
        if (!isset(self::DECISIONS[$decision])) { throw Refus::interdit(); }
        Db::tx(static function () use ($id, $decision, $motif) {
            $s = Db::ligne('SELECT * FROM {signalements} WHERE id=%d FOR UPDATE', $id) ?? throw Refus::absent();
            if ($s['etat'] !== 'en_cours') { throw Refus::conflit("Prenez d'abord ce signalement en charge."); } if ((int) $s['agent_id'] !== get_current_user_id()) { throw Refus::interdit('Ce signalement est suivi par une autre personne.'); }
            if ($decision === 'masquage' || ($decision === 'suspension' && !in_array($s['objet'], ['compte', 'entreprise'], true))) { self::masquer($s['objet'], (int) $s['objet_id'], true); }
            if ($decision === 'suspension') { Comptes::suspendre((int) $s['auteur_id'], $motif); }
            Db::modifier('signalements', ['etat' => 'traite', 'decision' => $decision, 'decision_motif' => $motif, 'decide_par' => get_current_user_id(), 'decide_le' => Temps::sql(), 'version' => $s['version'] + 1], ['id' => $id]);
            Journal::noter('signalement_' . $decision, 'signalement', $id, $motif, ['objet' => $s['objet'], 'numero' => (int) $s['objet_id']]);
            if ($decision !== 'rejet' && $s['auteur_id']) { Avis::envoyer((int) $s['auteur_id'], 'moderation', ['masquage' => 'Un de vos contenus a été masqué. Vous pouvez déposer un recours.', 'avertissement' => 'Vous avez reçu un avertissement. Vous pouvez déposer un recours.', 'suspension' => 'Votre compte est suspendu à la suite d\'un signalement. Vous pouvez déposer un recours.'][$decision], '/mon-compte/#decisions', "sig|$id", true); }
            $retour = $decision === 'rejet' ? 'Votre signalement a été examiné : aucune règle n\'est enfreinte.' : 'Votre signalement a été examiné et une mesure a été prise.';
            if ($s['user_id']) { Avis::envoyer((int) $s['user_id'], 'moderation', $retour, '/notifications/', "sigr|$id"); } elseif ($s['email']) { Avis::courriel($s['email'], 'Suite donnée à votre signalement', $retour, "sige|$id"); }
        });
    }
    /** Masquage direct, sans signalement : crée quand même un dossier, pour garder motif et recours. */
    static function masquerDirect(string $objet, int $id, string $motif): void {
        Db::tx(static function () use ($objet, $id, $motif) {
            if ($objet === 'message' || $objet === 'compte') { throw Refus::interdit(); } $c = self::cible($objet, $id) ?? throw Refus::absent();
            $s = Db::inserer('signalements', ['objet' => $objet, 'objet_id' => $id, 'auteur_id' => (int) $c['user_id'], 'motif' => 'autre', 'description' => "Ouvert par l'équipe", 'etat' => 'en_cours', 'agent_id' => get_current_user_id(), 'cree_le' => Temps::sql()]);
            self::decider($s, 'masquage', $motif);
        });
    }
    static function decisions(): array { return Db::lignes("SELECT s.id,s.objet,s.decision,s.decision_motif motif,s.decide_le,r.etat recours,r.motif recours_motif FROM {signalements} s LEFT JOIN {recours} r ON r.signalement_id=s.id WHERE s.auteur_id=%d AND s.etat='traite' AND s.decision<>'rejet' ORDER BY s.id DESC LIMIT 50", Membre::connecte()); }
    static function contester(int $id, string $texte): void {
        $uid = Membre::connecte();
        $s = Db::ligne("SELECT * FROM {signalements} WHERE id=%d AND auteur_id=%d AND etat='traite' AND decision<>'rejet'", $id, $uid) ?? throw Refus::absent('Décision introuvable.');
        if ($s['decide_le'] < Temps::sql(-self::RECOURS_JOURS * 86400)) { throw Refus::conflit('Le délai de recours est passé.'); }
        try { Db::inserer('recours', ['signalement_id' => $id, 'user_id' => $uid, 'texte' => $texte, 'cree_le' => Temps::sql()]); } catch (\RuntimeException $e) { if (Db::doublon($e)) { throw Refus::conflit('Un recours existe déjà pour cette décision.'); } throw $e; }
        Journal::noter('recours_depose', 'signalement', $id);
    }
    /** Un recours est toujours tranché par une autre personne que l'auteur de la décision. */
    static function trancher(int $id, bool $oui, string $motif): void {
        Db::tx(static function () use ($id, $oui, $motif) {
            $r = Db::ligne("SELECT r.*, s.objet, s.objet_id, s.decision, s.decide_par premier FROM {recours} r JOIN {signalements} s ON s.id=r.signalement_id WHERE r.id=%d FOR UPDATE", $id) ?? throw Refus::absent();
            if ($r['etat'] !== 'depose') { throw Refus::conflit(); } if ((int) $r['premier'] === get_current_user_id()) { throw Refus::interdit('Ce recours conteste votre décision : une autre personne doit le traiter.'); }
            Db::modifier('recours', ['etat' => $oui ? 'accepte' : 'rejete', 'motif' => $motif, 'decide_par' => get_current_user_id(), 'decide_le' => Temps::sql()], ['id' => $id]);
            if ($oui) { if ($r['decision'] === 'suspension') { Db::exec("UPDATE {membres} SET etat='actif', suspendu_motif='' WHERE user_id=%d AND etat='suspendu'", $r['user_id']); } if ($r['decision'] === 'masquage' || ($r['decision'] === 'suspension' && !in_array($r['objet'], ['compte', 'entreprise'], true))) { self::masquer($r['objet'], (int) $r['objet_id'], false); } }
            Journal::noter($oui ? 'recours_accepte' : 'recours_rejete', 'recours', $id, $motif);
            Avis::envoyer((int) $r['user_id'], 'moderation', $oui ? 'Votre recours est accepté : la décision est annulée.' : 'Votre recours est rejeté. Le motif est dans votre compte.', '/mon-compte/#decisions', "rec|$id", true);
        });
    }
}
