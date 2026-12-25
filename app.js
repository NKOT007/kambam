const $$ = s => [...document.querySelectorAll(s)];
const menu = document.getElementById('menu');
menu.onclick = () => menu.setAttribute('aria-expanded', document.getElementById('liens').classList.toggle('ouvert'));
if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
  document.documentElement.classList.add('js');
  const vue = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('vu'); vue.unobserve(e.target); } }), { threshold: 0.08 });
  $$('.reveal').forEach(el => vue.observe(el));
}
$$('[data-confirmer]').forEach(b => b.addEventListener('click', e => { if (!confirm(b.dataset.confirmer)) e.preventDefault(); }));
const role = document.getElementById('role');
if (role) { const maj = () => $$('[data-locataire]').forEach(d => d.hidden = role.value !== 'locataire'); role.onchange = maj; maj(); }
