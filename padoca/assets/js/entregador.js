(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const csrf = $('meta[name=csrf]').content;
  const som = document.body.dataset.som === '1';

  let tt;
  function toast(msg) { const t = $('#toast'); t.textContent = msg; t.classList.add('show'); clearTimeout(tt); tt = setTimeout(() => t.classList.remove('show'), 3000); }

  async function api(acao, dados = {}) {
    try {
      const r = await fetch('api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...dados, acao, csrf }) });
      return { ok: r.ok, data: await r.json().catch(() => ({})) };
    } catch (_) { return { ok: false, data: { erro: 'Sem conexão. Tente de novo.' } }; }
  }
  function beep() {
    try {
      const a = new (window.AudioContext || window.webkitAudioContext)(), o = a.createOscillator(), g = a.createGain();
      o.connect(g); g.connect(a.destination); o.type = 'sine'; o.frequency.value = 880;
      g.gain.setValueAtTime(.18, a.currentTime); g.gain.exponentialRampToValueAtTime(.001, a.currentTime + .6);
      o.start(); o.stop(a.currentTime + .6);
    } catch (_) {}
  }

  /* ---------- online / offline ---------- */
  async function setOnline(v) {
    const r = await api('online', { valor: v });
    if (r.ok) location.reload(); else toast(r.data.erro || 'Não foi possível alterar.');
  }
  $('#sw-online').addEventListener('click', () => setOnline($('#sw-online').getAttribute('aria-checked') !== 'true'));

  /* ---------- ações por clique (funciona também nos cards atualizados) ---------- */
  let pinPedido = 0;
  const modal = $('#pin-modal'), pin = $('#pin-input');
  const fecharPin = () => { modal.hidden = true; pin.value = ''; };
  document.addEventListener('click', async e => {
    const b = e.target.closest('button,[data-aceitar]'); if (!b) return;
    const d = b.dataset;
    if (d.online) return setOnline(true);
    if (d.aceitar) {
      b.disabled = true;
      const r = await api('aceitar', { pedido_id: +d.aceitar });
      if (r.ok) { location.href = 'rota.php'; return; }
      toast(r.data.erro || 'Não foi possível aceitar.'); setTimeout(() => location.reload(), 1600);
    } else if (d.coletar) {
      b.disabled = true;
      const r = await api('coletar', { pedido_id: +d.coletar });
      if (r.ok) { toast('Coleta confirmada. Boa entrega!'); setTimeout(() => location.reload(), 700); } else { toast(r.data.erro); b.disabled = false; }
    } else if (d.desistir) {
      if (!confirm('Desistir desta entrega? Ela volta para a lista de outros entregadores.')) return;
      const r = await api('desistir', { pedido_id: +d.desistir });
      if (r.ok) location.reload(); else toast(r.data.erro);
    } else if (d.entregar) {
      pinPedido = +d.entregar; modal.hidden = false; pin.focus();
    } else if (d.teste) {
      b.disabled = true;
      const r = await api('gerar_teste');
      if (r.ok) location.reload(); else { toast(r.data.erro || 'Erro ao gerar.'); b.disabled = false; }
    } else if (d.tudo !== undefined) {
      $('#valor').value = Number(d.tudo).toFixed(2);
    }
  });
  $('#pin-cancel').addEventListener('click', fecharPin);
  modal.addEventListener('click', e => { if (e.target === modal) fecharPin(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') fecharPin(); });
  pin.addEventListener('input', () => pin.value = pin.value.replace(/\D/g, '').slice(0, 4));
  $('#pin-ok').addEventListener('click', async () => {
    if (pin.value.length !== 4) return toast('Digite os 4 dígitos do código.');
    const r = await api('entregar', { pedido_id: pinPedido, pin: pin.value });
    if (r.ok) { fecharPin(); toast('Entrega finalizada! Ganho adicionado ao seu saldo.'); setTimeout(() => location.reload(), 900); }
    else toast(r.data.erro || 'Código incorreto.');
  });

  /* ---------- atualização automática da lista de entregas ---------- */
  const lista = $('#lista');
  if (lista && document.body.dataset.online === '1') {
    let n = +lista.dataset.n;
    setInterval(async () => {
      if (document.hidden) return;
      try {
        const html = await (await fetch(location.href, { credentials: 'same-origin' })).text();
        const nova = $('#lista', new DOMParser().parseFromString(html, 'text/html'));
        if (!nova) return;
        const nn = +nova.dataset.n;
        if (nn > n) { toast('Nova entrega disponível!'); if (som) beep(); }
        lista.innerHTML = nova.innerHTML; lista.dataset.n = nn; n = nn;
      } catch (_) {}
    }, 15000);
  }

  /* ---------- ajustes ---------- */
  const mask = {
    phone: v => { v = v.replace(/\D/g, '').slice(0, 11); return v.length > 10 ? v.replace(/(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3') : v.length > 6 ? v.replace(/(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3') : v.length > 2 ? v.replace(/(\d{2})(\d{0,5})/, '($1) $2') : v; },
  };
  $$('[data-mask]').forEach(i => { const f = mask[i.dataset.mask]; i.value = f(i.value); i.addEventListener('input', () => i.value = f(i.value)); });

  const raio = $('#raio_km');
  if (raio) raio.addEventListener('input', () => $('#raio-v').textContent = raio.value + ' km');

  const veic = $$('input[name=veiculo]');
  if (veic.length) {
    const docs = $('#docs-veiculo');
    const upd = () => { const off = $('input[name=veiculo]:checked').value === 'bicicleta'; docs.hidden = off; $$('input', docs).forEach(i => i.disabled = off); };
    veic.forEach(r => r.addEventListener('change', upd)); upd();
  }
  const tipo = $('#pix_tipo');
  if (tipo) {
    const ph = { cpf: '000.000.000-00', telefone: '(62) 90000-0000', email: 'voce@email.com', aleatoria: 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx' };
    const upd = () => $('#pix_chave').placeholder = ph[tipo.value];
    tipo.addEventListener('change', upd); upd();
  }
})();
