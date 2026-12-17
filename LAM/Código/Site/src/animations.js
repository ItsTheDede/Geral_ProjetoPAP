/* =========================================================
   animations.js
   BLOCO 0 · Comum a todas as páginas (menu, tema, cor, dropdown, toast)
   BLOCO 1 · Página inicial (index.php)
   BLOCO 2 · Login e registo
   ========================================================= */

/* =========================================================
   BLOCO 0 · COMUM
   ========================================================= */
window.LAM = (function () {
  const $ = s => document.querySelector(s);
  const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const eur = v => new Intl.NumberFormat('pt-PT', {minimumFractionDigits:2, maximumFractionDigits:2}).format(v) + ' €';

  function toast(msg, ms = 2400) {
    const t = $('#toast'); if (!t) return;
    t.textContent = msg; t.classList.add('on');
    clearTimeout(t._t); t._t = setTimeout(() => t.classList.remove('on'), ms);
  }

  /* Números do hero com contagem animada */
  function contar(root) {
    const reduzir = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    (root || document).querySelectorAll('[data-count]').forEach(el => {
      const alvo = +el.dataset.count, suf = el.dataset.suf || '';
      if (reduzir || !('IntersectionObserver' in window)) { el.textContent = alvo + suf; return; }
      const io = new IntersectionObserver((entradas, ob) => {
        entradas.forEach(en => {
          if (!en.isIntersecting) return;
          ob.unobserve(el);
          const t0 = performance.now(), dur = 900;
          const passo = t => {
            const p = Math.min(1, (t - t0) / dur);
            el.textContent = Math.round(alvo * (1 - Math.pow(1 - p, 3))) + suf;
            if (p < 1) requestAnimationFrame(passo);
          };
          requestAnimationFrame(passo);
        });
      });
      io.observe(el);
    });
  }

  /* ---------- Seletor de cor do tema (placas de trânsito) ----------
     Cria o botão ao lado do botão de tema (#tema). */
  (function () {
    const CORES = [
      ['amarelo',  'Amarelo',  '#ffd500'],
      ['azul',     'Azul',     '#0057b8'],
      ['vermelho', 'Vermelho', '#d6001c'],
      ['verde',    'Verde',    '#00843d'],
      ['castanho', 'Castanho', '#7a4a21'],
      ['laranja',  'Laranja',  '#ff7a00']
    ];
    const root = document.documentElement;
    const KEY = 'lisam-cor';

    const atual = () => root.dataset.cor || 'azul';

    function aplicar(cor) {
      root.dataset.cor = cor;
      try { localStorage.setItem(KEY, cor); } catch (e) {}
      document.querySelectorAll('.cores-lista button').forEach(b => {
        b.setAttribute('aria-pressed', String(b.dataset.cor === cor));
      });
    }

    // aplica a cor guardada (caso o <head> não o tenha feito)
    try { const s = localStorage.getItem(KEY); if (s) root.dataset.cor = s; } catch (e) {}

    const tema = document.getElementById('tema');
    if (!tema || document.querySelector('.cores')) return;

    const box = document.createElement('div');
    box.className = 'cores';
    box.innerHTML =
      '<button type="button" class="cores-btn" id="coresBtn" aria-haspopup="true" aria-expanded="false" aria-label="Escolher cor do tema"><i></i></button>' +
      '<div class="cores-lista" id="coresLista" hidden>' +
      CORES.map(c =>
        '<button type="button" data-cor="' + c[0] + '" aria-pressed="' + (c[0] === atual()) + '">' +
        '<i style="background:' + c[2] + '"></i>' + c[1] + '</button>'
      ).join('') + '</div>';
    tema.insertAdjacentElement('afterend', box);

    const btn = document.getElementById('coresBtn');
    const lista = document.getElementById('coresLista');

    const fechar = () => { lista.hidden = true; btn.setAttribute('aria-expanded', 'false'); };

    btn.addEventListener('click', e => {
      e.stopPropagation();
      lista.hidden = !lista.hidden;
      btn.setAttribute('aria-expanded', String(!lista.hidden));
    });
    lista.addEventListener('click', e => {
      const b = e.target.closest('button[data-cor]');
      if (!b) return;
      aplicar(b.dataset.cor);
      fechar();
    });
    document.addEventListener('click', e => { if (!box.contains(e.target)) fechar(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') fechar(); });
  })();

  /* Menu principal */
  const burger = $('.burger'), nav = $('#siteMenu');
  const accountToggle = $('#siteAccountToggle'), accountOptions = $('#siteAccountOptions');
  if (accountToggle && accountOptions) {
    accountToggle.addEventListener('click', () => {
      accountOptions.hidden = !accountOptions.hidden;
      accountToggle.setAttribute('aria-expanded', String(!accountOptions.hidden));
    });
  }
  if (burger && nav) {
    const fecharMenu = () => {
      nav.hidden = true;
      document.body.classList.remove('site-menu-open');
      burger.setAttribute('aria-expanded', 'false');
      burger.setAttribute('aria-label', 'Abrir menu');
      if (accountOptions && accountToggle) {
        accountOptions.hidden = true;
        accountToggle.setAttribute('aria-expanded', 'false');
      }
    };
    burger.addEventListener('click', e => {
      e.stopPropagation();
      nav.hidden = !nav.hidden;
      document.body.classList.toggle('site-menu-open', !nav.hidden);
      burger.setAttribute('aria-expanded', nav.hidden ? 'false' : 'true');
      burger.setAttribute('aria-label', nav.hidden ? 'Abrir menu' : 'Fechar menu');
    });
    nav.addEventListener('click', e => e.stopPropagation());
    document.addEventListener('click', fecharMenu);
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && !nav.hidden) {
        fecharMenu();
        burger.focus();
      }
    });
  }

  /* Tema claro/escuro */
  const temaBtn = $('#tema');
  function pintarTema() {
    if (temaBtn) temaBtn.textContent = document.documentElement.dataset.theme === 'dark' ? '☀️' : '🌙';
  }
  pintarTema();
  if (temaBtn) temaBtn.addEventListener('click', () => {
    const novo = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = novo;
    try { localStorage.setItem('lisam-theme', novo); } catch (e) {}
    pintarTema();
  });

  /* Menu de utilizador (dropdown) */
  const userBtn = $('#userBtn'), dropdown = $('#userDropdown'), seta = $('.user-btn .seta');
  if (userBtn && dropdown) {
    const fechar = () => {
      dropdown.hidden = true;
      userBtn.setAttribute('aria-expanded', 'false');
      if (seta) seta.style.transform = 'rotate(0deg)';
    };
    userBtn.addEventListener('click', e => {
      e.stopPropagation();
      dropdown.hidden = !dropdown.hidden;
      userBtn.setAttribute('aria-expanded', String(!dropdown.hidden));
      if (seta) {
        seta.style.transition = 'transform .2s';
        seta.style.transform = dropdown.hidden ? 'rotate(0deg)' : 'rotate(180deg)';
      }
    });
    document.addEventListener('click', e => {
      if (!userBtn.contains(e.target) && !dropdown.contains(e.target)) fechar();
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') fechar(); });
  }

  return { $, esc, eur, toast, contar };
})();


/* =========================================================
   BLOCO 1 · PÁGINA INICIAL (index.php)
   ========================================================= */
(function () {
  // Se não existir #pecasGrid, não estamos na index
  if (!document.querySelector('#pecasGrid')) return;

  const { $, esc, eur, toast, contar } = window.LAM;

  /* ===== Dados ===== */
  const categoriasBase = [
    ['Motor','⚙️'],['Travagem','🛑'],['Suspensão','🔩'],['Elétrica','⚡'],
    ['Arrefecimento','❄️'],['Iluminação','💡'],['Pneus','🛞'],['Carroçaria','🚗']
  ];
  const iconesCategoria = Object.fromEntries(categoriasBase);
  const categoriasBD = Array.isArray(window.LAM_DATA?.categorias) ? window.LAM_DATA.categorias : [];
  const categorias = categoriasBD.length
    ? categoriasBD.map(c => [c.nome, iconesCategoria[c.nome] || '🔧'])
    : categoriasBase;

  // Pasta dos logótipos dos parceiros (relativa à index.php)
  const PASTA_LOGOS = 'assets/images/parcerias/';

  // "logo" = nome do ficheiro dentro de PASTA_LOGOS.
  // Se o ficheiro não existir, o cartão mostra a sigla automaticamente.
  const parceiros = [
    {cor:'c2', nome:'Rodapeças',  sigla:'RP', logo:'rodapecas.svg',                desc:'Peças multimarca',              local:'Carriço', nota:'4.6'},
    {cor:'c3', nome:'Gamipeças', sigla:'GA', logo:'GAMIPECAS_Logotipo_2019.svg', desc:'Peças e acessórios',            local:'Pombal',         nota:'4.9'}
  ];

  // Coordenadas [lat, lng]. O link do Google Maps é gerado a partir delas.
  const lojas = [
    {nome:'Rodapeças', sigla:'RP', cor:'#ff2e63', tipo:'Loja', info:'Av. Nossa Sra. da Guia 124, 3105-089 Pombal',     coords:[39.977767, -8.797997]},
    {nome:'Gamipeças', sigla:'GA', cor:'#00a651', tipo:'Loja', info:'Rua da Tojeira, n.º 6 Cabeço, 3105-056 Carriço', coords:[39.924999, -8.634366]}
  ];
  const iconeCat = Object.fromEntries(categorias);
  const pecas = Array.isArray(window.LAM_DATA?.ofertas) ? window.LAM_DATA.ofertas : [];

  let catAtiva = '', estAtivo = '';

  const irParaPecas = () => { const s = document.querySelector('#pecas'); if (s) s.scrollIntoView({behavior:'smooth'}); };

  /* Números do hero */
  const statsEl = $('#stats');
  if (statsEl) {
    statsEl.innerHTML = `
      <div><b data-count="${parceiros.length}">0</b><span>Empresas parceiras</span></div>
      <div><b data-count="${pecas.length}">0</b><span>Ofertas disponíveis</span></div>
      <div><b data-count="30" data-suf=" km">0</b><span>Raio de entrega</span></div>
      <div><b>Pedido direto</b><span>Contacto direto com a loja</span></div>`;
    contar(statsEl);
  }

  /* Atalhos */
  const quickEl = $('#quick');
  if (quickEl) {
    quickEl.innerHTML = '<span>Popular:</span>' + ['Travagem','Motor','Pneus','Elétrica'].map(c => `<a data-q="${esc(c)}">${esc(c)}</a>`).join('');
    quickEl.addEventListener('click', e => {
      const a = e.target.closest('a'); if (!a) return;
      $('#q').value = a.dataset.q; catAtiva = ''; estAtivo = ''; renderPecas();
      irParaPecas();
    });
  }

  /* Faixa */
  const trackEl = $('#track');
  if (trackEl) {
    const faixa = categorias.map(([c,i]) => `<span>${i} ${esc(c)}</span>`).join('');
    trackEl.innerHTML = faixa + faixa + faixa + faixa;
  }

  /* Parceiros */
  const parceirosList = $('#parceirosList');
  if (parceirosList) {
    parceirosList.innerHTML = parceiros.map(p => {
      const n = pecas.filter(x => x.loja === p.nome).length;

      // Logótipo do parceiro; se falhar a carregar, volta a mostrar a sigla
      const avatar = p.logo
        ? `<div class="av" style="background:#fff;padding:6px"><img src="${esc(PASTA_LOGOS + p.logo)}" alt="${esc(p.nome)}" loading="lazy" style="width:100%;height:100%;object-fit:contain;display:block" onerror="this.parentNode.removeAttribute('style');this.parentNode.textContent='${esc(p.sigla)}'"></div>`
        : `<div class="av">${esc(p.sigla)}</div>`;

      return `
      <div class="parceiro c-${p.cor} rv" data-loja="${esc(p.nome)}">
        ${avatar}
        <b>${esc(p.nome)}</b>
        <div class="d">${esc(p.desc)}</div>
        <div class="meta"><span class="tag">📍 ${esc(p.local)}</span><span class="tag ver">✓ Verificado</span></div>
        <div class="ft"><span><b>${n}</b> peças · <b>${esc(p.nota)}</b> ★</span><span class="go">Ver peças →</span></div>
      </div>`;
    }).join('');
    parceirosList.addEventListener('click', e => {
      const card = e.target.closest('.parceiro'); if (!card) return;
      $('#q').value = card.dataset.loja; catAtiva = ''; estAtivo = ''; renderPecas();
      irParaPecas();
      toast('A mostrar peças de ' + card.dataset.loja);
    });
  }

  /* Mapa (precisa do leaflet.js carregado ANTES deste ficheiro) */
  if (typeof L !== 'undefined' && $('#mapa')) {
    const legEl = $('#leg');
    if (legEl) legEl.innerHTML = parceiros.map(p => `<span class="c-${p.cor}" style="color:var(--cc)">${esc(p.nome)}</span>`).join('');
    const map = L.map('mapa', {scrollWheelZoom:false}).setView([39.95,-8.72], 11);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution:'© <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>', maxZoom:19}).addTo(map);
    lojas.forEach(l => {
      const icone = L.divIcon({className:'', html:`<div class="pin" style="--c:${l.cor}"><span>${esc(l.sigla)}</span></div>`, iconSize:[36,36], iconAnchor:[18,36], popupAnchor:[0,-36]});
      const gm = `https://www.google.com/maps/search/?api=1&query=${l.coords[0]},${l.coords[1]}`;
      L.marker(l.coords, {icon:icone}).addTo(map)
        .bindPopup(`<b style="color:${l.cor}">${esc(l.nome)}</b><br>${esc(l.tipo)}<br>${esc(l.info)}<br><a href="${gm}" target="_blank" rel="noopener">Abrir no Google Maps</a>`);
    });
    map.fitBounds(L.featureGroup(lojas.map(l => L.marker(l.coords))).getBounds().pad(0.25));
  }

  /* Categorias e filtros */
  function renderCats() {
    const el = $('#cats'); if (!el) return;
    el.innerHTML = categorias.map(([c,i]) =>
      `<a data-cat="${esc(c)}" class="${catAtiva===c?'on':''}"><span class="ic">${i}</span>${esc(c)}</a>`).join('');
  }
  const catsEl = $('#cats');
  if (catsEl) catsEl.addEventListener('click', e => {
    const a = e.target.closest('a'); if (!a) return;
    catAtiva = catAtiva === a.dataset.cat ? '' : a.dataset.cat;
    renderPecas();
  });

  function renderChips() {
    const el = $('#chipsEstado'); if (!el) return;
    const estados = ['', 'Novo', 'Usado', 'Recondicionado'];
    el.innerHTML = estados.map(s =>
      `<button type="button" data-e="${s}" class="${estAtivo===s?'on':''}">${s || 'Todos'}</button>`).join('');
  }
  const chipsEl = $('#chipsEstado');
  if (chipsEl) chipsEl.addEventListener('click', e => {
    const b = e.target.closest('button'); if (!b) return;
    estAtivo = b.dataset.e; renderPecas();
  });

  function limparFiltros() {
    const q = $('#q'), o = $('#ordem');
    if (q) q.value = '';
    if (o) o.value = '';
    catAtiva = ''; estAtivo = '';
    renderPecas();
  }

  function renderPecas() {
    const qEl = $('#q'), oEl = $('#ordem');
    const raw = qEl ? qEl.value.trim() : '', q = raw.toLowerCase(), ord = oEl ? oEl.value : '';
    let lista = pecas.filter(p =>
      (!q || (p.titulo+' '+p.marca_peca+' '+p.ref+' '+p.referencias_oem+' '+p.loja+' '+p.cat+' '+p.estado).toLowerCase().includes(q)) &&
      (!catAtiva || p.cat === catAtiva) &&
      (!estAtivo || p.estado === estAtivo));
    if (ord) lista = [...lista].sort((a,b) => ord === 'asc' ? a.preco-b.preco : b.preco-a.preco);

    const filtrado = q || catAtiva || estAtivo;
    const sub = $('#pecasSub');
    if (sub) sub.textContent = filtrado
      ? `${lista.length} ${lista.length === 1 ? 'resultado' : 'resultados'}` + (raw ? ` para "${raw}"` : '') + (catAtiva ? ` em ${catAtiva}` : '') + (estAtivo ? ` (${estAtivo})` : '') + '.'
      : 'Stock atualizado pelas próprias lojas.';
    renderCats(); renderChips();

    const box = $('#pecasGrid');
    if (!lista.length) {
      box.innerHTML = `<div class="vazio-box"><b>🔍</b>${pecas.length ? 'Sem resultados. Tente outra pesquisa ou limpe os filtros.' : 'Ainda não existem ofertas ativas com stock.'}${pecas.length ? '<br><button class="btn btn-ghost" type="button" id="limpar">Limpar filtros</button>' : ''}</div>`;
      const l = $('#limpar'); if (l) l.addEventListener('click', limparFiltros);
      return;
    }
    box.innerHTML = lista.map((p, n) => {
      const icone = iconeCat[p.cat] || '🔧';
      const imagem = p.imagem
        ? `<img src="${esc(p.imagem)}" alt="" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span class="em" hidden>${icone}</span>`
        : `<span class="em">${icone}</span>`;
      return `
      <article class="peca c-${p.cor}" style="--i:${n}">
        <div class="foto"><strong>${esc(p.estado)}</strong>${imagem}</div>
        <div class="pb">
          <h3>${esc(p.titulo)}</h3>
          <p class="ref"><span class="plate"><span>${esc(p.ref)}</span></span>${esc(p.cat)} · ${esc(p.marca_peca)}</p>
          <p class="loja">${esc(p.loja)} · ${Number(p.quantidade_stock)} em stock</p>
          <div class="pf">
            <span class="preco">${eur(p.preco)}<small> com IVA</small></span>
            <div class="peca-accoes">
              <button class="btn btn-ghost detalhes-btn" type="button" data-detalhes="${n}">Detalhes</button>
              <button class="btn btn-primary comprar-btn" type="button" data-comprar="${n}">Comprar</button>
            </div>
          </div>
        </div>
      </article>`;
    }).join('');
    box.querySelectorAll('[data-detalhes]').forEach(botao => {
      botao.addEventListener('click', () => mostrarDetalhes(lista[Number(botao.dataset.detalhes)], botao));
    });
    box.querySelectorAll('[data-comprar]').forEach(botao => {
      botao.addEventListener('click', () => adicionarAoCarrinho(lista[Number(botao.dataset.comprar)]));
    });
  }

  let ultimoBotaoDetalhes = null;

  function mostrarDetalhes(p, origem) {
    const modal = $('#produtoModal'), corpo = $('#produtoModalCorpo');
    if (!modal || !corpo) return;
    ultimoBotaoDetalhes = origem || null;
    const imagem = p.imagem
      ? `<img src="${esc(p.imagem)}" alt="${esc(p.titulo)}" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span class="produto-modal-placeholder" hidden>🔧</span>`
      : '<span class="produto-modal-placeholder">🔧</span>';
    const prazoMin = Number(p.prazo_entrega_min_dias ?? 0);
    const prazoMax = Number(p.prazo_entrega_max_dias ?? prazoMin);
    const prazo = prazoMin === prazoMax
      ? `${prazoMin} ${prazoMin === 1 ? 'dia' : 'dias'}`
      : `${prazoMin}–${prazoMax} dias`;
    const garantia = Number(p.garantia_meses ?? 0);
    corpo.innerHTML = `
      <div class="produto-modal-grid">
        <div class="produto-modal-foto">${imagem}</div>
        <div class="produto-modal-info">
          <span class="produto-modal-cat">${esc(p.cat)} · ${esc(p.estado)}</span>
          <h2 id="produtoModalTitulo">${esc(p.titulo)}</h2>
          <p class="produto-modal-marca">${esc(p.marca_peca)}</p>
          <dl class="produto-detalhes">
            <div><dt>Referência</dt><dd>${esc(p.ref || 'Não indicada')}</dd></div>
            <div><dt>Referência interna</dt><dd>${esc(p.ref_interna_empresa || 'Não indicada')}</dd></div>
            <div><dt>Referência OEM</dt><dd>${esc(p.referencias_oem || 'Não indicada')}</dd></div>
            <div><dt>Stock disponível</dt><dd>${Number(p.quantidade_stock)} unidade(s)</dd></div>
            <div><dt>Entrega</dt><dd>${prazo}</dd></div>
            <div><dt>Garantia</dt><dd>${garantia ? `${garantia} ${garantia === 1 ? 'mês' : 'meses'}` : 'A confirmar'}</dd></div>
          </dl>
          <div class="produto-modal-compra">
            <div><span>Preço</span><strong>${eur(p.preco)}</strong><small>com IVA</small></div>
            <button class="btn btn-primary" type="button" id="modalAdicionarCarrinho">Comprar</button>
          </div>
          <p class="produto-modal-loja">Disponível em <strong>${esc(p.loja)}</strong></p>
        </div>
      </div>`;
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    modal.querySelector('#modalAdicionarCarrinho')?.addEventListener('click', () => {
      adicionarAoCarrinho(p);
      fecharDetalhes();
    });
    modal.querySelector('[data-fechar-modal].produto-modal-close')?.focus();
  }

  function fecharDetalhes() {
    const modal = $('#produtoModal');
    if (!modal) return;
    modal.hidden = true;
    document.body.style.overflow = '';
    if (ultimoBotaoDetalhes) ultimoBotaoDetalhes.focus();
  }

  const CHAVE_CARRINHO = 'lam-carrinho';
  let carrinho = [];
  try {
    const guardado = JSON.parse(localStorage.getItem(CHAVE_CARRINHO) || '[]');
    carrinho = Array.isArray(guardado) ? guardado : [];
  } catch (e) {
    carrinho = [];
  }

  function guardarCarrinho() {
    try { localStorage.setItem(CHAVE_CARRINHO, JSON.stringify(carrinho)); } catch (e) {}
    renderCarrinho();
  }

  function chaveProduto(p) {
    return String(p.oferta_id || p.produto_mestre_id || p.titulo + '|' + p.ref);
  }

  function adicionarAoCarrinho(p) {
    const chave = chaveProduto(p);
    const existente = carrinho.find(item => item.chave === chave);
    if (existente) {
      if (existente.quantidade >= Number(p.quantidade_stock)) {
        toast('Já atingiste o stock disponível.');
        return;
      }
      existente.quantidade++;
    } else {
      carrinho.push({
        chave,
        titulo: p.titulo,
        ref: p.ref,
        marca: p.marca_peca,
        loja: p.loja,
        email: p.email_empresa,
        preco: Number(p.preco),
        stock: Number(p.quantidade_stock),
        quantidade: 1
      });
    }
    guardarCarrinho();
    toast('Produto adicionado ao carrinho.');
  }

  function renderCarrinho() {
    const contador = $('#carrinhoContador');
    const itensEl = $('#carrinhoItens');
    const totalEl = $('#carrinhoTotal');
    const finalizar = $('#finalizarPedido');
    if (!itensEl) return;
    const quantidadeTotal = carrinho.reduce((total, item) => total + item.quantidade, 0);
    const total = carrinho.reduce((soma, item) => soma + item.preco * item.quantidade, 0);
    if (contador) contador.textContent = String(quantidadeTotal);
    if (totalEl) totalEl.textContent = eur(total);
    if (finalizar) finalizar.disabled = carrinho.length === 0;

    if (!carrinho.length) {
      itensEl.innerHTML = '<div class="carrinho-vazio"><span>🛒</span><strong>O carrinho está vazio</strong><p>Adiciona peças aos produtos disponíveis.</p></div>';
      return;
    }

    itensEl.innerHTML = carrinho.map(item => `
      <article class="carrinho-item" data-chave="${esc(item.chave)}">
        <div class="carrinho-item-info">
          <strong>${esc(item.titulo)}</strong>
          <span>${esc(item.marca)} · ${esc(item.ref)}</span>
          <small>${esc(item.loja)}</small>
        </div>
        <div class="carrinho-item-acoes">
          <div class="quantidade">
            <button type="button" data-menos="${esc(item.chave)}" aria-label="Diminuir quantidade">−</button>
            <span>${item.quantidade}</span>
            <button type="button" data-mais="${esc(item.chave)}" aria-label="Aumentar quantidade" ${item.quantidade >= item.stock ? 'disabled' : ''}>+</button>
          </div>
          <strong>${eur(item.preco * item.quantidade)}</strong>
          <button class="remover-item" type="button" data-remover="${esc(item.chave)}">Remover</button>
        </div>
      </article>`).join('');

    itensEl.querySelectorAll('[data-menos]').forEach(botao => {
      botao.addEventListener('click', () => alterarQuantidade(botao.dataset.menos, -1));
    });
    itensEl.querySelectorAll('[data-mais]').forEach(botao => {
      botao.addEventListener('click', () => alterarQuantidade(botao.dataset.mais, 1));
    });
    itensEl.querySelectorAll('[data-remover]').forEach(botao => {
      botao.addEventListener('click', () => {
        carrinho = carrinho.filter(item => item.chave !== botao.dataset.remover);
        guardarCarrinho();
      });
    });
  }

  function alterarQuantidade(chave, delta) {
    const item = carrinho.find(i => i.chave === chave);
    if (!item) return;
    item.quantidade += delta;
    if (item.quantidade <= 0) carrinho = carrinho.filter(i => i.chave !== chave);
    if (item.quantidade > item.stock) item.quantidade = item.stock;
    guardarCarrinho();
  }

  function abrirCarrinho() {
    const modal = $('#carrinhoModal');
    if (!modal) return;
    renderCarrinho();
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    modal.querySelector('[data-fechar-carrinho].carrinho-header button')?.focus();
  }

  function fecharCarrinho() {
    const modal = $('#carrinhoModal');
    if (!modal) return;
    modal.hidden = true;
    document.body.style.overflow = '';
  }

  const formProcura = $('#formProcura');
  if (formProcura) formProcura.addEventListener('submit', e => {
    e.preventDefault(); // evita recarregar a página
    const buscaHero = $('#hero-q'), buscaCabecalho = $('#q');
    if (buscaHero && buscaCabecalho) buscaCabecalho.value = buscaHero.value;
    catAtiva = ''; renderPecas(); irParaPecas();
  });
  const formCarro = $('#formCarro');
  if (formCarro) formCarro.addEventListener('submit', e => {
    e.preventDefault();
    const marca = $('#marcaCarro')?.value.trim() || '';
    const modelo = $('#modeloCarro')?.value.trim() || '';
    const ano = $('#anoCarro')?.value.trim() || '';
    if (!marca && !modelo && !ano) {
      toast('Indica a marca, o modelo ou o ano do carro.');
      $('#marcaCarro')?.focus();
      return;
    }
    const pesquisa = [marca, modelo, ano].filter(Boolean).join(' ');
    const buscaCabecalho = $('#q');
    if (buscaCabecalho) buscaCabecalho.value = pesquisa;
    catAtiva = ''; estAtivo = ''; renderPecas(); irParaPecas();
  });
  const qEl = $('#q'); if (qEl) qEl.addEventListener('input', renderPecas);
  const ordemEl = $('#ordem'); if (ordemEl) ordemEl.addEventListener('change', renderPecas);
  const modal = $('#produtoModal');
  if (modal) {
    modal.addEventListener('click', e => {
      if (e.target.closest('[data-fechar-modal]')) fecharDetalhes();
    });
  }
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && modal && !modal.hidden) fecharDetalhes();
  });
  const abrirCarrinhoBtn = $('#abrirCarrinho');
  if (abrirCarrinhoBtn) abrirCarrinhoBtn.addEventListener('click', abrirCarrinho);
  const carrinhoModal = $('#carrinhoModal');
  if (carrinhoModal) {
    carrinhoModal.addEventListener('click', e => {
      if (e.target.closest('[data-fechar-carrinho]')) fecharCarrinho();
    });
  }
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && carrinhoModal && !carrinhoModal.hidden) fecharCarrinho();
  });
  const finalizarPedido = $('#finalizarPedido');
  if (finalizarPedido) finalizarPedido.addEventListener('click', () => {
    if (!carrinho.length) return;
    const linhas = carrinho.map(item =>
      `- ${item.quantidade}x ${item.titulo} (${item.marca}, ref. ${item.ref}) - ${eur(item.preco * item.quantidade)} - ${item.loja}`
    );
    const total = carrinho.reduce((soma, item) => soma + item.preco * item.quantidade, 0);
    const emails = [...new Set(carrinho.map(item => item.email).filter(Boolean))];
    const assunto = 'Pedido de peças pelo LAM';
    const corpo = `Olá,\n\nGostaria de solicitar este pedido:\n\n${linhas.join('\n')}\n\nTotal estimado: ${eur(total)}\n\nAguardo confirmação de disponibilidade e entrega.\n`;
    window.location.href = `mailto:${emails.join(',')}?subject=${encodeURIComponent(assunto)}&body=${encodeURIComponent(corpo)}`;
  });
  renderCarrinho();
  renderPecas();
})();


/* =========================================================
   BLOCO 2 · LOGIN E REGISTO
   ========================================================= */
(function () {
  const isLogin   = !!document.querySelector('#loginForm');
  const isRegisto = !!document.querySelector('#form');
  if (!isLogin && !isRegisto) return;

  const { $, toast } = window.LAM;

  const tipoConta = () => {
    const r = document.querySelector('input[name="conta"]:checked');
    return r ? r.value : 'empresa';
  };
  const abanar = el => { el.classList.remove('shake'); void el.offsetWidth; el.classList.add('shake'); };
  // Desativa o botão DEPOIS de o browser recolher os dados do formulário
  const desativarBtn = (btn, texto) => setTimeout(() => { if (btn) { btn.disabled = true; btn.textContent = texto; } }, 0);

  /* ---------- LOGIN ---------- */
  if (isLogin) {
    const textos = {
      empresa: {
        eyebrow: 'Área de parceiros',
        titulo: 'Bem-vindo de volta à <span class="gtext">oficina</span>.',
        texto: 'Entre na sua conta para pesquisar peças auto e contactar diretamente as empresas parceiras.',
        sub: 'Acesso para oficinas e empresas parceiras.',
        emailPh: 'oficina@exemplo.pt'
      },
      cliente: {
        eyebrow: 'Área de cliente',
        titulo: 'Bem-vindo de volta à <span class="gtext">estrada</span>.',
        texto: 'Entre na sua conta para pesquisar peças auto e contactar diretamente quem tem stock perto de si.',
        sub: 'Acesso para clientes particulares.',
        emailPh: 'cliente@exemplo.pt'
      }
    };

    function aplicarTipo(limparErro) {
      const t = tipoConta(), x = textos[t];
      const oc = $('#optCliente'); if (oc) oc.classList.toggle('on', t === 'cliente');
      const oe = $('#optEmpresa'); if (oe) oe.classList.toggle('on', t === 'empresa');
      const ve = $('#vantEmpresa'); if (ve) ve.hidden = t !== 'empresa';
      const vc = $('#vantCliente'); if (vc) vc.hidden = t !== 'cliente';
      const se = $('#sideEyebrow'); if (se) se.textContent = x.eyebrow;
      const st = $('#sideTitulo');  if (st) st.innerHTML = x.titulo;
      const sx = $('#sideTexto');   if (sx) sx.textContent = x.texto;
      const su = $('#subTxt');      if (su) su.textContent = x.sub;
      const em = $('#email');       if (em) em.placeholder = x.emailPh;
      // Só esconde o erro quando o utilizador muda de tipo (não no arranque,
      // para não esconder uma mensagem de erro vinda do PHP)
      if (limparErro) { const er = $('#erro'); if (er) er.style.display = 'none'; }
    }

    document.querySelectorAll('input[name="conta"]').forEach(r => r.addEventListener('change', () => aplicarTipo(true)));
    if (new URLSearchParams(location.search).get('tipo') === 'cliente') {
      const c = document.querySelector('input[value="cliente"]');
      if (c) c.checked = true;
    }
    aplicarTipo(false);

    const verBtn = $('#ver');
    if (verBtn) verBtn.addEventListener('click', () => {
      const p = $('#pass'); if (!p) return;
      const mostrar = p.type === 'password';
      p.type = mostrar ? 'text' : 'password';
      verBtn.textContent = mostrar ? 'Ocultar' : 'Mostrar';
    });

    const esqueci = $('#esqueci');
    if (esqueci) esqueci.addEventListener('click', e => {
      e.preventDefault();
      toast('Pedido de recuperação enviado (demo).');
    });

    /* Valida o básico em JS; se estiver tudo preenchido, o PHP faz o login a sério */
    const loginForm = $('#loginForm');
    loginForm.addEventListener('submit', e => {
      const email = $('#email').value.trim();
      const pass  = $('#pass').value;
      const erro  = $('#erro');

      if (!email || !pass) {
        e.preventDefault();
        if (erro) {
          erro.textContent = 'Introduza um email e uma palavra-passe válidos.';
          erro.style.display = 'block';
          abanar(erro);
        }
        return;
      }
      if (erro) erro.style.display = 'none';
      desativarBtn($('#btnEntrar'), 'A entrar…');
    });
  }

  /* ---------- REGISTO ---------- */
  if (isRegisto) {
    const textos = {
      empresa: {
        titulo: 'Junte a sua oficina à <span class="gtext">rede LAM</span>.',
        texto: 'Crie a conta da sua empresa e comece a pesquisar peças auto e contactar as empresas parceiras do distrito de Leiria.',
        sub: 'Pedido de acesso para empresas e oficinas.',
        nome: 'Responsável', emailPh: 'geral@oficina.pt', btn: 'Pedir acesso'
      },
      cliente: {
        titulo: 'Encontre a peça certa, <span class="gtext">perto de si</span>.',
        texto: 'Crie a sua conta para pesquisar peças auto e contactar as empresas parceiras do distrito de Leiria.',
        sub: 'Conta de cliente particular.',
        nome: 'Nome', emailPh: 'nome@email.pt', btn: 'Criar conta'
      }
    };

    function aplicarTipo() {
      const t = tipoConta(), x = textos[t];
      const oc = $('#optCliente'); if (oc) oc.classList.toggle('on', t === 'cliente');
      const oe = $('#optEmpresa'); if (oe) oe.classList.toggle('on', t === 'empresa');
      document.querySelectorAll('[data-so="empresa"]').forEach(c => {
        c.hidden = t !== 'empresa';
        c.classList.remove('bad');
        const m = c.querySelector('.msg'); if (m) m.textContent = '';
      });
      const cn = $('#campoNif'); if (cn) cn.classList.toggle('full', t === 'cliente');
      const ve = $('#vantEmpresa'); if (ve) ve.hidden = t !== 'empresa';
      const vc = $('#vantCliente'); if (vc) vc.hidden = t !== 'cliente';
      const st = $('#sideTitulo'); if (st) st.innerHTML = x.titulo;
      const sx = $('#sideTexto');  if (sx) sx.textContent = x.texto;
      const su = $('#subTxt');     if (su) su.textContent = x.sub;
      const nl = $('#nomeLbl');    if (nl) nl.textContent = x.nome;
      const em = $('#email');      if (em) em.placeholder = x.emailPh;
      const bt = $('#btn');        if (bt) bt.textContent = x.btn;
      const er = $('#erroJS');     if (er) er.hidden = true;
    }
    document.querySelectorAll('input[name="conta"]').forEach(r => r.addEventListener('change', aplicarTipo));
    if (new URLSearchParams(location.search).get('tipo') === 'cliente') {
      const c = document.querySelector('input[value="cliente"]');
      if (c) c.checked = true;
    }
    aplicarTipo();

    document.querySelectorAll('.ver').forEach(b => b.addEventListener('click', () => {
      const i = $('#' + b.dataset.alvo); if (!i) return;
      const mostrar = i.type === 'password';
      i.type = mostrar ? 'text' : 'password'; b.textContent = mostrar ? 'Ocultar' : 'Mostrar';
    }));

    function forca(p) {
      let s = 0;
      if (p.length >= 8) s++;
      if (/[a-z]/.test(p) && /[A-Z]/.test(p)) s++;
      if (/\d/.test(p)) s++;
      if (/[^A-Za-z0-9]/.test(p) || p.length >= 12) s++;
      return p ? Math.max(1, s) : 0;
    }
    const pwEl = $('#pw');
    if (pwEl) pwEl.addEventListener('input', e => {
      const s = forca(e.target.value), cores = ['', '#dc2626', '#d97706', '#65a30d', '#16a34a'], nomes = ['', 'Fraca', 'Razoável', 'Boa', 'Forte'];
      document.querySelectorAll('.forca i').forEach((el, n) => el.style.background = n < s ? cores[s] : '');
      const ft = $('#forcaTxt'); if (ft) ft.textContent = nomes[s];
    });

    /* NIF português: 1,2,3 (singular), 45, 5, 6, 70/71/72/74/75/77/78/79, 8, 90/91/98/99 */
    function nifValido(n) {
      if (!/^\d{9}$/.test(n)) return false;
      const inicioOk = '123568'.includes(n[0]) ||
        ['45','70','71','72','74','75','77','78','79','90','91','98','99'].includes(n.slice(0, 2));
      if (!inicioOk) return false;
      let soma = 0;
      for (let i = 0; i < 8; i++) soma += +n[i] * (9 - i);
      const d = 11 - (soma % 11);
      return +n[8] === (d >= 10 ? 0 : d);
    }

    const regras = {
      empresa: v => v.trim().length >= 2 || 'Indique o nome da empresa.',
      nif:     v => nifValido(v.trim()) || 'NIF inválido.',
      tipo:    v => !!v || 'Selecione o tipo de empresa.',
      nome:    v => v.trim().length >= 3 || (tipoConta() === 'empresa' ? 'Indique o nome do responsável.' : 'Indique o seu nome.'),
      tel:     v => /^(\+351)?\s?[29]\d{2}\s?\d{3}\s?\d{3}$/.test(v.trim()) || 'Telefone inválido.',
      email:   v => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) || 'Email inválido.',
      morada:  v => v.trim().length >= 5 || 'Indique a morada.',
      cp:      v => /^\d{4}-\d{3}$/.test(v.trim()) || 'Código postal inválido (ex.: 2400-000).',
      local:   v => v.trim().length >= 2 || 'Indique a localidade.',
      pw:      v => v.length >= 8 || 'Mínimo de 8 caracteres.',
      pw2:     v => v === ($('#pw') ? $('#pw').value : '') || 'As palavras-passe não coincidem.'
    };
    function validar(id) {
      const el = $('#' + id);
      if (!el) return true;
      const campo = el.closest('.campo');
      if (!campo || campo.hidden) return true;
      const r = regras[id](el.value);
      campo.classList.toggle('bad', r !== true);
      const msg = campo.querySelector('.msg'); if (msg) msg.textContent = r === true ? '' : r;
      return r === true;
    }
    Object.keys(regras).forEach(id => {
      const el = $('#' + id);
      if (el) el.addEventListener('blur', () => validar(id));
    });
    // Se a palavra-passe mudar depois de confirmada, volta a validar a confirmação
    if (pwEl) pwEl.addEventListener('input', () => { const p2 = $('#pw2'); if (p2 && p2.value) validar('pw2'); });

    const nifEl = $('#nif');
    if (nifEl) nifEl.addEventListener('input', e => e.target.value = e.target.value.replace(/\D/g, '').slice(0, 9));
    const cpEl = $('#cp');
    if (cpEl) cpEl.addEventListener('input', e => {
      const d = e.target.value.replace(/\D/g, '').slice(0, 7);
      e.target.value = d.length > 4 ? d.slice(0, 4) + '-' + d.slice(4) : d;
    });

    /* Valida em JS; se estiver tudo bem, deixa o PHP tratar do resto */
    const formEl = $('#form');
    formEl.addEventListener('submit', e => {
      const erro = $('#erroJS');
      const camposValidos = Object.keys(regras).map(validar).every(Boolean);
      const termosOk = $('#termos') && $('#termos').checked;

      if (!camposValidos || !termosOk) {
        e.preventDefault();
        if (erro) {
          erro.textContent = camposValidos
            ? 'Tem de aceitar os termos de utilização.'
            : 'Corrija os campos assinalados.';
          erro.hidden = false;
          abanar(erro);
        }
        return;
      }
      if (erro) erro.hidden = true;
      desativarBtn($('#btn'), 'A enviar…');
    });
  }
})();