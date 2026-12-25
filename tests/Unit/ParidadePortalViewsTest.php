<?php

require_once APPPATH . 'helpers/conecte_helper.php';

if (! function_exists('base_url')) {
    function base_url($uri = '')
    {
        return 'http://mapos.test/' . ltrim((string) $uri, '/');
    }
}

if (! function_exists('site_url')) {
    function site_url($uri = '')
    {
        return 'http://mapos.test/index.php/' . ltrim((string) $uri, '/');
    }
}

/**
 * Paridade do portal do cliente com o fork: renderiza as views com dados de
 * exemplo (inclusive HTML malicioso) e confere o que o fork mostrava e a v5
 * tinha perdido (texto da garantia, atendimento, emitente, gateway da
 * cobrança, colunas das listas e o fechamento da impressão).
 */
final class ParidadePortalViewsTest extends MaposTestCase
{
    private const XSS = '<img src=x onerror=alert(1)>';

    private function renderizar(string $view, array $variaveis): string
    {
        $carregador = new class($variaveis) {
            public object $load;

            public object $security;

            public object $config;

            public function __construct(private array $variaveis)
            {
                $this->load = $this;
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
                $this->config = new class() {
                    public function item($nome)
                    {
                        return ['app_name' => 'Map-OS'][$nome] ?? null;
                    }
                };
            }

            public function helper($nome): void
            {
                // Os helpers do teste já estão carregados pelo bootstrap.
            }

            public function view(string $nome, array $mais = [], bool $retornar = false)
            {
                $this->variaveis = array_merge($this->variaveis, $mais);
                $arquivo = APPPATH . 'views' . DIRECTORY_SEPARATOR . $nome . '.php';
                $html = (function () use ($arquivo) {
                    extract($this->variaveis);
                    ob_start();

                    try {
                        include $arquivo;
                    } catch (Throwable $erro) {
                        ob_end_clean();

                        throw $erro;
                    }

                    return (string) ob_get_clean();
                })();

                if ($retornar) {
                    return $html;
                }

                echo $html;
            }
        };

        return $carregador->view($view, [], true);
    }

    private function emitente(): object
    {
        return (object) ['nome' => 'Assistência ' . self::XSS, 'nome_fantasia' => '', 'cnpj' => '12.345.678/0001-90', 'ie' => '', 'inscricao_municipal' => '',
            'rua' => 'Rua A', 'numero' => '10', 'bairro' => 'Centro', 'cidade' => 'Lins', 'uf' => 'SP', 'cep' => '16400-000', 'complemento' => '',
            'telefone' => '(14) 3333-4444', 'email' => 'contato@assistencia.test', 'url_logo' => 'http://mapos.test/assets/img/logo.png'];
    }

    private function osBase(array $extra = []): object
    {
        return (object) ($extra + ['idOs' => 7, 'status' => 'Finalizado', 'dataInicial' => '2026-10-01', 'dataFinal' => '2026-10-10', 'garantia' => '30', 'nome' => 'Técnico',
            'descricaoProduto' => 'Celular', 'defeito' => '', 'observacoes' => '', 'laudoTecnico' => '', 'garantias_id' => 3, 'textoGarantia' => '<p>Garantia de 30 dias para o reparo.</p>' . self::XSS]);
    }

    private function dadosDaOs(array $extra = []): array
    {
        return $extra + [
            'os' => $this->osBase(),
            'totais' => ['produtos' => 0.0, 'servicos' => 0.0, 'bruto' => 0.0, 'desconto' => 0.0, 'total' => 0.0, 'tipo' => null, 'informado' => 0.0, 'descontoItens' => 0.0],
            'produtos' => [], 'servicos' => [], 'anexos' => [], 'pode' => ['editar' => false], 'garantia_ate' => '2026-11-09', 'pix' => null,
        ];
    }

    public function testOsDoClienteMostraOTermoDeGarantiaEOEmitente(): void
    {
        $html = $this->renderizar('conecte/visualizar_os', $this->dadosDaOs(['emitente' => $this->emitente()]));

        $this->assertStringContainsString('Termo de garantia', $html);
        $this->assertStringContainsString('Garantia de 30 dias para o reparo.', $html);
        $this->assertStringNotContainsString(self::XSS, $html);
        $this->assertStringContainsString('Assistência &lt;img', $html, 'O nome da empresa é escapado.');
        $this->assertStringContainsString('CNPJ: 12.345.678/0001-90', $html);
        $this->assertStringContainsString('Rua A', $html);
        $this->assertStringContainsString('contato@assistencia.test', $html);
        $this->assertStringContainsString('(14) 3333-4444', $html);
        $this->assertStringContainsString('assets/img/logo.png', $html);
    }

    public function testOsSemGarantiaCadastradaNaoMostraOTermo(): void
    {
        $os = $this->osBase(['garantias_id' => null, 'textoGarantia' => null]);
        $html = $this->renderizar('conecte/visualizar_os', $this->dadosDaOs(['os' => $os]));

        $this->assertStringNotContainsString('Termo de garantia', $html);
        $this->assertStringNotContainsString('secao-emitente', $html, 'Sem emitente configurado, sem o bloco.');
    }

    private function atendimento(): array
    {
        $assinatura = (object) ['idAssinatura' => 15, 'assinatura' => 'data', 'nome_assinante' => 'Maria ' . self::XSS, 'data_assinatura' => '2026-10-10 15:30:00'];

        return [
            'tem' => true,
            'checkins' => [
                (object) ['nome_tecnico' => 'João', 'data_entrada' => '2026-10-10 09:00:00', 'data_saida' => '2026-10-10 10:30:00', 'observacao_entrada' => 'Chegou ' . self::XSS, 'observacao_saida' => 'Trocou a tela'],
                (object) ['nome_tecnico' => 'Ana', 'data_entrada' => '2026-10-11 09:00:00', 'data_saida' => null, 'observacao_entrada' => '', 'observacao_saida' => ''],
            ],
            'assinaturas' => ['tecnico_entrada' => $assinatura, 'cliente_saida' => $assinatura, 'tecnico_saida' => (object) ['idAssinatura' => 16, 'assinatura' => '']],
            'fotosPorEtapa' => [
                'entrada' => [(object) ['idFoto' => 21, 'imagem_base64' => 'x', 'url' => '', 'descricao' => 'Tela trincada']],
                'durante' => [],
                'saida' => [(object) ['idFoto' => 22, 'imagem_base64' => '', 'url' => 'http://mapos.test/f.jpg', 'descricao' => '']],
            ],
            'respostasPorEtapa' => ['iniciar' => [(object) ['formulario_nome' => 'Checklist de entrada', 'itens' => [(object) ['label' => 'Liga?', 'valor' => 'Não ' . self::XSS], (object) ['label' => 'Senha', 'valor' => '']]]]],
        ];
    }

    public function testAtendimentoDoTecnicoTemCheckinsFormulariosAssinaturasEFotos(): void
    {
        $html = $this->renderizar('conecte/visualizar_os', $this->dadosDaOs(['atendimento' => $this->atendimento()]));

        $this->assertStringContainsString('id="atendimento-tecnico"', $html);
        $this->assertStringContainsString('href="#atendimento-tecnico"', $html, 'Atalho no alto da OS.');
        $this->assertSame(2, substr_count($html, 'mine/relatorioAtendimento/7'), 'Visualizar atendimento no alto e Relatório na seção.');
        foreach (['Histórico de atendimento', 'João', 'Ana', 'Finalizado', 'Em andamento', '1h 30min', 'Trocou a tela', 'Checklist de entrada', 'Liga?', 'Ao iniciar o atendimento',
            'Técnico, entrada', 'Cliente, saída', 'Fotos de entrada', 'Fotos de saída', 'Tela trincada'] as $texto) {
            $this->assertStringContainsString($texto, $html, $texto);
        }
        $this->assertStringContainsString('mine/assinaturaAtendimento/15', $html);
        $this->assertStringNotContainsString('mine/assinaturaAtendimento/16', $html, 'Assinatura sem imagem não aparece.');
        $this->assertStringContainsString('mine/fotoAtendimento/21', $html);
        $this->assertStringContainsString('http://mapos.test/f.jpg', $html);
        $this->assertStringNotContainsString('Fotos durante o atendimento', $html, 'Etapa vazia não aparece.');
        $this->assertStringNotContainsString(self::XSS, $html);
        $this->assertMatchesRegularExpression('/>\s*1\s*</', $html, 'Numeração dos check-ins.');
    }

    public function testAtendimentoSemCheckinDizQueNaoHaRegistro(): void
    {
        $atendimento = ['tem' => true, 'checkins' => [], 'assinaturas' => [], 'fotosPorEtapa' => ['entrada' => [], 'durante' => [], 'saida' => [(object) ['idFoto' => 1, 'imagem_base64' => 'x', 'url' => '', 'descricao' => '']]], 'respostasPorEtapa' => []];
        $html = $this->renderizar('conecte/partes/atendimento', ['os' => $this->osBase(), 'atendimento' => $atendimento]);

        $this->assertStringContainsString('Nenhum check-in registrado nesta OS.', $html);

        $semAtendimento = $this->renderizar('conecte/visualizar_os', $this->dadosDaOs());
        $this->assertStringNotContainsString('atendimento-tecnico', $semAtendimento);
        $this->assertStringNotContainsString('Visualizar atendimento', $semAtendimento);
    }

    public function testCobrancasMostramNumeroGatewayEDescricaoDoStatus(): void
    {
        $gateways = ['GerencianetSdk' => ['name' => 'GerenciaNet (Efí)', 'transaction_status' => ['waiting' => 'Aguardando pagamento <b>x</b>']]];
        $cobranca = (object) ['idCobranca' => 4, 'charge_id' => 'CH-99', 'os_id' => 5, 'vendas_id' => null, 'status' => 'waiting', 'link' => 'https://pagar.exemplo/1',
            'expire_at' => '2026-10-20', 'total' => '12345', 'payment_gateway' => 'GerencianetSdk', 'pdf' => null, 'payment_url' => null];
        $html = $this->renderizar('conecte/cobrancas', [
            'results' => [$cobranca], 'total' => 1, 'gateways' => $gateways, 'filtros' => [], 'clientesFiltro' => [],
            'paginacao' => paginacaoProps(['base_url' => 'http://mapos.test/index.php/mine/cobrancas', 'total_rows' => 1]),
        ]);

        $this->assertStringContainsString('CH-99', $html);
        $this->assertStringContainsString('GerenciaNet (Efí)', $html);
        $this->assertStringContainsString('title="Aguardando pagamento &lt;b&gt;x&lt;/b&gt;"', $html);
        $this->assertStringContainsString('R$ 123,45', $html);
    }

    public function testListasTemResponsavelFaturadoESemGarantia(): void
    {
        $os = (object) ['idOs' => 41, 'descricaoProduto' => 'Notebook', 'dataInicial' => '2026-10-01', 'dataFinal' => '2026-10-05', 'garantia' => '0', 'status' => 'Finalizado', 'nome' => 'Técnico <i>Zé</i>'];
        $html = $this->renderizar('conecte/os', [
            'results' => [$os], 'total' => 1, 'filtros' => [], 'clientesFiltro' => [],
            'paginacao' => paginacaoProps(['base_url' => 'http://mapos.test/index.php/mine/os', 'total_rows' => 1]),
        ]);
        $this->assertStringContainsString('Responsável', $html);
        $this->assertStringContainsString('Técnico &lt;i&gt;Zé&lt;/i&gt;', $html);
        $this->assertStringContainsString('Sem garantia', $html);
        $this->assertStringContainsString('Data final', $html);

        $venda = (object) ['idVendas' => 9, 'dataVenda' => '2026-10-01', 'garantia' => '0', 'status' => 'Faturado', 'faturado' => 1, 'nome' => 'Vendedor'];
        $compras = $this->renderizar('conecte/compras', [
            'results' => [$venda], 'total' => 1, 'filtros' => [], 'clientesFiltro' => [],
            'paginacao' => paginacaoProps(['base_url' => 'http://mapos.test/index.php/mine/compras', 'total_rows' => 1]),
        ]);
        $this->assertStringContainsString('Faturado', $compras);
        $this->assertMatchesRegularExpression('/>\s*Sim\s*</', $compras, 'Coluna Faturado.');
        $this->assertStringContainsString('Sem garantia', $compras);
    }

    public function testFiltroDoPortalMultiCnpjTemClienteEPeriodo(): void
    {
        $clientes = [(object) ['idClientes' => 1, 'nomeCliente' => 'Matriz', 'documento' => '11.111.111/0001-11'], (object) ['idClientes' => 2, 'nomeCliente' => 'Filial <b>2</b>', 'documento' => '']];
        $html = $this->renderizar('conecte/partes/filtros', ['filtros' => ['cliente_id' => 2, 'data_inicio' => '2026-01-01', 'data_fim' => ''], 'clientesFiltro' => $clientes, 'acaoFiltro' => 'mine/os']);

        $this->assertStringContainsString('CNPJ / Cliente', $html);
        $this->assertStringContainsString('Matriz (11.111.111/0001-11)', $html);
        $this->assertStringContainsString('Filial &lt;b&gt;2&lt;/b&gt;', $html);
        $this->assertStringContainsString('name="data_inicio"', $html);
        $this->assertStringContainsString('name="data_fim"', $html);
        $this->assertStringContainsString('Limpar', $html);

        $um = $this->renderizar('conecte/partes/filtros', ['filtros' => [], 'clientesFiltro' => [$clientes[0]], 'acaoFiltro' => 'mine/os']);
        $this->assertStringNotContainsString('CNPJ / Cliente', $um, 'Com um só cliente, sem o seletor.');
    }

    public function testCompraMostraOClienteEOEmitente(): void
    {
        $venda = (object) ['idVendas' => 9, 'status' => 'Faturado', 'dataVenda' => '2026-10-01', 'garantia' => '30', 'nome' => 'Vendedor', 'observacoes_cliente' => '',
            'nomeCliente' => 'Ana ' . self::XSS, 'documento' => '529.982.247-25', 'rua' => 'Rua B', 'numero' => '5', 'complemento' => '', 'bairro' => 'Vila', 'cidade' => 'Lins', 'estado' => 'SP',
            'cep' => '16400-001', 'emailCliente' => 'ana@x.com', 'contato_cliente' => 'Bia', 'celular' => '14 99999-0000'];
        $html = $this->renderizar('conecte/visualizar_compra', [
            'venda' => $venda, 'emitente' => $this->emitente(), 'pix' => null, 'pode' => ['itens' => false], 'garantia_ate' => '2026-10-31', 'produtos' => [],
            'totais' => ['produtos' => 80.0, 'servicos' => 0.0, 'bruto' => 80.0, 'desconto' => 0.0, 'total' => 80.0, 'tipo' => null, 'informado' => 0.0, 'descontoItens' => 0.0],
        ]);

        foreach (['secao-cliente', 'Rua B, 5', 'CEP 16400-001', 'ana@x.com', 'Bia', '14 99999-0000', 'secao-emitente', 'CNPJ: 12.345.678/0001-90'] as $texto) {
            $this->assertStringContainsString($texto, $html, $texto);
        }
        $this->assertStringNotContainsString(self::XSS, $html);
    }

    public function testCadastroTemOBotaoDeBuscarCnpj(): void
    {
        $html = $this->renderizar('conecte/partes/campos_cliente', ['valores' => [], 'erros' => [], 'novo' => true, 'caixa' => 'caixa']);

        $this->assertStringContainsString('data-buscar-cnpj', $html);
        $this->assertStringContainsString('Buscar CNPJ', $html);
    }

    public function testImpressaoDaOsDoPortalFechaOHtmlETemOTermoDeGarantia(): void
    {
        $os = $this->osBase(['nomeCliente' => 'Ana', 'documento' => '', 'contato_cliente' => '', 'telefone' => '', 'celular' => '', 'email' => '', 'rua' => '', 'numero' => '', 'bairro' => '',
            'complemento' => '', 'cidade' => '', 'estado' => '', 'cep' => '', 'valor_desconto' => 0, 'laudoTecnico' => 'Placa queimada']);
        $html = $this->renderizar('conecte/imprimirOs', ['result' => $os, 'produtos' => [], 'servicos' => [], 'emitente' => $this->emitente(), 'qrCode' => '', 'chaveFormatada' => '']);

        $this->assertStringContainsString('TERMO DE GARANTIA', $html);
        $this->assertStringContainsString('Garantia de 30 dias para o reparo.', $html);
        $this->assertStringNotContainsString(self::XSS, $html);
        $this->assertStringContainsString('assets/js/imprimir.js', $html, 'Abre o diálogo de impressão.');
        $this->assertStringEndsWith('</html>', trim($html));
        $this->assertSame(substr_count($html, '<div'), substr_count($html, '</div>'), 'Divs balanceados.');
        $this->assertStringContainsString('Assinatura do técnico', $html);
    }
}
