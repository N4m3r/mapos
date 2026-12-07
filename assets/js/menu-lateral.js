/**
 * Categorias recolhiveis do menu lateral administrativo (tema/menu.php).
 *
 * O menu tem 48 destinos. Sem isso, a barra lateral virava uma lista unica e
 * longa: para chegar em "Conciliação bancária" era preciso rolar por quase
 * tudo. Agora cada grupo do catalogo e uma categoria que abre e fecha, e so a
 * categoria da tela atual (ou a primeira, quando nenhuma esta marcada) nasce
 * aberta.
 *
 * A escolha do usuario fica no localStorage. Sem storage (modo privado, cota
 * cheia) o menu segue funcionando: abre e fecha na sessao, sem persistir.
 *
 * So adiciona comportamento. Se a marcacao de categoria nao existir, nao faz
 * nada — e o caso do menu do tecnico e da area do cliente, que usam a mesma
 * barra lateral sem categoria.
 */
(function () {
    'use strict';

    var sidebar = document.getElementById('sidebar');
    if (!sidebar) {
        return;
    }

    var categorias = sidebar.querySelectorAll('.nv-cat');
    if (!categorias.length) {
        return;
    }

    var CHAVE = 'menuCategorias';

    function ler() {
        try {
            var bruto = window.localStorage.getItem(CHAVE);
            var dados = bruto ? JSON.parse(bruto) : null;

            return dados && typeof dados === 'object' ? dados : {};
        } catch (e) {
            return {};
        }
    }

    function gravar(estado) {
        try {
            window.localStorage.setItem(CHAVE, JSON.stringify(estado));
        } catch (e) {
            /* sem storage: a escolha vale so nesta pagina */
        }
    }

    var estado = ler();

    function abrir(categoria, aberto) {
        var botao = categoria.querySelector('.nv-cat-btn');
        var lista = categoria.querySelector('.nv-sub');

        if (!botao || !lista) {
            return;
        }

        categoria.classList.toggle('nv-cat-aberta', aberto);
        botao.setAttribute('aria-expanded', aberto ? 'true' : 'false');
        // hidden tambem esconde de leitores de tela, nao so visualmente
        if (aberto) {
            lista.removeAttribute('hidden');
        } else {
            lista.setAttribute('hidden', 'hidden');
        }
    }

    var temAtual = sidebar.querySelector('.nv-cat-atual') !== null;

    for (var i = 0; i < categorias.length; i++) {
        var categoria = categorias[i];
        var id = categoria.getAttribute('data-cat') || String(i);
        var aberto;

        if (Object.prototype.hasOwnProperty.call(estado, id)) {
            aberto = !!estado[id];
        } else {
            // Padrao: a categoria da tela atual; sem tela marcada, a primeira.
            aberto = categoria.classList.contains('nv-cat-atual') || (!temAtual && i === 0);
        }

        abrir(categoria, aberto);

        (function (categoria, id) {
            var botao = categoria.querySelector('.nv-cat-btn');
            if (!botao) {
                return;
            }

            botao.addEventListener('click', function () {
                var vaiAbrir = !categoria.classList.contains('nv-cat-aberta');
                abrir(categoria, vaiAbrir);
                estado[id] = vaiAbrir;
                gravar(estado);
            });
        })(categoria, id);
    }

    /* ------------------------------------------------------------------
     * Uso e "Mais usados"
     * ------------------------------------------------------------------ */
    var usuario = sidebar.getAttribute('data-usuario') || '0';
    var CHAVE_USO = 'mapos.menu.uso.' + usuario;
    var MAX_ENTRADAS = 50;
    var MAX_MAIS_USADOS = 5;
    var LIMITE_DECAIMENTO = 300; // soma das contagens; acima disso tudo cai pela metade

    function lerUso() {
        try {
            var dados = JSON.parse(window.localStorage.getItem(CHAVE_USO) || 'null');
            return dados && typeof dados === 'object' && !Array.isArray(dados) ? dados : {};
        } catch (e) {
            return {};
        }
    }

    function gravarUso(uso) {
        try {
            window.localStorage.setItem(CHAVE_USO, JSON.stringify(uso));
        } catch (e) {
            /* sem storage: nao ha historico */
        }
    }

    function podar(uso) {
        var ids = Object.keys(uso);
        var soma = 0;
        ids.forEach(function (k) { soma += uso[k].n || 0; });

        if (soma > LIMITE_DECAIMENTO) {
            ids.forEach(function (k) {
                uso[k].n = Math.floor((uso[k].n || 0) / 2);
                if (uso[k].n < 1) {
                    delete uso[k];
                }
            });
            ids = Object.keys(uso);
        }

        if (ids.length > MAX_ENTRADAS) {
            ids.sort(function (a, b) { return ordem(uso, a, b); });
            ids.slice(MAX_ENTRADAS).forEach(function (k) { delete uso[k]; });
        }
    }

    // Mais usado primeiro; empate resolvido pelo uso mais recente.
    function ordem(uso, a, b) {
        return (uso[b].n - uso[a].n) || ((uso[b].ultimo || 0) - (uso[a].ultimo || 0));
    }

    function contar(id) {
        if (!id) {
            return;
        }
        var uso = lerUso();
        var atual = uso[id] || { n: 0, ultimo: 0 };
        atual.n = (atual.n || 0) + 1;
        atual.ultimo = Date.now();
        uso[id] = atual;
        podar(uso);
        gravarUso(uso);
    }

    // Links reais do menu (as categorias), indexados pelo id do item.
    var linksPorId = {};
    Array.prototype.forEach.call(sidebar.querySelectorAll('.nv-cat a[data-menu-id]'), function (a) {
        linksPorId[a.getAttribute('data-menu-id')] = a;
    });

    // Tela atual: conta uma vez por sessao do navegador, para F5 nao inflar.
    var atualLink = sidebar.querySelector('.nv-cat a[aria-current="page"][data-menu-id]');
    if (atualLink) {
        var idAtual = atualLink.getAttribute('data-menu-id');
        var chaveVisto = 'mapos.menu.visto.' + usuario + '.' + idAtual;
        try {
            if (!window.sessionStorage.getItem(chaveVisto)) {
                window.sessionStorage.setItem(chaveVisto, '1');
                contar(idAtual);
            }
        } catch (e) {
            /* sem sessionStorage: nao conta a visita, so os cliques */
        }
    }

    // Clique em qualquer item (inclusive os clones de "Mais usados").
    sidebar.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[data-menu-id]') : null;
        if (a) {
            contar(a.getAttribute('data-menu-id'));
        }
    });

    // --- Secao "Mais usados" -------------------------------------------
    // Atalhos na barra superior (#nv-mais-topo, em tema/topo.php). Ausente em
    // layouts sem ele (ex.: menu do tecnico): nao faz nada.
    var barraTopo = document.getElementById('nv-mais-topo');
    // Cada tema pinta os icones do topo (#user-nav) com uma cor propria; os
    // chips copiam essa cor para ficarem legiveis em qualquer tema.
    // Sonda invisivel com a mesma regra dos icones (#user-nav > ul > li > a):
    // nunca recebe hover, entao da a cor "em repouso" do tema atual.
    var listaTopo = document.querySelector('#user-nav > ul');
    var refCorTopo = null;
    if (barraTopo && listaTopo) {
        var liSonda = document.createElement('li');
        liSonda.style.display = 'none';
        liSonda.setAttribute('aria-hidden', 'true');
        refCorTopo = document.createElement('a');
        liSonda.appendChild(refCorTopo);
        listaTopo.appendChild(liSonda);
    }
    function sincronizarCorTopo() {
        if (barraTopo && refCorTopo) {
            barraTopo.style.color = window.getComputedStyle(refCorTopo).color;
        }
    }
    sincronizarCorTopo();
    // O botao de modo claro/escuro troca o tema sem recarregar e dispara
    // 'mapos:modo-tema' (assets/js/modo-tema.js); reaplica depois da nova folha.
    document.addEventListener('mapos:modo-tema', function () {
        sincronizarCorTopo();
        setTimeout(sincronizarCorTopo, 150);
        setTimeout(sincronizarCorTopo, 600);
    });

    function criarChip(k) {
        var origem = linksPorId[k];
        var spanTitulo = origem.querySelector('.title');
        var rotulo = ((spanTitulo ? spanTitulo.textContent : origem.textContent) || '').replace(/\s+/g, ' ').trim();

        var a = document.createElement('a');
        a.className = 'nv-mais-chip';
        a.href = origem.getAttribute('href') || '#';
        a.setAttribute('data-menu-id', k);
        a.title = rotulo;
        a.setAttribute('aria-label', rotulo);
        if (origem.getAttribute('aria-current') === 'page') {
            a.classList.add('nv-mais-chip-atual');
            a.setAttribute('aria-current', 'page');
        }

        var iconeOrigem = origem.querySelector('i');
        var icone = document.createElement('i');
        icone.className = 'bx bx-link';
        if (iconeOrigem) {
            var cls = (iconeOrigem.getAttribute('class') || '').split(/\s+/).filter(function (c) {
                return c && c !== 'iconX';
            });
            if (cls.length) {
                icone.className = cls.join(' ');
            }
        }
        icone.setAttribute('aria-hidden', 'true');

        var txt = document.createElement('span');
        txt.className = 'nv-mais-txt';
        txt.textContent = rotulo;

        a.appendChild(icone);
        a.appendChild(txt);
        return a;
    }

    function montarMaisUsados() {
        if (!barraTopo) {
            return;
        }
        var uso = lerUso();
        var ids = Object.keys(uso).filter(function (k) {
            return linksPorId[k] && uso[k] && uso[k].n > 0; // so o que o usuario ve no menu
        });
        ids.sort(function (a, b) { return ordem(uso, a, b); });
        ids = ids.slice(0, MAX_MAIS_USADOS);

        while (barraTopo.firstChild) {
            barraTopo.removeChild(barraTopo.firstChild);
        }

        if (!ids.length) {
            barraTopo.hidden = true;
            return;
        }

        ids.forEach(function (k) {
            barraTopo.appendChild(criarChip(k));
        });

        var limpar = document.createElement('button');
        limpar.type = 'button';
        limpar.className = 'nv-mais-limpar';
        limpar.setAttribute('aria-label', 'Limpar mais usados');
        limpar.title = 'Limpar mais usados';
        var x = document.createElement('i');
        x.className = 'bx bx-x';
        x.setAttribute('aria-hidden', 'true');
        limpar.appendChild(x);
        limpar.addEventListener('click', function () {
            try {
                window.localStorage.removeItem(CHAVE_USO);
            } catch (e) { /* ignora */ }
            montarMaisUsados();
        });
        barraTopo.appendChild(limpar);

        barraTopo.hidden = false;
    }

    if (barraTopo) {
        // Clique num chip tambem conta (a pagina recarrega logo em seguida).
        barraTopo.addEventListener('click', function (e) {
            var a = e.target.closest ? e.target.closest('a[data-menu-id]') : null;
            if (a) {
                contar(a.getAttribute('data-menu-id'));
            }
        });
    }

    montarMaisUsados();

    // Setas nos links do menu: cima/baixo percorre os itens visiveis.
    sidebar.addEventListener('keydown', function (e) {
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') {
            return;
        }
        var alvo = e.target;
        if (!alvo || alvo.tagName !== 'A' || !alvo.hasAttribute('data-menu-id')) {
            return;
        }
        var todos = Array.prototype.filter.call(
            sidebar.querySelectorAll('.nv-cat .nv-sub a'),
            function (a) { return a.offsetParent !== null; }
        );
        var pos = todos.indexOf(alvo);
        if (pos === -1) {
            return;
        }
        e.preventDefault();
        if (e.key === 'ArrowDown' && pos < todos.length - 1) {
            todos[pos + 1].focus();
        } else if (e.key === 'ArrowUp' && pos > 0) {
            todos[pos - 1].focus();
        }
    });
})();
