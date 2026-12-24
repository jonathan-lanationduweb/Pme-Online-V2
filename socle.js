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
  var RESS = [["ressources.html", "Vue d'ensemble", "Tout le guide et l'académie par besoin"], ["guide.html", "Guide PME", "Articles et tutoriels pour créer et gérer"], ["academie.html", "Académie", "Formations, bientôt"], ["blog.html", "Blog", "Actualités et conseils pour les PME"]];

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
    liens.push(["ressources.html", "Ressources"], ["guide.html", "Guide PME"], ["academie.html", "Académie (bientôt)"], ["blog.html", "Blog"]);
    if (compte) liens = liens.concat(compte.menu); else liens.push(["faq.html", "Questions fréquentes"], ["connexion.html", "Connexion"], ["inscription.html", "Créer un compte"]);
    var h = liens.map(function (l) { return '<a href="' + l[0] + '">' + l[1] + "</a>"; }).join("");
    if (compte) h = '<p class="menu-qui">' + compte.nom + " · " + compte.type + "</p>" + h + '<button type="button" class="compte-bascule" data-basculer="' + (type === "entreprise" ? "client" : "entreprise") + '">Passer au compte démo ' + (type === "entreprise" ? "client" : "entreprise") + '</button><a href="index.html" data-deconnexion>Déconnexion</a>';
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
      compte && accueil === "opportunites.html" ? ["messages.html", ico("i-bulle"), "Messages", page === "messages.html"] : ["opportunites.html", ico("i-mallette"), "Opportunités", rubrique("opportunites")]
    ];
    var b = document.createElement("nav");
    b.className = "barre-mobile";
    b.setAttribute("aria-label", "Navigation mobile");
    b.innerHTML = liens.map(function (l) { return '<a href="' + l[0] + '"' + (l[3] ? ' aria-current="page"' : "") + ">" + l[1] + l[2] + "</a>"; }).join("") +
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
    entete.innerHTML = '<div class="conteneur"><a class="logo" href="' + (compte ? compte.accueil : "index.html") + '">' + '<svg class="sceau" aria-hidden="true"><use href="#i-sceau"/></svg><span class="logo-mot">PME-Online</span></a>' + nav() + '<div class="outils">' + outils + "</div></div>";
    document.body.classList.toggle("membre", !!compte || document.body.classList.contains("membre"));
    barreMobile();
    if (page === "index.html" || page === "") {
      entete.classList.add("entete-accueil");
      var suivre = function () { entete.classList.toggle("entete-defile", window.scrollY > 8); };
      if (!window.__pmeDefile) { window.__pmeDefile = true; window.addEventListener("scroll", suivre, { passive: true }); }
      suivre();
    }
    document.documentElement.setAttribute("data-compte", type || "visiteur");    if (window.__pmeInterrupteur) window.__pmeInterrupteur();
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

/* Interrupteur Login | Register de l'en-tête mobile.
   Gauche = Login (connexion), droite = Register (inscription).
   Toucher un côté, ou faire glisser le pouce au doigt : le pouce s'étire comme une goutte vers l'autre côté, rebondit,
   l'icône du côté choisi apparaît en tournant, quelques étincelles partent, le contenu glisse, puis la page change.
   À l'arrivée, le pouce finit sa course et le contenu entre du bon côté.
   GSAP est chargé à la demande sur mobile ; sans lui, transition de secours. Mouvement réduit : navigation directe. */
(function () {
  var GSAP = "https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js";
  var mobile = window.matchMedia("(max-width: 720px)");
  var calme = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var page = (location.pathname.split("/").pop() || "index.html");
  function avecGsap(cb) {
    if (window.gsap) return cb(window.gsap);
    var s = document.querySelector("script[data-gsap]") || document.querySelector('script[src*="gsap"]');
    if (!s) { s = document.createElement("script"); s.src = GSAP; s.async = true; s.setAttribute("data-gsap", ""); document.head.appendChild(s); }
    s.addEventListener("load", function () { if (window.gsap) cb(window.gsap); });
  }
  function vibrer(m) { if (navigator.vibrate) try { navigator.vibrate(m); } catch (e) {} }

  function init() {
    var b = document.querySelector(".entete .interrupteur");
    if (!b || b.dataset.pret || !mobile.matches) return;
    b.dataset.pret = "1";
    var pouce = b.querySelector(".int-pouce");
    var liens = { gauche: b.querySelector(".int-g"), droite: b.querySelector(".int-d") };
    var cote = b.getAttribute("data-cote");
    var parti = false, G = null;
    var cible = function (c) { return { x: liens[c].offsetLeft - 3, w: liens[c].offsetWidth }; };
    var contenu = function () { return [].filter.call(document.body.children, function (x) { return /^(MAIN|SECTION|ARTICLE)$/.test(x.tagName); }); };
    function poser(c) { var t = cible(c); pouce.style.width = t.w + "px"; pouce.style.transform = "translateX(" + t.x + "px)"; }
    poser(cote);
    avecGsap(function (g) { G = g; var t = cible(cote); g.set(pouce, { x: t.x, width: t.w }); arrivee(); });

    function etincelles(c) {
      if (!G) return;
      var t = cible(c), cx = t.x + 3 + 15, cy = b.clientHeight / 2;
      for (var i = 0; i < 8; i++) {
        var e = document.createElement("span"); e.className = "int-etincelle"; b.appendChild(e);
        var ang = (Math.PI * 2 * i) / 8 + Math.random() * 0.4, dist = 14 + Math.random() * 14;
        G.set(e, { left: cx, top: cy, xPercent: -50, yPercent: -50 });
        G.to(e, { x: Math.cos(ang) * dist, y: Math.sin(ang) * dist, scale: 0, duration: 0.6, ease: "power2.out", onComplete: e.remove.bind(e) });
      }
    }
    function vue(v) { b.setAttribute("data-vue", v); }
    function marquer(c) {
      b.setAttribute("data-cote", c);
      if (G) G.fromTo(liens[c].querySelector("svg"), { scale: 0, rotation: c === "droite" ? 120 : -120 }, { scale: 1, rotation: 0, duration: 0.55, ease: "back.out(2.6)", delay: 0.08 });
    }
    function sortie(sens) { return { x: 28 * sens, autoAlpha: 0, duration: 0.26, ease: "power2.in" }; }
    function partir(c) {
      if (parti) return; parti = true;
      var href = liens[c].getAttribute("href") + (page === "connexion.html" || page === "inscription.html" ? location.search : "");
      try { sessionStorage.setItem("pme-int", c); } catch (e) {}
      vibrer(12);
      var fait = false, fin = function () { if (fait) return; fait = true; location.href = href; };
      setTimeout(fin, 950);
      if (calme) return fin();
      var sens = c === "droite" ? -1 : 1;
      if (!G) { b.setAttribute("data-cote", c); vue(c); b.classList.add("int-anime"); poser(c); contenu().forEach(function (x) { x.style.transition = "transform .3s, opacity .3s"; x.style.transform = "translateX(" + 28 * sens + "px)"; x.style.opacity = "0"; }); setTimeout(fin, 420); return; }
      var x0 = G.getProperty(pouce, "x"), w0 = G.getProperty(pouce, "width");
      marquer(c);
      var t = cible(c), gx = Math.min(x0, t.x), gw = Math.max(x0 + w0, t.x + t.w) - gx;
      G.timeline({ onComplete: fin })
        .add(function () { vue("tous"); }, 0.12)
        .to(pouce, { x: gx, width: gw, duration: 0.17, ease: "power2.in" })
        .add(function () { vue(c); }, 0.24)
        .to(pouce, { scaleY: 0.8, duration: 0.09, yoyo: true, repeat: 1, ease: "power1.inOut" }, 0.08)
        .to(pouce, { x: t.x, width: t.w, duration: 0.5, ease: "elastic.out(1, 0.55)" }, 0.17)
        .add(function () { etincelles(c); }, 0.2)
        .to(contenu(), sortie(sens), 0.24);
    }
    function appuyer(c) {
      var ici = liens[c].getAttribute("aria-current") === "page";
      vibrer(ici ? [6, 40, 6] : 10);
      if (!G || calme) { if (!ici) location.href = liens[c].getAttribute("href"); return; }
      var t = cible(c);
      if (ici) { var k = c === "droite" ? -1 : 1; G.to(pouce, { keyframes: [{ x: t.x + 7 * k, duration: 0.07 }, { x: t.x - 3 * k, duration: 0.08 }, { x: t.x, duration: 0.12 }], ease: "power1.inOut" }); return; }
      parti = true; etincelles(c);
      try { sessionStorage.setItem("pme-int", c); } catch (e) {}
      var fait = false, fin = function () { if (fait) return; fait = true; location.href = liens[c].getAttribute("href"); };
      setTimeout(fin, 900);
      G.timeline({ onComplete: fin })
        .to(pouce, { scale: 0.86, duration: 0.1, ease: "power2.out" })
        .to(pouce, { scale: 1, duration: 0.4, ease: "elastic.out(1, 0.45)" })
        .to(contenu(), { autoAlpha: 0, y: 14, duration: 0.24, ease: "power2.in" }, 0.1);
    }
    function arrivee() {
      var venu = null; try { venu = sessionStorage.getItem("pme-int"); sessionStorage.removeItem("pme-int"); } catch (e) {}
      if (venu !== cote || calme || !G) return;
      var t = cible(cote), sens = cote === "droite" ? 1 : -1;
      vue("tous");
      G.fromTo(pouce, { x: 0, width: b.clientWidth - 6 }, { x: t.x, width: t.w, duration: 0.75, ease: "elastic.out(1, 0.5)" });
      G.delayedCall(0.12, function () { vue(cote); });
      G.fromTo(liens[cote].querySelector("svg"), { scale: 0, rotation: -sens * 120 }, { scale: 1, rotation: 0, duration: 0.6, ease: "back.out(2.6)", delay: 0.15 });
      G.from(contenu(), { x: 32 * sens, autoAlpha: 0, duration: 0.5, ease: "power3.out", clearProps: "transform,opacity,visibility" });
    }

    /* Glisser le pouce au doigt */
    var glisse = null, bloque = false;
    b.addEventListener("pointerdown", function (e) {
      if (parti || !G) return;
      glisse = { x0: e.clientX, p0: G.getProperty(pouce, "x"), bouge: false, id: e.pointerId };
    });
    b.addEventListener("pointermove", function (e) {
      if (!glisse || e.pointerId !== glisse.id) return;
      var dx = e.clientX - glisse.x0;
      if (!glisse.bouge && Math.abs(dx) < 5) return;
      if (!glisse.bouge) { glisse.bouge = true; try { b.setPointerCapture(e.pointerId); } catch (er) {} }
      var max = b.clientWidth - 6 - G.getProperty(pouce, "width");
      var x = Math.max(-4, Math.min(max + 4, glisse.p0 + dx));
      G.set(pouce, { x: x, scaleX: 1 + Math.min(Math.abs(dx) / 350, 0.12) });
      vue(x + G.getProperty(pouce, "width") / 2 + 3 > b.clientWidth / 2 ? "droite" : "gauche");
    });
    function lacher() {
      if (!glisse) return;
      var g = glisse; glisse = null;
      if (!g.bouge) return;
      bloque = true; setTimeout(function () { bloque = false; }, 60);
      var centre = G.getProperty(pouce, "x") + G.getProperty(pouce, "width") / 2 + 3;
      var c = centre > b.clientWidth / 2 ? "droite" : "gauche";
      G.to(pouce, { scaleX: 1, duration: 0.2 });
      if (c !== cote) partir(c);
      else { vue(cote); G.to(pouce, { x: cible(cote).x, duration: 0.55, ease: "elastic.out(1, 0.45)" }); }
    }
    b.addEventListener("pointerup", lacher);
    b.addEventListener("pointercancel", lacher);
    b.addEventListener("click", function (e) {
      e.preventDefault();
      if (bloque || parti) return;
      var a = e.target.closest && e.target.closest("a");
      var c = a ? (a === liens.droite ? "droite" : "gauche") : (cote === "droite" ? "gauche" : "droite");
      if (c !== cote) partir(c); else appuyer(c);
    });
    /* Retour arrière (cache du navigateur) : on remet l'interrupteur et le contenu en place */
    window.addEventListener("pageshow", function (e) {
      if (!e.persisted) return;
      parti = false; b.setAttribute("data-cote", cote); vue(cote);
      if (G) { G.killTweensOf(pouce); var t = cible(cote); G.set(pouce, { x: t.x, width: t.w, scale: 1 }); G.set(contenu(), { clearProps: "transform,opacity,visibility" }); }
      else { poser(cote); contenu().forEach(function (x) { x.style.transform = ""; x.style.opacity = ""; }); }
    });
  }
  window.__pmeInterrupteur = init;
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init); else init();
})();
