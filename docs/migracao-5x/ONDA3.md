# Onda 3: módulos exclusivos do fork na UI v5

Regras: as de docs/migracao-5x/PLANO.md. Agora não há merge em andamento: o branch é `atualizacao-5.3.3`. Continua valendo: não fazer commit, não rodar checkout/reset/stash, não usar `git add`. O coordenador faz os commits.

As views desses módulos ainda usam Bootstrap/matrix/jQuery do fork, e esse CSS não é mais carregado. Cada view precisa ser reescrita com:
- componentes de `application/views/components/*`;
- classes Tailwind e tokens do `DESIGN.md` (veja exemplos prontos em `application/views/os/`, `clientes/`, `produtos/`, `cobrancas/`);
- `e()` em toda saída;
- JS em `assets/js/modules/<modulo>/*.js` (ES module, ativado por `data-module`), sem `<script>` inline e sem jQuery;
- ícones só dos que existem em `assets/src/icones.json`. Se faltar algum, use um existente e liste no relatório.

O controller e o model continuam (ajuste só o que a nova view exigir). O `permissions_map` já tem os métodos existentes; método público NOVO precisa de entrada, que você **lista no relatório** (não edite o arquivo). Menu: já existe no `tema/menu.php` (não editar).

Valide com:
- `php -l` em cada arquivo tocado;
- `php scripts/check-escape.php` e `php scripts/check-inline-script.php` (sem achados nos seus arquivos);
- `php -d extension=sqlite3 application/vendor/bin/phpunit --filter <Teste do módulo>`; se um teste do fork verificava markup antigo, atualize-o para o markup novo, sem remover a cobertura do comportamento;
- `node --test tests/js/*.mjs`, se você criou JS.

Não rode `npm run build` (o coordenador roda ao final).

Relatório final: no máximo 25 linhas.
