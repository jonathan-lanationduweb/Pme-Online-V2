<?php
declare(strict_types=1);
namespace PME\Widgets;
use PME\{Avis, Comptes, Entreprises, Forum, Membre, Messagerie, Moderation, Refus, Reseau, Site, TableSessions, Temps};

/** Compte, entreprise, notifications, réseau, messages, forum et signalement. Dans l'éditeur : exemples fictifs, aucune écriture. */
final class Espace extends Commun {
    // --- Compte ------------------------------------------------------------
    static function espaceMenu(array $s): string {
        $v = Site::visiteur(); if (!$v['connecte'] && !self::apercu()) { return ''; } $c = self::apercu() ? ['avis' => 2, 'messages' => 1] : Site::compteurs(); $ici = \PME_Separation::chemin();
        $l = ['compte' => 'Mon compte', 'mon-entreprise' => 'Mon entreprise', 'ma-fiche' => 'Fiche et équipe', 'dossier' => 'Vérification', 'messages' => 'Messages', 'notifications' => 'Notifications', 'mes-devis' => 'Mes devis', 'mes-appels' => "Mes appels d'offres"];
        if (!self::apercu() && !$v['entreprise']) { unset($l['ma-fiche']); } if (!self::apercu() && !$v['verifie']) { unset($l['mes-appels']); }
        $h = '<nav class="px-menu" aria-label="' . esc_attr($s['titre']) . '"><p class="px-menu-titre">' . self::e($s['titre']) . '</p><ul>';
        foreach ($l as $k => $t) { $n = ['messages' => $c['messages'], 'notifications' => $c['avis']][$k] ?? 0; $h .= '<li><a href="' . self::url($k) . '"' . (self::chemin($k) === $ici ? ' aria-current="page"' : '') . '>' . self::e($t) . ($n ? '<span class="px-compte">' . min(99, $n) . '<span class="sr"> non lus</span></span>' : '') . '</a></li>'; }
        return $h . '</ul></nav>';
    }
    static function profil(array $s): string {
        $avis = '<p class="pme-avis" role="status" data-pme-adresse tabindex="-1" hidden></p>'; if ($x = self::porte('connecte', 'gérer votre compte')) { return $avis . $x; }
        $u = wp_get_current_user(); $p = self::apercu() ? ['email' => 'alice@exemple.fr', 'fonction' => 'Gérante', 'etat' => 'actif'] : Membre::profil($u->ID); $attente = self::apercu() ? '' : Comptes::adresseEnAttente($u->ID);
        $h = $avis . '<section class="px-carte">' . self::h2($s['titre']) . self::form('PUT', '/moi', '<div class="pme-duo">' . self::saisie('prenom', 'Prénom', ['valeur' => $u->first_name, 'max' => 60, 'ac' => 'given-name']) . self::saisie('nom', 'Nom', ['valeur' => $u->last_name, 'max' => 60, 'ac' => 'family-name']) . '</div>' . self::saisie('fonction', 'Fonction', ['valeur' => $p['fonction'], 'max' => 120, 'libre' => true, 'ac' => 'organization-title']), 'Enregistrer', ['succes' => 'Votre profil est enregistré.']) . '</section>';
        if ($p['etat'] !== 'actif') { return $h; }
        $h .= '<section class="px-carte" id="adresse">' . self::h2('Adresse e-mail') . '<p data-pme-ancienne>Adresse actuelle : <strong class="px-long">' . self::e($p['email']) . '</strong></p>';
        if ($attente !== '') { $h .= '<p class="pme-avis" data-pme-ancienne>En attente de confirmation : ' . self::e($attente) . '. Ouvrez le lien reçu à cette adresse.</p>' . self::rangee(self::action('Abandonner ce changement', 'DELETE', '/moi/adresse')) . self::erreur(); }
        return $h . '<details class="pme-ajout"><summary>Changer d\'adresse</summary>' . self::p("Un lien est envoyé à la nouvelle adresse. L'ancienne reste active jusqu'à sa confirmation.") . self::form('POST', '/moi/adresse', self::saisie('email', 'Nouvelle adresse e-mail', ['type' => 'email', 'max' => 100, 'ac' => 'email']) . self::saisie('mot_de_passe', 'Mot de passe actuel', ['type' => 'password', 'max' => 4096, 'ac' => 'current-password']), 'Envoyer le lien', ['succes' => 'Un lien vient de partir vers cette adresse. Il est valable 24 heures.']) . '</details></section>';
    }
    static function securite(array $s): string {
        if (self::porte('connecte', '')) { return ''; }
        $h = '<section class="px-carte" id="securite">' . self::h2($s['titre']) . self::form('PUT', '/moi/mot-de-passe', self::saisie('actuel', 'Mot de passe actuel', ['type' => 'password', 'max' => 4096, 'ac' => 'current-password']) . self::saisie('mot_de_passe', 'Nouveau mot de passe', ['type' => 'password', 'max' => 4096, 'min' => 12, 'ac' => 'new-password', 'aide' => '12 caractères au moins.']) . self::saisie('confirmation', 'Confirmer le nouveau mot de passe', ['type' => 'password', 'max' => 4096, 'min' => 12, 'ac' => 'new-password', 'hors' => true]), 'Changer le mot de passe', ['succes' => 'Votre mot de passe est changé. Vos autres appareils sont déconnectés.']) . '</section>';
        $l = self::apercu() ? [['id' => 'a', 'nom' => 'Firefox sur Windows', 'vu_le' => self::iso(), 'actuel' => true]] : TableSessions::appareils(get_current_user_id());
        $h .= '<section class="px-carte">' . self::h2('Appareils connectés') . '<ul class="px-lignes">';
        foreach ($l as $a) { $h .= '<li><div><strong>' . self::e($a['nom']) . '</strong><p class="muet">Vu le ' . self::quand($a['vu_le']) . '</p></div>' . ($a['actuel'] ? self::etat('Cet appareil') : self::action('Déconnecter', 'DELETE', '/moi/appareils/' . $a['id'], null, '', 'btn-contour', '', $a['nom'])) . '</li>'; }
        return $h . '</ul>' . (count($l) > 1 ? self::rangee(self::action('Déconnecter tous les autres appareils', 'DELETE', '/moi/appareils', null, 'Confirmer la déconnexion')) : '') . self::erreur() . '</section>';
    }
    static function preferences(array $s): string {
        if (self::porte('connecte', '')) { return ''; } $sans = self::apercu() ? [] : Membre::profil(get_current_user_id())['sans_email']; $h = '';
        foreach (Avis::GENRES as $k => $t) { $h .= self::coche('sans_email', $t, !in_array($k, $sans, true), '', 'value="' . $k . '" data-type="absents"'); }
        return '<section class="px-carte" id="preferences">' . self::h2($s['titre']) . self::p($s['texte']) . self::form('PUT', '/moi', '<fieldset class="px-coches"><legend>Recevoir un e-mail pour</legend>' . $h . '</fieldset>', 'Enregistrer', ['succes' => 'Vos préférences sont enregistrées.']) . '</section>';
    }
    static function confidentialite(array $s): string {
        if (self::porte('connecte', '')) { return ''; } $u = get_current_user_id(); $p = self::apercu() ? ['visible' => false, 'nom_complet_public' => false, 'entreprise' => null] : Membre::profil($u);
        $h = '<section class="px-carte" id="confidentialite">' . self::h2($s['titre']) . self::form('PUT', '/moi', self::coche('visible', 'Apparaître sur la fiche de mon entreprise et dans les suggestions', $p['visible'], 'Désactivé au départ. Votre nom et votre fonction deviennent visibles.') . self::coche('nom_complet_public', 'Afficher mon nom complet aux visiteurs', $p['nom_complet_public'], 'Sinon, les personnes non connectées voient votre prénom et une initiale.'), 'Enregistrer', ['succes' => 'Vos choix sont enregistrés.']) . '</section>';
        $l = self::apercu() ? [] : Reseau::mesBlocages(); $h .= '<section class="px-carte">' . self::h2('Personnes bloquées');
        if (!$l) { $h .= self::p('Vous ne bloquez personne.'); } else { $h .= '<ul class="px-lignes">'; foreach ($l as $b) { $h .= '<li>' . self::auteur($b['membre'], 'depuis le ' . self::quand($b['cree_le'], 'd/m/Y')) . ($b['membre'] ? self::action('Débloquer', 'PUT', '/membres/' . $b['membre']['id'] . '/blocage', ['bloquer' => false], '', 'btn-contour', '', $b['membre']['nom']) : '') . '</li>'; } $h .= '</ul>' . self::erreur(); }
        $h .= '</section><section class="px-carte">' . self::h2('Mes données') . self::p('Téléchargez une copie de ce que PME-Online garde sur vous.') . '<p><button class="btn btn-contour" type="button" data-pme-export' . (self::apercu() ? ' disabled' : '') . '>Télécharger mes données</button></p>' . self::erreur() . '</section>';
        $seul = $p['entreprise'] && $p['entreprise']['role'] === 'proprietaire' && Site::seulAdministrateur($u);
        return $h . '<section class="px-carte px-danger" id="supprimer">' . self::h2('Supprimer mon compte') . self::p("Votre identité est effacée. Vos messages privés sont vidés. Vos publications et réponses restent, sous le nom « Ancien membre ».") . ($seul ? Rendu::avis('Vous êtes le seul administrateur de ' . $p['entreprise']['nom'] . ' : votre départ retire son badge.', 'erreur') : '')
            . '<details class="pme-ajout"><summary>Je veux supprimer mon compte</summary>' . self::form('DELETE', '/moi', self::saisie('mot_de_passe', 'Mot de passe', ['type' => 'password', 'max' => 4096, 'ac' => 'current-password']) . '<label class="case"><input type="checkbox" name="certain" value="1" required data-hors><span>Je comprends que cette suppression est définitive.</span></label>', 'Supprimer définitivement', ['suite' => '/']) . '</details></section>';
    }
    static function decisions(array $s): string {
        if (self::porte('connecte', '')) { return ''; } $u = get_current_user_id(); $m = self::apercu() ? ['etat' => 'actif'] : Membre::charger($u);
        $l = self::apercu() ? [['id' => 0, 'objet' => 'publication', 'decision' => 'masquage', 'motif' => 'Exemple de motif', 'decide_le' => Temps::sql(), 'recours' => null, 'recours_motif' => null]] : Moderation::decisions();
        $h = '<section class="px-carte" id="decisions">' . self::h2($s['titre']) . ($m['etat'] === 'suspendu' ? Rendu::avis('Votre compte est suspendu. Motif : ' . rtrim((string) $m['suspendu_motif'], '. ') . '.', 'erreur') : '');
        if (!$l) { return $h . self::p($s['vide']) . '</section>'; } $h .= '<ul class="px-lignes px-hautes">';
        foreach ($l as $d) {
            $h .= '<li><div><strong>' . self::e(['masquage' => 'Contenu masqué', 'avertissement' => 'Avertissement', 'suspension' => 'Compte suspendu'][$d['decision']] ?? 'Décision') . '</strong><p class="muet">Le ' . self::quand($d['decide_le'], 'd/m/Y') . '</p><p>Motif : ' . self::e(rtrim((string) $d['motif'], '. ')) . '.</p>';
            if ($d['recours']) { $h .= '<p>' . self::e(['depose' => 'Recours en cours.', 'accepte' => 'Recours accepté : ', 'rejete' => 'Recours rejeté : '][$d['recours']] . $d['recours_motif']) . '</p>'; }
            elseif ($d['decide_le'] >= Temps::sql(-Moderation::RECOURS_JOURS * 86400)) { $h .= '<details class="pme-ajout"><summary>Contester cette décision</summary>' . self::form('POST', '/decisions/' . (int) $d['id'] . '/recours', self::saisie('texte', 'Vos raisons', ['type' => 'long', 'min' => 20, 'max' => 2000, 'aide' => "Une autre personne de l'équipe examinera votre recours."]), 'Déposer le recours') . '</details>'; }
            else { $h .= self::p('Le délai de recours est passé.'); }
            $h .= '</div></li>';
        } return $h . '</ul></section>';
    }
    static function notifications(array $s): string {
        if ($x = self::porte('connecte', 'lire vos notifications')) { return $x; }
        $r = self::apercu() ? ['elements' => [['id' => 0, 'genre' => 'message', 'titre' => 'Vous avez reçu un message.', 'lien' => '/messages/', 'lu_le' => null, 'cree_le' => Temps::sql()]], 'page' => 1, 'pages' => 1, 'non_lues' => 1] : Avis::liste(self::page());
        if (!$r['elements']) { return self::vide($s['vide'], 'Les réponses, invitations et décisions apparaîtront ici.'); }
        $h = '<div class="px-tete"><p>' . ($r['non_lues'] ? $r['non_lues'] . ($r['non_lues'] > 1 ? ' notifications non lues' : ' notification non lue') : 'Tout est lu.') . '</p>' . ($r['non_lues'] ? self::action('Tout marquer comme lu', 'POST', '/notifications/lues', []) : '') . '</div>' . self::erreur() . '<ul class="px-lignes px-avis">';
        foreach ($r['elements'] as $n) { $lien = str_starts_with($n['lien'], '/') && $n['lien'] !== '/notifications/' ? $n['lien'] : ''; $t = self::e($n['titre']); $h .= '<li' . ($n['lu_le'] ? '' : ' data-non-lu') . '><div><p>' . ($n['lu_le'] ? '' : '<span class="sr">Non lue : </span>') . ($lien ? '<a href="' . esc_url(PME_URL_PUBLIC . $lien) . '"' . ($n['lu_le'] ? '' : ' data-pme-lu="' . (int) $n['id'] . '"') . '>' . $t . '</a>' : $t) . '</p><p class="muet">' . self::e(Avis::GENRES[$n['genre']] ?? '') . ' · ' . self::quand($n['cree_le']) . '</p></div></li>'; }
        return $h . '</ul>' . self::pages($r, Site::url('notifications'));
    }

    // --- Entreprise --------------------------------------------------------
    static function ficheEdition(array $s): string {
        if ($x = self::porte('actif', 'modifier la fiche de votre entreprise')) { return $x; }
        $f = self::apercu() ? ['id' => 0, 'nom' => 'Atelier Exemple', 'siren' => '000000000', 'forme' => 'SARL', 'adresse' => '1 rue de la Fiction', 'code_postal' => '69007', 'ville' => 'Lyon', 'activite' => 'Menuiserie', 'presentation' => '', 'services' => [], 'site' => '', 'reseaux' => [], 'secteur_id' => 0, 'visible' => true, 'version' => 1, 'verifiee' => true] : Site::maVitrine();
        if (!$f) { $v = Site::visiteur(); return $v['entreprise'] ? self::vide("Seul l'administrateur de " . $v['entreprise']['nom'] . ' modifie la fiche.', '', self::rangee(self::bouton('Voir la fiche', esc_url(Site::lienFiche($v['entreprise'])), 'btn-contour'))) : self::vide("Votre compte n'est rattaché à aucune entreprise.", '', self::rangee(self::bouton('Rattacher mon entreprise', self::url('mon-entreprise')))); }
        $h = '<section class="px-carte">' . self::h2($s['titre']) . self::p($s['texte']) . self::form('PUT', '/entreprises/' . $f['id'], '<input type="hidden" name="version" value="' . (int) $f['version'] . '">' . self::saisie('presentation', 'Présentation', ['type' => 'long', 'valeur' => $f['presentation'], 'max' => 3000, 'libre' => true]) . self::saisie('services', 'Services', ['type' => 'lignes', 'valeur' => implode("\n", $f['services']), 'max' => 1600, 'libre' => true, 'aide' => 'Un par ligne, 12 au plus.']) . self::liste('secteur_id', 'Métier', Site::secteurs(), $f['secteur_id'], 'Non précisé')
            . self::saisie('site', 'Site web', ['type' => 'url', 'valeur' => $f['site'], 'max' => 255, 'libre' => true, 'aide' => 'Adresse complète, avec https://']) . self::saisie('reseaux', 'Autres pages web', ['type' => 'lignes', 'valeur' => implode("\n", $f['reseaux']), 'max' => 1600, 'libre' => true, 'aide' => 'Une adresse par ligne, 6 au plus.']) . self::coche('visible', "Afficher la fiche dans l'annuaire", $f['visible'], 'Décochée, la fiche disparaît du site.'), 'Enregistrer la fiche') . '</section>';
        $h .= '<section class="ge-registre"><h2>Données du registre</h2><dl>'; foreach (['Dénomination' => $f['nom'], 'SIREN' => Rendu::siren($f['siren']), 'Forme juridique' => $f['forme'], 'Activité' => $f['activite'], 'Siège' => trim($f['adresse'] . ', ' . $f['code_postal'] . ' ' . $f['ville'], ', ')] as $k => $v) { if ($v !== '' && $v !== null) { $h .= '<div><dt>' . $k . '</dt><dd>' . self::e($v) . '</dd></div>'; } }
        return $h . '</dl><p class="muet">Ces informations ne se modifient pas ici. Une erreur se corrige auprès du registre.</p></section>' . ($f['id'] && $f['visible'] && $f['verifiee'] ? self::rangee(self::bouton('Voir la fiche publique', esc_url(Site::lienFiche($f)), 'btn-contour')) : '');
    }
    static function equipe(array $s): string {
        if (self::porte('actif', '')) { return ''; } $v = Site::visiteur(); $e = self::apercu() ? ['id' => 0, 'nom' => 'Atelier Exemple', 'role' => 'proprietaire'] : $v['entreprise']; if (!$e) { return ''; }
        $id = (int) $e['id']; $chef = $e['role'] === 'proprietaire'; $moi = $v['id']; $h = '<section class="px-carte" id="equipe">' . self::h2($s['titre']);
        if ($chef) {
            $l = self::apercu() ? [['membre' => self::faux(), 'role' => 'proprietaire', 'etat' => 'actif', 'fonction' => 'Gérante'], ['membre' => self::faux('Bruno Exemple'), 'role' => 'membre', 'etat' => 'demande', 'fonction' => '']] : Entreprises::equipe($id);
            $h .= self::p($s['texte']) . '<ul class="px-lignes">';
            foreach ($l as $m) {
                $x = (int) ($m['membre']['id'] ?? 0); $n = $m['membre']['nom'] ?? 'Ancien membre'; $c = "/entreprises/$id/membres/$x"; $h .= '<li><div class="px-auteur"><span class="avatar" aria-hidden="true">' . self::e(Rendu::initiales($n)) . '</span><div><strong>' . self::e($n) . '</strong><span class="muet">' . self::e($m['etat'] === 'demande' ? "Demande à rejoindre l'entreprise" : ($m['role'] === 'proprietaire' ? 'Administrateur' : 'Membre') . ($m['fonction'] !== '' ? ', ' . $m['fonction'] : '')) . '</span></div></div>'
                    . ($m['etat'] === 'demande' ? self::rangee(self::action('Accepter', 'POST', "$c/decision", ['accepter' => true], '', 'btn-action', '', $n), self::action('Refuser', 'POST', "$c/decision", ['accepter' => false], 'Confirmer le refus', 'btn-contour', '', $n)) : ($x === $moi && !self::apercu() ? self::etat('Vous') : self::action('Retirer', 'DELETE', $c, null, 'Confirmer le retrait', 'btn-contour', '', $n))) . '</li>';
            } $h .= '</ul>';
        }
        $seul = $chef && !self::apercu() && Site::seulAdministrateur($moi);
        return $h . ($seul ? Rendu::avis("Vous êtes le seul administrateur. Si vous partez, l'entreprise perd son badge.") : '') . self::rangee(self::action("Quitter l'entreprise", 'DELETE', "/entreprises/$id/membres/$moi", null, $seul ? 'Confirmer : le badge sera retiré' : 'Confirmer mon départ', 'btn-contour', self::chemin('mon-entreprise'))) . self::erreur() . '</section>';
    }
    static function ficheMembres(array $s): string {
        $f = Site::ficheCourante(); if (!$f && !self::apercu()) { return ''; } $id = (int) ($f['id'] ?? 0); $v = Site::visiteur(); $h = '';
        if (Rendu::oui($s, 'suivre') && ($v['actif'] || self::apercu()) && (int) ($v['entreprise']['id'] ?? 0) !== $id) { $x = !self::apercu() && Reseau::suivi($id); $h .= self::rangee(self::action($x ? 'Ne plus suivre' : 'Suivre cette entreprise', 'PUT', "/entreprises/$id/suivi", ['suivre' => !$x])) . self::p($x ? 'Ses publications apparaissent dans votre réseau.' : ''); }
        $l = self::apercu() ? [['id' => 0, 'nom' => 'Alice Exemple', 'fonction' => 'Gérante']] : Entreprises::equipeVisible($id);
        if ($l) { $h .= self::h2($s['titre']) . '<ul class="px-lignes">'; foreach ($l as $m) { $h .= '<li><div class="px-auteur"><span class="avatar" aria-hidden="true">' . self::e(Rendu::initiales($m['nom'])) . '</span><div><strong>' . self::e($m['nom']) . '</strong><span class="muet">' . self::e($m['fonction']) . '</span></div></div>' . ($v['actif'] && $m['id'] !== $v['id'] ? self::action('Inviter', 'POST', '/membres/' . $m['id'] . '/invitation', null, '', 'btn-contour', '', $m['nom']) : '') . '</li>'; } $h .= '</ul>'; }
        return $h === '' ? '' : '<section class="px-carte">' . $h . self::erreur() . '</section>';
    }

    // --- Réseau ------------------------------------------------------------
    static function publier(array $s): string {
        $v = Site::visiteur(); if ((!$v['actif'] && !self::apercu()) || self::num('pub')) { return ''; } if ($x = self::porte('verifie', 'publier et commenter')) { return $x; }
        return '<section class="px-carte">' . self::form('POST', '/publications', self::saisie('texte', $s['label'], ['type' => 'long', 'max' => 3000, 'aide' => $s['aide']]), $s['bouton'], ['suite' => self::chemin('reseau')]) . '</section>';
    }
    static function fil(array $s): string {
        if ($x = self::porte('actif', 'voir les publications du réseau')) { return $x; } $seule = self::num('pub'); $vue = self::lu('vue') === 'suivis' ? 'suivis' : ''; $base = Site::url('reseau');
        $r = self::apercu() ? ['elements' => [['id' => 0, 'texte' => 'Exemple de publication.', 'auteur' => self::faux(), 'cree_le' => self::iso(), 'modifiee' => false, 'a_moi' => false, 'commentaires' => 2]], 'page' => 1, 'pages' => 1] : Reseau::fil($seule ? 1 : self::page(), null, $vue, $seule);
        if ($seule) {
            $h = '<p><a class="lien" href="' . self::url('reseau') . '">Toutes les publications</a></p>'; if (!$r['elements']) { return $h . self::vide("Cette publication n'est plus disponible."); }
            $c = Reseau::fil(self::page(), $seule); $c['elements'] = array_reverse($c['elements']); $h .= '<div id="publication">' . self::publication($r['elements'][0], true) . '</div>' . self::h2($r['elements'][0]['commentaires'] ? 'Commentaires' : 'Aucun commentaire') . '<ul class="px-fil">'; foreach ($c['elements'] as $p) { $h .= '<li>' . self::publication($p, true, $seule) . '</li>'; }
            return $h . '</ul>' . self::pages($c, $base, ['pub' => $seule]) . (self::porte('verifie', 'commenter') ?: '<section class="px-carte">' . self::form('POST', '/publications', '<input type="hidden" name="parent_id" value="' . $seule . '">' . self::saisie('texte', 'Votre commentaire', ['type' => 'long', 'max' => 3000]), 'Commenter') . '</section>');
        }
        $h = self::onglets('Publications', ['' => ['Tout le réseau', $base], 'suivis' => ['Mes relations et suivis', $base . '?vue=suivis']], $vue);
        if (!$r['elements']) { return $h . ($vue ? self::vide('Rien de nouveau de ce côté.', 'Suivez des entreprises depuis leur fiche, ou invitez des personnes.', self::rangee(self::bouton("Ouvrir l'annuaire", self::url('annuaire'), 'btn-contour'))) : self::vide($s['vide'])); }
        $h .= '<ul class="px-fil">'; foreach ($r['elements'] as $p) { $h .= '<li>' . self::publication($p) . '</li>'; } return $h . '</ul>' . self::pages($r, $base, array_filter(['vue' => $vue]));
    }
    private static function publication(array $p, bool $seule = false, int $parent = 0): string {
        $id = $p['id']; $n = $p['commentaires']; $a = (int) ($p['auteur']['id'] ?? 0);
        $h = '<article class="px-carte">' . self::auteur($p['auteur'], self::quand($p['cree_le']) . ($p['modifiee'] ? ' · modifié' : '')) . self::texte($p['texte']) . '<div class="px-pied">' . ($seule ? '' : '<a class="px-discret" href="' . self::url('reseau', ['pub' => $id]) . '#publication">' . ($n ? "$n commentaire" . ($n > 1 ? 's' : '') : 'Commenter') . '</a>');
        if ($p['a_moi']) { $h .= self::action('Supprimer', 'DELETE', "/publications/$id", null, 'Confirmer la suppression', 'px-discret', $seule && !$parent ? self::chemin('reseau') : ''); }
        elseif ($a || self::apercu()) { $h .= self::signaler('publication', $id) . self::action('Bloquer', 'PUT', "/membres/$a/blocage", ['bloquer' => true], 'Confirmer le blocage', 'px-discret', self::chemin('reseau'), $p['auteur']['nom'] ?? ''); }
        return $h . '</div>' . self::erreur() . ($p['a_moi'] ? '<details class="pme-ajout"><summary>Modifier</summary>' . self::form('PUT', "/publications/$id", self::saisie('texte', 'Texte', ['type' => 'long', 'valeur' => $p['texte'], 'max' => 3000]), 'Enregistrer') . '</details>' : '') . '</article>';
    }
    static function relations(array $s): string {
        if (self::porte('actif', '')) { return ''; } $l = self::apercu() ? [['membre' => self::faux(), 'etat' => 'invitee', 'recue' => true]] : Reseau::relations(); $g = ['recues' => [], 'ok' => [], 'envoyees' => []];
        foreach ($l as $r) { if ($r['membre']) { $g[$r['etat'] === 'acceptee' ? 'ok' : ($r['recue'] ? 'recues' : 'envoyees')][] = $r['membre']; } } $h = '<section class="px-carte" id="relations">' . self::h2($s['titre']); if (!$l) { $h .= self::p($s['vide']); }
        $bloc = static function (string $t, array $m, \Closure $f): string { if (!$m) { return ''; } $o = '<h3 class="px-h3">' . self::e($t) . '</h3><ul class="px-lignes px-etroites">'; foreach ($m as $x) { $o .= '<li>' . self::auteur($x) . $f($x) . '</li>'; } return $o . '</ul>'; };
        $h .= $bloc('Invitations reçues', $g['recues'], static fn($x) => self::rangee(self::action('Accepter', 'POST', "/membres/{$x['id']}/invitation/reponse", ['accepter' => true], '', 'btn-action', '', $x['nom']), self::action('Refuser', 'POST', "/membres/{$x['id']}/invitation/reponse", ['accepter' => false], '', 'btn-contour', '', $x['nom'])))
            . $bloc('Relations', $g['ok'], static fn($x) => self::rangee(!empty($x['entreprise']['verifiee']) ? self::bouton('Écrire', self::url('messages', ['membre' => $x['id']]), 'btn-contour btn-petit') : '', self::action('Retirer', 'DELETE', "/membres/{$x['id']}/relation", null, 'Confirmer', 'btn-contour', '', $x['nom'])))
            . $bloc('Invitations envoyées', $g['envoyees'], static fn($x) => self::action('Annuler', 'DELETE', "/membres/{$x['id']}/relation", null, 'Confirmer', 'btn-contour', '', $x['nom'])) . self::erreur() . '</section>';
        if (Rendu::oui($s, 'suggestions')) {
            $x = self::apercu() ? [self::faux('Chloé Exemple')] : Reseau::suggestions(); $h .= '<section class="px-carte"><h2 class="pme-h2">Personnes à connaître</h2>' . ($x ? $bloc('Même métier ou même département', $x, static fn($m) => self::action('Inviter', 'POST', "/membres/{$m['id']}/invitation", null, '', 'btn-contour', '', $m['nom'])) : self::p('Aucune suggestion pour le moment. Seules les personnes qui ont choisi d\'être visibles sont proposées.')) . '<p><a class="lien" href="' . self::url('compte') . '#confidentialite">Choisir si j\'apparais ici</a></p>' . self::erreur() . '</section>';
        } return $h;
    }

    // --- Messages ----------------------------------------------------------
    static function conversations(array $s): string {
        if ($x = self::porte('actif', 'lire vos messages')) { return $x; } $c = self::num('c'); $e = self::num('entreprise'); $m = self::num('membre'); $nom = ''; $impossible = false;
        if ($e && !$c) { $m = Site::interlocuteur($e); try { $nom = Entreprises::fiche($e)['nom']; } catch (Refus) {} $impossible = !$m; } elseif ($m && !$c) { $a = Membre::auteurs([$m])[$m] ?? null; $nom = $a['nom'] ?? ''; $impossible = empty($a['entreprise']['verifiee']); }
        if ($m && !$c && !$impossible) { $c = Messagerie::avec($m); }
        $r = self::apercu() ? ['elements' => [['id' => 0, 'avec' => self::faux(), 'etat' => 'ouverte', 'recue' => true, 'non_lus' => 1, 'actif_le' => self::iso()]], 'page' => 1, 'pages' => 1] : null;
        $d = self::apercu() ? self::discussion(0, ['etat' => 'ouverte', 'recue' => true, 'avec' => self::faux(), 'plus' => false, 'messages' => [['id' => 1, 'a_moi' => false, 'texte' => 'Exemple de message.', 'etat' => 'publie', 'fichier_id' => 0, 'cree_le' => self::iso()]]]) : ($c ? self::lireConversation($c) : ''); $r ??= Messagerie::liste(self::page());
        if ($d === '' && ($m || $e)) { $d = $impossible ? self::vide('Vous ne pouvez pas écrire à ce destinataire.', "L'entreprise n'est pas vérifiée, ou il s'agit de la vôtre.") : '<section class="px-carte">' . self::h2('Écrire à ' . $nom) . self::p("Pour un premier contact, vous envoyez un seul message. La suite s'ouvre quand il est accepté.") . self::form('POST', '/conversations', '<input type="hidden" name="membre_id" value="' . $m . '">' . self::saisie('texte', 'Votre message', ['type' => 'long', 'max' => 5000]), 'Envoyer', ['suite' => self::chemin('messages', '?c={id}')]) . '</section>'; }
        if (!$r['elements'] && $d === '') { return self::vide($s['vide'], 'Pour écrire à une entreprise vérifiée, ouvrez sa fiche.', self::rangee(self::bouton("Ouvrir l'annuaire", self::url('annuaire')))); }
        $h = '<nav class="px-conversations" aria-label="Conversations"><ul>';
        foreach ($r['elements'] as $x) { $a = $x['avec']; $h .= '<li><a href="' . self::url('messages', ['c' => $x['id']]) . '"' . ($x['id'] === $c ? ' aria-current="page"' : '') . '><strong>' . self::e($a['nom'] ?? 'Ancien membre') . '</strong><span class="muet">' . self::e($a['entreprise']['nom'] ?? '') . '</span><span class="muet">' . ($x['etat'] === 'demande' ? ($x['recue'] ? 'Demande reçue' : 'En attente de réponse') : ($x['etat'] === 'refusee' ? 'Fermée' : self::quand($x['actif_le']))) . '</span>' . ($x['non_lus'] && $x['id'] !== $c ? '<span class="px-compte">' . min(99, $x['non_lus']) . '<span class="sr"> non lus</span></span>' : '') . '</a></li>'; }
        return '<div class="px-messagerie"' . ($d !== '' ? ' data-ouverte' : '') . '>' . $h . '</ul>' . self::pages($r, Site::url('messages')) . '</nav><div class="px-discussion">' . ($d !== '' ? '<p class="px-retour"><a class="lien" href="' . self::url('messages') . '">Toutes les conversations</a></p>' . $d : self::p('Choisissez une conversation.')) . '</div></div>';
    }
    private static function lireConversation(int $c): string { try { return self::discussion($c, Messagerie::lire($c)); } catch (Refus $x) { return self::vide($x->getMessage()); } }
    private static function discussion(int $c, array $d): string {
        $l = $d['messages']; $n = $d['avec']['nom'] ?? 'Ancien membre'; $a = (int) ($d['avec']['id'] ?? 0); $h = '<section class="px-carte"><div class="px-tete">' . self::auteur($d['avec']) . ($a ? self::action('Bloquer', 'PUT', "/membres/$a/blocage", ['bloquer' => true], 'Confirmer le blocage', 'btn-contour', self::chemin('messages'), $n) : '') . '</div>' . self::erreur()
            . '<h2 class="sr">Messages avec ' . self::e($n) . '</h2>' . ($d['plus'] ? '<p><button class="btn btn-contour btn-petit" type="button" data-pme-anciens>Voir les messages plus anciens</button></p>' : '') . '<ol class="px-messages" tabindex="0" aria-label="Messages" data-pme-discussion="' . $c . '" data-premier="' . (int) ($l[0]['id'] ?? 0) . '" data-dernier="' . (int) (end($l)['id'] ?? 0) . '" data-signaler="' . self::url('signaler') . '" aria-live="polite">';
        foreach ($l as $m) { $h .= '<li' . ($m['a_moi'] ? ' data-moi' : '') . '><p class="px-bulle">' . ($m['texte'] === null ? '<em>Message retiré.</em>' : nl2br(self::e($m['texte']))) . '</p><p class="muet">' . ($m['a_moi'] ? 'Vous' : self::e($n)) . ', ' . self::quand($m['cree_le']) . (!$m['a_moi'] && $m['texte'] !== null ? ' ' . self::signaler('message', $m['id']) : '') . '</p>' . self::piece((int) $m['fichier_id']) . '</li>'; }
        $h .= '</ol>'; if ($d['etat'] === 'refusee') { return $h . Rendu::avis('Cette conversation est fermée.') . '</section>'; }
        if ($d['etat'] === 'demande') { return $h . ($d['recue'] ? self::p('Acceptez pour pouvoir répondre.') . self::rangee(self::action('Accepter la conversation', 'POST', "/conversations/$c/decision", ['accepter' => true], '', 'btn-action'), self::action('Refuser', 'POST', "/conversations/$c/decision", ['accepter' => false], 'Confirmer le refus')) : Rendu::avis('Votre message est envoyé. Vous pourrez continuer quand il sera accepté.')) . '</section>'; }
        return $h . Rendu::formulaire('repondre', self::saisie('texte', 'Votre réponse', ['type' => 'long', 'max' => 5000]), 'Envoyer', ['conversation' => $c]) . '</section>';
    }

    // --- Forum -------------------------------------------------------------
    static function forumCategories(array $s): string {
        $l = Forum::categories(); $c = self::num('categorie'); if (!$l) { return ''; } $h = '<nav class="px-categories" aria-label="' . esc_attr($s['titre']) . '">' . self::h2($s['titre']) . '<ul><li><a href="' . self::url('forum') . '"' . ($c ? '' : ' aria-current="page"') . '>Tous les sujets</a></li>';
        foreach ($l as $x) { $h .= '<li><a href="' . self::url('forum', ['categorie' => $x['id']]) . '"' . ((int) $x['id'] === $c ? ' aria-current="page"' : '') . '><span>' . self::e($x['nom']) . (Rendu::oui($s, 'descriptions') && $x['description'] !== '' ? '<small>' . self::e($x['description']) . '</small>' : '') . '</span><span class="mono">' . (int) $x['sujets'] . '<span class="sr"> sujets</span></span></a></li>'; } return $h . '</ul></nav>';
    }
    static function forumListe(array $s): string {
        $q = self::lu('q'); $c = self::num('categorie'); $f = in_array(self::lu('filtre'), ['sans-reponse', 'resolus'], true) ? self::lu('filtre') : ''; $r = Forum::liste(self::page(), $c, $q, $f); $base = Site::url('forum'); $g = array_filter(['categorie' => $c, 'q' => $q]);
        $h = '<div class="px-tete"><form class="pme-trouver" role="search" method="get" action="' . self::url('forum') . '">' . ($c ? '<input type="hidden" name="categorie" value="' . $c . '">' : '') . self::saisie('q', $s['label'], ['type' => 'search', 'valeur' => $q, 'max' => 80, 'libre' => true]) . '<button class="btn btn-contour" type="submit">Rechercher</button></form>' . self::bouton($s['bouton'], self::url('nouveau-sujet', array_filter(['categorie' => $c]))) . '</div>';
        $o = []; foreach (['' => 'Derniers sujets', 'sans-reponse' => 'Sans réponse', 'resolus' => 'Résolus'] as $k => $t) { $x = $g + array_filter(['filtre' => $k]); $o[$k] = [$t, $base . ($x ? '?' . http_build_query($x) : '')]; } $h .= self::onglets('Trier les sujets', $o, $f);
        if (!$r['elements']) { return $h . ($q !== '' || $c || $f ? self::vide('Aucun sujet ne correspond.', '', self::rangee(self::bouton('Voir tous les sujets', self::url('forum'), 'btn-contour'))) : self::vide($s['vide'])); }
        $h .= '<ul class="px-sujets">';
        foreach ($r['elements'] as $x) { $a = $x['auteur']; $h .= '<li><div><p class="px-signes">' . ($x['epingle'] ? '<span class="puce">Épinglé</span>' : '') . ($x['resolu'] ? '<span class="puce">Résolu</span>' : '') . ($x['verrouille'] ? '<span class="puce">Fermé</span>' : '') . '<span class="surtitre">' . self::e($x['categorie']) . '</span></p><h3><a href="' . esc_url(Site::lien('sujet', $x['id'], $x['titre'])) . '">' . self::e($x['titre']) . '</a></h3><p class="muet">' . self::e($a['nom'] ?? 'Ancien membre') . ($a && $a['entreprise'] ? ', ' . self::e($a['entreprise']['nom']) : '') . ' · ' . self::quand($x['actif_le'], 'd/m/Y') . '</p></div><p class="px-nombre"><span class="mono">' . $x['reponses'] . '</span> ' . ($x['reponses'] > 1 ? 'réponses' : 'réponse') . '</p></li>'; }
        return $h . '</ul>' . self::pages($r, $base, $g + array_filter(['filtre' => $f]));
    }
    static function forumSujet(array $s): string {
        $id = Site::detail('sujet'); if (!$id && self::apercu()) { $id = Forum::liste(1)['elements'][0]['id'] ?? 0; if (!$id) { return self::vide('Aucun sujet à afficher pour le moment.'); } }
        $d = Forum::lire($id, self::page()); $x = $d['sujet']; $r = $d['reponses']; $v = Site::visiteur(); $lien = Site::lien('sujet', $id, $x['titre']); $solution = 0; foreach ($r['elements'] as $y) { if ($y['solution']) { $solution = $y['id']; } }
        $h = '<nav class="px-ariane" aria-label="Fil d\'Ariane"><a href="' . self::url('forum') . '">Forum</a><span aria-hidden="true">/</span><a href="' . self::url('forum', ['categorie' => $x['categorie_id']]) . '">' . self::e($x['categorie']) . '</a></nav><h1 class="titre">' . self::e($x['titre']) . '</h1><p class="px-signes">' . ($x['epingle'] ? '<span class="puce">Épinglé</span>' : '') . ($x['resolu'] ? '<span class="puce">Résolu</span>' : '') . ($x['verrouille'] ? '<span class="puce">Fermé aux réponses</span>' : '') . '</p>'
            . '<article class="px-carte">' . self::auteur($x['auteur'], self::quand($x['cree_le']) . ($x['modifiee'] ? ' · modifié' : '')) . self::texte($x['texte']) . '<div class="px-pied"><button class="btn px-discret btn-petit" type="button" data-pme-copier="' . esc_url($lien) . '">Copier le lien</button>' . ($x['a_moi'] ? (Forum::supprimable($id, $v['id']) ? self::action('Supprimer', 'DELETE', "/forum/sujets/$id", null, 'Confirmer la suppression', 'px-discret', self::chemin('forum')) : '') : self::signaler('sujet', $id)) . '</div>' . self::erreur() . ($x['a_moi'] ? self::modifier("/forum/sujets/$id", $x['texte']) : '') . '</article>'
            . self::h2($r['total'] ? $r['total'] . ($r['total'] > 1 ? ' réponses' : ' réponse') : 'Aucune réponse pour le moment', 'reponses') . '<ul class="px-fil">';
        foreach ($r['elements'] as $y) {
            if ($y['etat'] !== 'publie') { $h .= '<li class="muet"><em>Cette réponse a été retirée.</em></li>'; continue; } $n = $y['id'];
            $h .= '<li><article class="px-carte' . ($y['solution'] ? ' px-solution' : '') . '" id="reponse-' . $n . '">' . ($y['solution'] ? '<p class="px-signes"><span class="puce">Meilleure réponse</span></p>' : '') . self::auteur($y['auteur'], self::quand($y['cree_le']) . ($y['modifiee'] ? ' · modifié' : '')) . self::texte($y['texte']) . '<div class="px-pied">'
                . ($x['a_moi'] && $v['actif'] ? self::action($y['solution'] ? 'Retirer la meilleure réponse' : 'Choisir comme meilleure réponse', 'PUT', "/forum/sujets/$id/solution", ['reponse_id' => $y['solution'] ? 0 : $n], '', 'px-discret') : '') . ($y['a_moi'] ? self::action('Supprimer', 'DELETE', "/forum/reponses/$n", null, 'Confirmer la suppression', 'px-discret') : self::signaler('reponse', $n)) . '</div>' . self::erreur() . ($y['a_moi'] ? self::modifier("/forum/reponses/$n", $y['texte']) : '') . '</article></li>';
        }
        $h .= '</ul>' . self::pages($r, $lien, [], '#reponses'); if ($x['verrouille']) { return $h . Rendu::avis('Ce sujet est fermé : on ne peut plus y répondre.'); }
        return $h . (self::porte('verifie', 'répondre') ?: '<section class="px-carte">' . self::h2($s['titre']) . self::form('POST', "/forum/sujets/$id/reponses", self::saisie('texte', 'Votre réponse', ['type' => 'long', 'max' => 5000]), $s['bouton']) . '</section>');
    }
    private static function modifier(string $chemin, string $texte): string { return '<details class="pme-ajout"><summary>Modifier</summary>' . self::form('PUT', $chemin, self::saisie('texte', 'Texte', ['type' => 'long', 'valeur' => $texte, 'max' => str_contains($chemin, 'sujets') ? 10000 : 5000]), 'Enregistrer') . '</details>'; }
    static function forumNouveau(array $s): string {
        if ($x = self::porte('verifie', 'ouvrir un sujet')) { return $x; }
        return '<div class="px-deux"><section class="px-carte">' . self::form('POST', '/forum/sujets', self::liste('categorie_id', 'Catégorie', array_column(Forum::categories(), 'nom', 'id'), self::num('categorie'), 'Choisir') . self::saisie('titre', 'Titre', ['min' => 5, 'max' => 160, 'aide' => 'Une question précise obtient de meilleures réponses.']) . self::saisie('texte', 'Votre message', ['type' => 'long', 'min' => 10, 'max' => 10000]), $s['bouton'], ['suite' => self::chemin('forum', '{id}/'), 'brouillon' => 'sujet-' . (int) get_current_user_id(), 'plus' => '<button class="btn btn-contour" type="button" data-pme-apercu>Aperçu</button>'])
            . '<section class="px-apercu" data-pme-rendu hidden aria-live="polite"></section><p class="aide">Votre brouillon reste dans ce navigateur. Il est effacé à la publication ou à la déconnexion.</p></section><aside class="px-carte px-glace">' . self::h2($s['charte_titre']) . self::texte($s['charte']) . '</aside></div>';
    }

    // --- Signalement -------------------------------------------------------
    static function signaler(array|string $s, int $n = 0): string {
        if (is_string($s)) { return parent::signaler($s, $n); } $noms = ['publication' => 'une publication', 'sujet' => 'un sujet du forum', 'reponse' => 'une réponse du forum', 'message' => 'un message', 'appel' => "un appel d'offres", 'entreprise' => "une fiche d'entreprise", 'compte' => 'un compte'];
        $o = self::apercu() ? 'sujet' : self::lu('objet'); $id = self::num('id'); $v = Site::visiteur(); if (!isset($noms[$o]) || (!$id && !self::apercu())) { return self::vide($s['sans_objet'], "Ouvrez le contenu concerné, puis choisissez « Signaler »."); }
        if (!in_array($o, ['sujet', 'reponse', 'entreprise'], true) && ($x = self::porte('connecte', 'signaler ce contenu'))) { return $x; }
        return '<section class="px-carte"><p>Vous signalez <strong>' . self::e($noms[$o]) . '</strong>.</p>' . self::p($s['texte']) . self::form('POST', '/signalements', '<input type="hidden" name="objet" value="' . $o . '"><input type="hidden" name="objet_id" value="' . $id . '">' . self::liste('motif', 'Motif', Moderation::MOTIFS, '', 'Choisir') . self::saisie('description', 'Précisions', ['type' => 'long', 'max' => 2000, 'libre' => true])
            . ($v['connecte'] ? ($v['actif'] ? self::depot('signalement', 'Capture ou document') : '') : self::saisie('email', 'Votre adresse e-mail', ['type' => 'email', 'max' => 100, 'ac' => 'email', 'aide' => 'Pour vous informer de la décision. Elle n\'est pas montrée à l\'auteur.'])), $s['bouton'], ['succes' => $s['succes']]) . '</section>';
    }
}
