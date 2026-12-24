(() => {
  const button = document.getElementById('fp-install');
  const installed = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
  if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('./fp-worker.js', {scope:'./'})
      .catch(() => console.warn('FitnessPro offline notice unavailable.'));
  }
  if (!button || installed || !window.isSecureContext) return;
  let pending;
  const ios = /iPhone|iPad|iPod/.test(navigator.userAgent) ||
    (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  if (ios) button.hidden = false;
  window.addEventListener('beforeinstallprompt', event => {
    event.preventDefault();
    pending = event;
    button.hidden = false;
  });
  window.addEventListener('appinstalled', () => {
    button.hidden = true;
    pending = null;
  });
  button.addEventListener('click', async () => {
    if (pending) {
      const promptEvent = pending;
      pending = null;
      button.hidden = true;
      try {
        await promptEvent.prompt();
      } catch {
        button.hidden = false;
      }
      return;
    }
    const dialog = document.createElement('dialog');
    dialog.style.cssText='margin:auto;padding:24px;background:#181b17;color:white;border:1px solid #48513d;border-radius:16px;width:min(90%,360px);line-height:1.6;text-align:left';
    dialog.textContent = ios ? 'Open this page in Safari. Tap Share, then Add to Home Screen. Turn on Open as Web App if shown, then tap Add.' : 'Open your browser menu and look for Install app or Add to Home Screen.';
    const close = document.createElement('button');
    close.type='button';
    close.textContent='Close';
    close.style.cssText='margin-top:18px;display:block;background:#c5f467;color:#101210;border:0;border-radius:8px;padding:10px 18px;font-weight:700';
    close.onclick=()=>dialog.close();
    dialog.onclose=()=>dialog.remove();
    dialog.append(close);
    document.body.append(dialog);
    dialog.showModal();
  });
})();
