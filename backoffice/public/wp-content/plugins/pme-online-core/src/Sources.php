<?php
declare(strict_types=1);
namespace PME;

/** Ce que toute source d'entreprises doit fournir. Un seul adaptateur existe aujourd'hui : les données fictives. */
interface SourceAnnuaire {
    /** @return array{fiches: list<array>, suite: ?string} Lève \RuntimeException('source_indisponible') en cas de panne. */
    function page(?string $suite): array;
}

final class SourceFictive implements SourceAnnuaire {
    function page(?string $suite): array {
        $d = json_decode((string) file_get_contents(dirname(__DIR__) . '/fixtures/annuaire-france-gratuit.json'), true);
        if (!is_array($d['fiches'] ?? null)) { throw new \RuntimeException('source_indisponible'); }
        $i = (int) $suite; return ['fiches' => array_slice($d['fiches'], $i, 10), 'suite' => $i + 10 < count($d['fiches']) ? (string) ($i + 10) : null];
    }
}

/**
 * Annuaire France Gratuit : source prévue des fiches d'entreprise. Lecture seule, côté serveur, jamais d'envoi de données privées.
 * Partage des champs : la source fait autorité sur l'identité (MAITRE) ; PME-Online garde présentation, services, site, réseaux et visibilité ;
 * un nom qui change sur une fiche vérifiée est proposé à l'équipe (écart), jamais appliqué seul.
 */
final class Sources {
    const AFG = 'annuaire_france_gratuit', MAITRE = ['forme', 'activite', 'naf', 'effectif', 'taille', 'creation', 'adresse', 'code_postal', 'ville', 'latitude', 'longitude'];
    const MODES = ['inactive' => 'Inactive', 'fictive' => 'Données fictives'];
    const CHAMPS = ['nom' => 'Nom', 'siren' => 'SIREN', 'siret' => 'SIRET', 'retrait' => 'Retrait'];

    static function mode(string $code = self::AFG): string { $m = get_option('pme_source_' . $code, 'inactive'); return $m === 'fictive' && PME_ENV !== 'production' ? 'fictive' : 'inactive'; }
    static function regler(string $code, string $mode): void {
        if (!isset(self::MODES[$mode]) || ($mode === 'fictive' && PME_ENV === 'production')) { throw new Refus('mode', 'Les données fictives sont réservées aux essais.'); }
        update_option('pme_source_' . $code, $mode, false); Journal::noter('source_reglee', 'source', 0, '', ['source' => $code, 'mode' => $mode]);
    }
    static function etat(): array { return Db::ligne('SELECT * FROM {sources} WHERE code=%s', self::AFG) ?? ['code' => self::AFG, 'etat' => 'jamais', 'succes' => null, 'echec' => null, 'echecs' => 0, 'reprise_le' => null, 'bilan' => '']; }
    static function disponible(): bool { return self::etat()['etat'] === 'disponible'; }

    static function synchroniser(bool $forcer = false): string {
        if (self::mode() === 'inactive') { return 'Source inactive'; }
        $s = self::etat(); if (!$forcer && $s['reprise_le'] && $s['reprise_le'] > Temps::sql()) { return 'Nouvel essai prévu le ' . Temps::fr($s['reprise_le']); }
        $n = ['ajout' => 0, 'maj' => 0, 'retrait' => 0, 'inchange' => 0, 'rejet' => 0];
        try {
            Frein::compter('source|' . self::AFG, 60, 3600); $a = apply_filters('pme_source_annuaire', new SourceFictive()); $suite = null; $tours = 0;
            do { $p = $a->page($suite); foreach ($p['fiches'] as $f) { $n[self::recevoir(is_array($f) ? $f : [])]++; } $suite = $p['suite']; } while ($suite !== null && ++$tours < 500);
        } catch (\Throwable $e) {
            // Panne : les fiches publiées restent en place, avec leur date. Délai doublé à chaque échec, 6 heures au plus.
            $k = (int) $s['echecs'] + 1; $m = $e instanceof Refus ? 'quota' : (preg_match('/^[a-z_]+$/', $e->getMessage()) ? $e->getMessage() : 'erreur'); if ($m === 'erreur') { error_log('PME source : ' . $e->getMessage()); }
            self::ecrire(['etat' => 'indisponible', 'echec' => Temps::sql(), 'echecs' => $k, 'reprise_le' => Temps::sql(min(21600, 60 * 2 ** min($k, 9))), 'bilan' => "Échec ($m)"]);
            Journal::noter('source_echec', 'source', 0, '', ['raison' => $m, 'echecs' => $k], 0); throw new \RuntimeException($m === 'erreur' ? 'source_indisponible' : $m);
        }
        $b = "{$n['ajout']} ajout(s), {$n['maj']} mise(s) à jour, {$n['retrait']} retrait(s), {$n['rejet']} rejet(s)"; self::ecrire(['etat' => 'disponible', 'succes' => Temps::sql(), 'echecs' => 0, 'reprise_le' => null, 'bilan' => $b]);
        if ($n['ajout'] + $n['maj'] + $n['retrait'] + $n['rejet']) { Journal::noter('source_synchronisee', 'source', 0, '', $n, 0); } return $b;
    }
    private static function ecrire(array $d): void { if (!Db::n('SELECT COUNT(*) FROM {sources} WHERE code=%s', self::AFG)) { Db::inserer('sources', ['code' => self::AFG] + $d); } else { Db::modifier('sources', $d, ['code' => self::AFG]); } }

    /** Une fiche reçue deux fois ne change rien : référence, SIREN et SIRET sont uniques en base. */
    static function recevoir(array $f): string {
        $ref = (string) ($f['ref'] ?? ''); $siren = (string) ($f['siren'] ?? ''); $retire = ($f['statut'] ?? '') === 'retire';
        if (!preg_match('/^[\w-]{1,80}$/D', $ref) || !Saisie::siren($siren) || (!$retire && trim((string) ($f['nom'] ?? '')) === '')) { return 'rejet'; }
        $emp = hash('sha256', (string) wp_json_encode($f));
        return Db::tx(static function () use ($f, $ref, $siren, $retire, $emp) {
            $e = Db::ligne('SELECT * FROM {entreprises} WHERE source_ref=%s FOR UPDATE', $ref) ?? Db::ligne('SELECT * FROM {entreprises} WHERE siren=%s FOR UPDATE', $siren);
            if ($e && $e['source_ref'] !== null && $e['source_ref'] !== $ref) { return 'rejet'; } // Deux références pour un même SIREN : doublon côté source.
            if ($retire) {
                if (!$e || $e['source_etat'] === 'retiree') { return 'inchange'; } $id = (int) $e['id'];
                Db::modifier('entreprises', ['source_ref' => $ref, 'source_etat' => 'retiree', 'source_le' => Temps::sql(), 'source_empreinte' => $emp, 'version' => $e['version'] + 1], ['id' => $id]);
                if (Entreprises::membres($id)) { self::ecart($id, 'retrait', 'Fiche retirée par la source', $e['nom']); foreach (Entreprises::membres($id) as $u) { Avis::envoyer($u, 'entreprise', "La fiche de votre entreprise n'est plus publiée : elle a été retirée de la source officielle.", '/mon-dossier/', "ret|$id|$emp", true); } }
                Journal::noter('source_retrait', 'entreprise', $id, '', [], 0); return 'retrait';
            }
            if ($e && $e['source_empreinte'] === $emp && $e['source_etat'] === 'a_jour') { Db::modifier('entreprises', ['source_le' => Temps::sql()], ['id' => $e['id']]); return 'inchange'; }
            $t = static fn(string $k, int $l) => mb_substr(sanitize_text_field((string) ($f[$k] ?? '')), 0, $l);
            $d = ['forme' => $t('forme', 60), 'activite' => $t('activite', 160), 'naf' => preg_match('/^\d{2}\.\d{2}[A-Z]?$/D', (string) ($f['naf'] ?? '')) ? $f['naf'] : '', 'effectif' => $t('effectif', 60), 'taille' => in_array($f['taille'] ?? '', ['tpe', 'pe', 'me', 'eti'], true) ? $f['taille'] : '',
                'creation' => preg_match('/^\d{4}-\d\d-\d\d$/D', (string) ($f['creation'] ?? '')) ? $f['creation'] : null, 'adresse' => $t('adresse', 200), 'code_postal' => preg_match('/^\d{5}$/D', (string) ($f['code_postal'] ?? '')) ? $f['code_postal'] : '', 'ville' => $t('ville', 120),
                'latitude' => is_numeric($f['latitude'] ?? null) ? round((float) $f['latitude'], 5) : null, 'longitude' => is_numeric($f['longitude'] ?? null) ? round((float) $f['longitude'], 5) : null];
            $x = ['source_ref' => $ref, 'source_etat' => 'a_jour', 'source_le' => Temps::sql(), 'source_empreinte' => $emp, 'modifie_le' => Temps::sql()]; $nom = $t('nom', 160);
            if (!$e) {
                $sect = Db::val('SELECT id FROM {secteurs} WHERE code=%s AND actif=1', $t('secteur', 80));
                $id = Db::inserer('entreprises', $d + $x + ['siren' => $siren, 'nom' => $nom, 'secteur_id' => $sect, 'presentation' => '', 'provenance' => self::AFG, 'cree_le' => Temps::sql()]); Journal::noter('source_ajout', 'entreprise', $id, '', [], 0);
            } else {
                $id = (int) $e['id'];
                if ($e['siren'] !== $siren) { self::ecart($id, 'siren', $siren, $e['siren']); }
                if ($e['nom'] !== $nom) { if (Membre::badge($e)) { self::ecart($id, 'nom', $nom, $e['nom']); } else { $x['nom'] = $nom; } }
                Db::modifier('entreprises', $d + $x + ['version' => $e['version'] + 1], ['id' => $id]); Journal::noter('source_maj', 'entreprise', $id, '', [], 0);
            }
            $vus = [];
            foreach (array_slice((array) ($f['etablissements'] ?? []), 0, 200) as $b) {
                $siret = (string) ($b['siret'] ?? ''); if (!preg_match('/^\d{14}$/D', $siret) || !str_starts_with($siret, $siren)) { continue; } $vus[] = $siret; $s = static fn(string $k, int $l) => mb_substr(sanitize_text_field((string) ($b[$k] ?? '')), 0, $l);
                $autre = Db::val('SELECT entreprise_id FROM {etablissements} WHERE siret=%s', $siret); if ($autre !== null && (int) $autre !== $id) { self::ecart($id, 'siret', $siret, "Déjà rattaché à la fiche $autre"); continue; }
                $l = ['siege' => empty($b['siege']) ? 0 : 1, 'nom' => $s('nom', 160), 'adresse' => $s('adresse', 200), 'code_postal' => $s('code_postal', 5), 'ville' => $s('ville', 120), 'etat' => ($b['etat'] ?? '') === 'ferme' ? 'ferme' : 'ouvert', 'source_le' => Temps::sql()];
                $autre === null ? Db::inserer('etablissements', $l + ['siret' => $siret, 'entreprise_id' => $id]) : Db::modifier('etablissements', $l, ['siret' => $siret]);
            }
            foreach (Db::lignes("SELECT id,siret FROM {etablissements} WHERE entreprise_id=%d AND etat='ouvert'", $id) as $b) { if (!in_array($b['siret'], $vus, true)) { Db::modifier('etablissements', ['etat' => 'ferme'], ['id' => $b['id']]); } }
            return $e ? 'maj' : 'ajout';
        });
    }
    private static function ecart(int $id, string $champ, string $source, string $actuel): void {
        if (Db::n('SELECT COUNT(*) FROM {ecarts} WHERE entreprise_id=%d AND champ=%s AND valeur_source=%s AND valeur_actuelle=%s', $id, $champ, $source, $actuel)) { return; }
        Db::inserer('ecarts', ['entreprise_id' => $id, 'champ' => $champ, 'valeur_source' => mb_substr($source, 0, 500), 'valeur_actuelle' => mb_substr($actuel, 0, 500), 'cree_le' => Temps::sql()]);
    }
    /** Seul le nom peut être repris d'un clic. SIREN, SIRET et retrait demandent un examen : l'écart est classé, rien n'est modifié. */
    static function trancher(int $id, bool $accepter, string $motif): void {
        Db::tx(static function () use ($id, $accepter, $motif) {
            $x = Db::ligne("SELECT * FROM {ecarts} WHERE id=%d AND etat='a_revoir' FOR UPDATE", $id) ?? throw Refus::conflit(); $e = Entreprises::charger((int) $x['entreprise_id']);
            if ($accepter) { if ($x['champ'] !== 'nom') { throw new Refus('ecart', 'Cet écart ne peut pas être appliqué automatiquement.'); } Entreprises::modifier((int) $e['id'], (int) $e['version'], ['nom' => $x['valeur_source']], $motif); }
            Db::modifier('ecarts', ['etat' => $accepter ? 'accepte' : 'garde', 'decide_par' => get_current_user_id(), 'decide_le' => Temps::sql()], ['id' => $id]); Journal::noter('ecart_tranche', 'entreprise', (int) $e['id'], $motif, ['champ' => $x['champ'], 'repris' => $accepter]);
        });
    }
}

/**
 * API Recherche d'Entreprises (service public) : aide au contrôle humain, jamais un badge ni la preuve d'un mandat.
 * Aucun appel réel n'est écrit tant que l'intégration n'est pas autorisée ; le lecteur accepte les deux nomenclatures NAF.
 */
final class RechercheEntreprises {
    const CODE = 'recherche_entreprises', BASCULE_NAF = '2027-01-06';
    static function controler(string $siren): array {
        if (Sources::mode(self::CODE) === 'inactive') { return ['etat' => 'inactive']; }
        return self::lire(json_decode((string) file_get_contents(dirname(__DIR__) . '/fixtures/recherche-entreprises.json'), true) ?: [], $siren);
    }
    static function lire(array $r, string $siren, ?string $jour = null): array {
        if (!is_array($r['results'] ?? null)) { return ['etat' => 'indisponible']; }
        foreach ($r['results'] as $x) {
            if (($x['siren'] ?? '') !== $siren) { continue; }
            if (($x['statut_diffusion'] ?? 'O') !== 'O') { return ['etat' => 'non_diffusible']; }
            // Jusqu'au 5 janvier 2027 : activite_principale en NAF 2008, _naf25 en NAF 2025. Ensuite : activite_principale en NAF 2025, _naf25 vide.
            $neuf = ($jour ?? wp_date('Y-m-d')) >= self::BASCULE_NAF; $naf25 = $x['activite_principale_naf25'] ?? null; $p = (string) ($x['activite_principale'] ?? '');
            return ['etat' => ($x['etat_administratif'] ?? '') === 'A' ? 'active' : 'fermee', 'nom' => sanitize_text_field((string) ($x['nom_complet'] ?? '')), 'naf_2008' => $neuf ? '' : $p, 'naf_2025' => $neuf ? $p : (string) $naf25, 'siret' => (string) ($x['siege']['siret'] ?? '')];
        } return ['etat' => 'introuvable'];
    }
}
