/* Formations de l'Académie : une seule liste pour le catalogue (academie.html) et le cours (cours.html).
   Un cours complet a des modules avec des leçons et un quiz. Les autres n'ont que leur plan (« En préparation »).
   Dans chaque question, la première réponse est la bonne : l'ordre est mélangé à l'affichage. */
window.PMEFormations = (function () {
  var PARCOURS = [
    { id: "demarrer", nom: "Démarrer son activité", img: "etabli", duree: "2 h 40", but: "Choisir son statut, embaucher et facturer dans les règles.", cours: ["statut", "employeur", "facture"] },
    { id: "vendre", nom: "Vendre aux entreprises", img: "devis", duree: "4 h 15", but: "Trouver des clients, fixer ses prix et remporter un marché.", cours: ["prospecter", "prix", "appel-d-offres"] },
    { id: "piloter", nom: "Piloter ses chiffres", img: "numerique", duree: "3 h 55", but: "Comprendre son bilan et garder de la trésorerie.", cours: ["bilan", "tresorerie"] }
  ];

  var COURS = {
    "appel-d-offres": {
      nom: "Répondre à un appel d'offres", theme: "Vendre", parcours: "vendre", niveau: "Intermédiaire", duree: "1 h 40", img: "devis", badge: "Appels d'offres",
      texte: "Lire un règlement de consultation, chiffrer, rédiger le mémoire technique, déposer à temps.",
      acquis: ["Trouver en dix minutes les informations qui comptent dans un dossier", "Décider si un marché vaut la peine d'y répondre", "Rédiger un mémoire technique avec des preuves", "Chiffrer et déposer une offre complète, dans les délais"],
      modules: [
        { nom: "Lire un règlement de consultation", duree: "20 min", texte: "Critères, pièces demandées, date limite.",
          lecons: [
            { nom: "Qui est qui dans le dossier", min: 8,
              html: "<p>Un acheteur ne publie pas un seul document, mais un dossier. Chaque pièce a un rôle, et vous n'avez pas besoin de tout lire dans l'ordre.</p><dl class=\"gco-def\"><div><dt>Règlement de consultation (RC)</dt><dd>Les règles du jeu : date limite, pièces à fournir, critères de choix.</dd></div><div><dt>Cahier des clauses techniques (CCTP)</dt><dd>Ce qu'il faut réaliser, avec quelles exigences.</dd></div><div><dt>Cahier des clauses administratives (CCAP)</dt><dd>Les conditions du contrat : délais, paiement, pénalités.</dd></div><div><dt>Acte d'engagement</dt><dd>Le document par lequel vous vous engagez sur un prix.</dd></div></dl><p>Commencez toujours par le règlement de consultation. S'il vous écarte, inutile de lire les cinquante pages du cahier technique.</p>",
              retenir: "Le règlement de consultation se lit en premier : il dit si vous pouvez répondre, et comment.",
              q: ["Vous cherchez la date limite et les critères de choix. Quel document ouvrez-vous ?", ["Le règlement de consultation", "Le cahier des clauses techniques", "L'acte d'engagement"], "Le règlement de consultation rassemble les règles de la procédure."] },
            { nom: "Les trois informations à trouver d'abord", min: 8,
              html: "<p>Prenez un surligneur et cherchez seulement trois choses.</p><ol><li><strong>La date et l'heure limites.</strong> C'est l'heure de réception qui compte, pas celle de l'envoi.</li><li><strong>Les pièces demandées.</strong> Recopiez-les dans une liste à cocher.</li><li><strong>Les critères et leur poids.</strong> Par exemple : prix 40 %, valeur technique 50 %, délai 10 %.</li></ol><div class=\"gco-cas\"><strong>Exemple</strong><p>Un marché de cloisons est noté 60 % sur la technique et 40 % sur le prix. Être le moins cher ne suffit pas : le mémoire technique pèse plus lourd.</p></div>",
              retenir: "Le poids des critères vous dit où passer votre temps.",
              q: ["Un marché est noté 60 % sur la technique et 40 % sur le prix. Où mettre le plus d'effort ?", ["Dans le mémoire technique", "Dans la baisse du prix", "Dans la présentation de l'entreprise"], "Le critère le plus lourd est la valeur technique : c'est le mémoire qui la démontre."] }
          ],
          quiz: [
            ["Quel document décrit ce qu'il faut réaliser ?", ["Le cahier des clauses techniques", "Le règlement de consultation", "L'acte d'engagement"], "Le CCTP contient les exigences techniques."],
            ["Quelle heure est retenue pour savoir si une offre est à temps ?", ["L'heure de réception de l'offre complète", "L'heure du début de l'envoi", "L'heure de création du fichier"], "Une offre reçue après l'heure limite est écartée, même envoyée avant."],
            ["Où trouve-t-on les pénalités de retard ?", ["Dans le cahier des clauses administratives", "Dans l'avis de publicité seulement", "Dans le mémoire technique"], "Le CCAP fixe les conditions du contrat."],
            ["À quoi sert la liste à cocher des pièces ?", ["À déposer un dossier complet", "À calculer son prix", "À négocier le délai"], "Une pièce oubliée peut faire écarter une bonne offre."]
          ] },
        { nom: "Décider d'y aller ou non", duree: "18 min", texte: "La grille en cinq questions.",
          lecons: [
            { nom: "La grille en cinq questions", min: 7,
              html: "<p>Répondre prend souvent plusieurs jours de travail. Posez-vous cinq questions avant de commencer.</p><ol><li>Savons-nous faire ce travail, avec des références proches ?</li><li>Avons-nous l'équipe disponible aux dates prévues ?</li><li>Le budget couvre-t-il nos coûts et notre marge ?</li><li>Pouvons-nous avancer les achats en attendant le paiement ?</li><li>Avons-nous le temps de bien répondre avant la date limite ?</li></ol><p>À partir de deux « non », il vaut mieux passer son tour, ou répondre à plusieurs.</p>",
              retenir: "Refuser un marché qui ne vous convient pas, c'est du temps gagné pour le bon.",
              q: ["Votre équipe est déjà prise aux dates prévues et vous n'avez aucune référence proche. Que faire ?", ["Passer son tour ou chercher un partenaire", "Répondre quand même avec un prix bas", "Répondre sans parler des délais"], "Deux « non » sur cinq : le risque est trop élevé pour y aller seul."] },
            { nom: "Répondre à plusieurs", min: 7,
              html: "<p>Un marché trop grand n'est pas forcément perdu. Il y a deux façons d'y aller ensemble.</p><dl class=\"gco-def\"><div><dt>Le groupement</dt><dd>Plusieurs entreprises répondent ensemble et signent toutes le marché. L'une d'elles, le mandataire, parle à l'acheteur.</dd></div><div><dt>La sous-traitance</dt><dd>Vous signez seul et confiez une partie du travail. Vous restez responsable de tout, et l'acheteur doit accepter le sous-traitant.</dd></div></dl><p>Regardez aussi si le marché est découpé en lots : vous pouvez parfois répondre à un seul.</p>",
              retenir: "En groupement, tout le monde signe. En sous-traitance, vous restez seul responsable.",
              q: ["Dans quel cas restez-vous responsable de tout le travail devant l'acheteur ?", ["En sous-traitance", "Quand le marché a des lots", "Quand un autre est mandataire du groupement"], "Le titulaire répond du travail de ses sous-traitants."] }
          ],
          quiz: [
            ["Combien de « non » dans la grille doivent vous alerter ?", ["Deux", "Cinq", "Aucun, il faut toujours répondre"], "À partir de deux, passez votre tour ou répondez à plusieurs."],
            ["Qui parle à l'acheteur dans un groupement ?", ["Le mandataire", "Le sous-traitant", "Chaque entreprise de son côté"], "Le mandataire représente le groupement."],
            ["Un marché est découpé en lots. Qu'est-ce que cela change ?", ["Vous pouvez viser seulement le lot qui vous convient", "Vous devez répondre à tous les lots", "Le prix n'est plus un critère"], "Les lots ouvrent le marché aux petites entreprises. Le règlement précise combien de lots vous pouvez demander."],
            ["Pourquoi regarder sa trésorerie avant de répondre ?", ["Il faut souvent payer les achats avant d'être payé", "L'acheteur demande un prêt", "Le dépôt d'une offre est payant"], "Le décalage entre dépenses et paiement peut mettre l'entreprise en difficulté."]
          ] },
        { nom: "Rédiger le mémoire technique", duree: "34 min", texte: "Répondre point par point, avec des preuves.",
          lecons: [
            { nom: "Suivre le plan de l'acheteur", min: 15,
              html: "<p>La personne qui note votre offre a une grille devant elle. Facilitez-lui la tâche : reprenez les critères du règlement, dans le même ordre et avec les mêmes mots.</p><div class=\"gco-cas\"><strong>Exemple de plan</strong><p>1. Compréhension du besoin<br>2. Équipe et organisation du chantier<br>3. Matériaux et méthodes<br>4. Planning<br>5. Qualité, sécurité et environnement</p></div><p>Évitez de copier le mémoire du marché précédent. Un nom de client oublié se voit tout de suite.</p>",
              retenir: "Un critère, un titre. La note se donne plus facilement quand la réponse est au bon endroit.",
              q: ["Dans quel ordre présenter votre mémoire ?", ["Dans l'ordre des critères du règlement", "En commençant par l'histoire de l'entreprise", "Dans l'ordre de votre dernier mémoire"], "L'acheteur suit sa grille : suivez-la aussi."] },
            { nom: "Remplacer les promesses par des preuves", min: 15,
              html: "<p>« Nous sommes réactifs et sérieux » n'aide personne à vous noter. Une preuve, si.</p><dl class=\"gco-def\"><div><dt>Promesse</dt><dd>« Nous intervenons rapidement. »</dd></div><div><dt>Preuve</dt><dd>« Deux poseurs basés à 12 km, intervention sous 24 heures, comme sur le chantier de l'école voisine en 2025. »</dd></div></dl><p>Vos meilleures preuves : une photo de chantier, un planning, une fiche produit, le nom et la qualification des personnes qui viendront.</p>",
              retenir: "Pour chaque phrase, demandez-vous : qu'est-ce qui le prouve ?",
              q: ["Quelle phrase aide le plus l'acheteur à vous noter ?", ["« Deux poseurs qualifiés, présents du 3 au 14 mars, planning joint »", "« Une équipe motivée à votre écoute »", "« Une entreprise reconnue pour son sérieux »"], "Elle donne des faits que l'acheteur peut vérifier."] }
          ],
          quiz: [
            ["À quoi sert le mémoire technique ?", ["À démontrer la qualité de votre réponse au besoin", "À donner le détail du prix", "À prouver que vous payez vos impôts"], "Il répond aux critères techniques du règlement."],
            ["Quel est le risque de copier un ancien mémoire ?", ["Répondre à côté du besoin", "Payer une pénalité", "Aucun, c'est conseillé"], "Chaque acheteur a son besoin et ses critères."],
            ["Quelle est la meilleure preuve de votre expérience ?", ["Un chantier comparable, avec photo et date", "Un slogan", "Le nombre de pages du dossier"], "Une référence proche rassure plus que tout."],
            ["Un critère porte sur l'environnement, mais vous avez peu à dire. Que faire ?", ["Décrire simplement vos pratiques réelles", "Ne rien écrire", "Inventer un label"], "Le tri des déchets ou des trajets groupés comptent. Une fausse déclaration peut vous exclure."]
          ] },
        { nom: "Chiffrer et déposer l'offre", duree: "28 min", texte: "Décomposition du prix, dépôt en ligne.",
          lecons: [
            { nom: "Construire son prix", min: 12,
              html: "<p>Partez de vos coûts, jamais du prix que vous imaginez chez les autres.</p><ol><li>Les heures de travail, au coût réel de l'heure.</li><li>Les matériaux et la location.</li><li>Les frais généraux : véhicule, assurance, bureau.</li><li>La marge.</li></ol><div class=\"gco-cas\"><strong>Exemple</strong><p>Travail 6 000 €, matériaux 3 000 €, frais 1 500 €. Le coût est de 10 500 €. Avec 10 % ajoutés au coût, le prix est de 11 550 € hors taxes.</p></div><p>Un prix très bas peut vous être reproché : l'acheteur vous demandera de le justifier.</p>",
              retenir: "Coûts, frais, marge : si l'un manque, vous travaillez à perte.",
              q: ["Le coût est de 10 500 €. Vous y ajoutez 10 %. Quel est le prix hors taxes ?", ["11 550 €", "10 600 €", "12 600 €"], "10 % de 10 500 € font 1 050 €, soit 11 550 €."] },
            { nom: "Déposer sans stress", min: 12,
              html: "<p>Le dépôt se fait le plus souvent en ligne, sur la plateforme indiquée par l'acheteur.</p><ol><li>Créez votre compte et testez la plateforme plusieurs jours avant.</li><li>Nommez vos fichiers clairement et vérifiez votre liste de pièces.</li><li>Déposez la veille, pas la dernière heure.</li><li>Gardez l'accusé de réception.</li></ol><p>Si votre offre n'est pas retenue, demandez pourquoi. La réponse vous servira pour le prochain marché.</p>",
              retenir: "Déposez la veille et gardez l'accusé de réception.",
              q: ["Quand déposer votre offre ?", ["La veille, au plus tard", "Dans la dernière heure", "Dès que le prix est prêt, même sans les autres pièces"], "Un fichier trop lourd ou une coupure suffit à dépasser l'heure limite."] }
          ],
          quiz: [
            ["Par quoi commence un bon chiffrage ?", ["Par vos coûts réels", "Par le prix du concurrent", "Par le budget que vous espérez"], "Vos coûts sont la seule base sûre."],
            ["Votre prix est très inférieur aux autres. Que peut faire l'acheteur ?", ["Vous demander de le justifier", "Vous attribuer le marché sans vérifier", "Augmenter votre prix"], "Une offre anormalement basse doit être expliquée."],
            ["Que garder après un dépôt en ligne ?", ["L'accusé de réception", "Le mot de passe de l'acheteur", "Rien, la plateforme garde tout"], "C'est votre preuve de dépôt, avec la date et l'heure."],
            ["Votre offre est refusée. Quelle est la bonne suite ?", ["Demander les raisons pour progresser", "Ne plus répondre à cet acheteur", "Renvoyer la même offre"], "Connaître vos points faibles prépare la réponse suivante."]
          ] }
      ],
      examen: [
        ["Vous avez dix minutes pour juger un dossier. Que lisez-vous ?", ["Le règlement de consultation", "Tout le cahier technique", "Le modèle d'acte d'engagement"], "Il donne la date, les pièces et les critères."],
        ["La limite est à 12 h. Votre envoi commence à 11 h 58 et finit à 12 h 03. Que se passe-t-il ?", ["L'offre arrive trop tard", "L'offre est acceptée", "La limite est repoussée"], "C'est la fin de la réception qui compte."],
        ["Critères : prix 30 %, technique 70 %. Quelle stratégie choisir ?", ["Soigner le mémoire technique", "Baisser le prix au maximum", "Raccourcir le mémoire"], "70 % de la note se joue sur la technique."],
        ["Le marché est trop grand pour vous. Quelle solution garde chaque entreprise signataire ?", ["Le groupement", "La sous-traitance", "L'abandon"], "Dans un groupement, toutes les entreprises s'engagent."],
        ["Quel titre donner à la partie qui répond au critère « Organisation du chantier » ?", ["« Organisation du chantier »", "« Notre histoire »", "« Divers »"], "Reprenez les mots de l'acheteur."],
        ["Que mettre à la place de « nous sommes réactifs » ?", ["Un délai précis et un exemple daté", "« Nous sommes très réactifs »", "Le logo de l'entreprise"], "Une preuve se vérifie, pas une promesse."],
        ["Coûts : travail 4 000 €, matériaux 2 000 €, frais 1 000 €. Quel est le prix hors taxes en ajoutant 10 % ?", ["7 700 €", "7 000 €", "6 600 €"], "Le coût total est de 7 000 €, plus 700 €."],
        ["Que faire plusieurs jours avant la date limite ?", ["Tester la plateforme de dépôt", "Attendre les dernières questions", "Envoyer seulement le prix"], "Vous évitez les mauvaises surprises de la dernière heure."]
      ]
    },
    prospecter: { nom: "Prospecter d'autres entreprises", theme: "Vendre", parcours: "vendre", niveau: "Débutant", duree: "1 h 30", img: "bureaux", badge: "Prospection", texte: "Cibler à partir de l'annuaire, écrire un premier message qui obtient une réponse, relancer sans insister.", plan: ["Choisir ses cibles dans l'annuaire", "Écrire un premier message", "Préparer le premier appel", "Relancer sans insister"] },
    prix: { nom: "Fixer ses prix de prestation", theme: "Vendre", parcours: "vendre", niveau: "Débutant", duree: "1 h 05", img: "metallerie", badge: "Prix", texte: "Du prix de revient horaire au prix de vente, sans brader ni perdre le marché.", plan: ["Calculer son coût horaire", "Passer du coût au prix de vente", "Défendre son prix"] },
    employeur: { nom: "Devenir employeur en une heure", theme: "Démarrer", parcours: "demarrer", niveau: "Débutant", duree: "55 min", img: "boulangerie", badge: "Employeur", texte: "Contrat, déclaration préalable, paie : ce qu'il faut savoir avant le premier recrutement.", plan: ["Choisir le contrat", "Faire la déclaration préalable", "Comprendre la paie", "Accueillir son salarié"] },
    statut: { nom: "Choisir son statut juridique", theme: "Démarrer", parcours: "demarrer", niveau: "Débutant", duree: "50 min", img: "juridique", badge: "Statut juridique", texte: "Comparer les statuts selon la protection du dirigeant, le coût et les projets d'associés.", plan: ["Les questions à se poser", "Comparer les statuts", "Prendre sa décision"] },
    facture: { nom: "Passer à la facture électronique", theme: "Démarrer", parcours: "demarrer", niveau: "Intermédiaire", duree: "55 min", img: "numerique", badge: "Facture électronique", texte: "Choisir sa plateforme, préparer ses données clients, tester avant l'échéance.", plan: ["Comprendre ce qui change", "Choisir sa plateforme", "Préparer ses données clients", "Faire un premier test", "Organiser ses factures reçues"] },
    bilan: { nom: "Lire son bilan en une heure", theme: "Piloter", parcours: "piloter", niveau: "Intermédiaire", duree: "2 h 10", img: "forum", badge: "Lecture du bilan", texte: "Les six chiffres à regarder chaque année avec son expert-comptable, et les questions à lui poser.", plan: ["Le chiffre d'affaires", "La marge", "Le résultat", "La trésorerie", "Les dettes", "Les capitaux propres"] },
    tresorerie: { nom: "Construire son prévisionnel de trésorerie", theme: "Piloter", parcours: "piloter", niveau: "Intermédiaire", duree: "1 h 45", img: "entrepot", badge: "Trésorerie", texte: "Un tableur sur douze mois, mis à jour en dix minutes par semaine.", plan: ["Lister ses encaissements", "Lister ses dépenses", "Monter le tableau sur douze mois", "Repérer les mois difficiles", "Le mettre à jour chaque semaine"] }
  };

  /* Progression gardée dans ce navigateur : { cours: { faits: [étapes], scores: {étape: %}, ici: étape, fini: date } } */
  var CLE = "pme-academie";
  function tout() { try { return JSON.parse(localStorage.getItem(CLE)) || {}; } catch (e) { return {}; } }
  function suivi(id) { var s = tout()[id] || {}; return { faits: s.faits || [], scores: s.scores || {}, ici: s.ici || "", fini: s.fini || "" }; }
  function garder(id, s) { try { var t = tout(); t[id] = s; localStorage.setItem(CLE, JSON.stringify(t)); } catch (e) {} }
  function membre() { try { var t = localStorage.getItem("pme-demo"); return t === "entreprise" || t === "client"; } catch (e) { return false; } }

  /* Toutes les étapes d'un cours, dans l'ordre : leçons, quiz de module, examen */
  function etapes(id) {
    var c = COURS[id], l = [];
    if (!c || !c.modules) return l;
    c.modules.forEach(function (m, i) {
      m.lecons.forEach(function (x, j) { l.push({ id: "m" + (i + 1) + "-" + (j + 1), genre: "lecon", module: i, nom: x.nom, lecon: x }); });
      l.push({ id: "m" + (i + 1) + "-quiz", genre: "quiz", module: i, nom: "Quiz du module " + (i + 1), questions: m.quiz });
    });
    l.push({ id: "examen", genre: "examen", module: -1, nom: "Examen final", questions: c.examen });
    return l;
  }
  function pct(id) { var e = etapes(id); return e.length && membre() ? Math.round(suivi(id).faits.length / e.length * 100) : 0; }
  function ecusson(nom, gagne) {
    return '<svg class="ecusson' + (gagne ? " gagne" : "") + '" viewBox="0 0 120 132" aria-hidden="true"><path class="e-fond" d="M60 4 112 33v66L60 128 8 99V33z"/><path class="e-trait" d="M60 14 103 38v56L60 118 17 94V38z"/><circle class="e-rond" cx="60" cy="58" r="22"/><path class="e-coche" d="m49 59 8 8 15-17"/><path class="e-ruban" d="M40 98h40"/></svg>';
  }
  return { PARCOURS: PARCOURS, COURS: COURS, SEUIL: 70, tout: tout, suivi: suivi, garder: garder, membre: membre, etapes: etapes, pct: pct, ecusson: ecusson };
})();
