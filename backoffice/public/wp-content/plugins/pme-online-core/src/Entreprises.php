<?php
declare(strict_types=1);
namespace PME;

final class Entreprises {
    const FICHE = ['nom' => ['requis' => true, 'min' => 2], 'forme' => ['max' => 60, 'defaut' => ''], 'secteur_id' => ['type' => 'entier', 'min' => 1, 'defaut' => null, 'nom' => 'secteur'], 'code_postal' => ['max' => 5, 'defaut' => ''], 'ville' => ['max' => 120, 'defaut' => '']];
    const VITRINE = ['presentation' => ['type' => 'long', 'max' => 3000, 'defaut' => ''], 'services' => ['type' => 'liste', 'max' => 12, 'de' => ['max' => 120], 'defaut' => []], 'site' => ['type' => 'url', 'defaut' => ''], 'reseaux' => ['type' => 'liste', 'max' => 6, 'de' => ['type' => 'url'], 'defaut' => [], 'nom' => 'réseaux'], 'secteur_id' => ['type' => 'entier', 'min' => 1, 'defaut' => null, 'nom' => 'secteur'], 'visible' => ['type' => 'bool', 'defaut' => 1]];

    static function charger(int $id): array { return Db::ligne('SELECT * FROM {entreprises} WHERE id=%d', $id) ?? throw Refus::absent('Entreprise introuvable.'); }
    static function membres(int $id, string $role = ''): array { return array_map('intval', array_column(Db::lignes("SELECT r.user_id FROM {rattachements} r JOIN {membres} m ON m.user_id=r.user_id AND m.etat='actif' WHERE r.entreprise_id=%d AND r.etat='actif'" . ($role === 'proprietaire' ? " AND r.role='proprietaire'" : ''), $id), 'user_id')); }
    private static function controler(array $d): array {
        if (($d['code_postal'] ?? '') !== '' && !preg_match('/^\d{5}$/D', $d['code_postal'])) { throw new Refus('champ_invalide', 'Code postal : 5 chiffres attendus.'); }
        if (!empty($d['secteur_id']) && !Db::n('SELECT COUNT(*) FROM {secteurs} WHERE id=%d AND actif=1', $d['secteur_id'])) { throw new Refus('champ_invalide', 'Secteur non reconnu.'); }
        return $d;
    }
    /** Rattache le membre à une entreprise : création, ou demande à celle qui existe déjà. */
    static function rattacher(int $uid, string $siren, array $fiche): array {
        return Db::tx(static function () use ($uid, $siren, $fiche) {
            Db::ligne('SELECT user_id FROM {membres} WHERE user_id=%d FOR UPDATE', $uid);
            if (Db::n("SELECT COUNT(*) FROM {rattachements} WHERE user_id=%d AND etat IN ('actif','demande')", $uid)) { throw Refus::conflit('Votre compte est déjà rattaché à une entreprise, ou une demande est en cours.'); }
            $e = Db::ligne('SELECT id FROM {entreprises} WHERE siren=%s FOR UPDATE', $siren);
            if (!$e) {
                $d = self::controler(Saisie::lire($fiche, self::FICHE));
                try { $id = Db::inserer('entreprises', $d + ['siren' => $siren, 'presentation' => '', 'cree_par' => $uid, 'cree_le' => Temps::sql(), 'modifie_le' => Temps::sql()]); }
                catch (\RuntimeException $x) { if (Db::doublon($x)) { throw Refus::conflit(); } throw $x; }
                Db::inserer('rattachements', ['entreprise_id' => $id, 'user_id' => $uid, 'etat' => 'actif', 'cree_le' => Temps::sql()]);
                Journal::noter('entreprise_creee', 'entreprise', $id); return ['entreprise_id' => $id, 'etat' => 'actif'];
            }
            $id = (int) $e['id']; if (self::provenance($id) === Sources::AFG && !self::membres($id)) { throw new Refus('fiche_a_revendiquer', "Cette entreprise est déjà dans l'annuaire : ouvrez sa fiche et revendiquez-la.", 409); }
            Db::exec("INSERT INTO {rattachements} (entreprise_id,user_id,etat,cree_le) VALUES (%d,%d,'demande',%s) ON DUPLICATE KEY UPDATE etat='demande', role='membre', cree_le=VALUES(cree_le), decide_par=0", $id, $uid, Temps::sql());
            foreach (self::membres($id, 'proprietaire') as $p) { Avis::envoyer($p, 'entreprise', 'Une personne demande à rejoindre votre entreprise.', '/ma-fiche/#equipe', "rat|$id|$uid|" . gmdate('Ymd')); }
            Journal::noter('rattachement_demande', 'entreprise', $id, '', ['membre' => $uid]); return ['entreprise_id' => $id, 'etat' => 'demande'];
        });
    }
    /** Décision par l'administrateur de l'entreprise ou par l'équipe : le droit est contrôlé par l'appelant. */
    static function deciderRattachement(int $entreprise, int $uid, bool $oui): void {
        if (Db::n('SELECT COUNT(*) FROM {verifications} WHERE revendication=1 AND entreprise_id=%d AND user_id=%d AND etat IN (' . Verifications::OUVERTES . ')', $entreprise, $uid)) { throw Refus::conflit('Cette personne a revendiqué la fiche : la décision se prend dans son dossier de vérification.'); }
        if (Db::exec("UPDATE {rattachements} SET etat=%s, decide_par=%d WHERE entreprise_id=%d AND user_id=%d AND etat='demande'", $oui ? 'actif' : 'refuse', get_current_user_id(), $entreprise, $uid) !== 1) { throw Refus::conflit(); }
        Journal::noter($oui ? 'rattachement_accepte' : 'rattachement_refuse', 'entreprise', $entreprise, '', ['membre' => $uid]);
        Avis::envoyer($uid, 'entreprise', $oui ? "Votre rattachement à l'entreprise est accepté." : "Votre rattachement à l'entreprise est refusé.", '/mon-dossier/', "ratd|$entreprise|$uid|" . microtime());
    }
    /** Le membre renonce à sa demande de rejoindre une entreprise. Une revendication s'annule depuis son dossier. */
    static function annulerDemande(): void {
        $uid = Membre::actif();
        Db::tx(static function () use ($uid) {
            Db::ligne('SELECT user_id FROM {membres} WHERE user_id=%d FOR UPDATE', $uid);
            $r = Db::ligne("SELECT id,entreprise_id FROM {rattachements} WHERE user_id=%d AND etat='demande' FOR UPDATE", $uid) ?? throw Refus::absent('Aucune demande en cours.');
            if (Db::n('SELECT COUNT(*) FROM {verifications} WHERE revendication=1 AND entreprise_id=%d AND user_id=%d AND etat IN (' . Verifications::OUVERTES . ')', $r['entreprise_id'], $uid)) { throw Refus::conflit('Cette demande est liée à un justificatif : annulez-la depuis votre dossier.'); }
            Db::exec("UPDATE {rattachements} SET etat='retire', decide_par=%d WHERE id=%d AND etat='demande'", $uid, $r['id']);
            Journal::noter('rattachement_annule', 'entreprise', (int) $r['entreprise_id'], '', ['membre' => $uid]);
        });
    }
    static function retirer(int $entreprise, int $uid, string $motif = ''): void {
        Db::tx(static function () use ($entreprise, $uid, $motif) {
            $r = Db::ligne("SELECT role FROM {rattachements} WHERE entreprise_id=%d AND user_id=%d AND etat='actif' FOR UPDATE", $entreprise, $uid) ?? throw Refus::absent();
            Db::exec("UPDATE {rattachements} SET etat='retire', role='membre' WHERE entreprise_id=%d AND user_id=%d", $entreprise, $uid);
            if ($r['role'] === 'proprietaire') { self::departProprietaire($entreprise, $uid); }
            Journal::noter('membre_retire', 'entreprise', $entreprise, $motif, ['membre' => $uid]);
        });
        Avis::envoyer($uid, 'entreprise', "Vous n'êtes plus rattaché à l'entreprise.", '/mon-dossier/', "ret|$entreprise|$uid|" . microtime());
    }
    /** Rattachements d'une entreprise, pour son administrateur. */
    static function equipe(int $id): array {
        Membre::proprietaire($id); $l = Db::lignes("SELECT r.user_id,r.role,r.etat,m.fonction FROM {rattachements} r JOIN {membres} m ON m.user_id=r.user_id WHERE r.entreprise_id=%d AND r.etat IN ('demande','actif') ORDER BY r.etat='actif', r.role='membre', r.user_id", $id); $a = Membre::auteurs(array_column($l, 'user_id'));
        return array_map(static fn($x) => ['membre' => $a[(int) $x['user_id']] ?? null, 'role' => $x['role'], 'etat' => $x['etat'], 'fonction' => $x['fonction']], $l);
    }
    /** Personnes qui ont choisi d'apparaître sur la fiche. Nom abrégé pour un visiteur, comme partout. */
    static function equipeVisible(int $id): array {
        self::fiche($id); $u = get_current_user_id();
        $l = Db::lignes("SELECT r.user_id, m.fonction FROM {rattachements} r JOIN {membres} m ON m.user_id=r.user_id WHERE r.entreprise_id=%d AND r.etat='actif' AND m.etat='actif' AND m.visible=1 AND NOT EXISTS (SELECT 1 FROM {blocages} b WHERE (b.user_id=%d AND b.bloque_id=m.user_id) OR (b.bloque_id=%d AND b.user_id=m.user_id)) ORDER BY r.role='membre', r.user_id LIMIT 30", $id, $u, $u); $a = Membre::auteurs(array_column($l, 'user_id'));
        return array_map(static fn($x) => ['id' => (int) $x['user_id'], 'nom' => $a[(int) $x['user_id']]['nom'], 'fonction' => $x['fonction']], $l);
    }
    /** Règle B-07 : sans administrateur, le badge est retiré. */
    static function departProprietaire(int $entreprise, int $uid): void {
        if (Db::n("SELECT COUNT(*) FROM {rattachements} WHERE entreprise_id=%d AND etat='actif' AND role='proprietaire' AND user_id<>%d", $entreprise, $uid)) { return; }
        $e = self::charger($entreprise); if (Membre::badge($e)) { self::retirerBadge($entreprise, "Départ du dernier administrateur de l'entreprise."); }
    }
    /** Seule l'équipe nomme un administrateur en dehors d'une preuve A ou B. */
    static function nommer(int $entreprise, int $uid, string $role, string $motif): void {
        if (!in_array($role, ['membre', 'proprietaire'], true)) { throw Refus::interdit(); }
        Db::tx(static function () use ($entreprise, $uid, $role, $motif) {
            if (Db::exec("UPDATE {rattachements} SET role=%s WHERE entreprise_id=%d AND user_id=%d AND etat='actif' AND role<>%s", $role, $entreprise, $uid, $role) !== 1) { throw Refus::conflit(); }
            if ($role === 'membre') { self::departProprietaire($entreprise, $uid); }
            Journal::noter('mandat_modifie', 'entreprise', $entreprise, $motif, ['membre' => $uid, 'role' => $role]);
        });
    }
    static function modifier(int $id, int $version, array $d, string $motif = ''): void {
        $d = self::controler($d);
        foreach (['services', 'reseaux'] as $k) { if (array_key_exists($k, $d)) { $d[$k] = wp_json_encode(array_values(array_filter((array) $d[$k], static fn($x) => $x !== '')), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); } }
        Db::tx(static function () use ($id, $version, $d, $motif) {
            $avant = self::charger($id);
            if (Db::modifier('entreprises', $d + ['version' => $version + 1, 'modifie_le' => Temps::sql()], ['id' => $id, 'version' => $version]) !== 1) { throw Refus::conflit(); }
            $c = []; foreach ($d as $k => $v) { if ((string) $avant[$k] !== (string) $v) { $c[$k] = in_array($k, ['presentation', 'services', 'reseaux'], true) ? '[modifié]' : [$avant[$k], $v]; } }
            Journal::noter('entreprise_modifiee', 'entreprise', $id, $motif, $c);
        });
    }
    static function changerEtat(int $id, string $etat, string $motif): void {
        if (Db::exec('UPDATE {entreprises} SET etat=%s, version=version+1, modifie_le=%s WHERE id=%d AND etat<>%s', $etat, Temps::sql(), $id, $etat) !== 1) { throw Refus::conflit(); }
        Journal::noter($etat === 'suspendue' ? 'entreprise_suspendue' : 'entreprise_reactivee', 'entreprise', $id, $motif);
        foreach (self::membres($id) as $u) { Avis::envoyer($u, 'entreprise', $etat === 'suspendue' ? 'La fiche de votre entreprise est suspendue.' : 'La fiche de votre entreprise est de nouveau active.', '/mon-dossier/', "ent|$id|$etat|" . microtime(), true); }
    }
    static function retirerBadge(int $id, string $motif): void {
        if (Db::exec("UPDATE {entreprises} SET badge='retire', badge_motif=%s, badge_fin=NULL, version=version+1, modifie_le=%s WHERE id=%d AND badge IN ('verifie','a_renouveler')", $motif, Temps::sql(), $id) !== 1) { throw Refus::conflit("Cette entreprise n'a pas de badge à retirer."); }
        Journal::noter('badge_retire', 'entreprise', $id, $motif);
        foreach (self::membres($id) as $u) { Avis::envoyer($u, 'verification', 'Le badge de votre entreprise a été retiré.', '/mon-dossier/', "badge|$id|" . microtime(), true); }
    }
    private static function provenance(int $id): string { return (string) Db::val('SELECT provenance FROM {entreprises} WHERE id=%d', $id); }
    static function publique(array $e): array {
        return ['id' => (int) $e['id'], 'nom' => $e['nom'], 'siren' => $e['siren'], 'forme' => $e['forme'], 'secteur' => $e['secteur'] ?? null, 'activite' => $e['activite'], 'naf' => $e['naf'], 'effectif' => $e['effectif'], 'creation' => $e['creation'], 'adresse' => $e['adresse'], 'code_postal' => $e['code_postal'], 'ville' => $e['ville'],
            'latitude' => $e['latitude'] === null ? null : (float) $e['latitude'], 'longitude' => $e['longitude'] === null ? null : (float) $e['longitude'], 'presentation' => $e['presentation'],
            'services' => json_decode($e['services'] ?: '[]', true), 'site' => $e['site'], 'reseaux' => json_decode($e['reseaux'] ?: '[]', true), 'verifiee' => Membre::badge($e), 'verifiee_le' => Membre::badge($e) ? Temps::iso($e['badge_le']) : null,
            'source' => $e['provenance'] === Sources::AFG ? ['nom' => 'Annuaire France Gratuit', 'mise_a_jour' => Temps::iso($e['source_le'])] : null];
    }
    /** Une fiche est publique si elle vient de la source officielle ou si l'entreprise est vérifiée. Un retrait confirmé par la source l'emporte toujours. */
    const PUBLIEE = "e.etat='active' AND e.visible=1 AND e.source_etat<>'retiree' AND (e.badge IN ('verifie','a_renouveler') OR e.source_etat='a_jour')";
    /** Seules les entreprises vérifiées reçoivent des demandes. */
    const VERIFIEE = "e.etat='active' AND e.visible=1 AND e.source_etat<>'retiree' AND e.badge IN ('verifie','a_renouveler')";
    const REGIONS = ['ara' => ['Auvergne-Rhône-Alpes', ['01', '03', '07', '15', '26', '38', '42', '43', '63', '69', '73', '74']], 'bfc' => ['Bourgogne-Franche-Comté', ['21', '25', '39', '58', '70', '71', '89', '90']], 'bre' => ['Bretagne', ['22', '29', '35', '56']], 'cvl' => ['Centre-Val de Loire', ['18', '28', '36', '37', '41', '45']], 'cor' => ['Corse', ['20']],
        'ge' => ['Grand Est', ['08', '10', '51', '52', '54', '55', '57', '67', '68', '88']], 'hdf' => ['Hauts-de-France', ['02', '59', '60', '62', '80']], 'idf' => ['Île-de-France', ['75', '77', '78', '91', '92', '93', '94', '95']], 'nor' => ['Normandie', ['14', '27', '50', '61', '76']], 'naq' => ['Nouvelle-Aquitaine', ['16', '17', '19', '23', '24', '33', '40', '47', '64', '79', '86', '87']],
        'occ' => ['Occitanie', ['09', '11', '12', '30', '31', '32', '34', '46', '48', '65', '66', '81', '82']], 'pdl' => ['Pays de la Loire', ['44', '49', '53', '72', '85']], 'paca' => ["Provence-Alpes-Côte d'Azur", ['04', '05', '06', '13', '83', '84']], 'dom' => ['Outre-mer', ['97', '98']]];
    const TAILLES = ['tpe' => 'Moins de 10 salariés', 'pe' => '10 à 49 salariés', 'me' => '50 à 249 salariés'], TRIS = ['nom' => 'Nom', 'recentes' => 'Plus récentes', 'verifiees' => "Vérifiées d'abord"];
    const RECHERCHE = ['q' => ['max' => 80, 'defaut' => ''], 'secteur' => ['type' => 'entier', 'defaut' => 0], 'departement' => ['max' => 3, 'defaut' => ''], 'region' => ['type' => 'choix', 'parmi' => ['ara', 'bfc', 'bre', 'cvl', 'cor', 'ge', 'hdf', 'idf', 'nor', 'naq', 'occ', 'pdl', 'paca', 'dom'], 'defaut' => ''], 'taille' => ['type' => 'choix', 'parmi' => ['tpe', 'pe', 'me'], 'defaut' => ''], 'verifiees' => ['type' => 'bool', 'defaut' => 0], 'tri' => ['type' => 'choix', 'parmi' => ['nom', 'recentes', 'verifiees'], 'defaut' => 'nom']];

    /** Recherche commune à l'API et aux widgets. $d a déjà été validé par RECHERCHE. */
    static function chercher(array $d, int $page = 1, int $par = 20): array {
        $ou = $d['verifiees'] ? self::VERIFIEE : self::PUBLIEE; $a = [];
        if ($d['q'] !== '') {
            $n = preg_replace('/\s/', '', $d['q']);
            if (preg_match('/^\d{9}$/D', $n)) { $ou .= ' AND e.siren=%s'; $a[] = $n; } elseif (preg_match('/^\d{14}$/D', $n)) { $ou .= ' AND e.id IN (SELECT entreprise_id FROM {etablissements} WHERE siret=%s)'; $a[] = $n; }
            else { foreach (array_slice(preg_split('/\s+/', $d['q']), 0, 6) as $mot) { $ou .= ' AND (e.nom LIKE %s OR e.ville LIKE %s OR e.activite LIKE %s OR s.nom LIKE %s)'; array_push($a, ...array_fill(0, 4, Liste::comme($mot))); } }
        }
        if ($d['secteur']) { $ou .= ' AND e.secteur_id=%d'; $a[] = $d['secteur']; } if ($d['departement'] !== '') { $ou .= ' AND e.code_postal LIKE %s'; $a[] = preg_replace('/\D/', '', $d['departement']) . '%'; }
        if ($d['region'] !== '') { $x = self::REGIONS[$d['region']][1]; $ou .= ' AND LEFT(e.code_postal,2) IN (' . implode(',', array_fill(0, count($x), '%s')) . ')'; array_push($a, ...$x); }
        if ($d['taille'] !== '') { $ou .= ' AND e.taille=%s'; $a[] = $d['taille']; }
        $r = Liste::page('e.*, s.nom secteur', "FROM {entreprises} e LEFT JOIN {secteurs} s ON s.id=e.secteur_id WHERE $ou", $a, $page, $par, ['nom' => 'e.nom, e.id', 'recentes' => 'e.creation DESC, e.id DESC', 'verifiees' => "e.badge IN ('verifie','a_renouveler') DESC, e.nom, e.id"][$d['tri']]);
        $r['elements'] = array_map([self::class, 'publique'], $r['elements']); return $r;
    }
    /** Villes les plus présentes dans l'annuaire public. */
    static function villes(int $n): array { return array_column(Db::lignes('SELECT e.ville FROM {entreprises} e WHERE ' . self::PUBLIEE . " AND e.ville<>'' GROUP BY e.ville ORDER BY COUNT(*) DESC, e.ville LIMIT %d", $n), 'ville'); }
    static function fiche(int $id): array {
        $f = self::publique(Db::ligne('SELECT e.*, s.nom secteur FROM {entreprises} e LEFT JOIN {secteurs} s ON s.id=e.secteur_id WHERE e.id=%d AND ' . self::PUBLIEE, $id) ?? throw Refus::absent('Entreprise introuvable.'));
        $f['etablissements'] = array_map(static fn($b) => ['siege' => (bool) $b['siege']] + $b, Db::lignes("SELECT siret,siege,nom,adresse,code_postal,ville FROM {etablissements} WHERE entreprise_id=%d AND etat='ouvert' ORDER BY siege DESC, siret LIMIT 50", $id)); return $f;
    }
}

final class Verifications {
    const METHODES = ['A' => 'Dirigeant inscrit au registre', 'B' => 'Délégation signée', 'C' => 'Code par courrier au siège', 'D' => 'E-mail sur le domaine officiel'];
    const MOTIFS = ['SIREN introuvable ou inactif', 'Nom du demandeur sans lien avec les dirigeants', 'Document illisible ou incomplet', 'Document suspecté falsifié', "Domaine d'e-mail non conforme", 'Adresse du siège non concordante', 'Demande en doublon', 'Entreprise déjà revendiquée par un autre compte'];
    const OUVERTES = "'deposee','en_revue','complement'";

    static function charger(int $id): array { return Db::ligne('SELECT * FROM {verifications} WHERE id=%d', $id) ?? throw Refus::absent('Dossier introuvable.'); }
    static function deposer(string $methode, array $fichiers): int {
        $uid = Membre::actif(); $e = Membre::entreprise($uid) ?? throw new Refus('entreprise_requise', 'Rattachez d\'abord votre compte à une entreprise.');
        if (in_array($methode, ['C', 'D'], true)) { throw new Refus('methode_indisponible', "Cette méthode n'est pas encore ouverte."); }
        if (!$fichiers) { throw new Refus('piece_requise', 'Ajoutez au moins un justificatif.'); }
        return Db::tx(static function () use ($uid, $e, $methode, $fichiers) {
            Db::ligne('SELECT id FROM {entreprises} WHERE id=%d FOR UPDATE', $e['id']);
            if (Db::n('SELECT COUNT(*) FROM {verifications} WHERE entreprise_id=%d AND etat IN (' . self::OUVERTES . ')', $e['id'])) { throw Refus::conflit('Un dossier est déjà en cours pour cette entreprise.'); }
            $id = Db::inserer('verifications', ['entreprise_id' => $e['id'], 'user_id' => $uid, 'methode' => $methode, 'cree_le' => Temps::sql()]);
            foreach ($fichiers as $f) { Fichiers::joindre($f, 'verification', $id, $uid); }
            Journal::noter('verification_deposee', 'verification', $id); return $id;
        });
    }
    /** Revendication d'une fiche existante : la personne n'est rattachée qu'après décision de l'équipe. */
    static function revendiquer(int $entreprise, string $methode, array $fichiers): int {
        $uid = Membre::actif(); Frein::compter("revendiquer|$uid", 10, 86400);
        if (in_array($methode, ['C', 'D'], true)) { throw new Refus('methode_indisponible', "Cette méthode n'est pas encore ouverte."); }
        if (!$fichiers) { throw new Refus('piece_requise', 'Ajoutez au moins un justificatif.'); }
        return Db::tx(static function () use ($uid, $entreprise, $methode, $fichiers) {
            Db::ligne('SELECT user_id FROM {membres} WHERE user_id=%d FOR UPDATE', $uid);
            $e = Db::ligne('SELECT * FROM {entreprises} e WHERE e.id=%d AND ' . Entreprises::PUBLIEE . ' FOR UPDATE', $entreprise) ?? throw Refus::absent('Entreprise introuvable.');
            if (Db::n("SELECT COUNT(*) FROM {rattachements} WHERE user_id=%d AND etat IN ('actif','demande')", $uid)) { throw Refus::conflit('Votre compte est déjà rattaché à une entreprise, ou une demande est en cours.'); }
            if (Db::n("SELECT COUNT(*) FROM {rattachements} WHERE entreprise_id=%d AND etat='actif'", $entreprise)) { throw new Refus('deja_revendiquee', 'Cette fiche est déjà gérée par un autre compte. Demandez à rejoindre cette entreprise.', 409); }
            if (Db::n('SELECT COUNT(*) FROM {verifications} WHERE entreprise_id=%d AND etat IN (' . self::OUVERTES . ')', $entreprise)) { throw Refus::conflit('Un dossier est déjà en cours pour cette entreprise.'); }
            self::exigerSource($e);
            Db::exec("INSERT INTO {rattachements} (entreprise_id,user_id,etat,cree_le) VALUES (%d,%d,'demande',%s) ON DUPLICATE KEY UPDATE etat='demande', role='membre', cree_le=VALUES(cree_le), decide_par=0", $entreprise, $uid, Temps::sql());
            $id = Db::inserer('verifications', ['entreprise_id' => $entreprise, 'user_id' => $uid, 'methode' => $methode, 'revendication' => 1, 'cree_le' => Temps::sql()]);
            foreach ($fichiers as $f) { Fichiers::joindre($f, 'verification', $id, $uid); }
            Journal::noter('fiche_revendiquee', 'verification', $id, '', ['entreprise' => $entreprise]); return $id;
        });
    }
    /** Sans source officielle joignable, aucune nouvelle décision ne s'appuie sur une donnée qu'on ne peut pas confirmer. */
    private static function exigerSource(array $e): void {
        if ($e['source_etat'] === 'retiree') { throw Refus::conflit('Cette fiche a été retirée par la source officielle.'); }
        if ($e['provenance'] === Sources::AFG && !Sources::disponible()) { throw new Refus('source_indisponible', 'La source officielle ne répond pas pour le moment. Réessayez plus tard : rien n\'a été enregistré.', 503); }
    }
    static function completer(int $id, array $fichiers): void {
        $uid = Membre::actif();
        Db::tx(static function () use ($id, $fichiers, $uid) {
            $v = Db::ligne('SELECT * FROM {verifications} WHERE id=%d AND user_id=%d FOR UPDATE', $id, $uid) ?? throw Refus::absent();
            if ($v['etat'] !== 'complement' || !$fichiers) { throw Refus::conflit("Ce dossier n'attend pas de complément."); }
            foreach ($fichiers as $f) { Fichiers::joindre($f, 'verification', $id, $uid); }
            Db::modifier('verifications', ['etat' => 'deposee', 'version' => $v['version'] + 1], ['id' => $id]); Journal::noter('verification_completee', 'verification', $id);
        });
    }
    static function annuler(int $id): void {
        $uid = Membre::actif();
        Db::tx(static function () use ($id, $uid) {
            $v = Db::ligne("SELECT * FROM {verifications} WHERE id=%d AND user_id=%d AND etat IN ('deposee','complement') FOR UPDATE", $id, $uid) ?? throw Refus::conflit();
            Db::modifier('verifications', ['etat' => 'annulee', 'decide_le' => Temps::sql(), 'version' => $v['version'] + 1], ['id' => $id]); self::libererDemande($v, 'retire');
            Journal::noter('verification_annulee', 'verification', $id);
        });
    }
    private static function libererDemande(array $v, string $etat): void { if ((int) $v['revendication']) { Db::exec("UPDATE {rattachements} SET etat=%s, decide_par=%d WHERE entreprise_id=%d AND user_id=%d AND etat='demande'", $etat, get_current_user_id(), $v['entreprise_id'], $v['user_id']); } }
    static function prendre(int $id): void {
        if (Db::exec("UPDATE {verifications} SET etat='en_revue', agent_id=%d, version=version+1 WHERE id=%d AND etat='deposee'", get_current_user_id(), $id) !== 1) { throw Refus::conflit('Ce dossier est déjà pris en charge.'); }
        Journal::noter('verification_prise', 'verification', $id);
    }
    static function decider(int $id, string $decision, string $motif, array $controles = []): void {
        Db::tx(static function () use ($id, $decision, $motif, $controles) {
            $v = Db::ligne('SELECT * FROM {verifications} WHERE id=%d FOR UPDATE', $id) ?? throw Refus::absent();
            if ($v['etat'] !== 'en_revue') { throw Refus::conflit("Prenez d'abord ce dossier en charge."); }
            if ((int) $v['agent_id'] !== get_current_user_id()) { throw Refus::interdit('Ce dossier est suivi par une autre personne.'); }
            $c = ['version' => $v['version'] + 1]; $eid = (int) $v['entreprise_id'];
            if ($decision === 'approuvee') {
                if (count(array_intersect(['existence', 'mandat', 'pieces'], $controles)) !== 3) { throw new Refus('controles', "Cochez les trois points de contrôle avant d'approuver."); }
                if (Db::n("SELECT COUNT(*) FROM {fichiers} WHERE usage_type='verification' AND usage_id=%d AND etat='sain'", $id) < 1) { throw new Refus('piece_requise', "Aucune pièce saine dans ce dossier : attendez la fin de l'analyse ou demandez un complément."); }
                if ((Membre::charger((int) $v['user_id'])['etat'] ?? '') !== 'actif') { throw Refus::conflit("Le compte du demandeur n'est pas actif."); }
                self::exigerSource(Entreprises::charger($eid));
                if ((int) $v['revendication']) {
                    if (Db::n("SELECT COUNT(*) FROM {rattachements} WHERE entreprise_id=%d AND etat='actif'", $eid)) { throw Refus::conflit('Cette fiche a été attribuée à un autre compte entre-temps.'); }
                    if (Db::exec("UPDATE {rattachements} SET etat='actif', decide_par=%d WHERE entreprise_id=%d AND user_id=%d AND etat='demande'", get_current_user_id(), $eid, $v['user_id']) !== 1) { throw Refus::conflit("La demande de rattachement n'existe plus."); }
                }
                if (Db::exec("UPDATE {entreprises} SET badge='verifie', badge_le=%s, badge_fin=%s, badge_motif='', version=version+1, modifie_le=%s WHERE id=%d AND etat='active'", Temps::sql(), gmdate('Y-m-d H:i:s', strtotime('+12 months')), Temps::sql(), $eid) !== 1) { throw Refus::conflit("L'entreprise est suspendue."); }
                // Seule une preuve forte (A ou B) donne l'administration de l'entreprise.
                if (Db::exec("UPDATE {rattachements} SET role=%s WHERE entreprise_id=%d AND user_id=%d AND etat='actif'", in_array($v['methode'], ['A', 'B'], true) ? 'proprietaire' : 'membre', $eid, $v['user_id']) === 0 && !Db::n("SELECT COUNT(*) FROM {rattachements} WHERE entreprise_id=%d AND user_id=%d AND etat='actif'", $eid, $v['user_id'])) { throw Refus::conflit("Le demandeur n'est plus rattaché à l'entreprise."); }
            } elseif ($decision === 'refusee') { if (!in_array($motif, self::MOTIFS, true)) { throw new Refus('motif', 'Choisissez un motif de refus.'); } self::libererDemande($v, 'refuse'); }
            elseif ($decision === 'complement') { if (mb_strlen($motif) < 10) { throw new Refus('motif', 'Précisez ce qui manque (10 caractères au moins).'); } $c['message'] = $motif; }
            else { throw Refus::interdit(); }
            $c += ['etat' => $decision, 'motif' => $decision === 'refusee' ? $motif : '', 'decide_le' => $decision === 'complement' ? null : Temps::sql()];
            Db::modifier('verifications', $c, ['id' => $id]);
            Journal::noter('verification_' . $decision, 'verification', $id, $motif, ['entreprise' => $eid, 'methode' => $v['methode']]);
            Avis::envoyer((int) $v['user_id'], 'verification', ['approuvee' => 'Votre entreprise est vérifiée : le badge bleu est actif.', 'refusee' => 'Votre demande de vérification est refusée. Le motif est dans votre dossier.', 'complement' => 'Un complément est demandé pour votre vérification.'][$decision], '/mon-dossier/', "ver|$id|" . $c['version'], true);
        });
    }
}

/** Pièces : type réel contrôlé, chiffrées hors du dossier web, analysées avant toute ouverture. */
final class Fichiers {
    const MAX = 8 * 1024 * 1024, TYPES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'], USAGES = ['verification', 'devis', 'devis_reponse', 'appel', 'offre', 'message', 'signalement'];
    static function dossier(): string { $d = PME_PRIVE . '/fichiers-' . PME_ENV; if (!is_dir($d)) { mkdir($d, 0700, true); } return $d; }
    private static function cle(): string { return base64_decode(PME_CLE_FICHIERS, true); }

    static function deposer(int $uid, string $usage, array $f): int {
        if (!in_array($usage, self::USAGES, true)) { throw new Refus('usage', 'Usage de fichier non reconnu.'); }
        if (($f['error'] ?? 4) !== UPLOAD_ERR_OK || !is_string($f['tmp_name'] ?? null) || !(is_uploaded_file($f['tmp_name']) || PHP_SAPI === 'cli')) { throw new Refus('fichier', "Le fichier n'a pas été reçu (8 Mo au plus)."); }
        if ($uid) { Frein::compter('fichier|' . $uid, 40, 3600); }
        $c = (string) file_get_contents($f['tmp_name'], false, null, 0, self::MAX + 1); $n = strlen($c);
        if ($n < 10 || $n > self::MAX) { throw new Refus('fichier', 'Fichier vide ou trop lourd (8 Mo au plus).'); }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($c); $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
        if (!isset(self::TYPES[$mime]) || !in_array($ext, [self::TYPES[$mime], $mime === 'image/jpeg' ? 'jpeg' : self::TYPES[$mime]], true)) { throw new Refus('fichier', 'Formats acceptés : PDF, JPG ou PNG.'); }
        if ($mime === 'application/pdf') { if (!str_starts_with($c, '%PDF-') || preg_match('#/(JavaScript|JS|Launch|EmbeddedFile|RichMedia|XFA)\b#', $c)) { throw new Refus('fichier', "Ce PDF contient des éléments actifs, il n'est pas accepté."); } }
        else { $i = @getimagesizefromstring($c); if (!$i || $i[0] * $i[1] > 60_000_000 || stripos($c, '<?php') !== false) { throw new Refus('fichier', 'Image non valide.'); } }
        $nom = trim(mb_substr((string) preg_replace('/[^\p{L}\p{N} ._-]+/u', '-', pathinfo(basename(str_replace('\\', '/', (string) $f['name'])), PATHINFO_FILENAME)), 0, 100), ' .-') ?: 'piece';
        $s = bin2hex(random_bytes(24)); $nonce = random_bytes(24);
        if (file_put_contents(self::dossier() . "/$s.bin", $nonce . sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($c, $s, $nonce, self::cle()), LOCK_EX) === false) { throw new \RuntimeException('ecriture'); }
        return Db::inserer('fichiers', ['user_id' => $uid, 'usage_type' => $usage, 'nom' => $nom . '.' . self::TYPES[$mime], 'mime' => $mime, 'taille' => $n, 'empreinte' => hash('sha256', $c), 'stockage' => $s, 'cree_le' => Temps::sql()]);
    }
    /** Un fichier ne sert qu'une fois, à l'usage déclaré, par la personne qui l'a déposé. */
    static function joindre(int $id, string $usage, int $objet, int $uid): void {
        if (Db::exec('UPDATE {fichiers} SET usage_id=%d WHERE id=%d AND user_id=%d AND usage_type=%s AND usage_id=0', $objet, $id, $uid, $usage) !== 1) { throw new Refus('fichier', 'Pièce non reconnue ou déjà utilisée.'); }
    }
    static function contenu(array $f): string {
        $b = (string) @file_get_contents(self::dossier() . '/' . $f['stockage'] . '.bin'); $c = strlen($b) > 40 ? sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($b, 24), $f['stockage'], substr($b, 0, 24), self::cle()) : false;
        if ($c === false || !hash_equals($f['empreinte'], hash('sha256', $c))) { throw new \RuntimeException('piece_illisible'); } return $c;
    }
    static function lire(int $id): array {
        $f = Db::ligne('SELECT * FROM {fichiers} WHERE id=%d', $id); $uid = get_current_user_id();
        if (!$f || !$uid || !self::autorise($f, $uid)) { throw Refus::absent('Pièce introuvable.'); }
        if ($f['etat'] === 'efface') { throw Refus::absent('Document supprimé conformément à la durée de conservation.'); }
        if ($f['etat'] !== 'sain') { throw new Refus('analyse', $f['etat'] === 'rejete' ? "Cette pièce a été rejetée par l'analyse de sécurité." : "Cette pièce est en cours d'analyse. Réessayez dans quelques minutes.", 409); }
        if (Roles::equipe($uid)) { Journal::noter('piece_ouverte', 'fichier', $id, '', ['usage' => $f['usage_type'], 'objet' => (int) $f['usage_id']]); }
        return $f;
    }
    private static function autorise(array $f, int $uid): bool {
        $o = (int) $f['usage_id'];
        if (Roles::equipe($uid)) { return $o > 0 && match ($f['usage_type']) { 'verification' => user_can($uid, 'pme_pieces'), 'signalement' => user_can($uid, 'pme_moderer'), default => false }; }
        if ((int) $f['user_id'] === $uid) { return true; }
        if (!$o || (Membre::charger($uid)['etat'] ?? '') !== 'actif') { return false; }
        $e = Membre::entreprise($uid); $eid = Membre::badge($e) ? (int) $e['id'] : 0;
        return match ($f['usage_type']) {
            'devis' => $eid && Db::n("SELECT COUNT(*) FROM {devis_reponses} r JOIN {devis} d ON d.id=r.devis_id WHERE r.devis_id=%d AND r.entreprise_id=%d AND d.etat<>'brouillon'", $o, $eid) > 0,
            'devis_reponse' => Db::n('SELECT COUNT(*) FROM {devis_reponses} r JOIN {devis} d ON d.id=r.devis_id WHERE r.id=%d AND (d.user_id=%d OR r.entreprise_id=%d)', $o, $uid, $eid) > 0,
            'appel' => (bool) array_filter([Db::ligne('SELECT * FROM {appels} WHERE id=%d', $o)], static fn($a) => $a && Appels::visible($a, $e)),
            'offre' => $eid && Db::n("SELECT COUNT(*) FROM {offres} o JOIN {appels} a ON a.id=o.appel_id WHERE o.id=%d AND ((a.entreprise_id=%d AND o.etat NOT IN ('brouillon','retiree')) OR o.entreprise_id=%d)", $o, $eid, $eid) > 0,
            'message' => Db::n("SELECT COUNT(*) FROM {messages} m JOIN {conversations} c ON c.id=m.conversation_id WHERE m.id=%d AND m.etat='publie' AND %d IN (c.petit_id,c.grand_id)", $o, $uid) > 0,
            default => false };
    }
    static function envoyer(array $f): never {
        $c = self::contenu($f); nocache_headers(); header('Content-Type: ' . $f['mime']); header('Content-Length: ' . strlen($c)); header('X-Content-Type-Options: nosniff'); header("Content-Security-Policy: default-src 'none'; sandbox");
        header("Content-Disposition: attachment; filename=\"piece-{$f['id']}." . pathinfo($f['nom'], PATHINFO_EXTENSION) . "\"; filename*=UTF-8''" . rawurlencode($f['nom'])); echo $c; exit;
    }
    static function effacer(int $id): void {
        $f = Db::ligne('SELECT stockage FROM {fichiers} WHERE id=%d', $id); if (!$f) { return; }
        $p = self::dossier() . '/' . $f['stockage'] . '.bin'; if (is_file($p) && !unlink($p)) { throw new \RuntimeException('effacement'); } Db::modifier('fichiers', ['etat' => 'efface'], ['id' => $id]);
    }
    /** Analyse antivirus, par lots. Sans antivirus configuré, les pièces restent en quarantaine. */
    static function analyser(int $max = 5): string {
        if (PME_ANTIVIRUS === '') { return 'Aucun antivirus configuré : les pièces restent en quarantaine.'; }
        $n = $ko = 0;
        foreach (Db::lignes("SELECT * FROM {fichiers} WHERE etat='quarantaine' ORDER BY id LIMIT %d", $max) as $f) {
            $c = self::contenu($f);
            if (PME_ANTIVIRUS === 'simulation' && PME_ENV === 'test') { $code = str_contains($c, 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE') ? 2 : 0; }
            else {
                $d = PME_PRIVE . '/analyse'; if (!is_dir($d)) { mkdir($d, 0700, true); } $tmp = $d . '/' . $f['stockage'];
                try { file_put_contents($tmp, $c); $p = proc_open([PME_ANTIVIRUS, '-Scan', '-ScanType', '3', '-File', str_replace('/', '\\', $tmp), '-DisableRemediation'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tuyaux); if (!$p) { throw new \RuntimeException('antivirus'); } stream_get_contents($tuyaux[1]); $code = proc_close($p); }
                finally { if (is_file($tmp)) { unlink($tmp); } }
            }
            if ($code === 0) { Db::modifier('fichiers', ['etat' => 'sain'], ['id' => $f['id']]); $n++; }
            elseif ($code === 2) { Db::modifier('fichiers', ['etat' => 'rejete'], ['id' => $f['id']]); $ko++; Journal::noter('piece_rejetee', 'fichier', (int) $f['id'], "Analyse antivirus", [], 0); }
            else { throw new \RuntimeException('antivirus_code_' . $code); }
        }
        return "$n saine(s), $ko rejetée(s)";
    }
}
