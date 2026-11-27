(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const csrf = $('meta[name=csrf]')?.content;
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function init(el) {
    if (el.dataset.ok) return; el.dataset.ok = '1';
    const api = el.dataset.api;
    const qs = el.dataset.loja ? `loja_id=${el.dataset.loja}` : `cliente_id=${el.dataset.cliente}`;
    const idKey = el.dataset.loja ? { loja_id: +el.dataset.loja } : { cliente_id: +el.dataset.cliente };
    el.innerHTML = `<div class="chat-log" aria-live="polite"><p class="chat-vazio">Nenhuma mensagem ainda. Diga olá!</p></div>
      <form class="chat-form"><input maxlength="500" placeholder="Escreva uma mensagem" aria-label="Mensagem" autocomplete="off"><button class="btn" type="submit">Enviar</button></form>`;
    const log = $('.chat-log', el), form = $('form', el), input = $('input', el);
    let last = 0;

    async function pull() {
      try {
        const r = await fetch(`${api}?${qs}&desde=${last}`, { credentials: 'same-origin' });
        if (!r.ok) return;
        const j = await r.json();
        if (!j.msgs.length) return;
        const perto = log.scrollHeight - log.scrollTop - log.clientHeight < 80;
        $('.chat-vazio', log)?.remove();
        j.msgs.forEach(m => {
          log.insertAdjacentHTML('beforeend', `<div class="msg ${m.autor === j.eu ? 'eu' : 'outro'}">${esc(m.texto)}<small>${esc(m.hora)}</small></div>`);
          last = m.id;
        });
        if (perto || last === j.msgs[j.msgs.length - 1].id) log.scrollTop = log.scrollHeight;
      } catch (_) {}
    }
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const texto = input.value.trim(); if (!texto) return;
      input.value = '';
      try {
        const r = await fetch(api, { method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin', body: JSON.stringify({ ...idKey, texto, csrf }) });
        if (!r.ok) { const j = await r.json().catch(() => ({})); alert(j.erro || 'Não foi possível enviar.'); input.value = texto; return; }
        pull();
      } catch (_) { input.value = texto; }
    });
    pull();
    setInterval(() => { if (!document.hidden && !el.closest('[hidden]')) pull(); }, 4000);
  }

  document.querySelectorAll('.chat').forEach(el => { if (!el.closest('[hidden]')) init(el); });

  // janela de chat flutuante na página da loja (cliente)
  const open = $('#chat-open'), pop = $('#chat-pop');
  if (open && pop) {
    open.addEventListener('click', () => { pop.hidden = false; init($('.chat', pop)); $('input', pop).focus(); });
    $('#chat-x').addEventListener('click', () => pop.hidden = true);
  }
})();
