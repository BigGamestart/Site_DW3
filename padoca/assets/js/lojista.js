(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const csrf = $('meta[name=csrf]').content;

  let tt;
  function toast(msg) { const t = $('#toast'); t.textContent = msg; t.classList.add('show'); clearTimeout(tt); tt = setTimeout(() => t.classList.remove('show'), 3200); }
  async function api(acao, dados = {}) {
    try {
      const r = await fetch('api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...dados, acao, csrf }) });
      return { ok: r.ok, data: await r.json().catch(() => ({})) };
    } catch (_) { return { ok: false, data: { erro: 'Sem conexão. Tente de novo.' } }; }
  }
  function beep() {
    try {
      const a = new (window.AudioContext || window.webkitAudioContext)(), o = a.createOscillator(), g = a.createGain();
      o.connect(g); g.connect(a.destination); o.type = 'triangle'; o.frequency.value = 660;
      g.gain.setValueAtTime(.2, a.currentTime); g.gain.exponentialRampToValueAtTime(.001, a.currentTime + .7);
      o.start(); o.stop(a.currentTime + .7);
    } catch (_) {}
  }

  // Loja aberta / fechada
  const sw = $('#sw-aberta');
  sw.addEventListener('click', async () => {
    const r = await api('aberta', { valor: sw.getAttribute('aria-checked') !== 'true' });
    if (r.ok) location.reload(); else toast(r.data.erro || 'Não foi possível alterar.');
  });

  // Ações nos pedidos
  document.addEventListener('click', async e => {
    const b = e.target.closest('[data-acao],[data-cancelar]'); if (!b) return;
    let acao, dados;
    if (b.dataset.cancelar) {
      const motivo = prompt('Motivo do cancelamento (o cliente vai ver):', 'Produto em falta');
      if (motivo === null) return;
      acao = 'cancelar'; dados = { id: +b.dataset.cancelar, motivo };
    } else { acao = b.dataset.acao; dados = { id: +b.dataset.id }; }
    b.disabled = true;
    const r = await api(acao, dados);
    if (r.ok) location.reload(); else { toast(r.data.erro || 'Algo deu errado.'); b.disabled = false; }
  });

  // Interruptores de produto, anúncio e cupom
  function toggle(sel, acao, chave, rotulos) {
    $$(sel).forEach(cb => cb.addEventListener('change', async () => {
      const r = await api(acao, { [chave]: chave === 'codigo' ? cb.dataset[sel.slice(6, -1)] : +cb.dataset[sel.slice(6, -1)], valor: cb.checked });
      if (r.ok) cb.nextElementSibling.textContent = cb.checked ? rotulos[0] : rotulos[1];
      else { cb.checked = !cb.checked; toast(r.data.erro || 'Não foi possível alterar.'); }
    }));
  }
  toggle('[data-disp]', 'disponivel', 'id', ['Disponível', 'Esgotado']);
  toggle('[data-anuncio]', 'toggle_anuncio', 'id', ['Ativo', 'Pausado']);
  toggle('[data-cupom]', 'toggle_cupom', 'codigo', ['Ativo', 'Pausado']);

  // Confirmação antes de excluir
  document.addEventListener('submit', e => { const m = e.target.dataset.confirm; if (m && !confirm(m)) e.preventDefault(); });

  // Busca de produtos
  const f = $('#filtro');
  if (f) f.addEventListener('input', () => {
    const t = f.value.trim().toLowerCase();
    $$('.prow').forEach(r => r.hidden = t && !r.dataset.nome.includes(t));
    $$('.grupo').forEach(g => g.hidden = !$$('.prow', g).some(r => !r.hidden));
  });

  // Prévia da imagem escolhida
  $$('input[type=file][data-preview]').forEach(i => i.addEventListener('change', () => {
    const file = i.files[0]; if (!file) return;
    $(i.dataset.preview).innerHTML = `<span class="foto thumb-lg"><img alt="Prévia" src="${URL.createObjectURL(file)}"></span>`;
  }));

  // Atualização automática dos pedidos + som para pedido novo
  const lista = $('#lista');
  if (lista) {
    let n = +lista.dataset.n;
    setInterval(async () => {
      if (document.hidden || document.body.dataset.aberta !== '1') return;
      try {
        const html = await (await fetch(location.href, { credentials: 'same-origin' })).text();
        const nova = $('#lista', new DOMParser().parseFromString(html, 'text/html')); if (!nova) return;
        const nn = +nova.dataset.n;
        if (nn > n) { toast('Novo pedido recebido!'); beep(); }
        lista.innerHTML = nova.innerHTML; lista.dataset.n = nn; n = nn;
      } catch (_) {}
    }, 15000);
  }

  // Máscaras e CEP automático (ajustes)
  const mask = {
    phone: v => { v = v.replace(/\D/g, '').slice(0, 11); return v.length > 10 ? v.replace(/(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3') : v.length > 6 ? v.replace(/(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3') : v.length > 2 ? v.replace(/(\d{2})(\d{0,5})/, '($1) $2') : v; },
    cep: v => v.replace(/\D/g, '').slice(0, 8).replace(/(\d{5})(\d)/, '$1-$2'),
  };
  $$('[data-mask]').forEach(i => {
    const fn = mask[i.dataset.mask]; i.value = fn(i.value);
    i.addEventListener('input', async () => {
      i.value = fn(i.value);
      if (i.id !== 'cep') return;
      const n = i.value.replace(/\D/g, ''); if (n.length !== 8) return;
      try {
        const d = await (await fetch(`https://viacep.com.br/ws/${n}/json/`)).json(); if (d.erro) return;
        $('#endereco').value = d.logradouro || ''; $('#bairro').value = d.bairro || ''; $('#cidade').value = d.localidade || ''; $('#uf').value = d.uf || '';
        $('#numero').focus();
      } catch (_) {}
    });
  });
})();
