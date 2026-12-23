/* PME-Online · en-tête commun de la maquette v5 (23/12/2026)
   - Dessine l'en-tête selon l'état : visiteur, compte démo « entreprise » ou compte démo « client ».
   - Bulles : loupe (recherche), messages, notifications. Chaque ligne mène à la bonne page.
   - Comptes démo fictifs, gardés dans le navigateur (localStorage). Aucun envoi réseau. */
(function () {
  "use strict";
  var CLE = "pme-demo", CLE_LU = "pme-lu";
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
      menu: [["profil.html", "Mon profil entreprise"], ["entreprise.html", "Voir ma fiche publique"], ["verification.html", "Vérification et badge"], ["mes-devis.html", "Mes devis"], ["parametres.html", "Paramètres"]]
    },
    client: {
      ini: "JR", nom: "Julien Roux", role: "Compte client", type: "Acheteur", accueil: "opportunites.html",
      messages: [
        { id: "m1", qui: "Claire Morel", ent: "Atelier Morel SARL", txt: "Je peux passer mesurer jeudi matin, ça vous va ?", quand: "11:05", lien: "messages.html#c=bonnard", nonlu: true },
        { id: "m2", qui: "Fermetures Bonnard", ent: "Boîte de l'entreprise", txt: "Notre devis pour les deux portes est en pièce jointe.", quand: "hier", lien: "messages.html#c=vidal" }
      ],
      notifs: [
        { id: "n1", txt: "<strong>3 entreprises</strong> ont répondu à votre demande de devis D-0057", quand: "il y a 15 min", lien: "mes-devis.html", ic: "i-document", nonlu: true },
        { id: "n2", txt: "<strong>Atelier Morel SARL</strong> vous a écrit", quand: "il y a 1 h", lien: "messages.html#c=bonnard", ic: "i-bulle", nonlu: true },
        { id: "n3", txt: "Votre appel d'offres <strong>AO-0121</strong> a reçu 2 réponses", quand: "hier", lien: "appel-d-offres.html", ic: "i-mallette", nonlu: true },
        { id: "n4", txt: "Nouvelle fiche du guide : <strong>comparer trois devis</strong>", quand: "lundi", lien: "article.html", ic: "i-annuaire" }
      ],
      menu: [["mes-devis.html", "Mes demandes de devis"], ["appels-d-offres.html", "Mes appels d'offres"], ["parametres.html", "Paramètres"], ["inscription.html", "Ajouter mon entreprise"]]
    }
  };

  function lire(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function ecrire(k, v) { try { if (v === null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) {} }
  function lus() { try { return JSON.parse(lire(CLE_LU) || "{}"); } catch (e) { return {}; } }
  function marquer(id) { var l = lus(); l[id] = 1; ecrire(CLE_LU, JSON.stringify(l)); }

  var page = (location.pathname.split("/").pop() || "index.html").replace(/\?.*$/, "");
  var entete = document.getElementById("entete");
  var membreSeul = entete && entete.getAttribute("data-acces") === "membre";
  var type = lire(CLE);
  if (!COMPTES[type]) type = null;
  /* Page réservée aux membres sans connexion : on passe par la connexion, puis on revient ici */
  if (!type && membreSeul) { location.replace("connexion.html?retour=" + encodeURIComponent(page + location.search + location.hash)); return; }
  var compte = type ? COMPTES[type] : null;
  /* Compte créé à l'inscription : on garde le nom saisi */
  try {
    var profil = JSON.parse(lire("pme-profil") || "null");
    if (compte && profil && profil.type === type) {
      compte = Object.assign({}, compte, { nom: profil.nom, ini: profil.ini, role: profil.role, type: type === "client" ? "Client" : "Entreprise en cours de vérification" });
    }
  } catch (e) {}

  var RUBRIQUES = {
    annuaire: ["annuaire.html", "entreprise.html"],
    reseau: ["reseau.html", "cercles.html", "cercle.html"],
    forum: ["forum.html", "sujet.html", "nouveau-sujet.html"],
    opportunites: ["opportunites.html", "devis.html", "mes-devis.html", "publier.html", "appels-d-offres.html", "appel-d-offres.html"],
    ressources: ["ressources.html", "guide.html", "article.html", "academie.html", "blog.html"]
  };
  function rubrique(r) { return RUBRIQUES[r].indexOf(page) > -1; }
  function cur(r) { return rubrique(r) ? ' aria-current="page"' : ""; }
  function ico(id) { return '<svg aria-hidden="true"><use href="#' + id + '"/></svg>'; }

  function deroulant(r, libelle, liens) {
    return '<details class="deroulant"' + (rubrique(r) ? " data-courant" : "") + '><summary>' + libelle + " " + ico("i-bas") + "</summary><div>" +
      liens.map(function (l) { return '<a href="' + l[0] + '"' + (l[0] === page ? ' aria-current="page"' : "") + ">" + l[1] + (l[2] ? "<small>" + l[2] + "</small>" : "") + "</a>"; }).join("") + "</div></details>";
  }
  var OPPS = [["opportunites.html", "Vue d'ensemble", "Devis et appels d'offres en un coup d'œil"], ["devis.html", "Demander un devis"], ["mes-devis.html", "Mes devis"], ["appels-d-offres.html", "Appels d'offres"], ["publier.html", "Publier un appel d'offres"]];
  var RESS = [["ressources.html", "Vue d'ensemble", "Tout le guide et l'académie par besoin"], ["guide.html", "Guide PME", "Articles et tutoriels pour créer et gérer"], ["academie.html", "Académie", "Formations courtes"], ["blog.html", "Blog", "Actualités et conseils pour les PME"]];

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
    var autre = type === "entreprise" ? "client" : "entreprise";
    return '<details class="deroulant compte"><summary class="avatar" aria-label="Menu du compte de ' + compte.nom + '">' + compte.ini + "</summary>" +
      '<div class="compte-menu"><div class="compte-qui"><span class="avatar">' + compte.ini + "</span><span><strong>" + compte.nom + "</strong><small>" + compte.role + " · " + compte.type + "</small></span></div>" +
      compte.menu.map(function (m) { return '<a href="' + m[0] + '">' + m[1] + "</a>"; }).join("") +
      '<button type="button" class="compte-bascule" data-basculer="' + autre + '">Passer au compte démo ' + autre + "</button>" +
      '<a href="index.html" data-deconnexion>Déconnexion</a></div></details>';
  }

  function menuMobile() {
    var liens = [["annuaire.html", "Annuaire"]];
    liens.push(["reseau.html", "Réseau"]);
    liens.push(["forum.html", "Forum"]);
    liens.push(["opportunites.html", "Opportunités"], ["appels-d-offres.html", "Appels d'offres"]);
    if (compte) liens.push(["messages.html", "Messages"]);
    liens.push(["ressources.html", "Ressources"], ["guide.html", "Guide PME"], ["academie.html", "Académie"], ["blog.html", "Blog"]);
    if (compte) liens = liens.concat(compte.menu); else liens.push(["faq.html", "Questions fréquentes"], ["connexion.html", "Connexion"], ["inscription.html", "Créer un compte"]);
    var h = liens.map(function (l) { return '<a href="' + l[0] + '">' + l[1] + "</a>"; }).join("");
    if (compte) h = '<p class="menu-qui">' + compte.nom + " · " + compte.type + "</p>" + h + '<button type="button" class="compte-bascule" data-basculer="' + (type === "entreprise" ? "client" : "entreprise") + '">Passer au compte démo ' + (type === "entreprise" ? "client" : "entreprise") + '</button><a href="index.html" data-deconnexion>Déconnexion</a>';
    return '<details class="menu-mobile"><summary class="icone-btn" aria-label="Menu">' + ico("i-menu") + "</summary><div>" + h + "</div></details>";
  }

  function dessiner() {
    if (!entete) return;
    var outils = bulleRecherche();
    if (compte) outils += bulleMessages() + bulleNotifs() + menuCompte();
    else outils += '<a class="btn btn-contour btn-petit" href="connexion.html">Connexion</a><a class="btn btn-action btn-petit" href="inscription.html">Créer un compte</a>';
    outils += menuMobile();
    entete.innerHTML = '<div class="conteneur"><a class="logo" href="' + (compte ? compte.accueil : "index.html") + '">' + '<svg class="sceau" aria-hidden="true"><use href="#i-sceau"/></svg>PME-Online</a>' + nav() + '<div class="outils">' + outils + "</div></div>";
    document.body.classList.toggle("membre", !!compte || document.body.classList.contains("membre"));
    document.documentElement.setAttribute("data-compte", type || "visiteur");
  }

  /* API pour la page de connexion */
  window.PME = {
    comptes: COMPTES,
    connecter: function (t, garderProfil) {
      if (!COMPTES[t]) return;
      if (!garderProfil) ecrire("pme-profil", null);
      ecrire(CLE, t);
      var r = new URLSearchParams(location.search).get("retour");
      location.href = r && /^[\w-]+\.html/.test(r) ? r : COMPTES[t].accueil;
    },
    deconnecter: function () { ecrire(CLE, null); ecrire(CLE_LU, null); ecrire("pme-profil", null); },
    type: function () { return type; }
  };

  dessiner();

  /* Connecté : les actions qui demandaient la connexion font ce qu'elles annoncent */
  function activerActions() {
    if (!compte) return;
    document.querySelectorAll("[data-visiteur-seul]").forEach(function (el) { el.hidden = true; });
    document.querySelectorAll("[data-texte-connecte]").forEach(function (el) { el.textContent = el.getAttribute("data-texte-connecte") + compte.nom + "."; });
    document.querySelectorAll('main a[href="connexion.html"], main a[href^="connexion.html?"]').forEach(function (a) {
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
    document.querySelectorAll('main form[action="connexion.html"]').forEach(function (f) {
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

  /* Une seule bulle ouverte, fermeture au clic extérieur et à Échap */
  document.addEventListener("toggle", function (e) {
    var d = e.target;
    if (!d.matches || !d.matches(".entete details") || !d.open) return;
    document.querySelectorAll(".entete details[open]").forEach(function (x) { if (x !== d) x.open = false; });
    if (d.classList.contains("bulle-recherche")) setTimeout(function () { var q = document.getElementById("bulle-q"); if (q) q.focus(); }, 30);
  }, true);
  document.addEventListener("click", function (e) {
    if (!e.target.closest(".entete details")) document.querySelectorAll(".entete details[open]").forEach(function (x) { x.open = false; });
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
    if (lu) marquer(type + lu.getAttribute("data-lu"));
    if (e.target.closest("[data-tout-lu]")) {
      compte.notifs.forEach(function (x) { marquer(type + x.id); });
      var d = e.target.closest("details"); dessiner(); var n = entete.querySelector(".bulle-notifs"); if (n && d) n.open = true;
      return;
    }
    var b = e.target.closest("[data-basculer]");
    if (b) { ecrire(CLE, b.getAttribute("data-basculer")); ecrire("pme-profil", null); location.href = COMPTES[b.getAttribute("data-basculer")].accueil; return; }
    if (e.target.closest("[data-deconnexion]")) window.PME.deconnecter();
  });
})();
