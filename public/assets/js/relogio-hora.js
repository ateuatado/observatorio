
document.querySelectorAll('[data-relogio]').forEach(function (campo) {
  const C = 180;
  const valor = campo.querySelector('[data-relogio-input]');
  const p = n => String(n).padStart(2, '0');
  let hora = null, minuto = null;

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
  instrucoes.textContent = 'Escolha a hora no círculo externo e os minutos no interno. Use − e + para ajustar os minutos.';
  campo.appendChild(instrucoes);
  const svg = no('svg', { viewBox: '0 0 360 360', class: 'rl-svg', role: 'group', 'aria-label': 'Selecionar hora aproximada' }, campo);

  // Cria um anel com fatias clicáveis; a primeira fica no topo
  function anel(classe, nome, qtd, passo, r1, r2, escolher) {
    const g = no('g', { class: classe, role: 'radiogroup', 'aria-label': nome }, svg);
    const itens = [];
    for (let i = 0; i < qtd; i++) {
      const giro = 360 / qtd, n = i * passo;
      const op = no('g', { class: 'rl-op', role: 'radio', 'aria-label': nome + ' ' + p(n) }, g);
      no('path', { d: fatia(r1, r2, (i - .5) * giro, (i + .5) * giro) }, op);
      const [x, y] = ponto((r1 + r2) / 2, i * giro).split(' ');
      no('text', { x: x, y: y }, op, p(n));
      op.addEventListener('click', () => escolher(n));
      op.addEventListener('keydown', function (k) {
        const s = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[k.key];
        if (s) {
          k.preventDefault();
          const j = (i + s + qtd) % qtd;
          escolher(j * passo);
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

  const horas = anel('rl-horas', 'Hora', 24, 1, 126, 178, n => { hora = n; mostrar(); });
  const minutos = anel('rl-minutos', 'Minuto', 12, 5, 74, 124, n => { minuto = n; mostrar(); });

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
  campo.appendChild(erro);

  function marcar(itens, indice) {
    itens.forEach(function (e, i) {
      e.setAttribute('aria-checked', i === indice);
      e.setAttribute('tabindex', i === (indice === null ? 0 : indice) ? 0 : -1);
    });
  }
  function mostrar() {
    marcar(horas, hora);
    marcar(minutos, minuto === null || minuto % 5 !== 0 ? null : minuto / 5);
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
  valor.type = 'hidden';

  const limpar = document.createElement('button');
  limpar.type = 'button';
  limpar.className = 'btn btn-sm btn-outline-secondary rl-limpar';
  limpar.textContent = 'Limpar hora';
  limpar.addEventListener('click', function () { hora = null; minuto = null; mostrar(); horas[0].focus(); });
  campo.appendChild(limpar);

  const form = campo.closest('form');
  if (form) form.addEventListener('submit', function (k) {
    const comecou = hora !== null || minuto !== null;
    if (!valor.value && (comecou || 'obrigatorio' in campo.dataset)) {
      k.preventDefault();
      (hora === null ? horas : minutos)[0].focus();
      erro.textContent = hora === null ? 'Escolha a hora no anel externo' : 'Escolha os minutos no anel interno';
    }
  });
});
