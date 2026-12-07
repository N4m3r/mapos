# Migração do fork N4m3r para o MAPOS 5.3.3

Coordenação: Claude Opus 5.5 (gerente). Execução: agentes operadores por módulo.

## Decisões do dono do projeto (não reabrir)

1. **Adotar a UI v5 inteira** (Tailwind v4, `application/views/components`, `DESIGN.md`, módulos JS em `assets/js/modules`, stack em `assets/vendor`: Alpine, Tom Select, flatpickr, IMask, SweetAlert2, Chart.js 4, FullCalendar 6). Bootstrap 5.3, matrix-style e jQuery-UI do fork saem.
2. **Tudo o que funciona no fork tem que funcionar na nova versão.** Nenhuma funcionalidade, campo, rota, permissão, relatório, integração ou endpoint da API do fork pode sumir.
3. **Compatível com PHP 8.2** (servidor atual: XAMPP 8.2.12). Sem sintaxe exclusiva de 8.3+ (por exemplo: constantes tipadas em classe, `#[\Override]`, `json_validate`, property hooks, `new` sem parênteses encadeado, visibilidade assimétrica, `array_find`/`array_any`). `composer.json`: `"php": ">=8.2"` e `config.platform.php = 8.2.12`.

## Referências no git

| Ref | O que é |
|---|---|
| `v4.52.0` | base comum (o fork nasceu daqui) |
| `v5.3.3` | MAPOS original alvo |
| `backup-antes-5.3.3` | **o seu fork completo** antes da migração (fonte da verdade das funcionalidades) |
| branch `merge-tmp` | árvore de trabalho com o merge em andamento |

Ver o que o fork personalizou num arquivo do núcleo:
`git diff v4.52.0 backup-antes-5.3.3 -- <caminho>`
Ver o arquivo do fork inteiro: `git show backup-antes-5.3.3:<caminho>`
Ver o que a v5 mudou: `git diff v4.52.0 v5.3.3 -- <caminho>`

`docs/migracao-5x/views-substituidas-pela-v5.txt` lista as views do núcleo que foram trocadas pela versão v5 **sem** as personalizações do fork. Cada uma é backlog de portabilidade do módulo correspondente (as views apagadas pela v5 foram substituídas por `formulario.php` / `visualizar.php` / `partes/*`).

## Regras para todos os operadores

- Trabalhe **só nos arquivos do seu escopo**. Arquivos compartilhados (`application/config/permissions_map.php`, `application/config/routes.php`, `application/views/tema/*`, `application/language/*`, `composer.*`, `package.json`, migrations) são do agente dono indicado; se precisar mudar um deles, **descreva a mudança exata no seu relatório final** em vez de editar.
- **Não faça commit**, não rode `git merge/checkout/reset/stash`. Use `git show`/`git diff` só para leitura.
- Conflito com marcadores `<<<<<<<`: o resultado tem a estrutura e a segurança da v5 **e** todos os métodos, campos e regras do fork. Remova todos os marcadores.
- Views: use os componentes v5 (`$this->load->view('components/...')`), tokens e classes do `DESIGN.md`, escape com `e()`, sem `<script>` inline novo (JS vai em `assets/js/modules/<modulo>.js`, ES module). Leia `AGENTS.md` e `DESIGN.md` antes de escrever views.
- Controller do painel estende `MY_Controller` e passa pelo `permissions_map` (nega o que não estiver mapeado). Todo método público novo ou do fork precisa de entrada no mapa; liste-as no relatório no formato `'Controller' => ['metodo' => 'vPermissao', ...]`.
- Banco: não crie migration nova sem necessidade; se precisar, nome `2026120700XXXX_descricao.php` e cite no relatório.
- Ao terminar: `php -l` em todo arquivo PHP que tocou (sem erro) e, se existir teste do módulo em `tests/Unit`, rode `vendor/bin/phpunit --filter <Nome>`.
- Relatório final curto (máx. 25 linhas): arquivos alterados, funcionalidades do fork portadas, o que ficou pendente e por quê, entradas de permissão/rota/menu necessárias.
