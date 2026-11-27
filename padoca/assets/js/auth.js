(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  // Mostrar / ocultar senha
  $$('[data-toggle]').forEach(b => b.addEventListener('click', () => {
    const i = document.getElementById(b.dataset.toggle);
    const show = i.type === 'password';
    i.type = show ? 'text' : 'password';
    b.textContent = show ? 'Ocultar' : 'Mostrar';
  }));

  // Máscaras
  const masks = {
    phone: v => { v = v.replace(/\D/g, '').slice(0, 11);
      return v.length > 10 ? v.replace(/(\d{2})(\d{5})(\d{0,4})/, '($1) $2-$3')
           : v.length > 6 ? v.replace(/(\d{2})(\d{4})(\d{0,4})/, '($1) $2-$3')
           : v.length > 2 ? v.replace(/(\d{2})(\d{0,5})/, '($1) $2') : v; },
    cpf: v => v.replace(/\D/g, '').slice(0, 11)
      .replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2'),
    cnpj: v => v.replace(/\D/g, '').slice(0, 14).replace(/(\d{2})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1/$2').replace(/(\d{4})(\d)/, '$1-$2'),
    cep: v => v.replace(/\D/g, '').slice(0, 8).replace(/(\d{5})(\d)/, '$1-$2'),
  };
  $$('[data-mask]').forEach(i => {
    const f = masks[i.dataset.mask];
    i.value = f(i.value);
    i.addEventListener('input', () => i.value = f(i.value));
  });

  // Escolha cliente / entregador
  const btnTipo = $('#btn-tipo');
  if (btnTipo) {
    const radios = $$('input[name="tipo"]');
    const sync = () => btnTipo.disabled = !radios.some(r => r.checked);
    radios.forEach(r => r.addEventListener('change', sync));
    sync();
  }

  // Força da senha
  const pw = $('[data-strength]');
  if (pw) {
    const bar = $('.meter i'), hint = $('#hint-senha');
    pw.addEventListener('input', () => {
      const v = pw.value;
      let s = 0;
      if (v.length >= 8) s++;
      if (/[A-Za-z]/.test(v) && /\d/.test(v)) s++;
      if (v.length >= 12) s++;
      if (/[^A-Za-z0-9]/.test(v)) s++;
      const cores = ['#8f2f22', '#8f2f22', '#b5832d', '#5f6b38', '#49532a'];
      const txt = ['muito curta', 'fraca', 'média', 'boa', 'forte'];
      bar.style.width = (v ? (s + 1) * 20 : 0) + '%';
      bar.style.background = cores[s];
      hint.textContent = v ? 'Senha: ' + txt[s] : 'Mínimo de 8 caracteres, com letras e números.';
    });
  }

  // CEP automático (ViaCEP)
  const cep = $('#cep');
  if (cep) cep.addEventListener('input', async () => {
    const n = cep.value.replace(/\D/g, '');
    if (n.length !== 8) return;
    try {
      const d = await (await fetch(`https://viacep.com.br/ws/${n}/json/`)).json();
      if (d.erro) return;
      $('#endereco').value = d.logradouro || '';
      $('#bairro').value = d.bairro || '';
      $('#cidade').value = d.localidade || '';
      $('#uf').value = d.uf || '';
      $('#numero').focus();
    } catch (_) { /* usuário preenche manualmente */ }
  });

  // Entregador: CNH e placa só para moto/carro
  const veic = $('#veiculo');
  if (veic) {
    const docs = $('#docs-veiculo');
    const upd = () => {
      const off = veic.value === 'bicicleta';
      docs.hidden = off;
      $$('input', docs).forEach(i => { i.disabled = off; });
    };
    veic.addEventListener('change', upd); upd();
  }

  // Validação no navegador (o PHP valida de novo no servidor)
  $$('form[data-validate]').forEach(form => {
    form.addEventListener('submit', e => {
      let bad = null;
      $$('input[required]:not(:disabled)', form).forEach(i => {
        let ok = i.value.trim() !== '';
        if (ok && i.type === 'email') ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(i.value);
        if (ok && i.dataset.strength !== undefined) ok = i.value.length >= 8 && /[A-Za-z]/.test(i.value) && /\d/.test(i.value);
        if (ok && i.dataset.match) ok = i.value === document.getElementById(i.dataset.match).value;
        i.classList.toggle('invalid', !ok);
        if (!ok && !bad) bad = i;
      });
      if (bad) { e.preventDefault(); bad.focus(); }
    });
    form.addEventListener('input', e => e.target.classList.remove('invalid'));
  });
})();
