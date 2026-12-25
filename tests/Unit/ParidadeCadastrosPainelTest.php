<?php

if (! function_exists('site_url')) {
    function site_url($uri = '')
    {
        return 'http://mapos.test/index.php/' . ltrim((string) $uri, '/');
    }
}

/**
 * Paridade com o fork (painel, minha conta, usuários, permissões, clientes,
 * garantias, emitente e 2FA): cada bloco que o fork mostrava e a v5 tinha
 * perdido volta no design system v5. Os testes renderizam as views com dados
 * de exemplo (e HTML malicioso) e conferem o conteúdo e o escape.
 */
final class ParidadeCadastrosPainelTest extends MaposTestCase
{
    private const XSS = '<script>alert(1)</script>';

    /** Renderiza uma view com um contexto parecido com o do CodeIgniter ($this->load, $this->security). */
    private function renderizar(string $view, array $variaveis): string
    {
        $contexto = new class() {
            public object $security;

            public object $load;

            public function __construct()
            {
                $this->security = new class() {
                    public function get_csrf_token_name()
                    {
                        return 'MAPOS_TOKEN';
                    }

                    public function get_csrf_hash()
                    {
                        return 'hash-csrf';
                    }
                };
                $this->load = new class() {
                    /** @var array<string, mixed> */
                    public array $vars = [];

                    public function view(string $nome, array $dados = [], bool $retornar = false): string
                    {
                        extract(array_merge($this->vars, $dados));
                        ob_start();
                        include APPPATH . 'views/' . $nome . '.php';
                        $html = (string) ob_get_clean();
                        if ($retornar) {
                            return $html;
                        }
                        echo $html;

                        return '';
                    }
                };
            }

            public function mostrar(string $__caminho, array $__variaveis): string
            {
                $this->load->vars = $__variaveis;

                return (function () use ($__caminho, $__variaveis) {
                    extract($__variaveis);
                    ob_start();

                    try {
                        include $__caminho;
                    } catch (Throwable $erro) {
                        ob_end_clean();

                        throw $erro;
                    }

                    return (string) ob_get_clean();
                })();
            }
        };

        return $contexto->mostrar(APPPATH . 'views/' . $view . '.php', $variaveis);
    }

    // --- Painel ---------------------------------------------------------

    private function painel(array $mudancas = []): string
    {
        require_once APPPATH . 'helpers/painel_inicio_helper.php';
        $contagens = ['Aberto' => 2, 'Em Andamento' => 1, 'Finalizado' => 4];

        return $this->renderizar('mapos/painel', $mudancas + [
            'hoje' => '2026-10-09',
            'pode' => ['os' => true, 'vendas' => false, 'lancamentos' => true, 'balanco' => false, 'produtos' => true],
            'mes' => ['receitas' => 500.0, 'despesas' => 200.0, 'saldo' => 300.0],
            'lancamentos_lista' => [],
            'estoque_lista' => [(object) ['idProdutos' => 3, 'descricao' => 'Cabo ' . self::XSS, 'estoque' => 1, 'estoqueMinimo' => 5]],
            'os_por_status' => ['Aberto' => 2],
            'os_grafico' => painelOsPorStatus(['Aberto' => 2]),
            'os_mes' => 'atual',
            'os_abas_contagem' => ['Aberto' => 2],
            'os_status_ativo' => 'pendentes',
            'os_lista' => [],
            'acoes_os' => ['ver' => true, 'editar' => true, 'imprimir' => true],
            'pi_nome' => 'Ana ' . self::XSS,
            'pi_iniciais' => 'AN',
            'pi_central' => true,
            'pi_rota_agenda' => 'os/atribuir',
            'pi_status' => Painel_inicio::resumoStatus($contagens),
            'pi_status_pontos' => Painel_inicio::pontosStatus($contagens),
            'pi_em_aberto' => Painel_inicio::totalEmAberto($contagens),
            'pi_agenda' => ['atrasadas' => 3, 'hoje' => 1],
            'pi_movimento' => ['os' => 2, 'vendas' => 5],
            'pi_serie' => Painel_inicio::serieDias([['dia' => '2026-10-09', 'os' => 2, 'vendas' => 1]], '2026-10-09'),
            'pi_os' => [
                (object) ['idOs' => 11, 'status' => 'Aberto', 'dataInicial' => '2026-10-01', 'dataFinal' => date('Y-m-d', strtotime('-3 days')), 'nomeCliente' => 'Cli ' . self::XSS, 'celular' => '(92) 99215-0107', 'telefone' => '', 'tecnico_responsavel' => 5, 'nome_tecnico' => 'Téc ' . self::XSS],
                (object) ['idOs' => 12, 'status' => 'Em Andamento', 'dataInicial' => '2026-10-02', 'dataFinal' => null, 'nomeCliente' => 'Sem fone', 'celular' => '', 'telefone' => '', 'tecnico_responsavel' => null, 'nome_tecnico' => null],
            ],
            'pi_pendentes' => ['receita_vencida' => 150.5, 'receita_avencer' => 20.0, 'despesa_vencida' => 30.0, 'despesa_avencer' => 0.0, 'itens' => 4],
            'pi_cobrar' => [(object) ['idLancamentos' => 1, 'tipo' => 'receita', 'descricao' => 'Boleto ' . self::XSS, 'cliente_fornecedor' => 'Fulano', 'data_vencimento' => '2026-10-01', 'valor' => 100, 'desconto' => 0, 'tipo_desconto' => 'real']],
            'pi_mes' => ['receita' => 500.0, 'despesa' => 200.0, 'liquido' => 300.0],
            'pi_estoque' => ['total' => 7, 'itens' => [(object) ['idProdutos' => 3, 'descricao' => 'Cabo ' . self::XSS, 'estoque' => 1, 'estoqueMinimo' => 5]]],
            'pi_vendas_mes' => ['quantidade' => 9, 'total' => 1234.5],
            'pi_atalhos' => [['href' => 'http://mapos.test/index.php/os/adicionar', 'icon' => 'file', 'label' => 'Nova OS']],
        ]);
    }

    public function testPainelMostraOTecnicoResponsavelNasOsQuePedemAtencao(): void
    {
        $html = $this->painel();

        $this->assertStringContainsString('Precisa de você', $html);
        $this->assertStringContainsString('OS #11', $html);
        $this->assertStringContainsString('Téc &lt;script&gt;', $html, 'Nome do técnico, escapado.');
        $this->assertStringContainsString('Sem técnico', $html, 'OS sem técnico responsável.');
        $this->assertStringContainsString('https://wa.me/5592992150107', $html, 'WhatsApp do cliente (celular com DDD).');
        $this->assertStringContainsString('Atrasado 3 dias', $html, 'Prazo da OS vencida.');
        $this->assertStringNotContainsString(self::XSS, $html);
        $this->assertStringNotContainsString('bx-', $html);
        $this->assertStringNotContainsString(' style=', $html);
    }

    public function testPainelTrazSaudacaoIndicadoresSituacaoCobrancaMovimentoEstoqueEAtalhos(): void
    {
        $html = $this->painel();

        $this->assertMatchesRegularExpression('/(Bom dia|Boa tarde|Boa noite), Ana &lt;script&gt;/', $html);
        $this->assertStringContainsString('Central de atendimento', $html);
        foreach (['OS em aberto', 'Atrasadas', 'Para hoje', 'Orçamentos', 'A receber vencido', 'A pagar vencido'] as $indicador) {
            $this->assertStringContainsString($indicador, $html, $indicador);
        }
        $this->assertStringContainsString('os/atribuir?aba=atrasados', $html);
        $this->assertStringContainsString('3 ', $html);
        $this->assertStringContainsString('Situação das OS', $html);
        $this->assertStringContainsString('os/gerenciar?status=Aberto', $html);
        $this->assertStringContainsString('Cobrança atrasada', $html);
        $this->assertStringContainsString('R$ 150,50', $html);
        $this->assertStringContainsString('Movimento dos últimos 14 dias', $html);
        $this->assertStringContainsString('2 OS e 5 vendas registradas hoje.', $html);
        $this->assertStringContainsString('Repor estoque', $html);
        $this->assertStringContainsString('Ver os 7 produtos abaixo do mínimo', $html);
        $this->assertStringContainsString('Atalhos', $html);
        $this->assertStringContainsString('Nova OS', $html);
        $this->assertStringContainsString('gsvg', $html, 'Gráficos SVG do fork.');
        $this->assertStringContainsString('grafico-svg.js', $html);
        $this->assertStringNotContainsString(self::XSS, $html);
    }

    public function testPainelSemPermissaoNaoMostraOsBlocosDoResumo(): void
    {
        $html = $this->painel([
            'pode' => ['os' => false, 'vendas' => false, 'lancamentos' => false, 'balanco' => false, 'produtos' => false],
            'pi_os' => [], 'pi_status' => [], 'pi_status_pontos' => [], 'pi_serie' => [],
            'pi_pendentes' => null, 'pi_cobrar' => [], 'pi_mes' => null, 'pi_estoque' => null, 'pi_vendas_mes' => null,
            'pi_atalhos' => [], 'pi_central' => false,
        ]);

        foreach (['Precisa de você', 'Cobrança atrasada', 'Repor estoque', 'Resultado do mês', 'Central de atendimento', 'Atalhos'] as $bloco) {
            $this->assertStringNotContainsString($bloco, $html, $bloco);
        }
        $this->assertStringContainsString('Bem-vindo ao Map-OS', $html);
    }

    public function testBalancoDoAnoTemTabelaVisivelComOsValoresSensiveis(): void
    {
        $html = $this->painel([
            'pode' => ['os' => false, 'vendas' => false, 'lancamentos' => false, 'balanco' => true, 'produtos' => false],
            'ano' => 2026,
            'anos' => [2026, 2025],
            'balanco' => painelBalanco([['mes' => '2026-10', 'tipo' => 'receita', 'total' => 100]], 2026),
            'pi_os' => [], 'pi_status' => [], 'pi_status_pontos' => [], 'pi_serie' => [],
        ]);

        $this->assertStringContainsString('Ver como tabela', $html);
        $this->assertStringContainsString('data-painel-balanco-tabela', $html);
        $this->assertStringContainsString('data-valor-sensivel', $html);
    }

    // --- Minha conta ----------------------------------------------------

    private function conta(array $mudancas = []): string
    {
        return $this->renderizar('mapos/minhaConta', $mudancas + [
            'usuario' => (object) ['nome' => 'Ramon', 'email' => 'r@x.com', 'telefone' => '(92) 3000-0000', 'celular' => '(92) 99999-0000', 'permissao' => 'Administrador', 'dataExpiracao' => null],
            'avatar' => 'http://mapos.test/assets/userImage/a.png',
            'tem_foto' => true,
            'pode_foto' => true,
            'dois_fatores_ativo' => true,
            'codigos_restantes' => 2,
            'erros' => [],
        ]);
    }

    public function testMinhaContaTrazCelular2faCodigosAparenciaEMedidorDaSenha(): void
    {
        $html = $this->conta();

        $this->assertStringContainsString('(92) 99999-0000', $html, 'Celular.');
        $this->assertStringContainsString('Verificação em duas etapas', $html);
        $this->assertStringContainsString('Ativa', $html);
        $this->assertStringContainsString('Códigos de recuperação restantes', $html);
        $this->assertStringContainsString('Restam poucos códigos de recuperação', $html);
        $this->assertSame(4, substr_count($html, 'data-tema-escolher='), 'Claro, escuro, preto e como o sistema.');
        $this->assertSame(count(temaCoresRotulos()), substr_count($html, 'data-tema-cor-escolher='));
        $this->assertStringContainsString('data-module="usuarios/forca-senha"', $html);
        $this->assertStringContainsString('data-forca-barra', $html);
        $this->assertStringContainsString('data-mostrar-senha="campo-oldSenha"', $html);
        $this->assertStringContainsString('data-mostrar-senha="campo-novaSenha"', $html);
        $this->assertSame(0, preg_match('/<script(?![^>]*\bsrc=)[^>]*>/', $html), 'Nenhum script inline.');
    }

    public function testMinhaContaComDoisFatoresDesativadoNaoMostraCodigos(): void
    {
        $html = $this->conta(['dois_fatores_ativo' => false, 'codigos_restantes' => 0]);

        $this->assertStringContainsString('Desativada', $html);
        $this->assertStringNotContainsString('Códigos de recuperação restantes', $html);
    }

    // --- Usuários e permissões -----------------------------------------

    public function testFormularioDeUsuarioMostraCadastroCodigosDoDoisFatoresEMedidorDaSenha(): void
    {
        $usuario = (object) ['idUsuarios' => 7, 'nome' => 'Bia', 'email' => 'b@x', 'ultimo_acesso' => null, 'dataCadastro' => '2026-03-05', 'senha_forca' => 2, 'senha_temporaria' => 0];
        $html = $this->renderizar('usuarios/formulario', [
            'usuario' => $usuario,
            'valores' => usuarioValoresDoFormulario(null, (object) ['nome' => 'Bia', 'situacao' => 1, 'permissoes_id' => 2]),
            'erros' => [],
            'grupos' => ['2' => 'Vendas'],
            'protegido' => false,
            'dois_fatores_ativo' => true,
            'codigos_restantes' => 1,
            'bloqueio_segundos' => 0,
        ]);

        $this->assertStringContainsString('Cadastrado em', $html);
        $this->assertStringContainsString('05/03/2026', $html);
        $this->assertStringContainsString('Códigos de recuperação restantes', $html);
        $this->assertStringContainsString('Restam poucos códigos', $html);
        $this->assertStringContainsString('data-module="usuarios/forca-senha"', $html);
        $this->assertStringContainsString('data-forca-senha', $html);
    }

    public function testListaDeUsuariosMarcaVoceEOferecePerfis(): void
    {
        $linhas = [(object) ['idUsuarios' => 7, 'nome' => 'Bia', 'email' => 'b@x', 'telefone' => '2', 'permissao' => 'Vendas', 'permissao_situacao' => 1, 'situacao' => 1, 'dataExpiracao' => null]];
        $base = ['results' => $linhas, 'filtros' => [], 'perfis' => [], 'total' => 1, 'logado' => 7, 'hoje' => '2026-10-09', 'paginacao' => paginacaoProps(['base_url' => 'u', 'total_rows' => 1, 'per_page' => 10, 'offset' => 0])];

        $html = $this->renderizar('usuarios/usuarios', $base + ['pode_perfis' => true]);
        $this->assertStringContainsString('você', $html);
        $this->assertStringContainsString('href="http://mapos.test/index.php/permissoes"', $html);
        $this->assertStringContainsString('Quem acessa o sistema', $html);

        $semPermissao = $this->renderizar('usuarios/usuarios', $base + ['pode_perfis' => false]);
        $this->assertStringNotContainsString('href="http://mapos.test/index.php/permissoes"', $semPermissao);

        $vazio = $this->renderizar('usuarios/usuarios', ['results' => [], 'total' => 0] + $base);
        $this->assertStringContainsString('Nenhum usuário cadastrado', $vazio, 'Sem filtro: ainda não há ninguém.');
        $filtrado = $this->renderizar('usuarios/usuarios', ['results' => [], 'total' => 0, 'filtros' => ['pesquisa' => 'x']] + $base);
        $this->assertStringContainsString('Nenhum usuário para este filtro', $filtrado);
    }

    public function testPermissoesMostraTotalDeChavesLiberadasEOUsoDoGrupo(): void
    {
        $html = $this->renderizar('permissoes/permissoes', [
            'grupo_logado' => 9,
            'results' => [
                (object) ['idPermissao' => 1, 'nome' => 'Admin', 'data' => '2026-01-01', 'situacao' => 1, 'usuarios' => 1, 'liberadas' => 50, 'total_chaves' => 200],
                (object) ['idPermissao' => 3, 'nome' => 'Antigo ' . self::XSS, 'data' => '2026-01-01', 'situacao' => 0, 'usuarios' => 0, 'liberadas' => 0, 'total_chaves' => 200],
            ],
        ]);

        $this->assertStringContainsString('Permissões liberadas', $html);
        $this->assertStringContainsString('50 de 200 (25%)', $html);
        $this->assertStringContainsString('0 de 200 (0%)', $html);
        $this->assertStringContainsString('usuarios?perfil=1', $html, 'Usuários do grupo levam à lista filtrada.');
        $this->assertStringContainsString('admin', $html);
        $this->assertStringContainsString('nenhum', $html);
        $this->assertStringContainsString('permissoes/reativar', $html, 'Grupo inativo pode ser reativado.');
        $this->assertStringContainsString('form="form-reativar-grupo-3"', $html);
        $this->assertStringContainsString('Ver usuários', $html);
        $this->assertStringNotContainsString(self::XSS, $html);
    }

    public function testPermissoesNoControllerCalculaAsChavesLiberadasDoGrupo(): void
    {
        $this->assertGreaterThan(50, count(permissoesCodigos()));
        $gravado = json_encode(['vCliente' => 1, 'aCliente' => '1', 'eCliente' => 0, 'chaveQueNaoExiste' => 1], JSON_THROW_ON_ERROR);
        $this->assertSame(['vCliente', 'aCliente'], permissoesMarcadas($gravado));
        $this->assertSame([], permissoesMarcadas(null));
    }

    // --- Clientes, garantias, emitente e 2FA --------------------------

    public function testListaDeClientesMostraAPessoaDeContato(): void
    {
        $html = $this->renderizar('clientes/clientes', [
            'results' => [(object) ['idClientes' => 4, 'nomeCliente' => 'Acme', 'contato' => 'Joana ' . self::XSS, 'documento' => '1', 'telefone' => '1', 'celular' => '', 'email' => 'a@x', 'fornecedor' => 0]],
            'filtros' => [], 'total' => 1, 'pode' => ['adicionar' => true, 'editar' => true, 'excluir' => true],
            'paginacao' => paginacaoProps(['base_url' => 'c', 'total_rows' => 1, 'per_page' => 10, 'offset' => 0]),
        ]);

        $this->assertStringContainsString('Contato: Joana &lt;script&gt;', $html);
        $this->assertStringNotContainsString(self::XSS, $html);
    }

    public function testFichaDoClienteMostraODefeitoDasOs(): void
    {
        $html = $this->renderizar('clientes/visualizar', [
            'cliente' => (object) ['idClientes' => 4, 'nomeCliente' => 'Acme', 'documento' => '1', 'fornecedor' => 0, 'email' => '', 'dataCadastro' => '2026-01-02', 'contato' => '', 'telefone' => '', 'celular' => '', 'rua' => '', 'numero' => '', 'complemento' => '', 'bairro' => '', 'cidade' => '', 'estado' => '', 'cep' => ''],
            'aba' => 'os', 'total_os' => 1, 'total_vendas' => 0, 'vendas' => [],
            'os' => [(object) ['idOs' => 8, 'status' => 'Aberto', 'dataInicial' => '2026-02-01', 'dataFinal' => null, 'descricaoProduto' => 'Notebook', 'defeito' => 'Não liga ' . self::XSS]],
            'pode' => ['excluir' => false, 'ver_os' => true, 'editar_os' => true, 'ver_venda' => false, 'editar_venda' => false],
            'paginacao' => paginacaoProps(['base_url' => 'c', 'total_rows' => 1, 'per_page' => 10, 'offset' => 0]),
        ]);

        $this->assertStringContainsString('Defeito', $html);
        $this->assertStringContainsString('Não liga', $html);
        $this->assertStringNotContainsString(self::XSS, $html);
    }

    public function testFichaDaGarantiaTrazOEmitenteEAEmissao(): void
    {
        $termo = (object) ['idGarantias' => 2, 'refGarantia' => '90 dias', 'dataGarantia' => '2026-03-01', 'nome' => 'Resp', 'telefone' => '1', 'email' => 'r@x', 'textoGarantia' => 'Texto'];
        $comEmitente = $this->renderizar('garantias/visualizar', [
            'result' => $termo,
            'pode' => ['editar' => true, 'excluir' => true],
            'emitente' => (object) ['nome' => 'Loja ' . self::XSS, 'cnpj' => '00.000.000/0001-00', 'rua' => 'Rua A', 'numero' => '1', 'bairro' => 'Centro', 'cidade' => 'Manaus', 'uf' => 'AM', 'email' => 'l@x', 'telefone' => '3000', 'url_logo' => ''],
        ]);
        $this->assertStringContainsString('Loja &lt;script&gt;', $comEmitente);
        $this->assertStringContainsString('Rua A, nº:1, Centro - Manaus - AM', $comEmitente);
        $this->assertStringContainsString('Emissão', $comEmitente);
        $this->assertStringNotContainsString(self::XSS, $comEmitente);

        $semEmitente = $this->renderizar('garantias/visualizar', ['result' => $termo, 'pode' => ['editar' => true, 'excluir' => true], 'emitente' => null]);
        $this->assertStringContainsString('Você precisa configurar os dados do emitente.', $semEmitente);
        $this->assertStringContainsString('mapos/emitente', $semEmitente);
    }

    public function testFormularioDeGarantiaMostraDataEResponsavel(): void
    {
        $html = $this->renderizar('garantias/formulario', [
            'garantia' => null,
            'valores' => ['refGarantia' => '', 'textoGarantia' => ''],
            'erros' => [],
            'data_termo' => '17/12/2026',
            'responsavel' => 'Ana ' . self::XSS,
        ]);

        $this->assertStringContainsString('17/12/2026', $html);
        $this->assertStringContainsString('Responsável', $html);
        $this->assertStringContainsString('Ana &lt;script&gt;', $html);
        $this->assertStringNotContainsString(self::XSS, $html);
    }

    public function testEmitenteTemResumoEBuscaDeCnpj(): void
    {
        $html = $this->renderizar('mapos/emitente', [
            'emitente' => (object) ['id' => 1, 'url_logo' => ''],
            'valores' => ['nome' => 'Loja ' . self::XSS, 'nome_fantasia' => '', 'cnpj' => '00.000.000/0001-00', 'estado' => 'AM', 'cep' => '', 'rua' => '', 'numero' => '', 'complemento' => '', 'bairro' => '', 'cidade' => '', 'telefone' => '', 'email' => '', 'ie' => '', 'inscricao_municipal' => ''],
            'erros' => [],
            'checklist' => [],
            'resumoChecklist' => ['prontos' => 2, 'total' => 5],
            'configFiscalExiste' => false,
        ]);

        $this->assertStringContainsString('data-emitente-resumo', $html);
        $this->assertStringContainsString('2/5', $html);
        $this->assertStringContainsString('Não enviada', $html);
        $this->assertStringContainsString('data-buscar-cnpj-emitente', $html);
        $this->assertStringContainsString('data-module="usuarios/emitente"', $html);
        $this->assertStringNotContainsString(self::XSS, $html);
    }

    public function testDoisFatoresOferecaGerarOutraChaveEImprimirOsCodigos(): void
    {
        $base = ['ativo' => false, 'exigido' => false, 'restantes' => 0, 'erros' => [], 'qr' => 'data:image/png;base64,AAAA', 'segredo' => 'ABCD EFGH'];

        $ativacao = $this->renderizar('mapos/doisFatores', $base + ['codigos' => null]);
        $this->assertStringContainsString('Gerar outra chave', $ativacao);
        $this->assertStringContainsString('mapos/doisFatores?novo=1', $ativacao);

        $codigos = $this->renderizar('mapos/doisFatores', ['ativo' => true, 'codigos' => ['aaaa-bbbb', 'cccc-dddd'], 'qr' => null, 'segredo' => null] + $base);
        $this->assertStringContainsString('aaaa-bbbb', $codigos);
        $this->assertStringContainsString('data-acao="imprimir"', $codigos);
        $this->assertStringContainsString('Já guardei', $codigos);
    }

    public function testPesquisaMostraODefeitoDasOs(): void
    {
        $html = $this->renderizar('mapos/pesquisa', [
            'termo' => 'note',
            'clientes' => [], 'produtos' => [], 'servicos' => [],
            'os' => [(object) ['idOs' => 5, 'status' => 'Aberto', 'descricaoProduto' => 'Notebook', 'defeito' => 'Tela quebrada', 'dataInicial' => '2026-01-01', 'nomeCliente' => 'Acme']],
            'pode' => ['clientes' => true, 'os' => true, 'produtos' => true, 'servicos' => true, 'editar_cliente' => false, 'editar_os' => true, 'editar_produto' => false, 'editar_servico' => false],
        ]);

        $this->assertStringContainsString('Defeito', $html);
        $this->assertStringContainsString('Tela quebrada', $html);
    }
}
