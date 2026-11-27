(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const csrf = $('meta[name=csrf]').content;
  const page = document.body.dataset.page;
  const brl = v => Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const foto = (url, emoji, alt, cls = '') =>
    `<span class="foto ${cls}" data-emoji="${esc(emoji)}">${url ? `<img src="${esc(url)}" alt="${esc(alt)}" loading="lazy" onerror="this.remove()">` : ''}</span>`;

  /* ---------- toast ---------- */
  let tt;
  function toast(msg) {
    const t = $('#toast'); t.textContent = msg; t.classList.add('show');
    clearTimeout(tt); tt = setTimeout(() => t.classList.remove('show'), 2600);
  }

  /* ---------- API do carrinho ---------- */
  async function api(acao, dados = {}) {
    try {
      const r = await fetch('api/carrinho.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...dados, acao, csrf }) });
      return { status: r.status, data: await r.json().catch(() => ({})) };
    } catch (_) { return { status: 0, data: { erro: 'Sem conexão. Tente de novo.' } }; }
  }

  let cart = { itens: [], qtd: 0 };
  const drawer = $('#drawer'), overlay = $('#overlay');

  function render(c) {
    cart = c;
    const b = $('#cart-badge');
    b.textContent = c.qtd; b.hidden = !c.qtd;
    const bar = $('#cartbar');
    bar.classList.toggle('show', c.qtd > 0 && page !== 'checkout');
    $('#cartbar-q').textContent = c.qtd + (c.qtd === 1 ? ' item' : ' itens');
    $('#cartbar-t').textContent = brl(c.subtotal || 0);

    $('#drawer-loja').innerHTML = c.loja ? `Pedido na <b>${esc(c.loja.nome)}</b>` : '';
    const body = $('#drawer-body'), foot = $('#drawer-foot');
    if (!c.qtd) {
      body.innerHTML = '<div class="drawer-empty"><b>Seu carrinho está vazio</b>Escolha uma loja e adicione algo gostoso.</div>';
      foot.innerHTML = '<a class="btn" href="home.php">Ver lojas</a>';
      return;
    }
    body.innerHTML = c.itens.map(i => `
      <div class="ci" data-id="${i.id}">
        ${foto(i.imagem, i.emoji, i.nome)}
        <div><b>${esc(i.nome)}</b>${i.obs ? `<small>${esc(i.obs)}</small>` : ''}
          <div><span class="stepper"><button type="button" data-act="menos" aria-label="Diminuir">&minus;</button><output>${i.qtd}</output><button type="button" data-act="mais" aria-label="Aumentar">+</button></span>
          <button type="button" class="rm" data-act="rm">Remover</button></div></div>
        <b>${brl(i.subtotal)}</b>
      </div>`).join('') + '<div style="padding:12px 0"><button type="button" class="linkbtn" data-act="limpar">Esvaziar carrinho</button></div>';
    const falta = c.loja ? c.loja.minimo - c.subtotal : 0;
    foot.innerHTML = `
      <div class="line"><span>Subtotal</span><span>${brl(c.subtotal)}</span></div>
      <div class="line"><span>Entrega</span><span>${brl(c.taxa)}</span></div>
      <div class="line t"><span>Total</span><span>${brl(c.total)}</span></div>
      ${c.minimo_ok ? '' : `<p class="aviso">Faltam ${brl(falta)} para o pedido mínimo da loja.</p>`}
      ${c.minimo_ok ? '<a class="btn" href="checkout.php">Ir para o pagamento</a>' : '<button class="btn" disabled>Ir para o pagamento</button>'}`;
  }

  function openCart() { drawer.classList.add('open'); drawer.setAttribute('aria-hidden', 'false'); overlay.hidden = false; $('#close-cart').focus(); }
  function closeCart() { drawer.classList.remove('open'); drawer.setAttribute('aria-hidden', 'true'); overlay.hidden = true; }
  $('#btn-cart').addEventListener('click', openCart);
  $('#cartbar').addEventListener('click', openCart);
  $('#close-cart').addEventListener('click', closeCart);
  overlay.addEventListener('click', closeCart);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeCart(); closeModal(); } });
  const edit = $('#editar-carrinho'); if (edit) edit.addEventListener('click', openCart);

  $('#drawer-body').addEventListener('click', async e => {
    const btn = e.target.closest('[data-act]'); if (!btn) return;
    const act = btn.dataset.act;
    if (act === 'limpar') { if (!confirm('Esvaziar o carrinho?')) return; }
    const row = btn.closest('.ci'); const id = row ? +row.dataset.id : 0;
    const item = cart.itens.find(i => i.id === id);
    let res;
    if (act === 'mais') res = await api('set', { produto_id: id, qtd: item.qtd + 1 });
    else if (act === 'menos') res = await api('set', { produto_id: id, qtd: item.qtd - 1 });
    else if (act === 'rm') res = await api('remove', { produto_id: id });
    else res = await api('limpar');
    if (res.status === 200) { render(res.data); if (page === 'checkout') location.reload(); }
    else toast(res.data.erro || 'Algo deu errado.');
  });

  async function addToCart(id, qtd, obs, limpar = false) {
    const res = await api('add', { produto_id: id, qtd, obs, limpar });
    if (res.status === 409) {
      if (confirm(`Seu carrinho tem itens de "${res.data.loja_atual}". Deseja esvaziá-lo e começar um pedido nesta loja?`)) return addToCart(id, qtd, obs, true);
      return false;
    }
    if (res.status === 200) { render(res.data); toast('Adicionado ao carrinho'); return true; }
    toast(res.data.erro || 'Não foi possível adicionar.');
    return false;
  }

  /* ---------- modal de produto (página da loja) ---------- */
  const modal = $('#modal');
  let prod = null, mq = 1;
  function closeModal() { if (modal) modal.hidden = true; }
  if (modal) {
    const data = JSON.parse($('#produtos-data').textContent);
    const upd = () => { $('#m-qtd').textContent = mq; $('#m-total').textContent = brl(prod.preco * mq); };
    $$('.prod').forEach(b => b.addEventListener('click', () => {
      prod = data[b.dataset.id]; mq = 1;
      $('#m-img').innerHTML = foto(prod.imagem, prod.emoji, prod.nome);
      $('#m-nome').textContent = prod.nome; $('#m-desc').textContent = prod.descricao;
      $('#m-preco').textContent = brl(prod.preco); $('#m-obs').value = '';
      upd(); modal.hidden = false; $('#m-add').focus();
    }));
    $('#m-mais').onclick = () => { if (mq < 99) { mq++; upd(); } };
    $('#m-menos').onclick = () => { if (mq > 1) { mq--; upd(); } };
    $('#modal-close').onclick = closeModal;
    modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
    $('#m-add').onclick = async () => { if (await addToCart(prod.id, mq, $('#m-obs').value.trim())) closeModal(); };
  }

  /* ---------- home: anúncios e filtros ---------- */
  const hero = $('#hero');
  if (hero) {
    const track = $('.hero-track', hero), dots = $$('.dots button', hero);
    let idx = 0;
    const go = i => { idx = (i + dots.length) % dots.length; track.scrollTo({ left: track.clientWidth * idx }); };
    track.addEventListener('scroll', () => {
      const i = Math.round(track.scrollLeft / track.clientWidth);
      dots.forEach((d, k) => d.classList.toggle('on', k === i)); idx = i;
    }, { passive: true });
    dots.forEach((d, i) => d.addEventListener('click', () => go(i)));
    if (!matchMedia('(prefers-reduced-motion:reduce)').matches) {
      let timer = setInterval(() => go(idx + 1), 6000);
      hero.addEventListener('mouseenter', () => clearInterval(timer));
      hero.addEventListener('mouseleave', () => timer = setInterval(() => go(idx + 1), 6000));
    }
  }
  const lojas = $$('.loja-card');
  if (lojas.length) {
    let tipo = '';
    const busca = $('#busca'), abertas = $('#so-abertas');
    const filtrar = () => {
      const t = busca.value.trim().toLowerCase(); let n = 0;
      lojas.forEach(l => {
        const ok = (!tipo || l.dataset.tipo === tipo) && (!t || l.dataset.texto.includes(t)) && (!abertas.checked || l.dataset.aberta === '1');
        l.hidden = !ok; if (ok) n++;
      });
      $('#vazio').hidden = n > 0; $('#count').textContent = n + (n === 1 ? ' loja' : ' lojas');
    };
    $$('.chip').forEach(c => c.addEventListener('click', () => { $$('.chip').forEach(x => x.classList.remove('on')); c.classList.add('on'); tipo = c.dataset.tipo; filtrar(); }));
    busca.addEventListener('input', filtrar); abertas.addEventListener('change', filtrar); filtrar();
  }

  /* ---------- checkout ---------- */
  const side = $('.co-side');
  if (side) {
    const sub = +side.dataset.subtotal, taxaLoja = +side.dataset.taxa, descFixo = +side.dataset.desc, tipoCupom = side.dataset.cupom;
    const recalc = () => {
      const ret = $('input[name=modo]:checked').value === 'retirada';
      const taxa = ret ? 0 : taxaLoja;
      const desc = tipoCupom === 'frete' ? taxa : descFixo;
      $('#r-taxa').textContent = brl(taxa);
      $('#linha-desc').hidden = desc <= 0; $('#r-desc').textContent = '− ' + brl(desc);
      $('#r-total').textContent = brl(Math.max(0, sub + taxa - desc));
      $('#bloco-endereco').hidden = ret;
      $$('#bloco-endereco input').forEach(i => i.disabled = ret);
    };
    $$('input[name=modo]').forEach(r => r.addEventListener('change', recalc)); recalc();
    const troco = () => $('#bloco-troco').hidden = $('input[name=pagamento]:checked')?.value !== 'dinheiro';
    $$('input[name=pagamento]').forEach(r => r.addEventListener('change', troco)); troco();

    const cep = $('#cep');
    const mask = () => cep.value = cep.value.replace(/\D/g, '').slice(0, 8).replace(/(\d{5})(\d)/, '$1-$2');
    mask();
    cep.addEventListener('input', async () => {
      mask(); const n = cep.value.replace(/\D/g, ''); if (n.length !== 8) return;
      try {
        const d = await (await fetch(`https://viacep.com.br/ws/${n}/json/`)).json(); if (d.erro) return;
        $('#endereco').value = d.logradouro || ''; $('#bairro').value = d.bairro || ''; $('#cidade').value = d.localidade || ''; $('#uf').value = d.uf || '';
        $('#numero').focus();
      } catch (_) {}
    });
  }

  /* ---------- copiar Pix ---------- */
  $$('[data-copy]').forEach(b => b.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText($(b.dataset.copy).textContent); toast('Código copiado'); } catch (_) { toast('Selecione e copie o código'); }
  }));

  /* ---------- estado inicial ---------- */
  api('ver').then(r => { if (r.status === 200) render(r.data); });
})();
