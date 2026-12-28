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
// Réduit les photos avant l'envoi (plus rapide, sans données GPS)
$$('input[data-reduire]').forEach(champ => champ.addEventListener('change', async () => {
  const bouton = champ.form.querySelector('button.btn'); bouton.disabled = true;
  try {
    const lot = new DataTransfer();
    for (const f of champ.files) {
      let sortie = f;
      if (f.type.startsWith('image/')) try {
        const img = await createImageBitmap(f, { imageOrientation: 'from-image' });
        const r = Math.min(1, 1200 / Math.max(img.width, img.height));
        const c = Object.assign(document.createElement('canvas'), { width: Math.round(img.width * r), height: Math.round(img.height * r) });
        const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0, c.width, c.height);
        const b = await new Promise(ok => c.toBlob(ok, 'image/jpeg', 0.75));
        if (b) sortie = new File([b], f.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
      } catch (e) {}
      lot.items.add(sortie);
    }
    champ.files = lot.files;
  } finally { bouton.disabled = false; }
}));

// Installation sur le téléphone
if ('serviceWorker' in navigator) navigator.serviceWorker.register('sw.js').catch(() => {});
const installer = document.getElementById('installer');
if (installer && !matchMedia('(display-mode: standalone)').matches && !navigator.standalone) {
  let invite = null;
  installer.hidden = false;
  addEventListener('beforeinstallprompt', e => { e.preventDefault(); invite = e; });
  addEventListener('appinstalled', () => installer.hidden = true);
  installer.onclick = async () => {
    if (invite) { invite.prompt(); invite = null; }
    else alert('Android : ouvre ce site dans Chrome, menu ⋮, puis « Installer l’application » ou « Ajouter à l’écran d’accueil ».\niPhone : ouvre dans Safari, bouton Partager, puis « Sur l’écran d’accueil ».');
  };
}
