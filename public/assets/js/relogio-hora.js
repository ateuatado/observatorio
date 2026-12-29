
document.querySelectorAll('[data-relogio]').forEach(function (campo) {
  const C = 180;
  const valor = campo.querySelector('[data-relogio-input]');
  const p = n => String(n).padStart(2, '0');
  let hora = null, minuto = null;
  let horaEscolhida = false, minutoEscolhido = false, valorAnterior = '';

  const painel = document.createElement('div');
  painel.className = 'rl-painel';
  painel.id = valor.id + '-relogio';
  painel.hidden = true;
  painel.setAttribute('role', 'group');
  painel.setAttribute('aria-label', 'Escolher hora aproximada');

  const abrir = document.createElement('button');
  abrir.type = 'button';
  abrir.className = 'rl-abrir';
  abrir.setAttribute('aria-label', 'Escolher hora aproximada');
  abrir.setAttribute('aria-controls', painel.id);
  abrir.setAttribute('aria-expanded', 'false');
  abrir.innerHTML = '<i class="bi bi-clock" aria-hidden="true"></i>';
  campo.appendChild(abrir);
  campo.appendChild(painel);

  function abrirPainel() {
    if (!painel.hidden) return;
    valorAnterior = valor.value;
    horaEscolhida = false;
    minutoEscolhido = false;
    painel.hidden = false;
    abrir.setAttribute('aria-expanded', 'true');
  }
  function fecharPainel(restaurar) {
    if (restaurar && (hora === null || minuto === null)) {
      const anterior = valorAnterior.match(/^([01]\d|2[0-3]):([0-5]\d)/);
      hora = anterior ? Number(anterior[1]) : null;
      minuto = anterior ? Number(anterior[2]) : null;
      mostrar();
    }
    fecharAmpliacao();
    painel.hidden = true;
    abrir.setAttribute('aria-expanded', 'false');
  }
  abrir.addEventListener('click', function () {
    if (painel.hidden) abrirPainel(); else fecharPainel(true);
  });
  valor.addEventListener('click', abrirPainel);
  document.addEventListener('click', function (e) {
    if (!painel.hidden && !campo.contains(e.target)) fecharPainel(true);
  });
  campo.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !painel.hidden) { fecharPainel(true); abrir.focus(); }
  });

  function no(tipo, atributos, pai, texto) {
    const e = document.createElementNS('http://www.w3.org/2000/svg', tipo);
    for (const k in atributos) e.setAttribute(k, atributos[k]);
    if (texto !== undefined) e.textContent = texto;
    pai.appendChild(e);
    return e;
  }
  function ponto(raio, graus) {
    const a = (graus - 90) * Math.PI / 180;
    return (C + raio * Math.cos(a)).toFixed(2) + ' ' + (C + raio * Math.sin(a)).toFixed(2);
  }
  function fatia(r1, r2, a, b) {
    return `M${ponto(r2, a)}A${r2} ${r2} 0 0 1 ${ponto(r2, b)}L${ponto(r1, b)}A${r1} ${r1} 0 0 0 ${ponto(r1, a)}Z`;
  }

  const instrucoes = document.createElement('p');
  instrucoes.className = 'rl-instrucoes';
  instrucoes.textContent = 'Escolha a hora nas faixas externas e o minuto nas internas. No celular, mantenha o dedo sobre uma região para ampliá-la.';
  painel.appendChild(instrucoes);
  const svg = no('svg', { viewBox: '0 0 360 360', class: 'rl-svg', role: 'group', 'aria-label': 'Selecionar hora aproximada' }, painel);
  const ampliacao = document.createElement('div');
  ampliacao.className = 'rl-ampliacao';
  ampliacao.hidden = true;
  painel.appendChild(ampliacao);

  function fecharAmpliacao() {
    ampliacao.hidden = true;
    ampliacao.replaceChildren();
    svg.removeAttribute('hidden');
  }

  function ampliarRegiao(x, y) {
    const caixa = svg.getBoundingClientRect();
    if (!caixa.width || !caixa.height) return;
    const posX = (x - caixa.left) * 360 / caixa.width;
    const posY = (y - caixa.top) * 360 / caixa.height;
    const tamanho = 120;
    const copia = svg.cloneNode(true);
    copia.setAttribute('viewBox', `${posX - tamanho / 2} ${posY - tamanho / 2} ${tamanho} ${tamanho}`);
    copia.setAttribute('aria-label', 'Região ampliada do relógio');
    copia.removeAttribute('hidden');
    const dica = document.createElement('p');
    dica.className = 'rl-instrucoes';
    dica.textContent = 'Região ampliada: solte o dedo e toque no número desejado.';
    const voltar = document.createElement('button');
    voltar.type = 'button';
    voltar.className = 'btn btn-sm btn-outline-secondary rl-voltar';
    voltar.textContent = 'Voltar ao relógio';
    voltar.addEventListener('click', fecharAmpliacao);
    function escolherAmpliado(e) {
      const opcao = e.target.closest('[data-rl-op]');
      if (!opcao || !copia.contains(opcao)) return;
      const original = svg.querySelector(`[data-rl-op="${opcao.getAttribute('data-rl-op')}"]`);
      if (!original) return;
      e.preventDefault();
      e.stopPropagation();
      fecharAmpliacao();
      original.dispatchEvent(new MouseEvent('click', { bubbles: true }));
    }
    copia.addEventListener('click', escolherAmpliado);
    copia.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') escolherAmpliado(e);
    });
    ampliacao.replaceChildren(dica, copia, voltar);
    svg.setAttribute('hidden', '');
    ampliacao.hidden = false;
  }

  let pressao = null;
  let ignorarCliqueAte = 0;
  svg.addEventListener('pointerdown', function (e) {
    if (e.pointerType !== 'touch' || !e.target.closest('[data-rl-op]')) return;
    const inicio = { x: e.clientX, y: e.clientY, id: e.pointerId, pronta: false };
    pressao = inicio;
    inicio.timer = setTimeout(function () { inicio.pronta = true; }, 550);
  });
  svg.addEventListener('pointermove', function (e) {
    if (pressao && e.pointerId === pressao.id && Math.hypot(e.clientX - pressao.x, e.clientY - pressao.y) > 12) {
      clearTimeout(pressao.timer);
      pressao = null;
    }
  });
  svg.addEventListener('pointercancel', function () {
    if (pressao) clearTimeout(pressao.timer);
    pressao = null;
  });
  svg.addEventListener('pointerup', function (e) {
    if (!pressao || e.pointerId !== pressao.id) return;
    const inicio = pressao;
    clearTimeout(inicio.timer);
    pressao = null;
    if (!inicio.pronta) return;
    e.preventDefault();
    ignorarCliqueAte = Date.now() + 500;
    ampliarRegiao(inicio.x, inicio.y);
  });
  svg.addEventListener('contextmenu', function (e) { e.preventDefault(); });
  document.addEventListener('click', function (e) {
    if (Date.now() < ignorarCliqueAte && !ampliacao.contains(e.target)) {
      e.preventDefault();
      e.stopImmediatePropagation();
      ignorarCliqueAte = 0;
    }
  }, true);

  // Cria um anel com fatias clicáveis; a primeira fica no topo
  function anel(classe, nome, qtd, passo, r1, r2, escolher, inicio = 0, valorNoIndice = null, deslocamento = 0) {
    const g = no('g', { class: classe, role: 'radiogroup', 'aria-label': nome }, svg);
    const itens = [];
    const valorEm = i => valorNoIndice ? valorNoIndice(i) : inicio + i * passo;
    for (let i = 0; i < qtd; i++) {
      const giro = 360 / qtd, n = valorEm(i), angulo = i * giro + deslocamento;
      const op = no('g', { class: 'rl-op', role: 'radio', 'aria-label': nome + ' ' + p(n) }, g);
      op.setAttribute('data-rl-op', classe + '-' + n);
      no('path', { d: fatia(r1, r2, angulo - giro / 2, angulo + giro / 2) }, op);
      const [x, y] = ponto((r1 + r2) / 2, angulo).split(' ');
      no('text', { x: x, y: y }, op, p(n));
      op.addEventListener('click', () => escolher(n));
      op.addEventListener('keydown', function (k) {
        const s = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[k.key];
        if (s) {
          k.preventDefault();
          const j = (i + s + qtd) % qtd;
          escolher(valorEm(j), false);
          itens[j].focus();
        } else if (k.key === 'Enter' || k.key === ' ') {
          k.preventDefault();
          escolher(n);
        }
      });
      itens.push(op);
    }
    return itens;
  }

  function selecionar(tipo, n, confirmar = true) {
    if (tipo === 'hora') { hora = n; horaEscolhida = true; }
    else { minuto = n; minutoEscolhido = true; }
    mostrar();
    if (confirmar && horaEscolhida && minutoEscolhido) { fecharPainel(false); abrir.focus(); }
  }
  const selecionarHora = (n, confirmar) => selecionar('hora', n, confirmar);
  const selecionarMinuto = (n, confirmar) => selecionar('minuto', n, confirmar);
  const horas = anel('rl-horas', 'Hora de 00 a 11', 12, 1, 128, 153, selecionarHora);
  const horasTarde = anel('rl-horas', 'Hora de 12 a 23', 12, 1, 153, 178, selecionarHora, 12);
  const minutos = anel('rl-minutos', 'Minuto de cinco em cinco', 12, 5, 74, 98, selecionarMinuto);
  const minutosExatos = anel('rl-minutos-exatos', 'Minuto exato', 48, 1, 98, 128, selecionarMinuto, 0,
    i => Math.floor(i / 4) * 5 + (i % 4) + 1, -11.25);

  const visor = no('text', { x: C, y: C - 14, class: 'rl-visor', 'aria-live': 'polite' }, svg);

  // Botões − e + para o minuto exato
  [[-1, '−', C - 24, 'Menos 1 minuto'], [1, '+', C + 24, 'Mais 1 minuto']].forEach(function (b) {
    const g = no('g', { class: 'rl-op rl-ajuste', role: 'button', tabindex: 0, 'aria-label': b[3] }, svg);
    no('circle', { cx: b[2], cy: C + 30, r: 20 }, g);
    no('text', { x: b[2], y: C + 30 }, g, b[1]);
    const ajustar = function () {
      const total = ((hora || 0) * 60 + (minuto || 0) + b[0] + 1440) % 1440;
      if (hora !== null) hora = Math.floor(total / 60);
      minuto = total % 60;
      mostrar();
    };
    g.addEventListener('click', ajustar);
    g.addEventListener('keydown', function (k) {
      if (k.key === 'Enter' || k.key === ' ') { k.preventDefault(); ajustar(); }
    });
  });

  const erro = document.createElement('div');
  erro.className = 'rl-erro';
  erro.setAttribute('aria-live', 'polite');
  painel.appendChild(erro);

  function marcar(itens, indice) {
    itens.forEach(function (e, i) {
      e.setAttribute('aria-checked', i === indice);
      e.setAttribute('tabindex', i === (indice === null ? 0 : indice) ? 0 : -1);
    });
  }
  function mostrar() {
    marcar(horas, hora !== null && hora < 12 ? hora : null);
    marcar(horasTarde, hora !== null && hora >= 12 ? hora - 12 : null);
    marcar(minutos, minuto === null || minuto % 5 !== 0 ? null : minuto / 5);
    marcar(minutosExatos, minuto === null || minuto % 5 === 0 ? null : Math.floor(minuto / 5) * 4 + minuto % 5 - 1);
    visor.textContent = (hora === null ? '--' : p(hora)) + ':' + (minuto === null ? '--' : p(minuto));
    erro.textContent = '';
    const novo = hora === null || minuto === null ? '' : p(hora) + ':' + p(minuto);
    if (novo !== valor.value) {
      valor.value = novo;
      valor.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }

  const inicial = valor.value.match(/^([01]\d|2[0-3]):([0-5]\d)/);
  if (inicial) { hora = Number(inicial[1]); minuto = Number(inicial[2]); }
  mostrar();
  valor.type = 'text';
  valor.readOnly = true;
  valor.placeholder = 'Selecione a hora';
  valor.setAttribute('aria-controls', painel.id);

  const limpar = document.createElement('button');
  limpar.type = 'button';
  limpar.className = 'btn btn-sm btn-outline-secondary rl-limpar';
  limpar.textContent = 'Limpar hora';
  limpar.addEventListener('click', function () { hora = null; minuto = null; mostrar(); fecharPainel(false); abrir.focus(); });
  painel.appendChild(limpar);
  const concluir = document.createElement('button');
  concluir.type = 'button';
  concluir.className = 'btn btn-sm btn-outline-secondary rl-concluir';
  concluir.textContent = 'Concluir';
  concluir.addEventListener('click', function () {
    if ((hora === null) !== (minuto === null)) {
      erro.textContent = hora === null ? 'Escolha a hora no anel externo' : 'Escolha os minutos no anel interno';
      (hora === null ? horas : minutos)[0].focus();
      return;
    }
    fecharPainel(false);
    abrir.focus();
  });
  painel.appendChild(concluir);

  const form = campo.closest('form');
  if (form) form.addEventListener('submit', function (k) {
    const comecou = hora !== null || minuto !== null;
    if (!valor.value && (comecou || 'obrigatorio' in campo.dataset)) {
      k.preventDefault();
      abrirPainel();
      (hora === null ? horas : minutos)[0].focus();
      erro.textContent = hora === null ? 'Escolha a hora no anel externo' : 'Escolha os minutos no anel interno';
    }
  });
});
