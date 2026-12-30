/* Outils communs à toutes les pages : texte sûr, recherche, stockage séparé par compte, onglets */
window.PMEOutils = (function () {
  "use strict";
  var TYPES = ["entreprise", "client"];
  /* Tout texte saisi passe par ech() avant d'entrer dans du HTML */
  function ech(s) { return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); }
  /* Minuscules, sans accents */
  function norm(s) { return String(s).toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, ""); }
  /* Vrai si le texte contient tous les mots cherchés, dans n'importe quel ordre (ou le même numéro écrit sans espaces) */
  function contient(texte, q) {
    var t = norm(texte), mots = norm(q).split(/[\s\-’',.]+/).filter(Boolean);
    return mots.every(function (m) { return t.indexOf(m) > -1; }) || (/^[\d\s]+$/.test(q) && t.replace(/\s/g, "").indexOf(q.replace(/\s/g, "")) > -1);
  }
  function parametre(nom) { return (new URLSearchParams(location.search).get(nom) || "").trim(); }
  function objet(v) { return !!v && typeof v === "object" && !Array.isArray(v); }
  function compte() { var t = null; try { t = localStorage.getItem("pme-demo"); } catch (e) {} return TYPES.indexOf(t) > -1 ? t : null; }
  function ecrire(cle, v) { try { localStorage.setItem(cle, JSON.stringify(v)); } catch (e) {} }
  /* { entreprise: …, client: … }. Un ancien enregistrement, commun aux deux comptes, revient au compte connecté. */
  function tout(cle) {
    var t = null, c = compte();
    try { t = JSON.parse(localStorage.getItem(cle)); } catch (e) {}
    if (!t || typeof t !== "object") return {};
    if (!Array.isArray(t) && Object.keys(t).every(function (k) { return TYPES.indexOf(k) > -1; })) return t;
    if (!c) return {};
    var n = {}; n[c] = t; ecrire(cle, n); return n;
  }
  function lireCompte(cle, defaut) {
    var c = compte(), v = c && tout(cle)[c];
    return (Array.isArray(defaut) ? Array.isArray(v) : objet(v)) ? v : defaut;
  }
  function ecrireCompte(cle, v) { var c = compte(); if (!c) return; var t = tout(cle); t[c] = v; ecrire(cle, t); }
  /* Onglets : clic, et flèches gauche et droite au clavier */
  function onglets(liste) {
    liste = [].slice.call(liste);
    function choisir(o) {
      liste.forEach(function (x) { var on = x === o; x.setAttribute("aria-selected", on); x.tabIndex = on ? 0 : -1; document.getElementById(x.getAttribute("aria-controls")).hidden = !on; });
    }
    liste.forEach(function (o, i) {
      o.addEventListener("click", function () { choisir(o); });
      o.addEventListener("keydown", function (e) {
        var d = e.key === "ArrowRight" ? 1 : e.key === "ArrowLeft" ? -1 : 0; if (!d) return;
        e.preventDefault(); var n = liste[(i + d + liste.length) % liste.length]; choisir(n); n.focus();
      });
    });
  }
  /* Blocs propres à un compte : data-pour="client" ou "entreprise" (le visiteur voit l'exemple entreprise). Retire ceux de l'autre compte. */
  function pourCompte() {
    var autre = compte() === "client" ? "entreprise" : "client";
    document.querySelectorAll('[data-pour="' + autre + '"]').forEach(function (x) { x.remove(); });
  }
  return { pourCompte: pourCompte, ech: ech, norm: norm, contient: contient, parametre: parametre, objet: objet, compte: compte, lireCompte: lireCompte, ecrireCompte: ecrireCompte, onglets: onglets };
})();

/* PME-Online · en-tête commun de la maquette v5 (23/12/2026)
   - Dessine l'en-tête selon l'état : visiteur, compte démo « entreprise » ou compte démo « client ».
   - Bulles : loupe (recherche), messages, notifications. Chaque ligne mène à la bonne page.
   - Comptes démo fictifs, gardés dans le navigateur (localStorage). Aucun envoi réseau. */
(function () {
  "use strict";
  var O = window.PMEOutils, CLE = "pme-demo", CLE_LU = "pme-lu";
  var COMPTES = {
    entreprise: {
      ini: "CM", nom: "Claire Morel", role: "Atelier Morel SARL", type: "Entreprise vérifiée", accueil: "fil.html",
      messages: [
        { id: "m1", qui: "Thomas Vasseur", ent: "Ébénisterie Vasseur", txt: "Pour le chêne, on peut mutualiser la livraison avec…", quand: "09:15", lien: "messages.html#c=vasseur", nonlu: true },
        { id: "m2", qui: "Cabinet Vidal Conseil", ent: "Boîte de l'entreprise", txt: "Appel d'offres AO-0117 : une question sur le lot 2", quand: "hier", lien: "messages.html#c=vidal", nonlu: true },
        { id: "m3", qui: "Marc Lefort", ent: "Demande de contact", txt: "Bonjour, nous installons des alarmes…", quand: "hier", lien: "messages.html#c=lefort", nonlu: true },
        { id: "m4", qui: "Hélène Bonnard", ent: "Fermetures Bonnard", txt: "Parfait, je vous envoie la version signée.", quand: "10:42", lien: "messages.html#c=bonnard" }
      ],
      notifs: [
        { id: "n1", txt: "<strong>Fermetures Bonnard</strong> a répondu à votre demande de devis D-0042", quand: "il y a 20 min", lien: "mes-devis.html", ic: "i-document", nonlu: true },
        { id: "n2", txt: "<strong>Hélène Bonnard</strong> a accepté votre invitation", quand: "il y a 1 h", lien: "reseau.html", ic: "i-coche", nonlu: true },
        { id: "n3", txt: "L'appel d'offres <strong>Agencement de 3 boutiques</strong> se termine dans 3 jours", quand: "il y a 3 h", lien: "appel-d-offres.html", ic: "i-horloge", nonlu: true },
        { id: "n4", txt: "<strong>Thomas Vasseur</strong> a répondu à votre sujet du forum", quand: "hier", lien: "sujet.html", ic: "i-bulle", nonlu: true },
        { id: "n5", txt: "Votre badge bleu est à renouveler dans 30 jours", quand: "hier", lien: "verification.html", ic: "i-sceau", nonlu: true },
        { id: "n6", txt: "Cercle <strong>Artisans Lyon 7e</strong> : l'achat groupé atteint 7 sur 10", quand: "lundi", lien: "cercle.html", ic: "i-grille" }
      ],
      menu: [["profil.html", "Mon profil entreprise"], ["entreprise.html", "Voir ma fiche publique"], ["verification.html", "Vérification et badge"], ["messages.html", "Mes messages"], ["mes-devis.html", "Mes devis"], ["reseau.html#rendez-vous", "Mes rendez-vous"], ["reseau.html#enregistres", "Mes enregistrements"], ["parametres.html", "Paramètres"]]
    },
    client: {
      ini: "JR", nom: "Julien Roux", role: "Compte client", type: "Acheteur", accueil: "opportunites.html",
      messages: [
        { id: "m1", qui: "Claire Morel", ent: "Atelier Morel SARL", txt: "Je peux passer mesurer jeudi matin, ça vous va ?", quand: "11:05", lien: "messages.html#c=morel", nonlu: true },
        { id: "m2", qui: "Fermetures Bonnard", ent: "Boîte de l'entreprise", txt: "Bien reçu, notre devis pour les deux portes arrive début janvier.", quand: "hier", lien: "messages.html#c=bonnard" }
      ],
      notifs: [
        { id: "n1", txt: "<strong>3 entreprises</strong> ont répondu à votre demande de devis D-0057", quand: "il y a 15 min", lien: "mes-devis.html", ic: "i-document", nonlu: true },
        { id: "n2", txt: "<strong>Atelier Morel SARL</strong> vous a écrit", quand: "il y a 1 h", lien: "messages.html#c=morel", ic: "i-bulle", nonlu: true },
        { id: "n3", txt: "Votre appel d'offres <strong>AO-0121</strong> a reçu 2 réponses", quand: "hier", lien: "opportunites.html", ic: "i-mallette", nonlu: true },
        { id: "n4", txt: "Nouvelle fiche du guide : <strong>comparer trois devis</strong>", quand: "lundi", lien: "guide.html", ic: "i-annuaire" }
      ],
      menu: [["messages.html", "Mes messages"], ["mes-devis.html", "Mes demandes de devis"], ["reseau.html#rendez-vous", "Mes rendez-vous"], ["reseau.html#enregistres", "Mes enregistrements"], ["appels-d-offres.html", "Mes appels d'offres"], ["parametres.html", "Paramètres"], ["inscription.html", "Ajouter mon entreprise"]]
    }
  };

  function lire(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function ecrire(k, v) { try { if (v === null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) {} }
  function lus() { try { var l = JSON.parse(lire(CLE_LU)); return O.objet(l) ? l : {}; } catch (e) { return {}; } }
  function marquer(id) { var l = lus(); l[id] = 1; ecrire(CLE_LU, JSON.stringify(l)); }
  /* Prévient la page Notifications quand la cloche change */
  function prevenir() { document.dispatchEvent(new CustomEvent("pme-lu")); }

  /* Racine du site, déduite de l'emplacement de ce script (assets/js/) : les liens marchent depuis index.html comme depuis pages/ */
  var RACINE = new URL("../../", document.currentScript.src).href;
  function chemin(p) { return RACINE + (/^(index|404)\.html/.test(p) ? "" : "pages/") + p; }
  function relier(html) { return html.replace(/(href|action|data-action)="([\w-]+\.html)/g, function (_, attr, p) { return attr + '="' + chemin(p); }); }

  var page = (location.pathname.split("/").pop() || "index.html").replace(/\?.*$/, "");
  var entete = document.getElementById("entete");
  var membreSeul = entete && entete.getAttribute("data-acces") === "membre";
  var type = lire(CLE);
  if (!COMPTES[type]) type = null;
  /* Page réservée aux membres sans connexion : on passe par la connexion, puis on revient ici */
  if (!type && membreSeul) { location.replace(chemin("connexion.html") + "?retour=" + encodeURIComponent(page + location.search + location.hash)); return; }
  var compte = type ? COMPTES[type] : null;
  /* Compte créé à l'inscription : on garde le nom saisi */
  try {
    var profil = JSON.parse(lire("pme-profil") || "null");
    if (compte && profil && profil.type === type) {
      compte = Object.assign({}, compte, { nom: profil.nom, ini: profil.ini, role: profil.role, type: type === "client" ? "Client" : "Entreprise en cours de vérification" });
    }
  } catch (e) {}

  /* Publier, commenter et répondre demandent le badge bleu. Connecté sans badge (compte client, ou entreprise
     en cours de vérification) : on explique pourquoi et quoi faire. null pour une entreprise vérifiée ou un visiteur. */
  function sansBadge() {
    if (!compte || compte.type === "Entreprise vérifiée") return null;
    return type === "client"
      ? { texte: "Avec un compte client, vous pouvez tout lire, demander des devis et écrire aux entreprises.", lib: "Ajouter mon entreprise", lien: chemin("inscription.html") }
      : { texte: "Votre vérification est en cours : comptez 2 à 5 jours ouvrés. En attendant, vous pouvez tout lire et demander des devis.", lib: "Suivre ma vérification", lien: chemin("verification.html") };
  }
  function reserver() {
    var s = compte ? sansBadge() : { texte: "Connectez-vous pour écrire au cercle.", lib: "Se connecter", lien: chemin("connexion.html") + "?retour=cercle.html" }; if (!s) return;
    document.querySelectorAll(compte ? ".s-barre, .gns-scinde, .gs-repondre-cadre, .gaod-depli, .gce-ecrire" : ".gce-ecrire").forEach(function (el) {
      var n = document.createElement("div");
      n.className = "badge-requis";
      n.innerHTML = '<p><strong>Réservé aux entreprises vérifiées.</strong> ' + s.texte + '</p><a class="btn btn-contour btn-petit" href="' + s.lien + '">' + s.lib + "</a>";
      el.before(n);
    });
  }

  var RUBRIQUES = {
    annuaire: ["annuaire.html", "entreprise.html"],
    reseau: ["reseau.html", "cercles.html", "cercle.html"],
    forum: ["forum.html", "sujet.html", "nouveau-sujet.html"],
    opportunites: ["opportunites.html", "devis.html", "mes-devis.html", "publier.html", "appels-d-offres.html", "appel-d-offres.html"],
    ressources: ["ressources.html", "guide.html", "article.html", "academie.html", "cours.html", "blog.html"]
  };
  function rubrique(r) { return RUBRIQUES[r].indexOf(page) > -1; }
  function cur(r) { return rubrique(r) ? ' aria-current="page"' : ""; }
  function ico(id) { return '<svg aria-hidden="true"><use href="#' + id + '"/></svg>'; }

  function deroulant(r, libelle, liens) {
    return '<details class="deroulant"' + (rubrique(r) ? " data-courant" : "") + '><summary>' + libelle + " " + ico("i-bas") + "</summary><div>" +
      liens.map(function (l) { return '<a href="' + l[0] + '"' + (l[0] === page ? ' aria-current="page"' : "") + ">" + l[1] + (l[2] ? "<small>" + l[2] + "</small>" : "") + "</a>"; }).join("") + "</div></details>";
  }
  var OPPS = [["opportunites.html", "Vue d'ensemble", "Devis et appels d'offres en un coup d'œil"], ["devis.html", "Demander un devis"], ["mes-devis.html", "Mes devis"], ["appels-d-offres.html", "Appels d'offres"], ["publier.html", "Publier un appel d'offres"]];
  var RESS = [["ressources.html", "Vue d'ensemble", "Tout le guide et l'académie par besoin"], ["guide.html", "Guide PME", "Articles et tutoriels pour créer et gérer"], ["academie.html", "Académie", "Formations courtes et badges"], ["blog.html", "Blog", "Actualités et conseils pour les PME"]];

  function nav() {
    var h = '<a href="annuaire.html"' + cur("annuaire") + ">Annuaire</a>";
    h += '<a href="reseau.html"' + cur("reseau") + ">Réseau</a>";
    h += '<a href="forum.html"' + cur("forum") + ">Forum</a>";
    h += deroulant("opportunites", "Opportunités", compte ? OPPS : OPPS.filter(function (l) { return l[0] === "opportunites.html" || l[0] === "appels-d-offres.html"; }));
    h += deroulant("ressources", "Ressources", RESS);
    return '<nav class="nav" aria-label="Navigation principale">' + h + "</nav>";
  }

  function bulleRecherche() {
    return '<details class="bulle bulle-recherche"><summary class="icone-btn" aria-label="Rechercher">' + ico("i-loupe") + "</summary>" +
      '<div class="bulle-panneau" role="dialog" aria-label="Rechercher">' +
      '<form class="bulle-form" role="search" action="annuaire.html">' +
      '<label class="sr" for="bulle-q">Rechercher</label>' + ico("i-loupe") +
      '<input id="bulle-q" class="saisie" name="q" autocomplete="off" placeholder="Entreprise, SIREN, métier, sujet">' +
      '<button class="btn btn-action btn-petit" type="submit">Chercher</button></form>' +
      '<div class="bulle-portee" role="group" aria-label="Chercher dans">' +
      '<button type="button" class="puce" aria-pressed="true" data-action="annuaire.html">Entreprises</button>' +
      '<button type="button" class="puce" aria-pressed="false" data-action="forum.html">Forum</button>' +
      '<button type="button" class="puce" aria-pressed="false" data-action="guide.html">Guide</button>' +
      '<button type="button" class="puce" aria-pressed="false" data-action="appels-d-offres.html">Appels d\'offres</button></div>' +
      '<p class="bulle-titre">Recherches fréquentes</p><ul class="bulle-suggestions">' +
      '<li><a href="annuaire.html?q=menuiserie">Menuiserie près de Lyon</a></li>' +
      '<li><a href="annuaire.html?q=expert-comptable">Expert-comptable vérifié</a></li>' +
      '<li><a href="forum.html">Relancer un client qui ne paie pas</a></li>' +
      '<li><a href="appels-d-offres.html">Appels d\'offres qui ferment cette semaine</a></li></ul></div></details>';
  }

  function nonLus(liste) { var l = lus(); return liste.filter(function (x) { return x.nonlu && !l[type + x.id]; }).length; }
  function pastille(n) { return n ? '<span class="pastille">' + n + "</span>" : ""; }

  function bulleMessages() {
    var n = nonLus(compte.messages), l = lus();
    return '<details class="bulle bulle-messages icone-messages"><summary class="icone-btn" aria-label="Messages' + (n ? ", " + n + " non lus" : "") + '">' + ico("i-bulle") + pastille(n) + "</summary>" +
      '<div class="bulle-panneau" role="dialog" aria-label="Messages"><div class="bulle-tete"><p class="bulle-titre">Messages</p><a class="lien bulle-petit" href="messages.html">Tout voir</a></div><ul class="bulle-liste">' +
      compte.messages.map(function (m) {
        var nl = m.nonlu && !l[type + m.id];
        return '<li><a class="bulle-ligne' + (nl ? " bulle-nonlu" : "") + '" href="' + m.lien + '" data-lu="' + m.id + '"><span class="avatar">' + m.qui.split(" ").map(function (s) { return s[0]; }).join("").slice(0, 2) + "</span>" +
          '<span class="bulle-corps"><span class="bulle-l1"><strong>' + m.qui + '</strong><time class="mono">' + m.quand + "</time></span><span class=\"bulle-l2\">" + m.ent + '</span><span class="bulle-l3">' + m.txt + "</span></span></a></li>";
      }).join("") + '</ul><a class="btn btn-contour btn-petit bulle-pied" href="messages.html">Ouvrir la messagerie</a></div></details>';
  }

  function bulleNotifs() {
    var n = nonLus(compte.notifs), l = lus();
    return '<details class="bulle bulle-notifs"><summary class="icone-btn" aria-label="Notifications' + (n ? ", " + n + " non lues" : "") + '">' + ico("i-cloche") + pastille(n) + "</summary>" +
      '<div class="bulle-panneau" role="dialog" aria-label="Notifications"><div class="bulle-tete"><p class="bulle-titre">Notifications</p><button type="button" class="lien bulle-petit" data-tout-lu>Tout marquer comme lu</button></div><ul class="bulle-liste">' +
      compte.notifs.map(function (x) {
        var nl = x.nonlu && !l[type + x.id];
        return '<li><a class="bulle-ligne' + (nl ? " bulle-nonlu" : "") + '" href="' + x.lien + '" data-lu="' + x.id + '"><span class="bulle-ic">' + ico(x.ic) + '</span><span class="bulle-corps"><span class="bulle-l3">' + x.txt + '</span><time class="mono bulle-l2">' + x.quand + "</time></span></a></li>";
      }).join("") + '</ul><a class="btn btn-contour btn-petit bulle-pied" href="notifications.html">Toutes les notifications</a></div></details>';
  }

  function menuCompte() {
    /* Nom et initiales viennent de l'inscription : toujours échappés */
    var autre = type === "entreprise" ? "client" : "entreprise", nom = O.ech(compte.nom), ini = O.ech(compte.ini);
    return '<details class="deroulant compte"><summary class="avatar" aria-label="Menu du compte de ' + nom + '">' + ini + "</summary>" +
      '<div class="compte-menu"><div class="compte-qui"><span class="avatar">' + ini + "</span><span><strong>" + nom + "</strong><small>" + O.ech(compte.role) + " · " + O.ech(compte.type) + "</small></span></div>" +
      compte.menu.map(function (m) { return '<a href="' + m[0] + '">' + m[1] + "</a>"; }).join("") +
      '<button type="button" class="compte-bascule" data-basculer="' + autre + '">Passer au compte démo ' + autre + "</button>" +
      '<a href="index.html" data-deconnexion>Déconnexion</a></div></details>';
  }

  function menuMobile() {
    var liens = [["annuaire.html", "Annuaire"]];
    liens.push(["reseau.html", "Réseau"]);
    liens.push(["forum.html", "Forum"]);
    liens.push(["opportunites.html", "Opportunités"], ["appels-d-offres.html", "Appels d'offres"]);
    liens.push(["ressources.html", "Ressources"], ["guide.html", "Guide PME"], ["academie.html", "Académie"], ["blog.html", "Blog"]);
    liens.push(["faq.html", "Questions fréquentes"]);
    /* Uniquement les pages du site : compte, messages, connexion et inscription sont en haut */
    var h = liens.map(function (l) { return '<a href="' + l[0] + '">' + l[1] + "</a>"; }).join("");
    return '<details class="menu-mobile"><summary class="icone-btn" aria-label="Menu">' + ico("i-menu") + "</summary><div>" + h + "</div></details>";
  }

  /* Barre du bas sur mobile (membres) : la même sur toutes les pages */
  function barreMobile() {
    document.querySelectorAll(".barre-mobile").forEach(function (n) { n.remove(); });
    var accueil = compte ? (compte.accueil || "fil.html") : "index.html";
    var reseauIco = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.2"/><path d="M3.5 19c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5"/><circle cx="17" cy="9" r="2.6"/><path d="M15.5 14.2c2.4.1 4.3 1.7 4.9 4.8"/></svg>';
    var liens = [
      [accueil, ico("i-maison"), "Accueil", page === accueil],
      ["reseau.html", reseauIco, "Réseau", rubrique("reseau")],
      ["annuaire.html", ico("i-annuaire"), "Annuaire", rubrique("annuaire")],
      compte && accueil === "opportunites.html" ? ["forum.html", ico("i-bulle"), "Forum", rubrique("forum")] : ["opportunites.html", ico("i-mallette"), "Opportunités", rubrique("opportunites")]
    ];
    var b = document.createElement("nav");
    b.className = "barre-mobile";
    b.setAttribute("aria-label", "Navigation mobile");
    b.innerHTML = liens.map(function (l) { return '<a href="' + chemin(l[0]) + '"' + (l[3] ? ' aria-current="page"' : "") + ">" + l[1] + l[2] + "</a>"; }).join("") +
      '<button type="button" class="barre-menu">' + ico("i-grille") + "Menu</button>";
    document.body.appendChild(b);
    b.querySelector(".barre-menu").addEventListener("click", function (e) {
      e.stopPropagation();
      var m = document.querySelector(".entete .menu-mobile");
      if (!m) return;
      m.open = !m.open;
      b.querySelector(".barre-menu").setAttribute("aria-expanded", m.open);
    });
    var m0 = document.querySelector(".entete .menu-mobile");
    if (m0) m0.addEventListener("toggle", function () { var bm = b.querySelector(".barre-menu"); if (bm) bm.setAttribute("aria-expanded", m0.open); });
  }

  /* Interrupteur Login | Register de l'en-tête mobile (visiteurs) : Login toujours en premier.
     Gauche = connexion, droite = inscription. Le pouce est sur Login partout, sauf sur la page d'inscription. */
  function interrupteur() {
    var droite = page === "inscription.html";
    var svgL = '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M9.5 2.5h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1h-3"/><path d="M2 8h8M7 5l3 3-3 3"/></svg>';
    var svgR = '<svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="6.5" cy="5" r="2.8"/><path d="M1.5 14c0-2.8 2.2-4.6 5-4.6 1.2 0 2.3.3 3.1.9"/><path d="M12.5 9.5v5M10 12h5"/></svg>';
    return '<div class="interrupteur" data-cote="' + (droite ? "droite" : "gauche") + '" data-vue="' + (droite ? "droite" : "gauche") + '" role="group" aria-label="Se connecter ou créer un compte">' +
      '<span class="int-pouce" aria-hidden="true"></span>' +
      '<a class="int-g" href="connexion.html"' + (page === "connexion.html" ? ' aria-current="page"' : "") + '>' + svgL + '<span>Login</span></a>' +
      '<a class="int-d" href="inscription.html"' + (page === "inscription.html" ? ' aria-current="page"' : "") + '>' + svgR + '<span>Register</span></a></div>';
  }

  function dessiner() {
    if (!entete) return;
    var outils = bulleRecherche();
    if (compte) outils += bulleMessages() + bulleNotifs() + menuCompte();
    else outils += '<a class="btn btn-contour btn-petit" href="connexion.html">Connexion</a><a class="btn btn-action btn-petit" href="inscription.html"><span class="txt-long">Créer un compte</span><span class="txt-court">S\'inscrire</span></a>' + interrupteur();
    outils += menuMobile();
    entete.innerHTML = relier('<div class="conteneur"><a class="logo" href="' + (compte ? compte.accueil : "index.html") + '">' + '<svg class="sceau" aria-hidden="true"><use href="#i-sceau"/></svg><span class="logo-mot">PME-Online</span></a>' + nav() + '<div class="outils">' + outils + "</div></div>");
    document.body.classList.toggle("membre", !!compte || document.body.classList.contains("membre"));
    barreMobile();
    if (page === "index.html" || page === "") {
      entete.classList.add("entete-accueil");
      var suivre = function () { entete.classList.toggle("entete-defile", window.scrollY > 8); };
      if (!window.__pmeDefile) { window.__pmeDefile = true; window.addEventListener("scroll", suivre, { passive: true }); }
      suivre();
    }
    document.documentElement.setAttribute("data-compte", type || "visiteur");
    document.documentElement.toggleAttribute("data-sans-badge", !!sansBadge());
    if (window.__pmeInterrupteur) window.__pmeInterrupteur();
  }

  /* API pour la page de connexion */
  window.PME = {
    comptes: COMPTES,
    /* Notifications lues : même mémoire pour la cloche et pour la page Notifications */
    estLu: function (id) { return !!lus()[type + id]; },
    marquerLus: function (ids) { ids.forEach(function (id) { marquer(type + id); }); dessiner(); },
    connecter: function (t, garderProfil) {
      if (!COMPTES[t]) return;
      if (!garderProfil) ecrire("pme-profil", null);
      ecrire(CLE, t);
      var r = new URLSearchParams(location.search).get("retour");
      location.href = chemin(r && /^[\w-]+\.html/.test(r) ? r : COMPTES[t].accueil);
    },
    deconnecter: function () { ecrire(CLE, null); ecrire(CLE_LU, null); ecrire("pme-profil", null); },
    type: function () { return type; },
    sansBadge: sansBadge,
    /* Vrai seulement pour une entreprise dont la vérification est terminée */
    verifiee: function () { return type === "entreprise" && /vérifiée$/.test(compte.type); }
  };

  dessiner();

  /* De la connexion à l'inscription (et retour), on garde la page que le visiteur voulait ouvrir */
  if (/^(connexion|inscription)\.html$/.test(page) && O.parametre("retour")) document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll('a[href$="connexion.html"], a[href$="inscription.html"]').forEach(function (a) { a.setAttribute("href", a.getAttribute("href") + "?retour=" + encodeURIComponent(O.parametre("retour"))); });
  });

  /* Connecté : les actions qui demandaient la connexion font ce qu'elles annoncent */
  function activerActions() {
    if (!compte) return;
    document.querySelectorAll("[data-visiteur-seul]").forEach(function (el) { el.hidden = true; });
    document.querySelectorAll("[data-texte-connecte]").forEach(function (el) { el.textContent = el.getAttribute("data-texte-connecte") + compte.nom + "."; });
    document.querySelectorAll('main a[href$="connexion.html"], main a[href*="connexion.html?"]').forEach(function (a) {
      var t = a.textContent.trim();
      if (/^(Commencer|Reprendre)/.test(t)) {
        a.setAttribute("href", "#plan");
        a.addEventListener("click", function () {
          if (/^Commencer/.test(t)) { a.textContent = "En cours · leçon 1"; a.classList.add("btn-action"); a.classList.remove("btn-contour"); }
        });
        return;
      }
      a.setAttribute("href", "#");
      a.setAttribute("role", "button");
      a.setAttribute("aria-pressed", "false");
      a.addEventListener("click", function (e) {
        e.preventDefault();
        var on = a.getAttribute("aria-pressed") !== "true";
        a.setAttribute("aria-pressed", on);
        var n = a.querySelector(".mono");
        if (n && /^\d+$/.test(n.textContent)) { n.textContent = +n.textContent + (on ? 1 : -1); return; }
        var lib = { "Suivre le sujet": "Sujet suivi", "Enregistrer": "Enregistré", "Télécharger l'attestation": "Attestation téléchargée (démonstration)" };
        var cle = a.dataset.lib || t; a.dataset.lib = cle;
        var dernier = a.lastChild;
        if (lib[cle] && dernier && dernier.nodeType === 3) dernier.textContent = on ? lib[cle] : cle;
      });
    });
    document.querySelectorAll('main form[action$="connexion.html"]').forEach(function (f) {
      f.setAttribute("action", "#");
      f.addEventListener("submit", function (e) {
        e.preventDefault();
        var p = document.createElement("p");
        p.className = "muet"; p.setAttribute("role", "status");
        p.textContent = "Réponse publiée sous le nom de " + compte.nom + " (démonstration).";
        f.replaceWith(p);
      });
    });
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", activerActions); else activerActions();
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", reserver); else reserver();

  /* Une seule bulle ouverte, fermeture au clic extérieur et à Échap */
  document.addEventListener("toggle", function (e) {
    var d = e.target;
    if (!d.matches || !d.matches(".entete details") || !d.open) return;
    document.querySelectorAll(".entete details[open]").forEach(function (x) { if (x !== d) x.open = false; });
    if (d.classList.contains("bulle-recherche")) setTimeout(function () { var q = document.getElementById("bulle-q"); if (q) q.focus(); }, 30);
  }, true);
  document.addEventListener("click", function (e) {
    if (!(e.target.closest && e.target.closest(".entete details"))) document.querySelectorAll(".entete details[open]").forEach(function (x) { x.open = false; });
  });
  document.addEventListener("keydown", function (e) {
    if (e.key !== "Escape") return;
    var o = document.querySelector(".entete details[open]");
    if (o) { o.open = false; o.querySelector("summary").focus(); }
  });
  if (!entete) return;
  entete.addEventListener("click", function (e) {
    var p = e.target.closest(".bulle-portee .puce");
    if (p) {
      p.parentNode.querySelectorAll(".puce").forEach(function (x) { x.setAttribute("aria-pressed", x === p); });
      entete.querySelector(".bulle-form").setAttribute("action", p.getAttribute("data-action"));
      document.getElementById("bulle-q").focus();
      return;
    }
    var lu = e.target.closest("[data-lu]");
    if (lu) { marquer(type + lu.getAttribute("data-lu")); prevenir(); }
    if (e.target.closest("[data-tout-lu]")) {
      compte.notifs.forEach(function (x) { marquer(type + x.id); });
      var d = e.target.closest("details"); dessiner(); var n = entete.querySelector(".bulle-notifs"); if (n && d) n.open = true;
      prevenir();
      return;
    }
    var b = e.target.closest("[data-basculer]");
    if (b) { ecrire(CLE, b.getAttribute("data-basculer")); ecrire("pme-profil", null); location.href = chemin(COMPTES[b.getAttribute("data-basculer")].accueil); return; }
    if (e.target.closest("[data-deconnexion]")) window.PME.deconnecter();
  });
})();

/* Cadres entièrement cliquables : toucher n'importe où ouvre le lien principal du cadre.
   Les boutons, liens et champs placés dedans gardent leur propre action. */
(function () {
  var CADRES = [
    /* Réseau */
    ['.gr-post-tete', 'a.gr-nom'],
    ['.gr-post', '.gr-ao-titre a', '.gr-question a', 'a.gr-article', 'a.gr-nom'],
    ['.gr-sug', 'h3 a'],
    ['.gr-rel-grille li', 'a:not(.gr-icone)'],
    ['.gr-r-liste li', '.gr-r-qui a'],
    ['.gr-inv', '.gr-qui a'],
    ['.gr-petite-liste li', 'strong a'],
    /* Accueil du compte */
    ['.gfi-pub-tete', 'a.gfi-auteur'],
    ['.gfi-pub', '.gfi-pub-titre a', '.gfi-ao-bloc a.btn', 'a.gfi-auteur'],
    /* Appels d'offres, forum, notifications */
    ['.gaol-table tbody tr', 'a.gaol-objet'],
    ['.gfm-sujet', 'a[href*="sujet.html"]'],
    ['.gfm-cat-ligne .gfm-der', 'a'],
    ['.gfm-cat-ligne', '.gfm-cat-nom a'],
    ['.gno-item', '.gno-actions a.lien']
  ];
  var A_PART = 'a, button, input, select, textarea, label, summary, details, form, .gr-actions, .gr-sondage, .gr-duo, .gr-tags, .gfi-actions, .gno-actions, .gfm-sous-liens';
  var attente = null;
  function lien(cible) {
    for (var i = 0; i < CADRES.length; i++) {
      var c = cible.closest(CADRES[i][0]); if (!c) continue;
      for (var k = 1; k < CADRES[i].length; k++) { var a = c.querySelector(CADRES[i][k]); if (a) return a; }
    }
    return null;
  }
  document.addEventListener('click', function (e) {
    if (attente) { clearTimeout(attente); attente = null; if (e.detail > 1) return; }
    if (e.defaultPrevented || e.button || !e.target.closest || e.target.closest(A_PART)) return;
    if (String(window.getSelection())) return;
    var a = lien(e.target); if (!a) return;
    if (e.ctrlKey || e.metaKey) { window.open(a.href, '_blank'); return; }
    /* Photo du réseau : un double appui veut dire « Utile », on attend donc un instant */
    if (e.target.closest('.gr-visuel')) { attente = setTimeout(function () { attente = null; a.click(); }, 300); return; }
    a.click();
  });
})();

/* Mobile : une rangée de filtres devient un menu déroulant avec un libellé clair.
   Le menu appuie sur les vrais boutons, qui restent affichés sur ordinateur. */
document.addEventListener('DOMContentLoaded', function () {
  var MENUS = [
    ['.gaol-filtres', '.puce', 'Secteur'], ['.gof-puces', '.puce', "Type d'offre"], ['.gno-filtres', '.puce', 'Afficher'],
    ['.gbl-puces', '.puce', 'Sujet'], ['.gac-themes', '.puce', 'Thème'], ['.gg-rubriques', '.gg-rub', 'Thème'],
    ['.gfm-onglets', 'a', 'Afficher'], ['.gpr-ancres', 'a', 'Aller à', 1], ['.gf-index', 'ol a', 'Thème', 1]
  ];
  function texte(el) {
    var c = el.cloneNode(true), m = c.querySelector('.mono'), n = m && m.textContent.trim();
    if (m) m.remove();
    return c.textContent.trim() + (n ? ' (' + n + ')' : '');
  }
  MENUS.forEach(function (m, i) {
    var zone = document.querySelector(m[0]); if (!zone) return;
    var choix = [].slice.call(zone.querySelectorAll(m[1])).filter(function (e) { return getComputedStyle(e).display !== 'none'; });
    if (choix.length < 2) return;
    var bloc = document.createElement('div'), sel = document.createElement('select'), lab = document.createElement('label');
    bloc.className = 'choix-mobile'; sel.className = 'saisie'; sel.id = 'choix-' + i; lab.htmlFor = sel.id; lab.textContent = m[2];
    if (m[3]) sel.add(new Option('Choisir…', ''));
    choix.forEach(function (c, k) { sel.add(new Option(texte(c), k)); c.classList.add('cache-mobile'); });
    bloc.append(lab, sel); zone.prepend(bloc); zone.classList.add('a-menu');
    function actif(c) { var a = c.getAttribute('aria-current'); return c.getAttribute('aria-pressed') === 'true' || (a !== null && a !== 'false'); }
    function suivre() {
      choix.forEach(function (c, k) {
        var o = sel.options[k + (m[3] ? 1 : 0)], t = texte(c); if (o.text !== t) o.text = t;
        if (!m[3] && actif(c)) sel.value = k;
      });
    }
    choix.forEach(function (c) { new MutationObserver(suivre).observe(c, { attributes: true, childList: true, subtree: true, characterData: true }); });
    sel.addEventListener('change', function () { if (sel.value !== '') choix[sel.value].click(); if (m[3]) sel.value = ''; });
    suivre();
  });
});
