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
- Vendas: alias `vendas/visualizarVenda/ID` → `vendas/visualizar/ID` (links antigos).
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
