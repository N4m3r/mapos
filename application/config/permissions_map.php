<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| Mapa de permissões das rotas do painel
| -------------------------------------------------------------------------
|
| Todo controller que estende MY_Controller passa por este mapa antes de o
| método rodar. Método público que não está aqui é negado, então criar uma
| rota nova exige declarar quem pode acessá-la.
|
| Chaves: nome do controller => nome do método, como aparecem no código. A
| comparação ignora maiúsculas e minúsculas, do mesmo jeito que o roteador do
| CodeIgniter.
|
| Valores aceitos:
|
|   'vCliente'                       exige essa permissão
|   ['aOs', 'eOs']                   exige qualquer uma das permissões
|   ['todas' => ['rVenda', 'rOs']]   exige todas as permissões
|   '*'                              qualquer usuário logado
|   false                            não é rota: método público usado só
|                                    internamente, negado quando chamado
|                                    pela URL
|
| As checagens dentro de cada método continuam no lugar. Este mapa é a
| primeira barreira, não a única. tests/Unit/PermissionsMapTest.php confere
| que todo método público está mapeado e que a regra daqui bate com a
| checagem que o método já faz.
*/

$config['permissions_map'] = [
    'Arquivos' => [
        'index' => 'vArquivo',
        'gerenciar' => 'vArquivo',
        'adicionar' => 'aArquivo',
        'editar' => 'eArquivo',
        'download' => 'vArquivo',
        'excluir' => 'dArquivo',
    ],

    // O construtor exige cAuditoria para todos os métodos.
    'Auditoria' => [
        'index' => 'cAuditoria',
        'clean' => 'cAuditoria',
    ],

    'Clientes' => [
        'index' => 'vCliente',
        'gerenciar' => 'vCliente',
        'adicionar' => 'aCliente',
        'cadastroRapido' => 'aCliente',
        'editar' => 'eCliente',
        'visualizar' => 'vCliente',
        'excluir' => 'dCliente',
    ],

    // Catálogo da biblioteca de componentes. O construtor responde 404 fora
    // de development, antes da checagem de login.
    'Componentes' => [
        'index' => '*',
    ],

    'Cobrancas' => [
        'index' => 'vCobranca',
        'cobrancas' => 'vCobranca',
        'visualizar' => 'vCobranca',
        'enviarEmail' => 'eCobranca',
        'adicionar' => 'aCobranca',
        'atualizar' => 'eCobranca',
        'confirmarPagamento' => 'eCobranca',
        'cancelar' => 'eCobranca',
        'excluir' => 'dCobranca',
        'configCora' => 'cNfe',
        'registrarWebhookCora' => 'cNfe',
        'simularPagamentoCora' => 'eCobranca',
        'diagnosticarCora' => 'cNfe',
        'testarCora' => 'cNfe',
        'gerarPorNota' => 'aCobranca',
        'verificarPagamento' => 'eCobranca',
        'acobrar' => '*',  // sem checagem no método (fork)
        'resumo' => 'aCobranca',
    ],

    'Financeiro' => [
        'index' => 'vLancamento',
        'lancamentos' => 'vLancamento',
        'adicionar' => 'aLancamento',
        'editar' => 'eLancamento',
        'excluirLancamento' => 'dLancamento',
        'autoCompleteClienteFornecedor' => ['vLancamento', 'aLancamento', 'eLancamento'],
    ],

    'Garantias' => [
        'index' => 'vGarantia',
        'gerenciar' => 'vGarantia',
        'visualizar' => 'vGarantia',
        'imprimir' => 'vGarantia',
        'imprimirGarantiaOs' => 'vGarantia',
        'adicionar' => 'aGarantia',
        'editar' => 'eGarantia',
        'excluir' => 'dGarantia',
    ],

    'Mapos' => [
        // Painel, conta do próprio usuário e busca. A busca filtra cada grupo
        // de resultado pela permissão de visualização correspondente.
        'index' => '*',
        'minhaConta' => '*',
        'alterarSenha' => '*',
        'salvarTemaModo' => '*',
        'salvarTemaCor' => '*',
        'doisFatores' => '*',
        'ativarDoisFatores' => '*',
        'novosCodigosDoisFatores' => '*',
        'desativarDoisFatores' => '*',
        'pesquisar' => '*',
        'buscaRapida' => '*',
        'calendario' => 'vOs',
        'painelOs' => 'vOs',
        'painelVendas' => 'vVenda',
        'painelGraficoOs' => 'vOs',
        // Cada pessoa troca a própria foto (o método só mexe na conta da sessão).
        'uploadUserImage' => '*',
        'backup' => 'cBackup',
        // Cadastrar, editar e trocar o logo do emitente são POST em emitente.
        'emitente' => 'cEmitente',
        'emails' => 'cEmail',
        'excluirEmail' => 'cEmail',
        'configurar' => 'cSistema',
        'atualizarBanco' => 'cSistema',
        'atualizacao' => 'cSistema',
        'atualizarMapos' => 'cSistema',
        'backups' => 'cBackup',
        'baixarBackup' => 'cBackup',
        'removerLogo' => 'cEmitente',
        'testarEmailAnexo' => 'cSistema',
        'emailsLog' => 'cEmail',
        'reenviarEmail' => 'cEmail',
    ],

    'Os' => [
        'index' => ['vOs', 'vTecnicoOS'],
        'gerenciar' => ['vOs', 'vTecnicoOS'],
        'visualizar' => 'vOs',
        'imprimir' => 'vOs',
        'imprimirTermica' => 'vOs',
        'enviar_email' => 'eOs',
        'downloadanexo' => 'vOs',
        'anexo' => 'vOs',
        'adicionar' => 'aOs',
        'editar' => 'eOs',
        // Itens, anexos, anotações, desconto e faturamento da tela da OS (JSON).
        'adicionarProduto' => 'eOs',
        'excluirProduto' => 'eOs',
        'descontoProduto' => 'eOs',
        'descontoServico' => 'eOs',
        'adicionarServico' => 'eOs',
        'excluirServico' => 'eOs',
        'anexar' => 'eOs',
        'excluirAnexo' => 'eOs',
        'adicionarDesconto' => 'eOs',
        'faturar' => 'eOs',
        'adicionarAnotacao' => 'eOs',
        'excluirAnotacao' => 'eOs',
        'excluir' => 'dOs',
        'autoCompleteProduto' => ['aOs', 'eOs'],
        'autoCompleteTermoGarantia' => ['aOs', 'eOs'],
        'autoCompleteServico' => ['aOs', 'eOs'],
        'autoCompleteProdutoSaida' => ['aOs', 'eOs', 'aVenda', 'eVenda'],
        'autoCompleteCliente' => ['aOs', 'eOs', 'rOs', 'aVenda', 'eVenda', 'rVenda'],
        'autoCompleteUsuario' => ['aOs', 'eOs', 'rOs', 'aVenda', 'eVenda', 'rVenda'],
        // Auxiliares da geração do QR Code do PIX, chamados por visualizar()
        // e imprimir(). Não são rotas.
        'validarCPF' => false,
        'validarCNPJ' => false,
        'formatarChave' => false,
        'duplicar' => 'aOs',
        'editarProduto' => 'eOs',
        'editarServico' => 'eOs',
        'zerarProdutos' => 'eOs',
        'acompanhamento' => 'vOs',
        'toggleAutomacao' => ['cAutomacao', 'cSistema'],
        'atribuir' => 'eOs',
        'alterarStatusAction' => 'eOs',
        'vincularProjetoAction' => ['todas' => ['eObras', 'eOs']],
        'desvincularProjetoAction' => ['todas' => ['eObras', 'eOs']],
        'etapasProjetoAction' => ['todas' => ['eObras', 'eOs']],
        'resolverNaoRealizadaAction' => 'eOs',
        'atribuirTecnicoAction' => 'eOs',
        'removerTecnicoAction' => 'eOs',
        'historicoAtribuicoes' => 'vOs',
        'gerarLinkAprovacao' => 'vOs',
        'revogarLinkAprovacao' => 'vOs',
        'gerarLinkAceite' => 'vOs',
        'revogarLinkAceite' => 'vOs',
    ],

    // O construtor exige cPermissao para todos os métodos.
    'Permissoes' => [
        'index' => 'cPermissao',
        'gerenciar' => 'cPermissao',
        'adicionar' => 'cPermissao',
        'editar' => 'cPermissao',
        'desativar' => 'cPermissao',
        'reativar' => 'cPermissao',
        'duplicar' => 'cPermissao',
    ],

    'Produtos' => [
        'index' => 'vProduto',
        'gerenciar' => 'vProduto',
        'visualizar' => 'vProduto',
        'adicionar' => 'aProduto',
        'editar' => 'eProduto',
        'atualizar_estoque' => 'eProduto',
        'excluir' => 'dProduto',
        'movimentacoes' => 'vProduto',
    ],

    'Relatorios' => [
        // index() lista só os relatórios que o usuário pode abrir.
        'index' => '*',
        'clientes' => 'rCliente',
        'clientesCustom' => 'rCliente',
        'clientesRapid' => 'rCliente',
        'produtos' => 'rProduto',
        'produtosRapid' => 'rProduto',
        'produtosRapidMin' => 'rProduto',
        'produtosCustom' => 'rProduto',
        // Hoje não verifica permissão nenhuma. Mantido como está para não
        // mudar comportamento neste PR; ver a descrição do #2866.
        'produtosEtiquetas' => 'rProduto',
        'sku' => ['todas' => ['rVenda', 'rOs']],
        'skuRapid' => ['todas' => ['rVenda', 'rOs']],
        'skuCustom' => ['todas' => ['rVenda', 'rOs']],
        'servicos' => 'rServico',
        'servicosCustom' => 'rServico',
        'servicosRapid' => 'rServico',
        'os' => 'rOs',
        'osRapid' => 'rOs',
        'osCustom' => 'rOs',
        'financeiro' => 'rFinanceiro',
        'financeiroRapid' => 'rFinanceiro',
        'financeiroCustom' => 'rFinanceiro',
        'receitasBrutasMei' => 'rFinanceiro',
        'receitasBrutasRapid' => 'rFinanceiro',
        'receitasBrutasCustom' => 'rFinanceiro',
        'vendas' => 'rVenda',
        'vendasRapid' => 'rVenda',
        'vendasCustom' => 'rVenda',
        'nps' => 'rOs',
        'cicloFaturamento' => 'rOs',
    ],

    'Servicos' => [
        'index' => 'vServico',
        'gerenciar' => 'vServico',
        'adicionar' => 'aServico',
        'editar' => 'eServico',
        'excluir' => 'dServico',
    ],

    // O construtor exige cUsuario para todos os métodos.
    'Usuarios' => [
        'index' => 'cUsuario',
        'gerenciar' => 'cUsuario',
        'adicionar' => 'cUsuario',
        'editar' => 'cUsuario',
        'excluir' => 'cUsuario',
        'redefinirDoisFatores' => 'cUsuario',
        'liberarAcesso' => 'cUsuario',
    ],

    'Vendas' => [
        'index' => 'vVenda',
        'gerenciar' => 'vVenda',
        'visualizar' => 'vVenda',
        'imprimir' => 'vVenda',
        'imprimirTermica' => 'vVenda',
        'imprimirVendaOrcamento' => 'vVenda',
        'adicionar' => 'aVenda',
        'editar' => 'eVenda',
        // Produtos, desconto e faturamento da tela da venda (JSON). Os
        // autocompletes de produto, cliente e vendedor são os de
        // os/autoComplete*, que aceitam aVenda e eVenda.
        'adicionarProduto' => 'eVenda',
        'excluirProduto' => 'eVenda',
        'descontoProduto' => 'eVenda',
        'adicionarDesconto' => 'eVenda',
        'faturar' => 'eVenda',
        'excluir' => 'dVenda',
        // Auxiliares da geração do QR Code do PIX. Não são rotas.
        'validarCPF' => false,
        'validarCNPJ' => false,
        'formatarChave' => false,
    ],

    'Agenda' => [
        'index' => 'vOs',
        'eventos' => 'vOs',
        'mover' => 'eOs',
    ],

    'Automacao' => [
        'index' => ['cAutomacao', 'cSistema'],
        'salvar' => ['cAutomacao', 'cSistema'],
        'processarAgendados' => ['cAutomacao', 'cSistema'],
        'cancelarAgendado' => ['cAutomacao', 'cSistema'],
        'retentarAgendado' => ['cAutomacao', 'cSistema'],
    ],

    'Caixa' => [
        'index' => 'vVenda',
        'ver' => 'vVenda',
        'movimentar' => '*',  // sem checagem no método (fork)
        'fechar' => '*',  // sem checagem no método (fork)
    ],

    'Chamadoscobranca' => [
        'index' => 'vCobranca',
        'solicitarAprovacao' => 'vOs',
        'cobrancasAcao' => 'eCobranca',
        'csv' => 'vCobranca',
    ],

    'Checkin' => [
        'status' => '*',  // sem checagem no método (fork)
        'iniciar' => ['eOs', 'eTecnicoCheckin'],
        'finalizar' => ['eOs', 'eTecnicoCheckout'],
        'adicionarFoto' => ['eOs', 'eTecnicoFotos'],
        'removerFoto' => ['eOs', 'eTecnicoFotos'],
        'listarFotos' => '*',  // sem checagem no método (fork)
        'uploadArquivo' => 'eOs',
        'uploadMultiplo' => 'eOs',
        'verFotoDB' => '*',  // sem checagem no método (fork)
        'downloadFoto' => '*',  // sem checagem no método (fork)
        'atualizarDescricao' => 'eOs',
        'verFoto' => '*',  // sem checagem no método (fork)
        'estatisticasFotos' => '*',  // sem checagem no método (fork)
        'removerAssinatura' => ['eOs', 'eTecnico'],
        'verAssinatura' => '*',  // sem checagem no método (fork)
        'imprimir' => '*',  // sem checagem no método (fork)
    ],

    'Colaborador' => [
        'index' => 'vAreaColaborador',
        'espelho' => 'vAreaColaborador',
        'ocorrencias' => 'vAreaColaborador',
        'batidasDoDia' => 'vAreaColaborador',
        'solicitarOcorrencia' => 'vAreaColaborador',
        'ausencias' => 'vAreaColaborador',
        'solicitarAusencia' => 'vAreaColaborador',
        'holerite' => 'vAreaColaborador',
        'baixarHolerite' => 'vAreaColaborador',
        'foto' => 'vAreaColaborador',
        'meusDados' => 'vAreaColaborador',
        'anexo' => 'vAreaColaborador',
    ],

    'Comprasugerida' => [
        'index' => 'rProduto',
        'csv' => 'rProduto',
    ],

    'Conciliacao' => [
        'index' => 'vLancamento',
        'importar' => 'eLancamento',
        'conciliar' => 'eLancamento',
        'ignorar' => 'eLancamento',
    ],

    'Contratos' => [
        'index' => 'vContrato',
        'painel' => 'vContrato',
        'gerenciar' => 'vContrato',
        'adicionar' => 'cContrato',
        'editar' => 'eContrato',
        'visualizar' => 'vContrato',
        'excluir' => 'dContrato',
        'faturar' => 'fContrato',
    ],

    'Emailtemplates' => [
        'index' => 'cEmail',
        'editar' => 'cEmail',
        'salvar' => 'cEmail',
        'novo' => 'cEmail',
        'criar' => 'cEmail',
        'editarLayout' => 'cEmail',
        'salvarLayout' => 'cEmail',
        'preview' => 'cEmail',
    ],

    'Entradas' => [
        'index' => 'vEntrada',
        'gerenciar' => 'vEntrada',
        'importar' => 'cEntrada',
        'salvarManual' => 'cEntrada',
        'toggleCredita' => 'cEntrada',
        'pagamento' => 'cEntrada',
        'excluir' => 'dEntrada',
        'apuracao' => 'vEntrada',
        'apuracaoCsv' => 'vEntrada',
    ],

    'Formularios' => [
        'index' => 'cFormularioAtendimento',
        'adicionar' => 'cFormularioAtendimento',
        'editar' => 'cFormularioAtendimento',
        'salvar' => 'cFormularioAtendimento',
        'excluir' => 'cFormularioAtendimento',
        'duplicar' => 'cFormularioAtendimento',
        'porEtapa' => '*',  // sem checagem no método (fork)
        'salvarResposta' => '*',  // sem checagem no método (fork)
    ],

    'Inventarios' => [
        'index' => 'vProduto',
        'abrir' => 'eProduto',
        'contar' => 'vProduto',
        'salvar' => '*',  // sem checagem no método (fork)
        'cancelar' => '*',  // sem checagem no método (fork)
    ],

    'Localizacao' => [
        'mapa' => 'vTecnicoMapa',
        'tecnicos_ativos' => 'vTecnicoMapa',
        'trajeto' => '*',  // sem checagem no método (fork)
        'trajeto_dados' => 'vTecnicoMapa',
        'os_do_dia' => 'vTecnicoMapa',
        'exportar_trajeto' => 'vTecnicoMapa',
    ],

    'Margem' => [
        'index' => 'rFinanceiro',
        'salvarCustoHora' => 'cSistema',
    ],

    'Nfe' => [
        'index' => 'vNfe',
        'gerenciar' => 'vNfe',
        'configuracoes' => 'cNfe',
        'testarCertificado' => 'cNfe',
        'salvarCertificado' => 'cNfe',
        'emitirNfe' => 'eNfe',
        'emitirNfce' => 'eNfe',
        'emitirNfeOs' => 'eNfe',
        'emitirNfse' => 'eNfe',
        'substituirNfse' => 'eNfe',
        'previewOs' => 'eNfe',
        'modeloPreview' => 'eNfe',
        'xml' => 'vNfe',
        'danfe' => 'vNfe',
        'cancelar' => 'dNfe',
    ],

    'Notificacoes' => [
        'index' => ['cEmail', 'cSistema'],
        'evento' => ['cEmail', 'cSistema'],
        'salvarEvento' => 'cSistema',
        'alternar' => 'cSistema',
        'clonar' => 'cSistema',
        'excluir' => 'cSistema',
        'salvarEmail' => 'cSistema',
        'salvarWhatsapp' => 'cSistema',
        'salvarDespacho' => 'cSistema',
        'salvarLegado' => 'cSistema',
        'envios' => ['cEmail', 'cSistema'],
        'novo' => ['cEmail', 'cSistema'],
        'editar' => ['cEmail', 'cSistema'],
        'salvar' => 'cSistema',
        'criar' => 'cSistema',
        'salvarConfig' => 'cSistema',
        'autoCompleteCliente' => ['cEmail', 'cSistema'],
        'autoCompleteProjeto' => ['cEmail', 'cSistema'],
    ],

    'Obraequipe' => [
        'index' => 'vObras',
        'salvar' => 'cObraEquipe',
        'excluir' => 'cObraEquipe',
        'membros' => 'vObras',
        'salvarMembro' => 'cObraEquipe',
        'excluirMembro' => 'cObraEquipe',
        'alocar' => 'cObraEquipe',
        'desalocar' => 'cObraEquipe',
    ],

    'Obraetiquetas' => [
        'etiquetas' => '*',  // sem checagem no método (fork)
        'asbuiltPlanilha' => '*',  // sem checagem no método (fork)
    ],

    'Obraimportar' => [
        'modelo' => 'eObras',
        'previa' => 'eObras',
        'confirmar' => 'eObras',
    ],

    'Obramaterial' => [
        'buscarProduto' => '*',  // sem checagem no método (fork)
        'receber' => 'rObraMaterial',
        'entregar' => 'sObraMaterial',
        'foto' => '*',  // sem checagem no método (fork)
    ],

    'Obras' => [
        'index' => 'vObras',
        'painel' => 'vObras',
        'gerenciar' => 'vObras',
        'exportarCsv' => 'vObras',
        'adicionar' => 'cObras',
        'etapasPadraoTipo' => 'cObras',
        'editar' => 'eObras',
        'visualizar' => 'vObras',
        'vincularUsuario' => 'eObras',
        'desvincularUsuario' => 'eObras',
        'registrarExecucao' => '*',  // sem checagem no método (fork)
        'vincularOs' => 'eObras',
        'desvincularOs' => 'eObras',
        'consolidarPonto' => 'cObraRdo',
        'salvarApontamento' => 'cObraRdo',
        'excluirApontamento' => 'cObraRdo',
        'excluir' => 'dObras',
        'salvarEtapa' => 'eObraCronograma',
        'excluirEtapa' => 'eObraCronograma',
        'autoCompleteItem' => 'vObras',
        'previaConversaoOs' => 'cObras',
        'converterOs' => 'cObras',
        'salvarItemEtapa' => '*',  // sem checagem no método (fork)
        'excluirItemEtapa' => '*',  // sem checagem no método (fork)
        'gerarOsEtapa' => '*',  // sem checagem no método (fork)
        'gerarOsLote' => '*',  // sem checagem no método (fork)
        'gerarOsPontos' => '*',  // sem checagem no método (fork)
        'salvarPonto' => 'eObras',
        'fotoPonto' => '*',  // sem checagem no método (fork)
        'pontoDetalhes' => '*',  // sem checagem no método (fork)
        'repassarPontos' => 'eObras',
        'gerarPontos' => 'eObras',
        'excluirPonto' => 'eObras',
        'statusPonto' => '*',  // sem checagem no método (fork)
        'aplicarEtapasPadrao' => 'eObras',
        'asbuilt' => 'vObras',
        'salvarRdo' => 'cObraRdo',
        'fotoRdo' => '*',  // sem checagem no método (fork)
        'imprimirRdo' => 'vObras',
        'salvarMedicao' => 'cObraMedicao',
        'aprovarMedicao' => 'aObraMedicao',
        'previaMedicaoAction' => 'cObraMedicao',
        'faturarMedicao' => ['todas' => ['aLancamento', 'aObraMedicao']],
    ],

    'Painelgerencial' => [
        'index' => ['todas' => ['rOs', 'vDashboard']],
    ],

    'Pdv' => [
        'index' => 'aVenda',
        'abrirCaixa' => 'aVenda',
        'produtos' => 'aVenda',
        'clientes' => 'aVenda',
        'finalizar' => 'aVenda',
        'cupom' => 'vVenda',
    ],

    'Ponto' => [
        'index' => 'baterPonto',
        'descriptor' => 'baterPonto',
        'registrar' => 'baterPonto',
        'foto' => 'baterPonto',
        'comprovante' => 'vRh',
    ],

    'Provisionamento' => [
        'salvarRede' => 'eObras',
        'salvarNvr' => 'eObras',
        'testarNvr' => 'eObras',
        'iniciar' => 'eProvisionarCftv',
        'passo' => 'eProvisionarCftv',
        'repetir' => 'eProvisionarCftv',
        'cancelar' => '*',  // sem checagem no método (fork)
    ],

    'Relatorioatendimentos' => [
        'index' => 'vRelatorioAtendimentos',
        'listar' => 'vRelatorioAtendimentos',
        'estatisticas' => 'vRelatorioAtendimentos',
        'exportar' => 'vRelatorioAtendimentos',
        'visualizar' => 'vRelatorioAtendimentos',
    ],

    'Relatoriocobranca' => [
        'index' => 'rFinanceiro',
    ],

    'Relatorioos' => [
        'index' => 'rOs',
    ],

    'Relatorioprojetos' => [
        'index' => 'vObras',
    ],

    'Rh' => [
        'index' => 'vRh',
        'colaboradores' => 'vRh',
        'adicionarColaborador' => 'eRh',
        'editarColaborador' => 'eRh',
        'excluirColaborador' => 'eRh',
        'ficha' => 'vRh',
        'registrarPontoManual' => 'eRh',
        'salvarAusencia' => 'eRh',
        'desligarColaborador' => 'eRh',
        'reativarColaborador' => 'eRh',
        'fotoColaborador' => 'vRh',
        'biometria' => 'eRh',
        'salvarBiometria' => 'eRh',
        'unidades' => 'vRh',
        'salvarUnidade' => 'eRh',
        'excluirUnidade' => 'eRh',
        'jornadas' => 'vRh',
        'salvarJornada' => 'eRh',
        'excluirJornada' => 'eRh',
        'espelho' => 'vRh',
        'espelhoPdf' => 'vRh',
        'recalcular' => 'eRh',
        'lancamentos' => 'vRhFinanceiro',
        'salvarLancamento' => 'vRhFinanceiro',
        'aprovarLancamento' => ['aprovarRh', 'vRhFinanceiro'],
        'excluirLancamento' => 'vRhFinanceiro',
        'holerite' => 'vRhFinanceiro',
        'salvarHolerite' => 'vRhFinanceiro',
        'excluirHolerite' => 'vRhFinanceiro',
        'baixarHolerite' => 'vRhFinanceiro',
        'folha' => 'vRhFinanceiro',
        'folhaPdf' => 'vRhFinanceiro',
        'holeritePdf' => 'vRhFinanceiro',
        'liberarHolerite' => 'vRhFinanceiro',
        'descontosClt' => 'eRh',
        'fichaCadastralPdf' => 'vRh',
        'crachaPdf' => 'vRh',
        'ajustarPonto' => 'eRh',
        'editarBatida' => 'eRh',
        'excluirBatida' => 'eRh',
        'ocorrencias' => 'vRh',
        'analisarOcorrencia' => 'aprovarRh',
        'ausencias' => 'vRh',
        'analisarAusencia' => 'aprovarRh',
        'anexo' => 'vRh',
    ],

    'Sla' => [
        'index' => 'vOs',
    ],

    'Tecnico' => [
        'index' => 'vTecnicoDashboard',
        'os' => 'vTecnicoOS',
        'projetos' => 'vTecnicoDashboard',
        'projeto' => 'vTecnicoDashboard',
        'fila' => 'vTecnicoDashboard',
        'meu_relatorio' => 'vTecnicoDashboard',
        'perfil' => 'vTecnicoDashboard',
        'salvar_perfil' => 'vTecnicoDashboard',
        'salvar_registro_projeto' => 'vTecnicoDashboard',
        'ponto_status' => 'vTecnicoDashboard',
        'assumir_ponto' => 'vTecnicoDashboard',
        'repassar_ponto' => 'vTecnicoDashboard',
        'visualizar' => 'vTecnicoDashboard',
        'imprimir' => 'vTecnicoDashboard',
        'iniciar_atendimento' => 'eTecnicoCheckin',
        'finalizar_atendimento' => 'eTecnicoCheckout',
        'registrar_localizacao' => 'vTecnicoDashboard',
        'registrar_posicao' => 'vTecnicoDashboard',
        'a_caminho' => 'vTecnicoDashboard',
        'nao_realizado' => 'eTecnicoNaoRealizado',
        'nao_realizadas' => 'vTecnicoDashboard',
        'reagendar_atividade' => 'vTecnicoDashboard',
        'reabrir_atividade' => 'vTecnicoDashboard',
        'motivos_nao_realizado' => 'vTecnicoDashboard',
        'salvar_motivo_nao_realizado' => 'vTecnicoDashboard',
        'remover_motivo_nao_realizado' => 'vTecnicoDashboard',
        'reativar_motivo_nao_realizado' => 'vTecnicoDashboard',
        'api_listar_os' => 'vTecnicoDashboard',
        'api_os_detalhes' => 'vTecnicoDashboard',
        'nova_atividade' => 'vTecnicoDashboard',
        'adicionar_observacao' => 'vTecnicoDashboard',
        'listar_observacoes' => 'vTecnicoDashboard',
        'salvar_atividade' => 'vTecnicoDashboard',
        'buscar_clientes' => 'vTecnicoDashboard',
        'buscar_servicos' => 'vTecnicoDashboard',
        'buscar_produtos' => 'vTecnicoDashboard',
        'assinatura_solicitante' => 'vTecnicoDashboard',
        'salvar_assinatura_solicitante' => 'vTecnicoDashboard',
        'gerar_link_solicitante' => 'vTecnicoDashboard',
        'enviar_link_solicitante_email' => 'vTecnicoDashboard',
    ],

    'Tributacao' => [
        'tabelas' => 'cNfe',
        'sugerir' => 'eServico',
        'importarOficiais' => 'cNfe',
        'central' => 'cNfe',
        'verificar' => '*',  // sem checagem no método (fork)
        'simulador' => 'cNfe',
    ],

    'Whatsapp' => [
        'grupos' => 'cSistema',
        'testar' => 'cSistema',
        'enviarOs' => 'vOs',
        'enviarCobranca' => 'vCobranca',
        'enviarLinkAprovacao' => 'vOs',
        'enviarLinkAceite' => 'vOs',
    ],

    'Whatsapptemplates' => [
        'index' => 'cSistema',
        'novo' => 'cSistema',
        'criar' => 'cSistema',
        'excluir' => 'cSistema',
        'editar' => 'cSistema',
        'salvar' => 'cSistema',
    ],

    // Relatório de violações do CSP (relatorio) e o receptor do navegador (report).
    // O controller estende CI_Controller e não passa por este mapa: a entrada
    // só documenta que as duas rotas são abertas.
    'Csp' => [
        'relatorio' => '*',
        'report' => '*',
    ],
];
