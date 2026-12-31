<?php
declare(strict_types=1);
namespace PME\Widgets;
use Elementor\{Controls_Manager as C, Widget_Base, Group_Control_Typography};

/** Base commune : réglages tirés du catalogue, rendu confié à Rendu. Aucun accès aux données ici. */
abstract class Bloc extends Widget_Base {
    const BLOC = '';
    public function get_name() { return 'pme-' . static::BLOC; }
    public function get_title() { return Catalogue::blocs()[static::BLOC]['titre']; }
    public function get_icon() { return Catalogue::blocs()[static::BLOC]['icone']; }
    public function get_categories() { return ['pme-online']; }
    public function get_keywords() { return ['pme', 'annuaire', 'entreprise', static::BLOC]; }
    public function get_style_depends() { return ['pme-widgets']; }
    public function get_script_depends() { return ['pme-widgets']; }
    public function has_widget_inner_wrapper(): bool { return false; }
    /** Jamais mis en cache par Elementor : le badge et les droits se lisent à chaque affichage. */
    protected function is_dynamic_content(): bool { return true; }

    protected function register_controls() {
        $this->start_controls_section('contenu', ['label' => 'Contenu', 'tab' => C::TAB_CONTENT]);
        foreach (Catalogue::blocs()[static::BLOC]['champs'] as $nom => $c) {
            $this->add_control($nom, ['label' => $c[0], 'label_block' => in_array($c[1], ['texte', 'long'], true)] + match ($c[1]) {
                'long' => ['type' => C::TEXTAREA, 'default' => $c[2], 'rows' => 3], 'oui' => ['type' => C::SWITCHER, 'default' => $c[2], 'return_value' => 'yes', 'label_on' => 'Oui', 'label_off' => 'Non'],
                'nombre' => ['type' => C::NUMBER, 'default' => $c[2], 'min' => $c[3][0], 'max' => $c[3][1]], 'image' => ['type' => C::MEDIA, 'default' => ['url' => '', 'id' => '']], default => ['type' => C::TEXT, 'default' => $c[2]] });
        }
        $this->end_controls_section();
        $this->start_controls_section('style', ['label' => 'Apparence', 'tab' => C::TAB_STYLE]);
        $this->add_control('couleur_action', ['label' => 'Couleur des boutons', 'type' => C::COLOR, 'selectors' => ['{{WRAPPER}} .pmew' => '--pme-action: {{VALUE}};']]);
        $this->add_control('couleur_texte', ['label' => 'Couleur du texte', 'type' => C::COLOR, 'selectors' => ['{{WRAPPER}} .pmew' => 'color: {{VALUE}};']]);
        $this->add_responsive_control('largeur', ['label' => 'Largeur maximale', 'type' => C::SLIDER, 'size_units' => ['px', '%'], 'range' => ['px' => ['min' => 280, 'max' => 1400]], 'selectors' => ['{{WRAPPER}} .pmew' => 'max-width: {{SIZE}}{{UNIT}};']]);
        $this->add_responsive_control('marge', ['label' => 'Espace intérieur', 'type' => C::DIMENSIONS, 'size_units' => ['px'], 'selectors' => ['{{WRAPPER}} .pmew' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};']]);
        $this->add_control('arrondi', ['label' => 'Arrondi des cadres', 'type' => C::SLIDER, 'range' => ['px' => ['min' => 0, 'max' => 32]], 'selectors' => ['{{WRAPPER}} .pmew' => '--r-carte: {{SIZE}}px; --r-panneau: {{SIZE}}px;']]);
        $this->add_group_control(Group_Control_Typography::get_type(), ['name' => 'typo_titre', 'label' => 'Titres', 'selector' => '{{WRAPPER}} .pmew h1, {{WRAPPER}} .pmew h2']);
        $this->end_controls_section();
    }
    protected function render() {
        $e = \Elementor\Plugin::$instance; $s = array_intersect_key((array) $this->get_settings_for_display(), Catalogue::blocs()[static::BLOC]['champs']);
        echo Rendu::bloc(static::BLOC, $s, $e->editor->is_edit_mode() || $e->preview->is_preview_mode()); // Le rendu échappe chaque valeur.
    }
    /** Rien n'est recopié dans le contenu de la page : une copie figée garderait un ancien badge. */
    public function render_plain_content() {}
}
final class Recherche extends Bloc { const BLOC = 'recherche'; }
final class AnnuaireFiltres extends Bloc { const BLOC = 'annuaire-filtres'; }
final class AnnuaireListe extends Bloc { const BLOC = 'annuaire-liste'; }
final class AnnuaireCarte extends Bloc { const BLOC = 'annuaire-carte'; }
final class FicheIdentite extends Bloc { const BLOC = 'fiche-identite'; }
final class FicheDetails extends Bloc { const BLOC = 'fiche-details'; }
final class FicheActions extends Bloc { const BLOC = 'fiche-actions'; }
final class Revendication extends Bloc { const BLOC = 'revendication'; }
final class Dossier extends Bloc { const BLOC = 'dossier'; }
final class Rattachement extends Bloc { const BLOC = 'rattachement'; }
final class Connexion extends Bloc { const BLOC = 'connexion'; }
final class Inscription extends Bloc { const BLOC = 'inscription'; }
final class MotDePasse extends Bloc { const BLOC = 'mot-de-passe'; }
final class EspaceMenu extends Bloc { const BLOC = 'espace-menu'; }
final class Profil extends Bloc { const BLOC = 'profil'; }
final class Securite extends Bloc { const BLOC = 'securite'; }
final class Preferences extends Bloc { const BLOC = 'preferences'; }
final class Confidentialite extends Bloc { const BLOC = 'confidentialite'; }
final class Decisions extends Bloc { const BLOC = 'decisions'; }
final class Notifications extends Bloc { const BLOC = 'notifications'; }
final class FicheEdition extends Bloc { const BLOC = 'fiche-edition'; }
final class Equipe extends Bloc { const BLOC = 'equipe'; }
final class FicheMembres extends Bloc { const BLOC = 'fiche-membres'; }
final class Publier extends Bloc { const BLOC = 'publier'; }
final class Fil extends Bloc { const BLOC = 'fil'; }
final class Relations extends Bloc { const BLOC = 'relations'; }
final class Conversations extends Bloc { const BLOC = 'conversations'; }
final class ForumCategories extends Bloc { const BLOC = 'forum-categories'; }
final class ForumListe extends Bloc { const BLOC = 'forum-liste'; }
final class ForumSujet extends Bloc { const BLOC = 'forum-sujet'; }
final class ForumNouveau extends Bloc { const BLOC = 'forum-nouveau'; }
final class Signaler extends Bloc { const BLOC = 'signaler'; }
final class DevisDemande extends Bloc { const BLOC = 'devis-demande'; }
final class DevisListe extends Bloc { const BLOC = 'devis-liste'; }
final class AppelsListe extends Bloc { const BLOC = 'appels-liste'; }
final class AppelDetail extends Bloc { const BLOC = 'appel-detail'; }
final class AppelPublier extends Bloc { const BLOC = 'appel-publier'; }
final class AppelsMiens extends Bloc { const BLOC = 'appels-miens'; }
final class GuideListe extends Bloc { const BLOC = 'guide-liste'; }
final class GuideFiche extends Bloc { const BLOC = 'guide-fiche'; }
final class AcademieListe extends Bloc { const BLOC = 'academie-liste'; }
final class Cours extends Bloc { const BLOC = 'cours'; }
final class Blog extends Bloc { const BLOC = 'blog'; }
final class Questions extends Bloc { const BLOC = 'questions'; }
final class AccueilApercu extends Bloc { const BLOC = 'accueil-apercu'; }
final class AccueilBadge extends Bloc { const BLOC = 'accueil-badge'; }
final class AccueilConstat extends Bloc { const BLOC = 'accueil-constat'; }
final class AccueilEtapes extends Bloc { const BLOC = 'accueil-etapes'; }
final class AccueilFinal extends Bloc { const BLOC = 'accueil-final'; }
final class AccueilHeros extends Bloc { const BLOC = 'accueil-heros'; }
final class AccueilQuestions extends Bloc { const BLOC = 'accueil-questions'; }
final class AccueilUsages extends Bloc { const BLOC = 'accueil-usages'; }
final class EspacePartenaire extends Bloc { const BLOC = 'espace-partenaire'; }
final class Partenaire extends Bloc { const BLOC = 'partenaire'; }
final class AcademieEtapes extends Bloc { const BLOC = 'academie-etapes'; }
final class AcademieParcours extends Bloc { const BLOC = 'academie-parcours'; }
final class AcademieTete extends Bloc { const BLOC = 'academie-tete'; }
final class Faq extends Bloc { const BLOC = 'faq'; }
final class GuideForum extends Bloc { const BLOC = 'guide-forum'; }
final class GuideParcours extends Bloc { const BLOC = 'guide-parcours'; }
final class PartenaireBlog extends Bloc { const BLOC = 'partenaire-blog'; }
final class PartenaireClair extends Bloc { const BLOC = 'partenaire-clair'; }
final class RessourcesBibliotheque extends Bloc { const BLOC = 'ressources-bibliotheque'; }
final class RessourcesCalcul extends Bloc { const BLOC = 'ressources-calcul'; }
final class RessourcesParcours extends Bloc { const BLOC = 'ressources-parcours'; }
final class RessourcesPortes extends Bloc { const BLOC = 'ressources-portes'; }
final class RessourcesTete extends Bloc { const BLOC = 'ressources-tete'; }
final class RessourcesThemes extends Bloc { const BLOC = 'ressources-themes'; }
final class AnnuaireInviter extends Bloc { const BLOC = 'annuaire-inviter'; }
final class AnnuaireTete extends Bloc { const BLOC = 'annuaire-tete'; }
final class AppelsTete extends Bloc { const BLOC = 'appels-tete'; }
final class DevisGaranties extends Bloc { const BLOC = 'devis-garanties'; }
final class DevisTete extends Bloc { const BLOC = 'devis-tete'; }
final class ForumPied extends Bloc { const BLOC = 'forum-pied'; }
final class ForumTete extends Bloc { const BLOC = 'forum-tete'; }
final class InscriptionAvantages extends Bloc { const BLOC = 'inscription-avantages'; }
final class OpportunitesComment extends Bloc { const BLOC = 'opportunites-comment'; }
final class OpportunitesTete extends Bloc { const BLOC = 'opportunites-tete'; }
final class OpportunitesVoies extends Bloc { const BLOC = 'opportunites-voies'; }
final class ReseauRail extends Bloc { const BLOC = 'reseau-rail'; }
final class ReseauTete extends Bloc { const BLOC = 'reseau-tete'; }
function classes(): array { return [Recherche::class, AnnuaireFiltres::class, AnnuaireListe::class, AnnuaireCarte::class, FicheIdentite::class, FicheDetails::class, FicheActions::class, Revendication::class, Dossier::class, Rattachement::class, Connexion::class, Inscription::class, MotDePasse::class, EspaceMenu::class, Profil::class, Securite::class, Preferences::class, Confidentialite::class, Decisions::class, Notifications::class, FicheEdition::class, Equipe::class, FicheMembres::class, Publier::class, Fil::class, Relations::class, Conversations::class, ForumCategories::class, ForumListe::class, ForumSujet::class, ForumNouveau::class, Signaler::class, DevisDemande::class, DevisListe::class, AppelsListe::class, AppelDetail::class, AppelPublier::class, AppelsMiens::class, GuideListe::class, GuideFiche::class, AcademieListe::class, Cours::class, Blog::class, Questions::class, AccueilApercu::class, AccueilBadge::class, AccueilConstat::class, AccueilEtapes::class, AccueilFinal::class, AccueilHeros::class, AccueilQuestions::class, AccueilUsages::class, EspacePartenaire::class, Partenaire::class, AcademieEtapes::class, AcademieParcours::class, AcademieTete::class, Faq::class, GuideForum::class, GuideParcours::class, PartenaireBlog::class, PartenaireClair::class, RessourcesBibliotheque::class, RessourcesCalcul::class, RessourcesParcours::class, RessourcesPortes::class, RessourcesTete::class, RessourcesThemes::class, AnnuaireInviter::class, AnnuaireTete::class, AppelsTete::class, DevisGaranties::class, DevisTete::class, ForumPied::class, ForumTete::class, InscriptionAvantages::class, OpportunitesComment::class, OpportunitesTete::class, OpportunitesVoies::class, ReseauRail::class, ReseauTete::class]; }
