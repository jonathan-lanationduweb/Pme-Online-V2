/* Textes des fiches du Guide PME, ouverts par article.html?f=<id>.
   « Recruter son premier salarié » est écrite directement dans article.html. Textes de maquette, à faire relire. */
window.PMEFiches = (() => {
  const CA = ['CA', 'Claire Aubert', 'expert-comptable'], TR = ['TR', 'Thomas Renaud', 'avocat en droit des affaires'], RE = ['PO', 'La rédaction', 'PME-Online'];
  const ol = l => `<ol class="gar-etapes">${l.map(([t, d]) => `<li><h3>${t}</h3><p>${d}</p></li>`).join('')}</ol>`;
  const ul = l => `<ul>${l.map(x => `<li>${x}</li>`).join('')}</ul>`;
  const p = (...l) => l.map(x => `<p>${x}</p>`).join('');
  const modele = (t, x) => `<div class="gar-modele"><h3>${t}</h3><p>${x}</p></div>`;
  const chiffre = (n, t) => `<figure class="gar-chiffre"><p class="mono">${n}</p><figcaption>${t} <span class="fictif">(exemple fictif)</span></figcaption></figure>`;
  const FICHES = {
    statut: { rub: 'Créer', type: 'Fiche', min: 11, date: '12/12/2026', par: TR, titre: 'SAS, SARL ou entreprise individuelle : le bon statut pour démarrer',
      chapo: "Le statut décide de trois choses : ce que vous risquez personnellement, votre protection sociale et la façon de faire entrer un associé. Partez de votre situation, pas de la mode.",
      parties: [
        ['Trois questions avant de choisir', p("Serez-vous seul ou à plusieurs ? Aurez-vous besoin d'investisseurs ? Quel revenu devez-vous tirer de l'activité la première année ? Ces trois réponses éliminent déjà la moitié des options.", "Un statut se change plus tard, mais cela coûte du temps et des frais. Choisissez pour les trois prochaines années.")],
        ['Les trois statuts en bref', ul(["<strong>Entreprise individuelle :</strong> la plus simple à créer. Depuis 2022, vos biens personnels sont séparés de ceux de l'activité ;", "<strong>SARL, ou EURL si vous êtes seul :</strong> un cadre fixé par la loi, rassurant en famille. Le gérant majoritaire est travailleur indépendant ;", "<strong>SAS, ou SASU si vous êtes seul :</strong> des statuts libres, pratiques pour accueillir des associés. Le président relève du régime général, sans assurance chômage."])],
        ['Comment trancher', ol([['Vous testez une idée, seul', "L'entreprise individuelle suffit, avec le régime micro si votre chiffre d'affaires reste sous les plafonds."], ['Vous travaillez en famille', 'La SARL limite les mauvaises surprises : ses règles sont écrites dans la loi.'], ['Vous cherchez des investisseurs', "La SAS permet d'organiser librement l'entrée et la sortie des associés."]])],
        ['À retenir', ul(['simulez votre revenu net dans deux statuts avant de décider ;', 'faites relire les statuts, même « types » ;', 'une banque peut demander votre caution personnelle, quel que soit le statut.'])]],
      lies: ['reprise', 'cgv', 'prix'], cours: ['statut', 'Choisir son statut juridique', '50 min'] },
    prix: { rub: 'Gérer', type: 'Fiche', min: 9, date: '10/12/2026', par: CA, titre: 'Calculer son prix de revient horaire',
      chapo: "Le prix de revient horaire est ce que vous coûte une heure vendue. En dessous, chaque chantier vous fait perdre de l'argent. Le calcul tient en trois lignes.",
      parties: [
        ['Compter les heures vraiment vendues', p("Une année compte environ 1 600 heures de travail. Retirez les devis, les trajets, l'administratif et les creux : il reste souvent 1 000 à 1 200 heures facturables.")],
        ['Additionner tous les coûts', ul(['votre rémunération, cotisations comprises ;', 'le loyer, le véhicule, les assurances, les logiciels ;', "l'usure du matériel, à remplacer un jour ;", 'la comptabilité et la banque.'])],
        ['Diviser, puis ajouter une marge', p("60 000 € de coûts pour 1 200 heures vendues donnent 50 € de l'heure. Avec 10 % de marge, le tarif passe à 55 € hors taxes.") + chiffre('50 € / h', 'prix de revient pour 60 000 € de coûts et 1 200 heures vendues.')],
        ['À retenir', ul(['partez des heures vendues, pas des heures travaillées ;', 'refaites le calcul une fois par an ;', 'le prix de revient est un plancher, pas votre prix de vente.'])]],
      lies: ['delais', 'statut', 'cgv'], cours: ['prix', 'Fixer ses prix de prestation', '1 h 05'] },
    impaye: { rub: 'Juridique', type: 'Modèle', min: 9, date: '05/12/2026', par: TR, titre: 'Recouvrer une facture impayée : relance, mise en demeure, injonction',
      chapo: "Une facture en retard se règle le plus souvent avec un appel et un courrier clair. Agissez dès le lendemain de l'échéance : plus vous attendez, plus le paiement devient incertain.",
      parties: [
        ['Relancer sans se fâcher', p("Appelez d'abord. La moitié du temps, la facture est perdue ou bloquée par un détail. Envoyez ensuite un écrit daté, avec la facture en pièce jointe.") + modele('Modèle 1 · Relance', "Bonjour, sauf erreur de notre part, la facture n° [numéro] de [montant] €, échue le [date], reste à régler. Pouvez-vous nous confirmer la date du paiement ? La facture est jointe à ce message.")],
        ['Mettre en demeure', p("Sans réponse sous dix jours, passez à la lettre recommandée avec accusé de réception. Elle fixe un dernier délai et prépare la suite.") + modele('Modèle 2 · Mise en demeure', "Malgré notre relance du [date], la facture n° [numéro] de [montant] € reste impayée. Nous vous mettons en demeure de la régler sous huit jours, avec les pénalités de retard et l'indemnité de 40 € pour frais de recouvrement. À défaut, nous saisirons le tribunal compétent.")],
        ["Demander une injonction de payer", p("Entre commerçants, la demande se dépose au greffe du tribunal de commerce, sans audience. Joignez le devis signé, la facture, le bon de livraison et la mise en demeure.") + modele('Modèle 3 · Exposé de la demande', "La société [nom] doit la somme de [montant] € au titre de la facture n° [numéro], pour une prestation commandée le [date] et livrée le [date]. Une mise en demeure du [date] est restée sans effet. Les pièces justificatives sont jointes.")],
        ['À retenir', ul(['relancez dès le premier jour de retard ;', 'gardez une preuve écrite de chaque étape ;', 'entre professionnels, vous avez en principe cinq ans pour agir.'])]],
      lies: ['delais', 'cgv', 'facture'], cours: ['tresorerie', 'Construire son prévisionnel de trésorerie', '1 h 45'] },
    delais: { rub: 'Gérer', type: 'Fiche', min: 5, date: '02/12/2026', par: CA, titre: 'Fixer ses délais de paiement entre entreprises',
      chapo: "Entre entreprises, le délai de paiement se négocie, mais la loi fixe un plafond. Écrivez-le sur le devis : c'est là qu'il se discute, pas après la livraison.",
      parties: [
        ['Ce que dit la loi', ul(['sans accord écrit : 30 jours après la réception de la marchandise ou la fin de la prestation ;', "avec accord : 60 jours au plus après la date de la facture ;", 'autre possibilité prévue au contrat : 45 jours fin de mois.']) + p('Certains secteurs, comme le transport ou les produits frais, ont des délais plus courts.')],
        ['Demander un acompte', p("Un acompte de 30 % à la commande finance vos achats et confirme l'engagement du client. Pour un chantier long, ajoutez une facture à chaque étape.")],
        ['Écrire les pénalités', p("Le taux des pénalités de retard et l'indemnité de 40 € doivent figurer sur vos factures entre professionnels. Ils sont dus sans rappel.")],
        ['À retenir', ul(['le délai figure sur le devis et sur la facture ;', "60 jours est un maximum, pas une habitude ;", 'une facture envoyée le jour même est payée plus tôt.'])]],
      lies: ['impaye', 'facture', 'prix'], cours: ['tresorerie', 'Construire son prévisionnel de trésorerie', '1 h 45'] },
    sauvegarde: { rub: 'Numérique', type: 'Tutoriel', min: 7, date: '28/11/2026', par: RE, titre: "Sauvegarder les données de l'entreprise en trois règles",
      chapo: "Un disque qui lâche, un ordinateur volé, un virus qui bloque tout : sans copie, vos devis et vos factures disparaissent. La règle 3-2-1 vous protège sans service informatique.",
      parties: [
        ['La règle 3-2-1', ol([['Trois copies', "L'original sur votre ordinateur, plus deux copies."], ['Deux supports différents', 'Par exemple un disque externe et un espace en ligne.'], ["Une copie hors de l'entreprise", 'Elle survit à un vol ou à un incendie dans vos locaux.']])],
        ['Quoi sauvegarder en premier', ul(['la comptabilité, les devis et les factures ;', 'le fichier clients ;', "les contrats et les documents du personnel ;", 'les photos et les plans de vos chantiers.'])],
        ['Mettre en place en une heure', p("Programmez une copie automatique chaque soir. Débranchez le disque externe une fois la copie terminée : un virus bloque aussi les disques connectés.")],
        ['À retenir', ul(['une sauvegarde jamais testée ne compte pas : ouvrez un fichier copié chaque mois ;', "notez qui s'en occupe ;", 'gardez les mots de passe ailleurs que sur le même ordinateur.'])]],
      lies: ['facture', 'cgv', 'prix'], cours: ['facture', 'Passer à la facture électronique', '55 min'] },
    cgv: { rub: 'Juridique', type: 'Fiche', min: 10, date: '25/11/2026', par: TR, titre: 'Rédiger des conditions générales de vente qui tiennent',
      chapo: "Les conditions générales de vente fixent les règles avant le premier désaccord : prix, délais, retard, annulation. Elles ne servent que si le client les a reçues et acceptées avant de commander.",
      parties: [
        ["Pourquoi s'y mettre", p("Entre professionnels, vous devez les communiquer à tout acheteur qui les demande. Elles sont aussi votre meilleure défense quand un client conteste une facture. Copier celles d'un concurrent est risqué : elles décrivent son métier, pas le vôtre.")],
        ['Les clauses utiles', ul(['comment le prix est calculé, et ce qui le fait changer ;', 'les délais de paiement, les pénalités de retard et les 40 € de frais ;', 'les délais de livraison et ce qui les suspend ;', "l'acompte et les conditions d'annulation ;", "la réserve de propriété : la marchandise reste à vous jusqu'au paiement complet ;", 'le tribunal compétent en cas de litige.'])],
        ['Les faire accepter', p("Joignez-les au devis et ajoutez une ligne au-dessus de la signature : « Le client reconnaît avoir reçu et accepté les conditions générales de vente. » En ligne, prévoyez une case à cocher, jamais cochée d'avance.")],
        ['À retenir', ul(['des phrases courtes, comprises par votre client ;', 'des règles différentes pour les particuliers, mieux protégés par la loi ;', 'une relecture par un avocat, puis une mise à jour chaque année.'])]],
      lies: ['impaye', 'delais', 'statut'], cours: ['prospecter', "Prospecter d'autres entreprises", '1 h 30'] },
    apprenti: { rub: 'Recruter', type: 'Fiche', min: 7, date: '20/11/2026', par: CA, titre: 'Embaucher un apprenti : aides et démarches',
      chapo: "Un apprenti partage son temps entre l'entreprise et le centre de formation. Vous formez quelqu'un à votre métier, avec un salaire réduit et, selon les cas, une aide de l'État.",
      parties: [
        ['Pour qui, combien de temps', p("Le contrat s'adresse en général aux jeunes de 16 à 29 ans. Il dure de six mois à trois ans, selon le diplôme préparé. Le salaire est un pourcentage du Smic, qui augmente avec l'âge et l'année de formation.")],
        ['Les démarches', ol([['Trouver le centre de formation', "Contactez le CFA avant l'été : il vous propose aussi des candidats."], ["Désigner un maître d'apprentissage", "Un salarié expérimenté, ou vous-même, avec un diplôme ou une expérience dans le métier."], ['Signer le contrat', "Un formulaire officiel, signé par vous, l'apprenti et le CFA."], ['Transmettre le contrat', "À votre opérateur de compétences, au plus tard cinq jours ouvrables après le début."], ["Déclarer l'embauche", "Comme pour tout salarié, auprès de l'Urssaf avant le premier jour."]])],
        ['Les aides', p("Leur montant dépend du diplôme, de la taille de l'entreprise et de la date du contrat. Il change souvent : vérifiez-le sur le site officiel du service public avant de signer.")],
        ['À retenir', ul(['commencez les recherches au printemps ;', 'prévoyez du temps pour former, chaque semaine ;', "l'apprenti est un salarié : mêmes horaires, mêmes règles de sécurité."])]],
      lies: ['recruter', 'prix', 'statut'], cours: ['employeur', 'Devenir employeur en une heure', '55 min'] },
    reprise: { rub: 'Créer', type: 'Témoignage', min: 12, date: '15/11/2026', par: CA, titre: 'Reprendre un commerce : les six documents à demander au cédant',
      chapo: "Avant de signer, un repreneur de boulangerie a demandé six documents. Le cinquième a fait baisser le prix. Voici sa liste, dans l'ordre où il conseille de la suivre.",
      parties: [
        ['Les six documents', ol([['Les trois derniers bilans', "Regardez l'évolution, pas seulement la dernière année."], ['Le bail commercial', 'Durée restante, loyer, activités autorisées, travaux à votre charge.'], ['Les contrats de travail', 'Les salariés sont repris avec le commerce, avec leur ancienneté.'], ['Les contrats en cours', 'Fournisseurs, location de matériel, entretien, énergie.'], ["L'état du matériel et les contrôles", "Factures d'entretien, conformité électrique, hygiène, accessibilité."], ["L'état des dettes inscrites sur le fonds", 'Il se demande au greffe et montre si une banque a une garantie sur le commerce.']])],
        ['Ce que le cinquième a révélé', p("« Le four avait vingt ans et aucun contrat d'entretien. J'ai fait chiffrer son remplacement, et nous avons revu le prix. Sans la facture d'entretien, je l'aurais découvert en janvier. »", '<span class="fictif">Témoignage fictif, écrit pour la maquette.</span>')],
        ['À retenir', ul(['demandez tout avant de parler du prix ;', "passez une journée entière dans le commerce ;", "faites relire le dossier par un expert-comptable et un avocat."])]],
      lies: ['statut', 'recruter', 'prix'], cours: ['bilan', 'Lire son bilan en une heure', '2 h 10'] },
    facture: { rub: 'Numérique', type: 'Fiche', min: 6, date: '18/12/2026', par: CA, titre: 'Passer à la facture électronique sans changer toute sa gestion',
      chapo: "Le calendrier par taille d'entreprise, le rôle des plateformes agréées, et les quatre vérifications à faire avant de signer un abonnement.",
      parties: [
        ['Le calendrier', ul(['depuis le 1er septembre 2026 : toutes les entreprises doivent pouvoir recevoir des factures électroniques ;', 'depuis la même date : les grandes entreprises et les entreprises de taille intermédiaire doivent aussi en émettre ;', "au 1er septembre 2027 : c'est au tour des PME et des microentreprises d'en émettre."])],
        ['Ce qui change vraiment', p("Un PDF envoyé par mail n'est pas une facture électronique. La facture passe par une plateforme agréée, dans un format que les logiciels savent lire. Votre logiciel actuel peut déjà être relié à une plateforme : posez-lui la question avant de changer.")],
        ['Quatre vérifications avant de signer', ol([["L'agrément", "La plateforme figure sur la liste officielle de l'administration."], ['Le lien avec votre logiciel', 'Vos factures partent sans être saisies deux fois.'], ['Le prix réel', "L'abonnement, et le coût par facture au-delà d'un certain nombre."], ['La sortie', 'Vous pouvez récupérer toutes vos factures si vous partez.']])],
        ['À retenir', ul(['choisissez une plateforme pour recevoir, sans attendre 2027 ;', 'vérifiez le numéro SIREN de vos clients ;', 'faites un essai avec un client habituel.'])]],
      lies: ['delais', 'impaye', 'sauvegarde'], cours: ['facture', 'Passer à la facture électronique', '55 min'] },
    verifier: { rub: 'Juridique', type: 'Fiche', min: 4, date: '28/12/2026', par: TR, titre: 'Vérifier une entreprise avant de signer',
      chapo: "Avant de signer un devis ou de verser un acompte, contrôlez trois points : l'entreprise existe, elle n'est pas en procédure collective, et votre interlocuteur a le droit de l'engager. Les outils officiels sont gratuits.",
      parties: [
        ["Vérifier que l'entreprise existe", p("Demandez son numéro SIREN : neuf chiffres, propres à chaque entreprise. Cherchez-le dans l'<a class=\"lien\" href=\"https://annuaire-entreprises.data.gouv.fr\" rel=\"noopener\">Annuaire des entreprises</a>, le site officiel et gratuit.") + ul(["le nom et l'adresse sont les mêmes que sur le devis ;", "l'activité correspond au travail demandé ;", "l'entreprise n'est pas indiquée comme fermée."])],
        ["Chercher une procédure collective", p("Une entreprise en redressement judiciaire peut encore être active au registre. Dans l'Annuaire des entreprises, ouvrez aussi l'onglet « Annonces et observations ».", "Les jugements paraissent au <a class=\"lien\" href=\"https://www.bodacc.fr\" rel=\"noopener\">Bodacc</a>, dans les 15 jours qui suivent l'ouverture de la procédure. L'absence d'annonce ne garantit donc pas que tout va bien.")],
        ["Vérifier qui signe", p("Comparez le nom du signataire avec les dirigeants inscrits au registre. Si ce n'est pas un dirigeant, demandez une délégation écrite. Certains dirigeants ont demandé que leurs données ne soient pas publiées : dans ce cas, demandez un justificatif d'immatriculation récent.")],
        ["Demander les bons documents", ol([["L'attestation de vigilance", "Obligatoire pour un contrat de prestation à partir de 5 000 € hors taxes. Demandez-la à la signature, puis tous les six mois jusqu'à la fin. Contrôlez-la sur le site de l'Urssaf."], ["L'attestation d'assurance", "Vérifiez les dates et les activités couvertes. Pour des travaux de construction, demandez l'assurance décennale."], ['Des références', "Appelez un client récent, pour un travail proche du vôtre."]])],
        ['Ce que le badge bleu contrôle déjà', p("Sur PME-Online, le badge confirme deux faits : l'entreprise existe et la personne qui la représente en a le droit. Il ne dit rien de la qualité du travail ni de la santé financière.", "<a class=\"lien\" href=\"annuaire.html\">Chercher une entreprise dans l'annuaire</a>")],
        ['À retenir', ul(['« active » ne veut pas dire « en bonne santé » ;', "ne versez pas d'acompte avant ces contrôles ;", 'gardez une copie datée de chaque document.'])]],
      lies: ['comparer', 'cgv', 'impaye'], cours: ['bilan', 'Lire son bilan en une heure', '2 h 10'] },
    comparer: { rub: 'Gérer', type: 'Fiche', min: 4, date: '28/12/2026', par: CA, titre: 'Comparer plusieurs devis sans se tromper',
      chapo: "Le devis le moins cher n'est pas toujours celui qui coûte le moins. Pour comparer, ramenez toutes les offres au même travail, au même prix hors taxes et aux mêmes conditions.",
      parties: [
        ['Donner la même demande à tous', p("Envoyez le même texte à chaque entreprise : le besoin, les quantités, le lieu, la date et ce qui est déjà fait. Trois réponses à trois demandes différentes ne se comparent pas.", "<a class=\"lien\" href=\"devis.html\">Préparer une demande de devis</a>")],
        ['Comparer point par point', ol([['Ce qui est compris', "Fournitures, déplacement, évacuation, réglages. Notez ce qui manque dans chaque offre."], ['Le prix hors taxes', "Ajoutez les options indispensables avant de comparer les totaux."], ['Le délai', "Une date de début et une durée, pas seulement « rapidement »."], ['Le paiement', "Le montant de l'acompte, les étapes et la date du solde."], ['La durée de validité', "Après cette date, le prix peut changer."], ['Les garanties', "Les assurances, et ce qui se passe en cas de retard ou de défaut."]])],
        ['Un exemple', p("Le devis A est à 4 800 € hors taxes. Le devis B est à 5 200 €, déplacement et évacuation compris. Ajoutés au devis A, ces deux postes coûtent 600 € : A revient à 5 400 €, donc plus cher que B.") + chiffre('5 400 €', 'coût réel du devis A, affiché à 4 800 €.')],
        ['Poser les questions avant de signer', p("Un prix très bas peut cacher un oubli. Demandez à l'entreprise de l'expliquer, et faites corriger le devis par écrit.") + modele('Modèle · Demande de précision', "Bonjour, merci pour votre devis n° [numéro]. Pouvez-vous nous confirmer si [poste] est compris dans le prix, et à quelle date vous pouvez commencer ? Si besoin, merci de nous envoyer un devis corrigé.")],
        ['À retenir', ul(["un devis signé vous engage, comme l'entreprise ;", "un acompte versé peut aussi vous engager, même sans signature ;", "répondez également aux entreprises que vous ne retenez pas."])]],
      lies: ['verifier', 'delais', 'prix'], cours: ['tresorerie', 'Construire son prévisionnel de trésorerie', '1 h 45'] },
    recruter: { rub: 'Recruter', type: 'Tutoriel', min: 8, titre: 'Recruter son premier salarié, étape par étape' }
  };
  /* Espace insécable devant : ; ? ! » pour ne jamais commencer une ligne par un signe */
  const nb = v => typeof v === 'string' ? v.replace(/ ([:;?!»])/g, '\u00a0$1').replace(/« /g, '«\u00a0') : Array.isArray(v) ? v.map(nb) : v;
  Object.values(FICHES).forEach(f => ['titre', 'chapo', 'parties'].forEach(k => { if (f[k]) f[k] = nb(f[k]); }));
  return FICHES;
})();
