(() => {
  'use strict';
  const script = document.currentScript;
  const endpoint = new URL('../../track-contact.php', script.src).href;
  document.addEventListener('click', event => {
    const link = event.target.closest('a[href]');
    if (!link) return;
    let url;
    try { url = new URL(link.href, location.href); } catch { return; }
    let channel = '';
    if (url.protocol === 'tel:') channel = 'call';
    else if (url.protocol === 'mailto:') channel = 'email';
    else if (['wa.me', 'api.whatsapp.com', 'web.whatsapp.com'].includes(url.hostname)) channel = 'whatsapp';
    else if (link.closest('.map-directions') || link.dataset.contact === 'directions') channel = 'directions';
    else if (url.origin === location.origin && ['#location', '#contact'].includes(url.hash)) channel = 'contact';
    if (!channel) return;
    const section = link.closest('section[id], .dock, header, footer, form');
    const placement = section?.id || (section?.classList.contains('dock') ? 'contact dock' : section?.tagName.toLowerCase()) || 'booking page';
    const payload = {
      event_id: crypto.randomUUID ? crypto.randomUUID() : Date.now().toString(36) + '-' + Math.random().toString(36).slice(2),
      channel,
      page_path: location.pathname.slice(0, 255),
      button_label: (link.getAttribute('aria-label') || link.textContent).trim().replace(/\s+/g, ' ').slice(0, 50),
      placement: placement.slice(0, 80)
    };
    // Keep the contact action immediate, even when tracking is blocked or unavailable.
    fetch(endpoint, {
      method: 'POST', credentials: 'same-origin', keepalive: true,
      headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
    }).catch(() => {});
  }, true);
})();
