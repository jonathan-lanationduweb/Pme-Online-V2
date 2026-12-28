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
