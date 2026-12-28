(() => {
  const barre = document.getElementById('gar-lecture'), texte = document.querySelector('.gar-texte');
  const liens = [...document.querySelectorAll('.gar-som ol a')], titres = liens.map(a => document.querySelector(a.getAttribute('href')));
  const maj = () => {
    const r = texte.getBoundingClientRect(), p = Math.min(1, Math.max(0, -r.top / (r.height - innerHeight)));
    barre.style.transform = `scaleX(${p})`;
    let c = 0; titres.forEach((t, i) => { if (t.getBoundingClientRect().top < 140) c = i; });
    liens.forEach((a, i) => i === c ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current'));
  };
  addEventListener('scroll', maj, { passive: true }); maj();
  document.querySelectorAll('[data-avis]').forEach(b => b.onclick = () => { document.getElementById('gar-utile').innerHTML = '<p>Merci, votre avis est noté.</p>'; });
})();
