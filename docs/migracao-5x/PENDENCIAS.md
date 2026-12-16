# Pendências consolidadas pelo coordenador

## Permissões/rotas pedidas pelos operadores
- Vendas: `'Nfe' => ['emitirNfe' => 'eNfe']`; mapear `Pdv` e `Caixa` (usam `aVenda`/`vVenda`); conferir que todos os métodos v5 de `Vendas` estão no mapa.

- Relatorios: `'cicloFaturamento' => 'rOs', 'nps' => 'rOs'`.
- Emailtemplates: index, editar, salvar, novo, criar, editarLayout, salvarLayout, preview → `cEmail`.
- Link para emailtemplates/novo e editarLayout na aba Modelos de notificacoes (agente da Onda 3 de comunicação).

- Produtos: `'movimentacoes' => 'vProduto'`; conferir `Clientes::cadastroRapido => aCliente`; `Tributacao::sugerir => eServico`.

## Onda 3 (repassar)
- NF-e: escapar `<?= $codigo ?>` com e() em nfe/_datalist_ctribnac.php.
- Cadastro rápido de cliente (OS/venda) ficou só com campos v5 — avaliar campos fiscais do fork.

## Build
- Rodar `npm run build` ao final (views novas usam classes Tailwind novas).

## Itens não portados (decidir)
- Garantias: autoCompleteProduto/Cliente/Usuario removidos (v5 não usa).
- ~~Vendas: alias `vendas/visualizarVenda/ID`~~ — feito: rota em `routes.php` (`vendas/visualizarVenda/(:num)` → `vendas/visualizar/$1`), com `VendasAliasRotaTest`; o método antigo não volta, a permissão `vVenda` vale pelo método real.
- Vendas: impressões sem o "esperar imagens antes de imprimir" e sem `comum/_emitente_cabecalho` do fork.

## Banco
- Migrations v5 renomeadas para 20261207000100..001400 (idempotentes). Produção: backup → criar application/storage gravável → `php index.php tools migrate`.
- banco.sql NÃO regerado (sem MySQL acessível). Regerar: MySQL vazio → importar banco.sql → migrate → mysqldump (manter marcadores admin_*) → versão 2026120700XXXX.
- 2FA: esquemas fork (totp_segredo/totp_ativo) e v5 (totp_secreto/totp_ativado_em) coexistem → pedido ao agente Núcleo unificar no v5 + migration de dados 20261207001500.
- login_tentativas (fork) x login_attempts (v5) coexistem.
- Links de reset de senha pendentes são invalidados uma vez.

## Para a validação
- Rodar `phpunit --filter Vendas` depois que `tests/bootstrap.php` for resolvido.

## Decisões do coordenador
- Atualizador do painel aponta para N4m3r/mapos (antes RamonSilva20): evita que uma release do original sobrescreva o fork. Publicar releases no repo N4m3r para usar o botão "Atualizar".
- Testes referenciando migrations renomeadas corrigidos (Armazenamento, MigracaoUploads, Servicos, TemaCor).

## Infra (relatado)
- PHPUnit 11.5 (12 exige 8.3). XAMPP 8.2 sem sqlite3: rodar `php -d extension=sqlite3 application/vendor/bin/phpunit`.
- Docker mantido PHP 8.3; nginx default.conf sem gzip/headers do fork (ajustar).
- Aprovacao.php (Onda 3): migrar chamadas Limite_login → bloqueado/registrarFalha/registrarSucesso escopo 'aprovacao'.
- API: token vencido não é mais renovado (v5 tem refresh token em UsuariosController). App mobile precisa usar refresh.
- api_helper usuarioApiPlanoEdicao: usar camposSenha() (senha_forca/senha_temporaria).
- Portal do cliente sem logo do emitente (v5 usa marca).

## Financeiro/Cobranças (relatado)
- permissions_map Cobrancas: acobrar=vCobranca, resumo=aCobranca, gerarPorNota=aCobranca, verificarPagamento=eCobranca, simularPagamentoCora=eCobranca, configCora/registrarWebhookCora/diagnosticarCora/testarCora=cNfe.
- Whatsapp::enviarCobranca=vCobranca; rota pública Webhook::cora; menu chamadoscobranca.
- VENDAS (coordenador fazer): vendas/visualizar.php usar `cobrancas/partes/modal-gerar` com tipo 'venda' + helper cobranca.
- aCobrar() não considera desconto por item da v5.

## OS (relatado) — PORTAR NA ONDA 3 (agente "OS parte 2")
- Os.php/Os_model resolvidos com todos os endpoints do fork. Views pendentes: visualizar.php (ações do fork, timeline, selo projeto, aprovacao_info), abas Atendimento e Notas, partes/modais-fiscal.php (fiscal.js já existe), edição de item/zerar produtos, fork.js/central.js, atribuir_tecnico.php, imprimirOs/Termica. Views antigas _aprovacao_info, _modal_emissao_*, _notas_fiscais, _projeto_selo, _timeline a converter.

## Coordenador — antes do commit do merge
- Adicionar .gitattributes `* text=auto eol=lf` + renormalizar (CRLF quebra regex dos testes da v5: VendasFormulario, VendasListagem, OsFormulario, FinanceiroTelas, ApiAutenticacao...).
- Notificações etc.: controllers não exigem POST (GET ainda funciona) — endurecer na Onda 4. Faltam ícones bell/clipboard/play/pause em icones.json.

## Área do técnico (Onda 3, concluída)
- `tecnico/*` (dashboard, minhas_os, projetos, projeto, fila, meu_relatorio, perfil, nao_realizadas, motivos, nova_atividade, assinatura_solicitante, parciais de câmera) e `os/atribuir_tecnico` (Central de Atendimento) migrados para componentes v5; JS em `assets/js/modules/tecnico/*` e `os/central.js`.
- `tema/menu_tecnico.php` removido: `MY_Controller::layout()` usa sempre `tema/menu` (filtrado por permissão). O técnico tem a própria moldura em `tecnico/_topo`/`_nav`.
- Ainda carregados como scripts clássicos (sem jQuery): `foto-compacta.js`, `etiqueta-camera.js`, `assinatura-canvas.js`, `jsQR.js`, `acoes.js` (`data-confirmar` usa `window.confirm`). Migrar para módulos na Onda 4. **Feito na Onda 4** (ver abaixo), e os demais foram removidos ou seguem em uso (ver "Ainda aberto").
- Remoção de motivo (`tecnico/remover_motivo_nao_realizado`) e reativação continuam GET; endurecer para POST na Onda 4.

## Onda 3: restante concluído
- Convertidos para a UI v5: Área do Colaborador (`colaborador/*`, `ponto/registrar`, `ponto/comprovante`), `rh/holerite`, `rh/descontos_clt`, `obras/*` (visualizar em `obras/partes/*`, equipes, membros, prévia de importação, rede de CFTV, detalhes do ponto), `obramaterial/*`, `formularios/*`, `localizacao/gestao` (módulo `localizacao/gestao`), `pdv/pdv`, `pdv/abrir_caixa`, `pdv/cupom`, `mapos/backups`, `relatorioprojetos/index`; prints (`obras/imprimir_rdo`, `obras/etiquetas`, `nfe/danfe_print`, `nfe/danfse_print`, `checkin/imprimirCheckin`) sem `<script>` inline. `os/_*.php` antigos e `checkin/assinatura_modal.php` removidos (sem uso).
- `components/input` aceita `type` `month` e `file`.
- Edições de formulário que antes eram GET (excluir/duplicar formulário de atendimento, remover motivo do técnico) agora usam POST com CSRF nas telas; os controllers ainda respondem a GET (endurecer na Onda 4).
- `assets/css/` (legado: tecnico.css, obras.css, rh.css...) já não é carregado pelas views migradas; `LayoutTest::testNaoExisteMaisOModoLegado` continua falhando até a pasta ser removida (`login_cftv_domo.php` ainda cita `login-cftv.css`).
- Ainda não migrados: `conecte/emails/clientenovasenha.php` (e-mail HTML) e as telas de PDF do RH (`rh/*_pdf.php`).

## Fechamento da Onda 3
- Testado no navegador (admin, técnico e colaborador) contra um MySQL isolado; bugs achados foram corrigidos. Páginas de impressão não foram abertas no navegador (chamam `print()` ao carregar).
- Suíte PHP e JS verdes (no Windows o teste Cftv precisa de `OPENSSL_CONF=C:/xampp/php/extras/ssl/openssl.cnf`).
- Ações destrutivas só por POST: formulários de atendimento, motivos do técnico, entradas, inventários, notificações e modelos de WhatsApp.
- `banco.sql` NÃO regerado de propósito: instalação nova = `banco.sql` + `php index.php tools migrate` (verificado: 117 tabelas, sem erro). Mudança de esquema só por migration.
- docker: `default.conf` do nginx agora tem gzip e charset (cabeçalhos de segurança vêm do PHP).
- App mobile: renova o access token com `/api/v1/refresh` (uso único) antes de vencer; **sem type-check nem teste** (`mobile/` não tem node_modules aqui). Rodar `npm ci && npm run build` em `mobile/` antes de publicar.
- Abertos na época: scripts clássicos para módulos ES, `Entradas::toggleCredita` por GET, campos fiscais no cadastro rápido e releases em N4m3r/mapos. Os dois primeiros foram resolvidos na Onda 4; o restante segue abaixo.

## Onda 4 (concluído)
- `acoes`, `foto-compacta`, `etiqueta-camera`, `assinatura` (antes `assinatura-canvas`), `grafico-svg` e `jsqr` são módulos ES em `assets/js/lib/`, carregados por `js_lib()` (`js_helper.php`) ou importados pelos módulos de página. O jsQR de terceiros está em `assets/js/terceiros/` (`assets/js/vendor/` é ignorado pelo `.gitignore`: não mover para lá).
- `sw-tecnico.js` (cache `v11`): caminhos novos e sem arquivos que não existem mais (`assets/css/*`, `bootstrap`, `boxicons`, `csrf.js`).
- `Entradas::toggleCredita` só aceita POST (botão virou formulário com CSRF), com `EntradasAcoesPostTest`.
- Dois erros fatais corrigidos na API: `TecnicoProjetoController` (`Obra_pontos_model->precisaTeste`) e `RelatorioPdfController` (`HTTP_INTERNAL_ERROR`, que não existe). Cobertos por `ApiControllersSintaxeRuntimeTest` (também pega constante inexistente de `REST_Controller` e model chamado sem `$this->` em qualquer controller da API; validado reintroduzindo os bugs).
- PHPStan: stubs com caminhos reais do repositório, stubs de `CI_Loader`, `CI_DB_query_builder` e `CI_Email`, `NfceTools` em `NfeService::tools()`. `composer analyse` passa limpo; os 197 erros de código restantes estão em `phpstan-baseline.neon` e não devem crescer.
- `composer format` aplicado; PHPUnit (2980 testes) e testes de JS (246) verdes.

## Ainda aberto
- **Scripts clássicos e jQuery:** removidos de `assets/js` (jQuery, Migrate, Bootstrap, `checkin*`, `anexo-viewer`, `minha-conta`, `menu-lateral`, `modo-tema`, `provisionar-camera` antigo e outros 11 sem uso; o helper `jquery_tags()` e `APP_JQUERY3` também saíram). Restam em `assets/js` só arquivos em uso: `app`, `tema`, `imprimir`, `login-cftv`, `fila-offline`, `pwa-tecnico`, `tecnico-posicao` (sem jQuery), `rh-facial` (carregado por `lib/facial.js`) e `forca-senha` (espelho em JS do teste de força de senha). Converter esses para módulos ES fica opcional. A linha `APP_JQUERY3` do seu `application/.env` local pode ser apagada.
- **Ações por GET:** varredura feita em todos os controllers (métodos públicos que escrevem sem checar POST). Corrigidos `Mapos::reenviarEmail`, `Notificacoes::alternar` e `Rh::holeritePdf` (`?liberar=1` gravava e liberava o holerite por GET; agora é POST com CSRF, e a pré-visualização do PDF segue por GET). Sem risco por já exigirem POST de fato: `Os::zerarProdutos`/`anexar` (id vem do POST), `Entradas::importar` e `Mapos::uploadUserImage` (dependem de `$_FILES`), `Backup::executar` (só CLI) e os métodos `*_put/_post/_delete` da API (o verbo é a rota). Uma checagem estática por heurística: não cobre ação escondida atrás de helper.
- **Testes:** `LayoutTest::testNaoExisteMaisOModoLegado` deve ser reavaliado (`assets/css/` já foi removido; `login_cftv_domo.php` ainda cita `login-cftv.css`).
- **Decisões da lista "Itens não portados":** campos fiscais no cadastro rápido de cliente; impressões de venda sem `comum/_emitente_cabecalho`; `usuarioApiPlanoEdicao` com `camposSenha()`; `aCobrar()` ignora desconto por item; portal do cliente sem logo do emitente.
- **Telas não migradas:** `conecte/emails/clientenovasenha.php` e os PDFs do RH (`rh/*_pdf.php`).
- **Código morto do PHPStan:** revisado (os ~70 avisos de condição sempre verdadeira/falsa e código inalcançável). Corrigido: `Naorealizada_model::reagendar` (a checagem de data inválida nunca disparava: `date()` de `strtotime()` falso dava 1970-01-01; os 3 chamadores já validavam antes), com `NaorealizadaReagendarTest`, e o `@return` de `Rh_calculo::gerarLancamentoFaltas`. O resto é defesa redundante ou falso positivo (`imagesx`, `base64_decode`, `redirect()` seguido de `return`, multiplicação de dígitos de CPF/CNPJ, libs de terceiros `Format`/`REST_Controller`/`Gateways`/`captcha`). O legado `helpers/menu_navegacao_helper.php` e o `MenuNavegacaoTest` foram removidos (o menu vem de `layoutMenu()`).
- **Mobile:** `npm ci && npm run build` em `mobile/` (renovação por refresh token sem type-check nem teste).
- **Release:** publicar em `N4m3r/mapos` para o botão "Atualizar" do painel.
- **Páginas de impressão** não foram abertas no navegador (chamam `print()` ao carregar).
