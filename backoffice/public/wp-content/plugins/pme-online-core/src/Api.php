<?php
declare(strict_types=1);
namespace PME;

/** API pme/v1 : une seule table de routes, qui sert aussi à produire la description OpenAPI. */
final class Api {
    const LONG = ['type' => 'long', 'requis' => true, 'min' => 2, 'max' => 5000]; const OUI = ['type' => 'bool', 'requis' => true, 'nom' => 'choix']; const PIECE = ['type' => 'entier', 'defaut' => 0, 'nom' => 'pièce'];
    const PAGE = ['page' => ['type' => 'entier', 'min' => 1, 'max' => 100000, 'defaut' => 1]]; const Q = ['q' => ['max' => 80, 'defaut' => '']];
    /** [méthode, chemin, accès, champs, traitement, description]. Accès : public, membre (compte requis), verifie (entreprise vérifiée). */
    static function routes(): array {
        $f = static fn($c) => $c; $ok = static function (callable $x) { return static function ($d, $u) use ($x) { $x($d, $u); return ['ok' => true]; }; };
        return [
        ['GET', '/session', 'public', [], static fn() => self::session(), 'Session en cours et jeton anti-CSRF'],
        ['POST', '/session', 'public', ['email' => ['type' => 'email', 'requis' => true], 'mot_de_passe' => Comptes::MDP], static fn($d) => Comptes::connecterMembre($d['email'], $d['mot_de_passe']), 'Connexion'],
        ['DELETE', '/session', 'membre', [], $ok(static fn() => Sessions::fermer()), 'Déconnexion'],
        ['POST', '/inscription', 'public', ['email' => ['type' => 'email', 'requis' => true]], $ok(static fn($d) => Comptes::inscrire($d['email'])), "Demande d'inscription : envoie un lien, ne crée aucun compte"],
        ['POST', '/confirmation', 'public', ['jeton' => ['type' => 'secret', 'requis' => true]], static fn($d) => Comptes::ouvrirInscription($d['jeton']), "Ouverture du lien reçu : adresse concernée"],
        ['POST', '/inscription/fin', 'public', ['jeton' => ['type' => 'secret', 'requis' => true], 'prenom' => ['requis' => true, 'max' => 60, 'nom' => 'prénom'], 'nom' => ['requis' => true, 'max' => 60], 'fonction' => ['max' => 120, 'defaut' => ''], 'mot_de_passe' => Comptes::MDP, 'conditions' => ['type' => 'bool', 'defaut' => 0]], $ok(static fn($d) => Comptes::terminerInscription($d)), 'Création du compte par le propriétaire de l\'adresse'],
        ['POST', '/mot-de-passe/oubli', 'public', ['email' => ['type' => 'email', 'requis' => true]], $ok(static fn($d) => Comptes::oubli($d['email'])), 'Demande de nouveau mot de passe'],
        ['POST', '/mot-de-passe', 'public', ['cle' => ['type' => 'secret', 'requis' => true, 'nom' => 'clé'], 'mot_de_passe' => Comptes::MDP], $ok(static fn($d) => Comptes::reinitialiser($d['cle'], $d['mot_de_passe'])), 'Nouveau mot de passe'],
        ['PUT', '/moi/mot-de-passe', 'membre', ['actuel' => Comptes::MDP, 'mot_de_passe' => Comptes::MDP], $ok(static fn($d) => Comptes::changerMdp($d['actuel'], $d['mot_de_passe'])), 'Changement de mot de passe'],
        ['PUT', '/moi', 'membre', ['prenom' => ['min' => 1, 'max' => 60, 'nom' => 'prénom'], 'nom' => ['min' => 1, 'max' => 60], 'fonction' => ['max' => 120, 'vide' => true], 'nom_complet_public' => ['type' => 'bool'], 'visible' => ['type' => 'bool'], 'sans_email' => ['type' => 'liste', 'max' => 9, 'de' => ['type' => 'choix', 'parmi' => array_keys(Avis::GENRES)]]], static fn($d) => self::moi($d), 'Profil et préférences : un champ absent reste inchangé'],
        ['POST', '/moi/adresse', 'membre', ['mot_de_passe' => Comptes::MDP, 'email' => ['type' => 'email', 'requis' => true]], $ok(static fn($d) => Comptes::demanderAdresse($d['mot_de_passe'], $d['email'])), "Changement d'adresse : envoie un lien à la nouvelle adresse"],
        ['DELETE', '/moi/adresse', 'membre', [], $ok(static fn() => Comptes::annulerAdresse(Membre::connecte())), "Abandon du changement d'adresse"],
        ['POST', '/adresse/confirmation', 'public', ['jeton' => ['type' => 'secret', 'requis' => true]], $ok(static fn($d) => Comptes::confirmerAdresse($d['jeton'])), 'Ouverture du lien reçu à la nouvelle adresse'],
        ['GET', '/moi/appareils', 'membre', [], static fn() => ['elements' => TableSessions::appareils(Membre::connecte())], 'Appareils connectés'],
        ['DELETE', '/moi/appareils', 'membre', [], $ok(static fn() => wp_destroy_other_sessions()), 'Déconnecter les autres appareils'],
        ['DELETE', '/moi/appareils/{appareil}', 'membre', [], $ok(static fn($d, $u) => TableSessions::fermerAppareil(Membre::connecte(), $u['appareil'])), 'Déconnecter un appareil'],
        ['GET', '/moi/blocages', 'membre', [], static fn() => ['elements' => Reseau::mesBlocages()], 'Personnes que je bloque'],
        ['GET', '/moi/export', 'membre', [], static fn() => Donnees::exporter(Membre::connecte()), 'Copie de mes données'],
        ['DELETE', '/moi', 'membre', ['mot_de_passe' => Comptes::MDP], $ok(static function ($d) { $u = Membre::connecte(); Comptes::reauth($d['mot_de_passe']); Comptes::effacer($u); }), 'Suppression de mon compte'],
        ['GET', '/moi/decisions', 'membre', [], static fn() => ['elements' => Moderation::decisions()], 'Décisions de modération me concernant'],
        ['POST', '/decisions/{id}/recours', 'membre', ['texte' => ['min' => 20, 'max' => 2000] + self::LONG], $ok(static fn($d, $u) => Moderation::contester($u['id'], $d['texte'])), 'Recours'],
        ['GET', '/secteurs', 'public', [], static fn() => ['elements' => Db::lignes('SELECT id,code,nom FROM {secteurs} WHERE actif=1 ORDER BY position,nom')], 'Secteurs'],
        ['GET', '/entreprises', 'public', self::PAGE + Entreprises::RECHERCHE, static fn($d) => Entreprises::chercher($d, $d['page']), 'Annuaire public'],
        ['GET', '/entreprises/{id}', 'public', [], static fn($d, $u) => Entreprises::fiche($u['id']), 'Fiche publique'],
        ['POST', '/entreprises', 'membre', ['siren' => ['type' => 'siren', 'requis' => true, 'nom' => 'SIREN'], 'nom' => ['defaut' => ''], 'forme' => ['max' => 60, 'defaut' => ''], 'secteur_id' => ['type' => 'entier', 'defaut' => null], 'code_postal' => ['max' => 5, 'defaut' => ''], 'ville' => ['max' => 120, 'defaut' => '']], static function ($d) { $u = Membre::actif(); Frein::compter("rattacher|$u", 10, 86400); $s = $d['siren']; unset($d['siren']); return Entreprises::rattacher($u, $s, $d); }, 'Rattachement à une entreprise'],
        ['POST', '/entreprises/{id}/revendication', 'membre', ['methode' => ['type' => 'choix', 'parmi' => array_keys(Verifications::METHODES), 'requis' => true, 'nom' => 'méthode'], 'fichiers' => ['type' => 'liste', 'max' => 4, 'de' => ['type' => 'entier', 'min' => 1], 'defaut' => []]], static fn($d, $u) => ['id' => Verifications::revendiquer($u['id'], $d['methode'], $d['fichiers'])], "Revendication d'une fiche"],
        ['DELETE', '/moi/rattachement', 'membre', [], $ok(static fn() => Entreprises::annulerDemande()), "Renoncer à sa demande de rejoindre une entreprise"],
        ['PUT', '/entreprises/{id}', 'verifie', Entreprises::VITRINE + ['version' => ['type' => 'entier', 'requis' => true]], $ok(static function ($d, $u) { Membre::proprietaire($u['id']); $v = $d['version']; unset($d['version']); Entreprises::modifier($u['id'], $v, $d); }), "Vitrine de l'entreprise"],
        ['GET', '/entreprises/{id}/membres', 'membre', [], static fn($d, $u) => ['elements' => Entreprises::equipe($u['id'])], "Membres de l'entreprise"],
        ['POST', '/entreprises/{id}/membres/{membre}/decision', 'membre', ['accepter' => self::OUI], $ok(static function ($d, $u) { Membre::proprietaire($u['id']); Entreprises::deciderRattachement($u['id'], $u['membre'], (bool) $d['accepter']); }), 'Décision sur un rattachement'],
        ['DELETE', '/entreprises/{id}/membres/{membre}', 'membre', [], $ok(static function ($d, $u) { if ($u['membre'] !== Membre::actif()) { Membre::proprietaire($u['id']); } Entreprises::retirer($u['id'], $u['membre']); }), 'Retrait ou départ'],
        ['GET', '/entreprises/{id}/equipe', 'public', [], static fn($d, $u) => ['elements' => Entreprises::equipeVisible($u['id'])], 'Personnes visibles sur la fiche'],
        ['PUT', '/entreprises/{id}/suivi', 'membre', ['suivre' => self::OUI], $ok(static fn($d, $u) => Reseau::suivre($u['id'], (bool) $d['suivre'])), 'Suivre une entreprise'],
        ['POST', '/fichiers', 'membre', ['usage' => ['type' => 'choix', 'parmi' => Fichiers::USAGES, 'requis' => true]], static fn($d, $u, $r) => ['id' => Fichiers::deposer(Membre::actif(), $d['usage'], $r->get_file_params()['fichier'] ?? [])], 'Dépôt de pièce (multipart, champ « fichier »)'],
        ['GET', '/fichiers/{id}', 'membre', [], static fn($d, $u) => Fichiers::envoyer(Fichiers::lire($u['id'])), 'Téléchargement de pièce'],
        ['GET', '/verifications', 'membre', [], static fn() => ['elements' => Db::lignes('SELECT id,methode,etat,message,motif,cree_le,decide_le FROM {verifications} WHERE user_id=%d ORDER BY id DESC LIMIT 20', Membre::actif())], 'Mes dossiers de vérification'],
        ['POST', '/verifications', 'membre', ['methode' => ['type' => 'choix', 'parmi' => array_keys(Verifications::METHODES), 'requis' => true, 'nom' => 'méthode'], 'fichiers' => ['type' => 'liste', 'max' => 4, 'de' => ['type' => 'entier', 'min' => 1], 'defaut' => []]], static fn($d) => ['id' => Verifications::deposer($d['methode'], $d['fichiers'])], "Dépôt d'un dossier"],
        ['POST', '/verifications/{id}/complement', 'membre', ['fichiers' => ['type' => 'liste', 'max' => 4, 'de' => ['type' => 'entier', 'min' => 1], 'requis' => true]], $ok(static fn($d, $u) => Verifications::completer($u['id'], $d['fichiers'])), 'Complément'],
        ['DELETE', '/verifications/{id}', 'membre', [], $ok(static fn($d, $u) => Verifications::annuler($u['id'])), "Annulation d'un dossier"],
        ['GET', '/publications', 'membre', self::PAGE + ['vue' => ['type' => 'choix', 'parmi' => ['suivis'], 'defaut' => '']], static fn($d) => Reseau::fil($d['page'], null, $d['vue']), 'Fil du réseau'],
        ['GET', '/publications/{id}/commentaires', 'membre', self::PAGE, static fn($d, $u) => Reseau::fil($d['page'], $u['id']), 'Commentaires'],
        ['POST', '/publications', 'verifie', ['texte' => ['max' => 3000] + self::LONG, 'parent_id' => ['type' => 'entier', 'min' => 1, 'defaut' => null]], static fn($d) => ['id' => Reseau::publier($d['texte'], $d['parent_id'])], 'Publier ou commenter'],
        ['PUT', '/publications/{id}', 'verifie', ['texte' => ['max' => 3000] + self::LONG], $ok(static fn($d, $u) => Reseau::modifier($u['id'], $d['texte'])), 'Modifier'],
        ['DELETE', '/publications/{id}', 'membre', [], $ok(static fn($d, $u) => Reseau::supprimer($u['id'])), 'Supprimer'],
        ['GET', '/relations', 'membre', [], static fn() => ['elements' => Reseau::relations()], 'Mes relations'],
        ['DELETE', '/membres/{id}/relation', 'membre', [], $ok(static fn($d, $u) => Reseau::retirer($u['id'])), 'Retirer une relation ou reprendre une invitation'],
        ['GET', '/suggestions', 'membre', [], static fn() => ['elements' => Reseau::suggestions()], 'Personnes à connaître'],
        ['POST', '/membres/{id}/invitation', 'membre', [], $ok(static fn($d, $u) => Reseau::inviter($u['id'])), 'Inviter'],
        ['POST', '/membres/{id}/invitation/reponse', 'membre', ['accepter' => self::OUI], $ok(static fn($d, $u) => Reseau::repondre($u['id'], (bool) $d['accepter'])), 'Répondre à une invitation'],
        ['PUT', '/membres/{id}/blocage', 'membre', ['bloquer' => self::OUI], $ok(static fn($d, $u) => Reseau::bloquer($u['id'], (bool) $d['bloquer'])), 'Bloquer ou débloquer'],
        ['GET', '/conversations', 'membre', self::PAGE, static fn($d) => Messagerie::liste($d['page']), 'Conversations'],
        ['POST', '/conversations', 'membre', ['membre_id' => ['type' => 'entier', 'min' => 1, 'requis' => true, 'nom' => 'membre'], 'texte' => self::LONG], static fn($d) => ['id' => Messagerie::ouvrir($d['membre_id'], $d['texte'])], 'Premier message'],
        ['GET', '/conversations/{id}', 'membre', ['apres' => ['type' => 'entier', 'defaut' => 0], 'avant' => ['type' => 'entier', 'defaut' => 0]], static fn($d, $u) => Messagerie::lire($u['id'], $d['apres'], $d['avant']), 'Messages'],
        ['POST', '/conversations/{id}/messages', 'membre', ['texte' => self::LONG, 'fichier_id' => self::PIECE], static fn($d, $u) => ['id' => Messagerie::envoyer($u['id'], $d['texte'], $d['fichier_id'])], 'Envoyer'],
        ['POST', '/conversations/{id}/decision', 'membre', ['accepter' => self::OUI], $ok(static fn($d, $u) => Messagerie::decider($u['id'], (bool) $d['accepter'])), 'Accepter ou refuser'],
        ['GET', '/forum/categories', 'public', [], static fn() => ['elements' => Forum::categories()], 'Catégories'],
        ['GET', '/forum/sujets', 'public', self::PAGE + self::Q + ['categorie' => ['type' => 'entier', 'defaut' => 0], 'filtre' => ['type' => 'choix', 'parmi' => ['sans-reponse', 'resolus'], 'defaut' => '']], static fn($d) => Forum::liste($d['page'], $d['categorie'], $d['q'], $d['filtre']), 'Sujets'],
        ['GET', '/forum/sujets/{id}', 'public', self::PAGE, static fn($d, $u) => Forum::lire($u['id'], $d['page']), 'Sujet et réponses'],
        ['POST', '/forum/sujets', 'verifie', ['categorie_id' => ['type' => 'entier', 'min' => 1, 'requis' => true, 'nom' => 'catégorie'], 'titre' => ['requis' => true, 'min' => 5], 'texte' => ['min' => 10, 'max' => 10000] + self::LONG], static fn($d) => ['id' => Forum::creer($d['categorie_id'], $d['titre'], $d['texte'])], 'Nouveau sujet'],
        ['POST', '/forum/sujets/{id}/reponses', 'verifie', ['texte' => self::LONG], static fn($d, $u) => ['id' => Forum::repondre($u['id'], $d['texte'])], 'Répondre'],
        ['PUT', '/forum/{objet}/{id}', 'verifie', ['texte' => ['max' => 10000] + self::LONG], $ok(static fn($d, $u) => Forum::modifier($u['objet'] === 'sujets' ? 'sujet' : 'reponse', $u['id'], $d['texte'])), 'Modifier'],
        ['DELETE', '/forum/{objet}/{id}', 'membre', [], $ok(static fn($d, $u) => Forum::supprimer($u['objet'] === 'sujets' ? 'sujet' : 'reponse', $u['id'])), 'Supprimer'],
        ['PUT', '/forum/sujets/{id}/solution', 'membre', ['reponse_id' => ['type' => 'entier', 'requis' => true, 'nom' => 'réponse']], $ok(static fn($d, $u) => Forum::solution($u['id'], $d['reponse_id'])), 'Marquer la solution'],
        ['GET', '/devis', 'membre', self::PAGE, static fn($d) => Devis::envoyees($d['page']), 'Mes demandes'],
        ['GET', '/devis/recus', 'verifie', self::PAGE, static fn($d) => Devis::recues($d['page']), 'Demandes reçues'],
        ['GET', '/devis/{id}', 'membre', [], static fn($d, $u) => Devis::lire($u['id']), 'Une demande'],
        ['POST', '/devis', 'membre', Devis::CHAMPS + ['fichier_id' => self::PIECE], static function ($d) { $f = $d['fichier_id']; unset($d['fichier_id']); return ['id' => Devis::creer($d, $f)]; }, 'Créer un brouillon'],
        ['PUT', '/devis/{id}', 'membre', Devis::CHAMPS + ['version' => ['type' => 'entier', 'requis' => true]], $ok(static function ($d, $u) { $v = $d['version']; unset($d['version']); Devis::modifier($u['id'], $v, $d); }), 'Modifier le brouillon'],
        ['POST', '/devis/{id}/envoi', 'membre', ['entreprises' => ['type' => 'liste', 'max' => Devis::MAX, 'de' => ['type' => 'entier', 'min' => 1], 'requis' => true]], $ok(static fn($d, $u) => Devis::envoyer($u['id'], $d['entreprises'])), 'Envoyer à 1 à 5 entreprises'],
        ['POST', '/devis/{id}/reponse', 'verifie', ['accepter' => self::OUI, 'montant' => ['type' => 'montant', 'defaut' => null], 'delai' => ['max' => 80, 'defaut' => '', 'nom' => 'délai'], 'message' => ['type' => 'long', 'max' => 5000, 'defaut' => ''], 'fichier_id' => self::PIECE], $ok(static fn($d, $u) => Devis::repondre($u['id'], (bool) $d['accepter'], $d['montant'], $d['delai'], $d['message'], $d['fichier_id'])), 'Répondre'],
        ['POST', '/devis/{id}/choix', 'membre', ['entreprise_id' => ['type' => 'entier', 'min' => 1, 'requis' => true, 'nom' => 'entreprise']], $ok(static fn($d, $u) => Devis::choisir($u['id'], $d['entreprise_id'])), 'Retenir une réponse'],
        ['POST', '/devis/{id}/cloture', 'membre', [], $ok(static fn($d, $u) => Devis::clore($u['id'])), 'Clore'],
        ['GET', '/appels', 'membre', self::PAGE + self::Q + ['secteur' => ['type' => 'entier', 'defaut' => 0]], static fn($d) => Appels::liste($d['page'], $d['secteur'], $d['q']), "Appels d'offres ouverts"],
        ['GET', '/appels/miens', 'verifie', self::PAGE, static fn($d) => Appels::miens($d['page']), "Appels d'offres de mon entreprise"],
        ['GET', '/appels/{id}', 'membre', [], static fn($d, $u) => Appels::lire($u['id']), "Un appel d'offres"],
        ['POST', '/appels', 'verifie', Appels::CHAMPS + ['fichier_id' => self::PIECE], static function ($d) { $f = $d['fichier_id']; unset($d['fichier_id']); return ['id' => Appels::creer($d, $f)]; }, 'Créer un brouillon'],
        ['PUT', '/appels/{id}', 'verifie', Appels::CHAMPS + ['version' => ['type' => 'entier', 'requis' => true]], $ok(static function ($d, $u) { $v = $d['version']; unset($d['version']); Appels::modifier($u['id'], $v, $d); }), 'Modifier le brouillon'],
        ['POST', '/appels/{id}/etat', 'verifie', ['etat' => ['type' => 'choix', 'parmi' => ['publie', 'clos', 'annule'], 'requis' => true, 'nom' => 'état']], $ok(static fn($d, $u) => $d['etat'] === 'publie' ? Appels::publier($u['id']) : Appels::finir($u['id'], $d['etat'])), 'Publier, clore ou annuler'],
        ['PUT', '/appels/{id}/offre', 'verifie', ['proposition' => ['min' => 10, 'max' => 10000] + self::LONG, 'montant' => ['type' => 'montant', 'defaut' => null], 'envoyer' => ['type' => 'bool', 'defaut' => 0], 'fichier_id' => self::PIECE], static fn($d, $u) => ['id' => Appels::offrir($u['id'], $d['proposition'], $d['montant'], (bool) $d['envoyer'], $d['fichier_id'])], 'Répondre'],
        ['DELETE', '/appels/{id}/offre', 'verifie', [], $ok(static fn($d, $u) => Appels::retirerOffre($u['id'])), 'Retirer ma réponse'],
        ['GET', '/appels/{id}/offres', 'verifie', [], static fn($d, $u) => ['elements' => Appels::offres($u['id'])], 'Comparer les réponses (demandeur seulement)'],
        ['POST', '/appels/{id}/offres/{offre}/choix', 'verifie', ['choix' => ['type' => 'choix', 'parmi' => ['preselection', 'retenue', 'non_retenue'], 'requis' => true]], $ok(static fn($d, $u) => Appels::trier($u['id'], $u['offre'], $d['choix'])), 'Présélectionner ou attribuer'],
        ['POST', '/signalements', 'public', ['objet' => ['type' => 'choix', 'parmi' => array_keys(Moderation::OBJETS), 'requis' => true], 'objet_id' => ['type' => 'entier', 'min' => 1, 'requis' => true, 'nom' => 'contenu'], 'motif' => ['type' => 'choix', 'parmi' => array_keys(Moderation::MOTIFS), 'requis' => true], 'description' => ['type' => 'long', 'max' => 2000, 'defaut' => ''], 'email' => ['type' => 'email', 'defaut' => ''], 'fichier_id' => self::PIECE], static fn($d) => ['id' => Moderation::signaler($d['objet'], $d['objet_id'], $d['motif'], $d['description'], $d['email'], $d['fichier_id'])], 'Signaler un contenu'],
        ['GET', '/contenus/{genre}', 'public', self::PAGE + self::Q, static fn($d, $u) => Editorial::publies($u['genre'], $d['page'], $d['q']), 'Guide ou Académie'],
        ['GET', '/contenus/{genre}/{id}', 'public', [], static fn($d, $u) => Editorial::publie($u['genre'], $u['id']), 'Fiche ou cours'],
        ['PUT', '/contenus/academie/{id}/progression', 'membre', ['module' => ['requis' => true, 'max' => 20], 'fait' => self::OUI], static fn($d, $u) => Editorial::progresser($u['id'], $d['module'], (bool) $d['fait']), 'Progression'],
        ['GET', '/pages/{code}', 'public', [], static fn($d, $u) => Legal::publique($u['code']), 'Page légale publiée'],
        ['GET', '/notifications', 'membre', self::PAGE, static fn($d) => Avis::liste($d['page']), 'Notifications'],
        ['POST', '/notifications/lues', 'membre', ['id' => ['type' => 'entier', 'defaut' => 0]], $ok(static fn($d) => Avis::lues($d['id'])), 'Marquer comme lues'],
        ];
    }
    const MOTIFS_URL = ['objet' => 'sujets|reponses', 'genre' => 'guide|academie', 'code' => 'conditions|confidentialite|mentions-legales', 'appareil' => 'a[a-f0-9]{16}'];

    static function brancher(): void {
        $par = []; foreach (self::routes() as $r) { $par[$r[1]][] = $r; }
        foreach ($par as $chemin => $rs) {
            $re = preg_replace_callback('/\{(\w+)\}/', static fn($m) => '(?P<' . $m[1] . '>' . (self::MOTIFS_URL[$m[1]] ?? '\d{1,15}') . ')', $chemin);
            register_rest_route('pme/v1', $re, array_map(static fn($r) => ['methods' => $r[0], 'permission_callback' => static fn() => self::permis($r[2]), 'callback' => static fn(\WP_REST_Request $q) => self::traiter($r, $q)], $rs));
        }
    }
    private static function permis(string $acces): bool|\WP_Error {
        try { match ($acces) { 'public' => null, 'membre' => Membre::connecte(), 'verifie' => Membre::verifiee() }; return true; } catch (Refus $e) { return new \WP_Error($e->motif, $e->getMessage(), ['status' => $e->http]); }
    }
    private static function traiter(array $r, \WP_REST_Request $q): \WP_REST_Response|\WP_Error {
        [$methode, $chemin, , $champs, $f] = $r;
        try {
            $url = array_map(static fn($v) => ctype_digit($v) ? (int) $v : $v, array_filter($q->get_url_params(), 'is_string')); $cle = '';
            if ($methode !== 'GET') {
                // Requête d'écriture : même origine exigée, et jamais un formulaire HTML classique.
                $o = $q->get_header('origin'); if ($o !== null && $o !== PME_URL_PUBLIC) { throw Refus::interdit('Origine refusée.'); }
                $type = strtolower((string) ($q->get_content_type()['value'] ?? '')); if ($type !== ($chemin === '/fichiers' ? 'multipart/form-data' : 'application/json') && ($q->get_body() !== '' || $chemin === '/fichiers' || in_array($methode, ['POST', 'PUT'], true))) { throw new Refus('format', 'Envoyez du JSON.', 415); }
                if ($o === null && $q->get_header('sec_fetch_site') !== null && $q->get_header('sec_fetch_site') !== 'same-origin') { throw Refus::interdit('Origine refusée.'); }
                $source = $chemin === '/fichiers' ? $q->get_body_params() : ($q->get_json_params() ?? []); if ($inconnus = array_diff(array_keys($source), array_keys($champs))) { throw new Refus('champ_inconnu', 'Champ non accepté : ' . sanitize_key((string) reset($inconnus)) . '.'); }
            } else { $source = $q->get_query_params(); }
            $d = Saisie::lire($source, $champs);
            $i = $q->get_header('idempotency_key'); $uid = get_current_user_id();
            if ($i !== null && $uid && $methode === 'POST' && $chemin !== '/fichiers') {
                if (!preg_match('/^[\w-]{8,80}$/D', $i)) { throw new Refus('cle', 'Clé d\'idempotence non valide.'); } $cle = hash('sha256', "$uid|$i"); $emp = hash('sha256', $q->get_route() . $q->get_body());
                if (Db::exec('INSERT IGNORE INTO {idempotence} (cle,requete,cree_le) VALUES (%s,%s,%d)', $cle, $emp, time()) !== 1) {
                    $a = Db::ligne('SELECT * FROM {idempotence} WHERE cle=%s', $cle); $cle = ''; if ($a['requete'] !== $emp) { throw Refus::conflit('Cette clé a déjà servi à une autre demande.'); } if (!(int) $a['code']) { throw Refus::conflit('Cette demande est déjà en cours.'); } return new \WP_REST_Response(json_decode($a['reponse'], true), (int) $a['code']);
                }
            }
            $x = $f($d, $url, $q); $code = $methode === 'POST' && isset($x['id']) && count($x) === 1 ? 201 : 200;
            if ($cle) { Db::modifier('idempotence', ['code' => $code, 'reponse' => wp_json_encode($x)], ['cle' => $cle]); } return new \WP_REST_Response($x, $code);
        } catch (\Throwable $e) {
            if (!empty($cle)) { Db::exec('DELETE FROM {idempotence} WHERE cle=%s', $cle); }
            if ($e instanceof Refus) { return new \WP_Error($e->motif, $e->getMessage(), ['status' => $e->http]); }
            $n = bin2hex(random_bytes(4)); error_log("PME API $n $methode $chemin : " . $e->getMessage()); return new \WP_Error('erreur', "Le service a rencontré un problème. Référence : $n.", ['status' => 500]);
        }
    }
    /** Sans jeton CSRF, WordPress ignore le cookie : on le relit ici, en lecture seule, pour délivrer ce jeton. */
    private static function session(): array {
        $uid = (int) Sessions::verifier(wp_validate_auth_cookie('', 'logged_in')); if (!$uid || !Membre::charger($uid)) { return ['connecte' => false]; }
        wp_set_current_user($uid); return ['connecte' => true, 'nonce' => wp_create_nonce('wp_rest')] + Membre::profil($uid);
    }
    private static function moi(array $d): array {
        $uid = Membre::connecte(); $u = get_userdata($uid); $m = [];
        if (isset($d['prenom']) || isset($d['nom'])) { $p = $d['prenom'] ?? $u->first_name; $n = $d['nom'] ?? $u->last_name; $r = wp_update_user(['ID' => $uid, 'first_name' => $p, 'last_name' => $n, 'display_name' => trim("$p $n")]); if (is_wp_error($r)) { throw new \RuntimeException($r->get_error_code()); } }
        foreach (['fonction', 'nom_complet_public', 'visible'] as $k) { if (array_key_exists($k, $d)) { $m[$k] = $d[$k]; } }
        if (array_key_exists('sans_email', $d)) { $m['preferences'] = wp_json_encode(['email' => (object) array_fill_keys($d['sans_email'], false)]); }
        if ($m) { Db::modifier('membres', $m, ['user_id' => $uid]); } return Membre::profil($uid);
    }
    static function openapi(): array {
        $p = []; $j = static function (array $c) use (&$j): array { return match ($c['type'] ?? 'texte') { 'entier' => ['type' => 'integer'], 'bool' => ['type' => 'boolean'], 'liste' => ['type' => 'array', 'maxItems' => $c['max'] ?? 20, 'items' => $j($c['de'])], 'choix' => ['type' => 'string', 'enum' => $c['parmi']], 'date' => ['type' => 'string', 'format' => 'date'], 'email' => ['type' => 'string', 'format' => 'email'], 'url' => ['type' => 'string', 'format' => 'uri'], 'secret' => ['type' => 'string', 'writeOnly' => true], 'montant' => ['type' => 'string', 'description' => 'Euros, par exemple 1250,50'], 'siren' => ['type' => 'string', 'pattern' => '^[0-9]{9}$'], default => ['type' => 'string', 'maxLength' => $c['max'] ?? 160] }; };
        foreach (self::routes() as [$m, $c, $a, $champs, , $txt]) {
            preg_match_all('/\{(\w+)\}/', $c, $v); $par = array_map(static fn($n) => ['name' => $n, 'in' => 'path', 'required' => true, 'schema' => $n === 'appareil' ? ['type' => 'string', 'pattern' => '^' . self::MOTIFS_URL[$n] . '$'] : (isset(self::MOTIFS_URL[$n]) ? ['type' => 'string', 'enum' => explode('|', self::MOTIFS_URL[$n])] : ['type' => 'integer'])], $v[1]);
            $op = ['summary' => $txt, 'x-acces' => $a, 'security' => $a === 'public' ? [] : [['session' => [], 'csrf' => []]], 'responses' => ['200' => ['description' => 'Réussi']] + ($a === 'public' ? [] : ['401' => ['description' => 'Connexion requise'], '403' => ['description' => 'Accès refusé']]) + ['4XX' => ['description' => 'Refus : code, message, data.status']]];
            if ($m === 'GET') { foreach ($champs as $n => $x) { $par[] = ['name' => $n, 'in' => 'query', 'required' => !empty($x['requis']), 'schema' => $j($x)]; } }
            elseif ($champs || $c === '/fichiers') { $s = ['type' => 'object', 'additionalProperties' => false, 'properties' => array_map($j, $champs)]; if ($q = array_keys(array_filter($champs, static fn($x) => !empty($x['requis'])))) { $s['required'] = $q; } if ($c === '/fichiers') { $s['properties']['fichier'] = ['type' => 'string', 'format' => 'binary']; } $op['requestBody'] = ['required' => true, 'content' => [$c === '/fichiers' ? 'multipart/form-data' : 'application/json' => ['schema' => $s]]]; }
            if ($par) { $op['parameters'] = $par; } $p[$c][strtolower($m)] = $op;
        }
        return ['openapi' => '3.1.0', 'info' => ['title' => 'PME-Online', 'version' => '1.0.0'], 'servers' => [['url' => 'https://www.pme-online.local/wp-json/pme/v1']], 'paths' => $p, 'components' => ['securitySchemes' => ['session' => ['type' => 'apiKey', 'in' => 'cookie', 'name' => 'wordpress_logged_in_*'], 'csrf' => ['type' => 'apiKey', 'in' => 'header', 'name' => 'X-WP-Nonce']]]];
    }
}
