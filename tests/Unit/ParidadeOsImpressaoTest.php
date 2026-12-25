<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Throwable;

require_once APPPATH . 'helpers/escape_helper.php';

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
 * Paridade com o fork nas impressões da OS (A4 e térmica) e na aba Atendimento
 * da tela: renderiza as views de verdade e confere o que o fork mostrava.
 */
final class ParidadeOsImpressaoTest extends TestCase
{
    private const XSS = '<script>alert(1)</script>';

    private function renderizar(string $view, array $variaveis, bool $permiteEditar = true): string
    {
        $carregador = new class($variaveis, $permiteEditar) {
            public object $load;

            public object $config;

            public object $security;

            public object $permission;

            public object $session;

            public array $data = ['configuration' => ['control_2vias' => 0, 'pix_key' => '']];

            public function __construct(private array $variaveis, private bool $permiteEditar)
            {
                $this->load = $this;
                $this->config = new class() {
                    public function item($chave)
                    {
                        return 'Map-OS';
                    }
                };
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
                $permite = $this->permiteEditar;
                $this->permission = new class($permite) {
                    public function __construct(private bool $permite)
                    {
                    }

                    public function checkPermission($permissao, $chave)
                    {
                        return $this->permite;
                    }
                };
                $this->session = new class() {
                    public function userdata($chave)
                    {
                        return [];
                    }
                };
                $this->data['configuration']['control_2vias'] = (int) ($variaveis['configuration']['control_2vias'] ?? 0);
                $this->data['configuration']['pix_key'] = $variaveis['configuration']['pix_key'] ?? '';
            }

            public function helper($nome)
            {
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

    private function os(array $extra = []): object
    {
        return (object) ($extra + [
            'idOs' => 12, 'status' => 'Finalizado', 'nomeCliente' => 'Ana ' . self::XSS, 'nome' => 'Técnico', 'documento' => '111', 'contato_cliente' => '',
            'telefone' => '', 'celular' => '', 'email' => 'ana@x.com', 'rua' => 'Rua A', 'numero' => '1', 'bairro' => 'Centro', 'complemento' => '', 'cidade' => 'Manaus',
            'estado' => 'AM', 'cep' => '69000', 'dataInicial' => '2026-10-01', 'dataFinal' => '2026-10-05', 'garantia' => 0, 'garantias_id' => null, 'textoGarantia' => '',
            'descricaoProduto' => '', 'defeito' => '', 'observacoes' => '', 'laudoTecnico' => '', 'valor_desconto' => 0, 'chamado_id' => 'CH-77 ' . self::XSS,
            'aprovacao_status' => 'aprovado', 'aprovacao_nome' => 'Maria ' . self::XSS, 'aprovacao_data' => '2026-10-02 10:00:00', 'aprovacao_ip' => '10.0.0.1', 'aprovacao_obs' => '',
            'aceite_status' => null,
        ]);
    }

    private function dadosImpressao(array $extra = []): array
    {
        $produto = (object) ['descricao' => 'Tela', 'quantidade' => 1, 'preco' => '100', 'precoVenda' => '100', 'subTotal' => 100, 'cod_fabricante' => '', 'ncm' => '', 'ean' => ''];

        return $extra + [
            'result' => $this->os(),
            'produtos' => [$produto],
            'servicos' => [],
            'anexos' => [],
            'imprimirAnexo' => false,
            'emitente' => null,
            'configuration' => ['control_2vias' => 0, 'pix_key' => ''],
            'permissao_eOs' => true,
            'observacoes_tecnico' => [(object) ['data_hora' => '2026-10-03 09:30:00', 'nome_usuario' => 'Téc ' . self::XSS, 'texto' => "Trocou a tela\nTestou " . self::XSS]],
            'assinaturas' => [
                (object) ['tipo' => 'cliente_saida', 'nome_assinante' => 'Ana', 'url_visualizacao' => 'http://mapos.test/index.php/checkin/verAssinatura/5', 'idAssinatura' => 5],
                (object) ['tipo' => 'tecnico_saida', 'nome_assinante' => '', 'url_visualizacao' => 'http://mapos.test/assinaturas/t.png', 'idAssinatura' => 6],
                (object) ['tipo' => 'tecnico_entrada', 'nome_assinante' => 'Outro', 'url_visualizacao' => 'http://mapos.test/assinaturas/x.png', 'idAssinatura' => 7],
            ],
        ];
    }

    public function testImpressaoA4MostraChamadoObservacoesAprovacaoEImagensDasAssinaturas(): void
    {
        $html = $this->renderizar('os/imprimirOs', $this->dadosImpressao());

        $this->assertStringContainsString('Chamado: <b>CH-77 &lt;script&gt;', $html);
        $this->assertStringContainsString('OBSERVAÇÕES DO TÉCNICO', $html);
        $this->assertStringContainsString('Trocou a tela<br />', $html);
        $this->assertStringContainsString('REGISTRO DE APROVAÇÃO DO CLIENTE', $html);
        $this->assertStringContainsString('<b>APROVADO</b> por <b>Maria &lt;script&gt;', $html);
        $this->assertStringContainsString('(IP 10.0.0.1)', $html);
        $this->assertStringContainsString('src="http://mapos.test/index.php/checkin/verAssinatura/5"', $html);
        $this->assertStringContainsString('src="http://mapos.test/assinaturas/t.png"', $html);
        $this->assertStringNotContainsString('assinaturas/x.png', $html, 'Só as assinaturas de saída entram no rodapé.');
        $this->assertStringContainsString('>Ana<', $html);
        $this->assertStringContainsString('>Técnico<', $html, 'Sem nome do assinante, o rótulo padrão.');
        $this->assertStringNotContainsString(self::XSS, $html);
        $this->assertStringNotContainsString('class="doc-assinatura">Assinatura do cliente', $html, 'Com a imagem, a linha em branco sai.');
    }

    public function testImpressaoA4SemAssinaturaImprimeALinhaEmBrancoESemBlocosOpcionais(): void
    {
        $dados = $this->dadosImpressao(['assinaturas' => [], 'observacoes_tecnico' => []]);
        $dados['result'] = $this->os(['chamado_id' => '', 'aprovacao_status' => null]);

        $html = $this->renderizar('os/imprimirOs', $dados);

        $this->assertStringContainsString('class="doc-assinatura">Assinatura do cliente', $html);
        $this->assertStringContainsString('class="doc-assinatura">Assinatura do técnico', $html);
        $this->assertStringNotContainsString('Chamado:', $html);
        $this->assertStringNotContainsString('OBSERVAÇÕES DO TÉCNICO', $html);
        $this->assertStringNotContainsString('REGISTRO DE APROVAÇÃO', $html);
    }

    public function testSegundaViaTemAprovacaoEAssinaturasMasNaoAsObservacoesDoTecnico(): void
    {
        $html = $this->renderizar('os/imprimirOs', $this->dadosImpressao(['configuration' => ['control_2vias' => 1, 'pix_key' => '']]));

        $this->assertSame(2, substr_count($html, 'REGISTRO DE APROVAÇÃO DO CLIENTE'));
        $this->assertSame(1, substr_count($html, 'OBSERVAÇÕES DO TÉCNICO'));
        $this->assertSame(2, substr_count($html, 'src="http://mapos.test/assinaturas/t.png"'));
        $this->assertStringContainsString('Via cliente', $html);
        $this->assertStringContainsString('Via Empresa', $html);
    }

    public function testImpressaoDoTecnicoNaoMostraValores(): void
    {
        $html = $this->renderizar('os/imprimirOs', $this->dadosImpressao(['permissao_eOs' => false]));

        $this->assertStringContainsString('PRODUTO(S)', $html);
        $this->assertStringNotContainsString('SUBTOTAL', $html);
        $this->assertStringNotContainsString('TOTAL PRODUTOS', $html);
        $this->assertStringNotContainsString('RESUMO DOS VALORES', $html);
        $this->assertStringNotContainsString('R$ 100,00', $html);

        $comValores = $this->renderizar('os/imprimirOs', $this->dadosImpressao());
        $this->assertStringContainsString('TOTAL PRODUTOS', $comValores);
        $this->assertStringContainsString('R$ 100,00', $comValores);
    }

    public function testImpressaoTermicaTemAprovacaoEEscondeValoresSemPermissao(): void
    {
        $dados = $this->dadosImpressao(['qrCode' => '', 'chaveFormatada' => '']);
        $dados['result'] = $this->os(['celular_cliente' => '', 'telefone_cliente' => '', 'url_logo' => '']);
        $dados['configuration']['control_2vias'] = 1;

        $html = $this->renderizar('os/imprimirOsTermica', $dados);
        $this->assertSame(2, substr_count($html, 'REGISTRO DE APROVAÇÃO DO CLIENTE'));
        $this->assertStringContainsString('<b>APROVADO</b> por <b>Maria &lt;script&gt;', $html);
        $this->assertStringContainsString('Total: R$ 100,00', $html);
        $this->assertStringNotContainsString(self::XSS, $html);

        $semValores = $this->renderizar('os/imprimirOsTermica', ['permissao_eOs' => false] + $dados);
        $this->assertStringNotContainsString('Total: R$', $semValores);
        $this->assertStringNotContainsString('Unitário', $semValores);
        $this->assertStringContainsString('REGISTRO DE APROVAÇÃO DO CLIENTE', $semValores);
    }

    public function testAbaAtendimentoMostraDistanciaGeofenceObservacoesEBatidas(): void
    {
        $os = $this->os();
        $dados = [
            'os' => $os,
            'checkins' => [(object) [
                'nome_tecnico' => 'Téc ' . self::XSS, 'data_entrada' => '2026-10-03 08:00:00', 'data_saida' => '2026-10-03 10:30:00',
                'latitude_entrada' => '-3.1', 'longitude_entrada' => '-60.0', 'dentro_geofence_entrada' => 1, 'distancia_entrada_metros' => 12,
                'latitude_saida' => '-3.2', 'longitude_saida' => '-60.1', 'dentro_geofence_saida' => 0, 'distancia_saida_metros' => 450,
                'observacao_entrada' => 'Cheguei ' . self::XSS, 'observacao_saida' => 'Saí',
            ]],
            'respostasFormularios' => ['iniciar' => [(object) ['formulario_nome' => 'Checklist', 'itens' => [(object) ['label' => 'Energia', 'valor' => 'ok']]]]],
            'fotosAtendimento' => [(object) ['idFoto' => 3, 'etapa' => 'entrada', 'url' => 'http://mapos.test/f.jpg', 'descricao' => 'Bancada']],
            'assinaturas' => [(object) ['idAssinatura' => 9, 'tipo' => 'cliente_saida', 'assinatura' => 'x.png', 'nome_assinante' => 'Ana', 'documento_assinante' => '', 'data_assinatura' => '2026-10-03 10:31:00', 'is_base64' => true, 'url_visualizacao' => 'http://mapos.test/a/9']],
            'observacoes_tecnico' => [],
            'batidasPonto' => [(object) ['nome_colaborador' => 'Beto', 'tipo' => 'inicio_intervalo', 'data_hora' => '2026-10-03 12:00:00', 'latitude' => '-3.3', 'longitude' => '-60.2', 'dentro_geofence' => 0, 'distancia_metros' => 80]],
        ];

        $html = $this->renderizar('os/partes/atendimento', $dados);

        $this->assertStringContainsString('Na área (12 m)', $html);
        $this->assertStringContainsString('Fora da área (450 m)', $html);
        $this->assertStringContainsString('Fora da área (80 m)', $html);
        $this->assertStringContainsString('https://www.google.com/maps?q=-3.1,-60', $html);
        $this->assertStringContainsString('2 h 30 min', $html);
        $this->assertStringContainsString('Observação da entrada', $html);
        $this->assertStringContainsString('Cheguei &lt;script&gt;', $html);
        $this->assertStringContainsString('Batidas de ponto neste atendimento', $html);
        $this->assertStringContainsString('Início do intervalo', $html);
        $this->assertStringContainsString('Beto', $html);
        $this->assertStringContainsString('Formulários: Ao iniciar o atendimento', $html, 'As etapas dos formulários são iniciar/durante/finalizar.');
        $this->assertStringContainsString('Energia', $html);
        $this->assertStringNotContainsString(self::XSS, $html);

        // Remover assinatura e foto: só com permissão de editar a OS.
        $this->assertStringContainsString('data-modal-abrir="remover-assinatura-atendimento" data-valor-id="9"', $html);
        $this->assertStringContainsString('action="http://mapos.test/index.php/checkin/removerAssinatura"', $html);
        $this->assertStringContainsString('name="assinatura_id"', $html);
        $this->assertStringContainsString('data-valor-id="3"', $html);

        $semPermissao = $this->renderizar('os/partes/atendimento', $dados, false);
        $this->assertStringNotContainsString('removerAssinatura', $semPermissao);
        $this->assertStringNotContainsString('remover-foto-atendimento', $semPermissao);
        $this->assertStringContainsString('Na área (12 m)', $semPermissao);
    }
}
