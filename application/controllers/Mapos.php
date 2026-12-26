<?php if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}
class Mapos extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('os');
        $this->load->model('mapos_model');
    }

    /**
     * Painel inicial (#2847), com os componentes da v5: cards de resumo,
     * agenda das entregas de OS (FullCalendar 6), balanço do ano e OS por
     * status (Chart.js 4) e as listas do que pede atenção. Cada bloco só
     * aparece com a permissão de ver o módulo dele (na v4 as listas de OS e
     * de lançamentos apareciam para todos).
     */
    public function index()
    {
        // Técnicos (sem acesso ao fluxo padrão de OS) vão direto para a Área do Técnico,
        // otimizada para uso em campo; colaboradores (autoatendimento) para a Área do Colaborador.
        $temOs = $this->permite('vOs');
        if (! $temOs && $this->permite('vTecnicoDashboard')) {
            redirect('tecnico');
        }
        if (! $temOs && $this->permite('vAreaColaborador')) {
            redirect('colaborador');
        }

        $this->load->helper(['os', 'painel']);

        $hoje = date('Y-m-d');
        $anoAtual = (int) date('Y');
        $pode = [
            'os' => $this->permite('vOs'),
            'vendas' => $this->permite('vVenda'),
            'lancamentos' => $this->permite('vLancamento'),
            'balanco' => $this->permite('rFinanceiro'),
            'produtos' => $this->permite('vProduto'),
        ];

        // Instalador esquecido no servidor (#2874): só quem administra o sistema vê o aviso.
        $painel = ['hoje' => $hoje, 'pode' => $pode, 'instalador_no_servidor' => $this->permite('cSistema') && is_dir(FCPATH . 'install')];

        // Migrations pendentes e .env antigo (#2858): também só para quem administra o sistema.
        $this->load->helper('manutencao');
        $painel['avisos_sistema'] = $this->permite('cSistema')
            ? manutencaoAvisos($this->db, $_ENV, ! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            : [];

        if ($pode['os']) {
            // Contagem total por status (os cards de resumo não dependem do mês).
            $painel['os_por_status'] = $this->mapos_model->contarPorStatus('os');
            // Situação das OS: abre em "Todas" (o que está pendente pode ter sido aberto
            // em meses anteriores); o filtro de mês (#3037) troca a série via mapos/painelGraficoOs.
            $painel['os_mes'] = 'todas';
            $intervaloOs = painelMesIntervalo($painel['os_mes'], $hoje);
            $osResumo = $this->mapos_model->osResumoPorStatus($intervaloOs['inicio'], $intervaloOs['fim']);
            $painel['os_grafico'] = painelOsGrafico($osResumo);
            // Seção de OS por status (#3036): abas e lista seguem o mês (pela data
            // de abertura) para não mostrar OS antigas. A contagem das abas vem do
            // mesmo resumo do gráfico.
            $osAbasContagem = array_map(static fn ($r) => (int) ($r['qtd'] ?? 0), $osResumo);
            $painel['os_abas_contagem'] = $osAbasContagem;
            // A lista abre em "Precisa de você"; ?os_tab= (fallback sem JS) abre um status.
            $pedido = (string) $this->input->get('os_tab');
            $painel['os_status_ativo'] = in_array($pedido, PAINEL_OS_ABAS, true) ? $pedido : 'pendentes';
            $painel['os_lista'] = $painel['os_status_ativo'] === 'pendentes' ? [] : $this->mapos_model->osParaPainel([$pedido], 8);
            $painel['acoes_os'] = ['ver' => $this->permite('vOs'), 'editar' => $this->permite('eOs'), 'imprimir' => $this->permite('vOs')];
        }

        if ($pode['vendas']) {
            $vendasPorStatus = $this->mapos_model->contarPorStatus('vendas');
            $painel['vendas_por_status'] = $vendasPorStatus;
            $painel['vendas_status_ativo'] = painelStatusAtivo(painelAbasStatus(PAINEL_VENDAS_ABAS), $vendasPorStatus, $this->input->get('vendas_tab'));
            $painel['vendas_lista'] = $this->mapos_model->vendasParaPainel([$painel['vendas_status_ativo']], 8);
            $painel['acoes_vendas'] = ['ver' => $this->permite('vVenda'), 'editar' => $this->permite('eVenda'), 'imprimir' => $this->permite('vVenda')];
        }

        if ($pode['lancamentos'] || $pode['balanco']) {
            $this->load->model('financeiro_model');
        }

        if ($pode['lancamentos']) {
            $mesAtual = painelBalanco($this->financeiro_model->balancoAnual($anoAtual), $anoAtual);
            $indice = (int) date('n') - 1;
            $painel['mes'] = ['receitas' => $mesAtual['receitas'][$indice], 'despesas' => $mesAtual['despesas'][$indice], 'saldo' => $mesAtual['saldo'][$indice]];
            $painel['visao_geral'] = $this->financeiro_model->visaoGeral();
            $this->load->model('painel_model');
            $painel['lancamentos_lista'] = $this->painel_model->lancamentosAVencer(6, Financeiro_model::LIQUIDO);
        }

        if ($pode['balanco']) {
            $ano = painelAno($this->input->get('ano'), $anoAtual);
            $painel['ano'] = $ano;
            $painel['anos'] = range($anoAtual + 1, max(2000, $anoAtual - 5));
            $painel['balanco'] = painelBalanco($this->financeiro_model->balancoAnual($ano), $ano);
        }

        if ($pode['produtos']) {
            $painel['estoque_lista'] = $this->mapos_model->produtosEstoqueBaixo(8);
        }

        // Lembrete da janela de opção IBS/CBS do Simples (só para quem emite nota).
        $painel['avisoJanelaIbscbs'] = null;
        if ($this->permite('cNfe')) {
            $this->load->helper('tributacao');
            $janela = tributacao_janela_opcao(date('Y-m-d'));
            if ($janela && ($janela['aberta'] || $janela['dias_para_abrir'] <= 30)) {
                $painel['avisoJanelaIbscbs'] = $janela;
            }
        }

        // Resumo do dia que o fork mostrava (paridade): indicadores, OS que pedem
        // atenção (com técnico responsável), situação das OS, cobrança atrasada,
        // movimento dos últimos 14 dias e atalhos. Cada bloco só com a permissão dele.
        $painel += $this->painelResumoDoDia();

        $this->data = array_merge($this->data, $painel);

        // Os botões "Nova OS"/"Nova venda" ficam no cabeçalho do painel, como na versão anterior.
        $this->data['pi_nova_os'] = $this->permite('aOs');
        $this->data['pi_nova_venda'] = ! $this->data['pi_nova_os'] && $this->permite('aVenda');

        $this->data['menuPainel'] = 'Painel';
        $this->data['view'] = 'mapos/painel';

        return $this->layout();
    }

    /**
     * Dados do resumo do dia do painel (saudação, indicadores, OS em aberto com
     * técnico, situação das OS, cobrança atrasada, movimento e atalhos).
     * O que a permissão não libera fica null/vazio.
     *
     * @return array<string, mixed>
     */
    private function painelResumoDoDia(): array
    {
        $this->load->helper('painel_inicio');
        $this->load->model('painel_model');

        $verOs = $this->permite('vOs');
        $dados = [
            'pi_nome' => (string) $this->session->userdata('nome_admin'),
            'pi_os' => [],
            'pi_tiles' => [],
            'pi_em_aberto' => 0,
            'pi_agenda' => ['atrasadas' => 0, 'hoje' => 0],
            'pi_movimento' => ['os' => 0, 'vendas' => 0],
            'pi_serie' => [],
            'pi_pendentes' => null,
            'pi_cobrar' => [],
            'pi_mes' => null,
            'pi_estoque' => null,
            'pi_vendas_mes' => null,
            'pi_central' => $this->permite('eOs'),
            'pi_rota_agenda' => $this->permite('eOs') ? 'os/atribuir' : 'os',
        ];
        $dados['pi_iniciais'] = Painel_inicio::iniciais($dados['pi_nome']);

        if ($verOs) {
            $contagens = $this->painel_model->contagemPorStatus();
            $dados['pi_em_aberto'] = Painel_inicio::totalEmAberto($contagens);
            $dados['pi_agenda'] = $this->painel_model->agendaResumo();
            $dados['pi_movimento'] = $this->painel_model->movimentoDeHoje();
            $dados['pi_os'] = $this->painel_model->osEmAberto(8);
            $dados['pi_serie'] = Painel_inicio::serieDias($this->painel_model->movimentoPorDia(14));
        }

        if ($this->permite('vLancamento')) {
            $dados['pi_pendentes'] = $this->painel_model->totaisPendentes();
            $dados['pi_cobrar'] = $this->painel_model->lancamentosPendentes(6, true);
            if ($this->permite('rFinanceiro')) {
                $dados['pi_mes'] = $this->painel_model->financeiroDoMes();
            }
        }
        // Atalhos grandes do topo (como na v4.52), com o total de cada cadastro e a tecla.
        $this->load->model('financeiro_model');
        foreach ([
            ['vCliente', 'clientes', 'Clientes', 'users', 'teal', 'F1', 'clientes'],
            ['vProduto', 'produtos', 'Produtos', 'package', 'orange', 'F2', 'produtos'],
            ['vServico', 'servicos', 'Serviços', 'wrench', 'blue', 'F3', 'servicos'],
            ['vOs', 'os', 'Ordens', 'file-text', 'red', 'F4', 'os'],
            ['vVenda', 'vendas', 'Vendas', 'shopping-cart', 'success', 'F6', 'vendas'],
            ['vLancamento', 'financeiro/lancamentos', 'Lançamentos', 'chart-column', 'dark', 'F7', null],
        ] as [$permissao, $rota, $rotulo, $icone, $cor, $tecla, $tabela]) {
            if (! $this->permite($permissao)) {
                continue;
            }
            $tile = ['href' => site_url($rota), 'label' => $rotulo, 'icon' => $icone, 'cor' => $cor, 'tecla' => $tecla, 'sensivel' => false];
            if ($tabela !== null) {
                $total = $this->painel_model->totalRegistros($tabela);
                $tile['detalhe'] = number_format($total, 0, ',', '.') . ($total === 1 ? ' cadastro' : ' cadastros');
                if (in_array($tabela, ['os', 'vendas'], true)) {
                    $tile['detalhe'] = number_format($total, 0, ',', '.') . ' no total';
                }
            } else {
                $dia = $this->painel_model->financeiroDeHoje(Financeiro_model::LIQUIDO);
                $tile['detalhe'] = 'Hoje: +' . dinheiro($dia['receita']) . ' −' . dinheiro($dia['despesa']);
                $tile['sensivel'] = true;
            }
            $dados['pi_tiles'][] = $tile;
        }

        if ($this->permite('vProduto')) {
            $dados['pi_estoque'] = $this->painel_model->estoqueMinimo(5);
        }
        if ($this->permite('vVenda')) {
            $dados['pi_vendas_mes'] = $this->painel_model->vendasDoMes();
        }

        $atalhos = [];
        foreach ([
            ['aCliente', 'clientes/adicionar', 'user-plus', 'Novo cliente'],
            ['aVenda', 'pdv', 'shopping-cart', 'PDV'],
            ['vGarantia', 'garantias', 'shield-check', 'Garantias'],
            ['vOs', 'agenda', 'calendar', 'Agenda'],
            ['rOs', 'relatorioos', 'chart-column', 'OS realizadas'],
            ['rProduto', 'comprasugerida', 'shopping-basket', 'Compra sugerida'],
        ] as [$permissao, $rota, $icone, $rotulo]) {
            if ($this->permite($permissao)) {
                $atalhos[] = ['href' => site_url($rota), 'icon' => $icone, 'label' => $rotulo];
            }
        }
        if ($this->permite('vDashboard') && $this->permite('rOs')) {
            $atalhos[] = ['href' => site_url('painelgerencial'), 'icon' => 'chart-pie', 'label' => 'Painel gerencial'];
        }
        $dados['pi_atalhos'] = $atalhos;

        return $dados;
    }

    /**
     * Lista de OS de um status para a seção do painel (#3036), em JSON
     * { result, html }. As abas por status trocam a lista sem recarregar.
     */
    public function painelOs()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para visualizar O.S.']));
        }

        $this->load->helper(['os', 'painel']);

        // Aba "Precisa de você": OS em aberto pela data combinada, com técnico e WhatsApp.
        if ($this->input->get('status') === 'pendentes') {
            $this->load->helper('painel_inicio');
            $this->load->model('painel_model');
            $html = $this->load->view('mapos/partes/painel-os-precisa', ['pi_os' => $this->painel_model->osEmAberto(8)], true);

            return $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['result' => true, 'html' => $html]));
        }

        $status = listagemFiltros(['status' => PAINEL_OS_ABAS], $this->input->get())['status'] ?? null;

        if ($status === null) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Status inválido.']));
        }

        // Mesmo filtro de mês do gráfico (#3037): a lista segue o mês escolhido,
        // pela data de abertura, para não mostrar OS antigas.
        $intervalo = painelMesIntervalo(painelMesValido($this->input->get('mes')), date('Y-m-d'));

        $html = $this->load->view('mapos/partes/painel-os', [
            'os_lista' => $this->mapos_model->osParaPainel([$status], 8, $intervalo['inicio'], $intervalo['fim']),
            'hoje' => date('Y-m-d'),
            'acoes_os' => ['ver' => $this->permite('vOs'), 'editar' => $this->permite('eOs'), 'imprimir' => $this->permite('vOs')],
        ], true);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['result' => true, 'html' => $html]));
    }

    /**
     * Lista de vendas de um status para a seção do painel (#3036), em JSON
     * { result, html }.
     */
    public function painelVendas()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vVenda')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para visualizar vendas.']));
        }

        $this->load->helper(['os', 'painel']);
        $status = listagemFiltros(['status' => PAINEL_VENDAS_ABAS], $this->input->get())['status'] ?? null;

        if ($status === null) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(422)
                ->set_output(json_encode(['result' => false, 'message' => 'Status inválido.']));
        }

        $html = $this->load->view('mapos/partes/painel-vendas', [
            'vendas_lista' => $this->mapos_model->vendasParaPainel([$status], 8),
            'acoes_vendas' => ['ver' => $this->permite('vVenda'), 'editar' => $this->permite('eVenda'), 'imprimir' => $this->permite('vVenda')],
        ], true);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['result' => true, 'html' => $html]));
    }

    /**
     * Série do gráfico de OS por status para um mês (#3037), em JSON
     * { result, fatias, html }. O filtro Mês atual/Mês passado troca o gráfico
     * (fatias) e a tabela (html) sem recarregar a página.
     */
    public function painelGraficoOs()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'message' => 'Você não tem permissão para visualizar O.S.']));
        }

        $this->load->helper('painel');
        $mes = painelMesValido($this->input->get('mes'));
        $intervalo = painelMesIntervalo($mes, date('Y-m-d'));
        $fatias = painelOsGrafico($this->mapos_model->osResumoPorStatus($intervalo['inicio'], $intervalo['fim']));
        $html = $this->load->view('mapos/partes/painel-os-tabela', ['os_grafico' => $fatias], true);

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['result' => true, 'fatias' => $fatias, 'html' => $html]));
    }

    /**
     * Minha conta (#2855): dados do usuário, foto e troca de senha, com os
     * componentes da v5.
     */
    public function minhaConta()
    {
        return $this->telaDaConta([]);
    }

    /**
     * @param  array<string, string>  $erros  Por campo da troca de senha
     */
    private function telaDaConta(array $erros)
    {
        $usuario = $this->mapos_model->getById($this->session->userdata('id_admin'));

        $this->data['usuario'] = $usuario;
        $this->data['avatar'] = layoutAvatarUrl($usuario->url_image_user ?? null, FCPATH . 'assets/userImage', base_url());
        $this->data['tem_foto'] = $this->data['avatar'] !== base_url() . 'assets/img/User.png';
        $this->data['pode_foto'] = true; // cada pessoa troca a própria foto
        $this->data['dois_fatores_ativo'] = (bool) ($usuario->totp_ativado_em ?? null);
        $this->data['codigos_restantes'] = $this->data['dois_fatores_ativo'] ? $this->mapos_model->codigosDeRecuperacaoRestantes((int) $usuario->idUsuarios) : 0;
        $this->data['erros'] = $erros;

        // Últimos logins (a auditoria grava pelo nome do usuário; sem migration).
        $this->data['acessosRecentes'] = [];
        if ($usuario && $this->db->table_exists('logs')) {
            $this->data['acessosRecentes'] = $this->db->select('data, hora, ip')
                ->from('logs')
                ->where('usuario', $usuario->nome)
                ->where('tarefa', 'Efetuou login no sistema')
                ->order_by('idLogs', 'DESC')
                ->limit(5)
                ->get()->result();
        }
        $this->data['view'] = 'mapos/minhaConta';

        return $this->layout();
    }

    /**
     * Grava o modo de cor do usuário logado (#2854): POST {modo}, chamado pela
     * topbar quando a pessoa troca claro, escuro ou sistema. Responde JSON.
     */
    public function salvarTemaModo()
    {
        $modo = strtolower(trim((string) $this->input->post('modo')));
        $this->load->helper('tema');
        $valido = $this->input->method() === 'post' && in_array($modo, TEMA_MODOS, true);
        $salvou = $valido && $this->mapos_model->salvarTemaModo((int) $this->session->userdata('id_admin'), $modo);

        if ($salvou) {
            $this->session->set_userdata('tema_modo_admin', $modo);
        }

        return $this->output
            ->set_status_header($valido ? 200 : 422)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode(['result' => $salvou, 'modo' => $valido ? $modo : null]));
    }

    /**
     * Grava a cor do tema do usuário logado (#3032): POST {cor}, valor da
     * allow-list TEMA_CORES. Só mexe na própria pessoa (id da sessão). JSON.
     */
    public function salvarTemaCor()
    {
        $cor = strtolower(trim((string) $this->input->post('cor')));
        $this->load->helper('tema');
        $valido = $this->input->method() === 'post' && in_array($cor, TEMA_CORES, true);
        $salvou = $valido && $this->mapos_model->salvarTemaCor((int) $this->session->userdata('id_admin'), $cor);

        if ($salvou) {
            $this->session->set_userdata('tema_cor_admin', $cor);
        }

        return $this->output
            ->set_status_header($valido ? 200 : 422)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode(['result' => $salvou, 'cor' => $valido ? $cor : null]));
    }

    /**
     * Autenticação em dois fatores da própria conta (#2876): ativar (QR code e
     * código de confirmação), ver os códigos de recuperação uma vez, gerar
     * novos e desativar (os dois pedem a senha). Um grupo que exige o 2FA não
     * permite desativar.
     */
    public function doisFatores()
    {
        return $this->telaDoisFatores();
    }

    public function ativarDoisFatores()
    {
        $this->load->library('Totp');
        $usuario = $this->usuarioDoDoisFatores();
        $segredo = $this->session->userdata('totp_pendente');

        if ($this->input->method() !== 'post' || $usuario->totp_ativado_em || ! is_string($segredo) || $segredo === '') {
            return redirect(site_url('mapos/doisFatores'));
        }

        // A senha também na ativação (#2879): num grupo que exige o 2FA, quem tem só a
        // senha de outra pessoa não pode cadastrar o próprio autenticador e trancá-la fora.
        if (! password_verify((string) $this->input->post('senha'), $usuario->senha)) {
            return $this->telaDoisFatores(['senha_ativar' => 'A senha não confere.']);
        }

        $passo = $this->totp->verificar($segredo, (string) $this->input->post('codigo'));
        if ($passo === null) {
            return $this->telaDoisFatores(['codigo' => 'Código incorreto. Confira o aplicativo e tente de novo.']);
        }

        $codigos = $this->totp->gerarCodigosDeRecuperacao();
        $salvou = $this->mapos_model->ativarTotp((int) $usuario->idUsuarios, $this->totp->cifrar($segredo), array_map([Totp::class, 'hashDoCodigo'], $codigos), $passo);

        if (! $salvou) {
            return $this->telaDoisFatores(['_geral' => 'Não foi possível ativar. Tente de novo.']);
        }

        $this->session->unset_userdata(['totp_pendente', 'exigir_2fa_cadastro']);
        log_info('Ativou a autenticação em dois fatores.');

        return $this->telaDoisFatores([], $codigos);
    }

    public function novosCodigosDoisFatores()
    {
        $this->load->library('Totp');
        $usuario = $this->usuarioDoDoisFatores();

        if ($this->input->method() !== 'post' || ! $usuario->totp_ativado_em) {
            return redirect(site_url('mapos/doisFatores'));
        }
        if ($erro = $this->confirmarSenhaDoUsuario($usuario, (string) $this->input->post('senha'))) {
            return $this->telaDoisFatores(['senha_codigos' => $erro]);
        }

        $codigos = $this->totp->gerarCodigosDeRecuperacao();
        $this->mapos_model->substituirCodigosDeRecuperacao((int) $usuario->idUsuarios, array_map([Totp::class, 'hashDoCodigo'], $codigos));
        log_info('Gerou novos códigos de recuperação do 2FA.');

        return $this->telaDoisFatores([], $codigos);
    }

    public function desativarDoisFatores()
    {
        $usuario = $this->usuarioDoDoisFatores();

        if ($this->input->method() !== 'post' || ! $usuario->totp_ativado_em) {
            return redirect(site_url('mapos/doisFatores'));
        }
        if ($this->mapos_model->grupoExige2fa((int) $usuario->permissoes_id)) {
            return $this->telaDoisFatores(['_geral' => 'O seu grupo de permissão exige o 2FA: não é possível desativar.']);
        }
        if ($erro = $this->confirmarSenhaDoUsuario($usuario, (string) $this->input->post('senha'))) {
            return $this->telaDoisFatores(['senha_desativar' => $erro]);
        }

        $this->mapos_model->desativarTotp((int) $usuario->idUsuarios);
        log_info('Desativou a autenticação em dois fatores.');
        $this->session->set_flashdata('success', 'Autenticação em dois fatores desativada.');

        return redirect(site_url('mapos/doisFatores'));
    }

    /**
     * Confere a senha de quem já está logado antes de uma ação sensível, com o
     * limite de tentativas do login (#2879): quem tem uma sessão roubada não
     * pode adivinhar a senha sem limite. Devolve a mensagem de erro, ou null
     * se a senha confere.
     */
    private function confirmarSenhaDoUsuario(object $usuario, string $senha, string $mensagemErro = 'A senha não confere.'): ?string
    {
        $this->load->library('Limite_login');
        $resultado = $this->limite_login->confirmarSenha((string) $usuario->email, $this->input->ip_address(), $senha, (string) $usuario->senha);

        return match ($resultado) {
            Limite_login::SENHA_OK => null,
            Limite_login::SENHA_BLOQUEADA => Limite_login::MENSAGEM,
            default => $mensagemErro,
        };
    }

    private function usuarioDoDoisFatores(): object
    {
        $usuario = $this->mapos_model->usuarioParaLoginPorId((int) $this->session->userdata('id_admin'));
        if (! $usuario) {
            redirect(site_url('login/sair'));
        }

        return $usuario;
    }

    /**
     * @param  array<string, string>  $erros
     * @param  list<string>|null      $codigos  Códigos de recuperação recém-gerados (mostrados só agora)
     */
    private function telaDoisFatores(array $erros = [], ?array $codigos = null)
    {
        $this->load->library('Totp');
        $usuario = $this->usuarioDoDoisFatores();
        $ativo = (bool) $usuario->totp_ativado_em;

        $this->data['ativo'] = $ativo;
        $this->data['exigido'] = $this->mapos_model->grupoExige2fa((int) $usuario->permissoes_id);
        $this->data['restantes'] = $ativo ? $this->mapos_model->codigosDeRecuperacaoRestantes((int) $usuario->idUsuarios) : 0;
        $this->data['codigos'] = $codigos;
        $this->data['erros'] = $erros;
        $this->data['qr'] = null;
        $this->data['segredo'] = null;

        if (! $ativo && $codigos === null) {
            // "Gerar outra chave" (?novo=1) descarta o segredo pendente e cria um novo.
            if ($this->input->get('novo') === '1') {
                $this->session->unset_userdata('totp_pendente');
            }
            // O segredo só vai para o banco depois que o usuário prova que o aplicativo o leu.
            $segredo = $this->session->userdata('totp_pendente');
            if (! is_string($segredo) || $segredo === '') {
                $segredo = $this->totp->criarSegredo();
                $this->session->set_userdata('totp_pendente', $segredo);
            }
            $this->data['qr'] = $this->totp->qrCodeDataUri((string) $usuario->email, $segredo);
            $this->data['segredo'] = Totp::formatarSegredo($segredo);
        }

        $this->data['view'] = 'mapos/doisFatores';

        return $this->layout();
    }

    /**
     * Troca a senha do próprio usuário. Os erros aparecem no campo; a senha
     * atual precisa conferir, e a nova tem de ter ao menos 8 caracteres e ser
     * repetida igual (antes a confirmação só era conferida no navegador).
     */
    public function alterarSenha()
    {
        // Só POST confere a senha: um GET (link, imagem de terceiros) não pode
        // gastar as tentativas de quem está logado (#2879).
        if ($this->input->method() !== 'post') {
            return redirect(site_url('mapos/minhaConta'));
        }

        $current_user = $this->mapos_model->getById($this->session->userdata('id_admin'));

        if (! $current_user) {
            $this->session->set_flashdata('error', 'Ocorreu um erro ao pesquisar usuário!');
            redirect(site_url('mapos/minhaConta'));
        }

        $erros = $this->validarFormulario('alterar_senha');

        if ($erros === [] && ($erro = $this->confirmarSenhaDoUsuario($current_user, (string) $this->input->post('oldSenha'), 'A senha atual não confere.'))) {
            $erros['oldSenha'] = $erro;
        }

        if ($erros !== []) {
            return $this->telaDaConta($erros);
        }

        if ($this->mapos_model->alterarSenha($this->input->post('novaSenha'))) {
            log_info('Alterou a própria senha.');
            $this->session->set_flashdata('success', 'Senha alterada com sucesso!');
        } else {
            $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar alterar a senha!');
        }

        redirect(site_url('mapos/minhaConta'));
    }

    /**
     * Busca geral (#2855), a da topbar: clientes, OS, produtos e serviços. Cada
     * grupo só aparece para quem pode visualizá-lo; sem termo, a tela só pede
     * o que buscar.
     */
    public function pesquisar()
    {
        $termo = mb_substr(trim((string) $this->input->get('termo')), 0, 100);
        $pode = [
            'clientes' => $this->permite('vCliente'),
            'os' => $this->permite('vOs'),
            'produtos' => $this->permite('vProduto'),
            'servicos' => $this->permite('vServico'),
        ];
        $resultados = $termo === '' ? [] : $this->mapos_model->pesquisar($termo);

        $this->data['termo'] = $termo;
        $this->data['pode'] = $pode + [
            'editar_cliente' => $this->permite('eCliente'),
            'editar_os' => $this->permite('eOs'),
            'editar_produto' => $this->permite('eProduto'),
            'editar_servico' => $this->permite('eServico'),
        ];
        foreach ($pode as $grupo => $permitido) {
            $this->data[$grupo] = $permitido ? ($resultados[$grupo] ?? []) : [];
        }
        $this->data['view'] = 'mapos/pesquisa';

        return $this->layout();
    }

    /**
     * Resultados da paleta Ctrl+K, em JSON (#2850). Mesmas permissões da
     * busca completa: um grupo que o usuário não pode ver nem é consultado.
     */
    public function buscaRapida()
    {
        $termo = mb_substr(trim((string) $this->input->get('termo')), 0, 100);
        $grupos = [];

        if (mb_strlen($termo) >= 2) {
            $this->load->helper('os');
            $r = $this->mapos_model->buscaRapida($termo);

            if ($this->permite('vCliente')) {
                $grupos[] = ['chave' => 'clientes', 'titulo' => 'Clientes e fornecedores', 'itens' => array_map(static fn ($c) => [
                    'titulo' => (string) $c->nomeCliente,
                    'detalhe' => trim(implode(' · ', array_filter([(string) $c->documento, (string) ($c->celular ?: $c->telefone)]))),
                    'url' => site_url('clientes/visualizar/' . (int) $c->idClientes),
                ], $r['clientes'])];
            }
            if ($this->permite('vOs')) {
                $grupos[] = ['chave' => 'os', 'titulo' => 'Ordens de serviço', 'itens' => array_map(static fn ($o) => [
                    'titulo' => 'OS #' . (int) $o->idOs,
                    'detalhe' => trim(implode(' · ', array_filter([(string) $o->nomeCliente, (string) $o->status]))),
                    'url' => site_url('os/visualizar/' . (int) $o->idOs),
                ], $r['os'])];
            }
            if ($this->permite('vProduto')) {
                $grupos[] = ['chave' => 'produtos', 'titulo' => 'Produtos', 'itens' => array_map(static fn ($p) => [
                    'titulo' => (string) $p->descricao,
                    'detalhe' => dinheiro($p->precoVenda) . ' · estoque ' . (float) $p->estoque,
                    'url' => site_url('produtos/visualizar/' . (int) $p->idProdutos),
                ], $r['produtos'])];
            }
            if ($this->permite('vServico')) {
                $grupos[] = ['chave' => 'servicos', 'titulo' => 'Serviços', 'itens' => array_map(static fn ($s) => [
                    'titulo' => (string) $s->nome,
                    'detalhe' => dinheiro($s->preco),
                    // Serviço não tem tela de visualização: abre a listagem (vServico) já filtrada.
                    'url' => site_url('servicos') . '?pesquisa=' . rawurlencode((string) $s->nome),
                ], $r['servicos'])];
            }
        }

        return $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: private, no-store')
            ->set_output(json_encode([
                'termo' => $termo,
                'grupos' => array_values(array_filter($grupos, static fn ($g) => $g['itens'] !== [])),
                'todos' => site_url('mapos/pesquisar') . '?termo=' . rawurlencode($termo),
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG));
    }

    public function backup()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cBackup')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para efetuar backup.');
            redirect(base_url());
        }

        $this->load->dbutil();
        $prefs = [
            'format' => 'zip',
            'foreign_key_checks' => false,
            'filename' => 'backup' . date('d-m-Y') . '.sql',
            // Segredos temporários que um backup nunca deve levar (#2879): o id da
            // linha de ci_sessions é o próprio cookie de sessão de quem está logado.
            'ignore' => ['ci_sessions', 'login_attempts', 'api_refresh_tokens', 'api_rate_limit', 'resets_de_senha'],
        ];

        $backup = $this->dbutil->backup($prefs);

        // O backup só é entregue como download. Antes ele também era "gravado"
        // em base_url() . 'backup/backup.zip': uma URL, então a gravação falhava
        // sempre; e, se funcionasse, deixaria o dump do banco numa pasta
        // pública (#2856).
        log_info('Efetuou backup do banco de dados.');

        $this->load->helper('download');
        force_download(backupNomeArquivo(time()), $backup);
    }

    /**
     * Lista dos backups automáticos (gerados por "php index.php backup/executar").
     */
    public function backups()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cBackup')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para ver os backups.');
            redirect(base_url());
        }

        $this->load->library('backup_banco');
        $this->data['menuConfiguracoes'] = 'Backup';
        $this->data['backups'] = $this->backup_banco->listar();
        $this->data['pasta'] = $this->backup_banco->pasta();
        $this->data['retencao'] = $this->backup_banco->retencaoDias();
        $this->data['view'] = 'mapos/backups';

        return $this->layout();
    }

    public function baixarBackup($nome = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cBackup')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para baixar backups.');
            redirect(base_url());
        }

        $this->load->library('backup_banco');
        $arquivo = $this->backup_banco->caminho(rawurldecode((string) $nome));
        if ($arquivo === null) {
            show_404();
        }

        log_info('Baixou o backup automático ' . basename($arquivo));
        $this->load->helper('download');
        force_download($arquivo, null);
    }

    /**
     * Emitente (#2846): dados da empresa nas impressões, nos e-mails e no PIX,
     * num formulário só (cadastra quando ainda não há, senão edita o que
     * existe; o id nunca vem do POST). O logo é opcional e troca só o arquivo
     * dele (na v4 trocar o logo apagava a pasta de uploads inteira).
     */
    public function emitente()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cEmitente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar emitente.');
            redirect(base_url());
        }

        $this->load->helper('configuracoes');
        $emitente = $this->mapos_model->getEmitente();
        $erros = [];

        if ($this->input->method() === 'post') {
            [$dados, $erros] = emitenteDadosDoFormulario($this->input->post());

            $enviouLogo = isset($_FILES['userfile']) && ($_FILES['userfile']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if ($erros === [] && $enviouLogo) {
                [$arquivo, $erroLogo] = $this->enviarImagem(FCPATH . 'assets/uploads');
                if ($arquivo === null) {
                    $erros['userfile'] = $erroLogo;
                } else {
                    $anterior = $emitente ? emitenteArquivoDoLogo($emitente->url_logo, FCPATH . 'assets/uploads') : null;
                    $dados['url_logo'] = base_url('assets/uploads/' . $arquivo);
                }
            } elseif ($erros === [] && ! $emitente) {
                $dados['url_logo'] = '';
            }

            if ($erros === []) {
                $salvou = $emitente
                    ? $this->mapos_model->editEmitente((int) $emitente->id, $dados)
                    : $this->mapos_model->addEmitente($dados);

                if ($salvou) {
                    if (! empty($anterior)) {
                        @unlink($anterior);
                    }
                    log_info($emitente ? 'Alterou informações de emitente.' : 'Adicionou informações de emitente.');
                    $this->session->set_flashdata('success', 'Dados do emitente salvos.');

                    return redirect('mapos/emitente');
                }

                $erros['_geral'] = 'Não foi possível salvar. Tente de novo.';
            }
        }

        $post = $this->input->method() === 'post' ? $this->input->post() : null;
        $campos = ['nome', 'nome_fantasia', 'cnpj', 'ie', 'inscricao_municipal', 'cep', 'rua', 'numero', 'complemento', 'bairro', 'cidade', 'estado', 'telefone', 'email'];
        $valores = [];
        foreach ($campos as $campo) {
            $valores[$campo] = $post !== null
                ? (is_scalar($post[$campo] ?? null) ? trim((string) $post[$campo]) : '')
                : (string) ($emitente->{$campo === 'estado' ? 'uf' : $campo} ?? '');
        }

        // Conferência do que falta para emitir nota (mesmo critério da emissão).
        // O módulo fiscal é opcional: sem a tabela, a tela abre com o checklist incompleto.
        $this->load->helper('emitente');
        $configFiscal = null;
        if ($this->db->table_exists('configuracoes_nfe')) {
            $this->load->model('nfe_model');
            $configFiscal = $this->nfe_model->getConfig();
        }
        $checklist = emitente_checklist_fiscal($emitente, $configFiscal, $this->certificadoPresente($configFiscal));
        $this->data['checklist'] = $checklist;
        $this->data['resumoChecklist'] = emitente_checklist_resumo($checklist);
        $this->data['configFiscalExiste'] = $configFiscal !== null;

        $this->data['menuConfiguracoes'] = 'Configuracoes';
        $this->data['emitente'] = $emitente;
        $this->data['valores'] = $valores;
        $this->data['erros'] = $erros;
        $this->data['view'] = 'mapos/emitente';

        return $this->layout();
    }

    /**
     * Há certificado A1 guardado? Não carrega o .pfx (isso depende da senha e da
     * biblioteca fiscal): só confere se o arquivo está no lugar.
     */
    private function certificadoPresente($configFiscal)
    {
        $caminho = trim((string) ($configFiscal->certificado_path ?? ''));
        if ($caminho === '') {
            return false;
        }
        if (is_file($caminho)) {
            return true;
        }

        // Deploy pode ter mudado o caminho absoluto; a pasta padrão é o fallback
        // usado também pelo CertificadoHelper.
        return is_file(APPPATH . 'arquivos_fiscais' . DIRECTORY_SEPARATOR . 'certificado' . DIRECTORY_SEPARATOR . basename($caminho));
    }

    /**
     * Grava a imagem enviada em userfile (png, jpg, bmp até 2 MB, nome
     * aleatório) e devolve [nome do arquivo, null] ou [null, mensagem]. Na
     * v4 o erro de upload aparecia cru na tela e a página parava.
     *
     * @return array{0: string|null, 1: string|null}
     */
    private function enviarImagem(string $pasta): array
    {
        if (!is_dir($pasta) && !@mkdir($pasta, DIR_WRITE_MODE, true)) {
            return [null, 'Não foi possível criar a pasta de uploads no servidor.'];
        }

        // Acima do limite do PHP o arquivo nem chega: a mensagem do CI fala em
        // "configuração do PHP", que não ajuda quem está enviando.
        if (in_array($_FILES['userfile']['error'] ?? UPLOAD_ERR_OK, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return [null, 'A imagem passa de 2 MB. Reduza o tamanho e envie de novo.'];
        }

        armazenamentoProtegerPastaPublica($pasta);

        $this->load->library('upload');

        $this->upload->initialize([
            // SVG fora da lista: é um documento XML que pode carregar script e
            // seria servido a partir da própria origem da aplicação.
            'upload_path' => $pasta,
            'allowed_types' => 'png|jpg|jpeg|bmp',
            'max_size' => 2048,
            'remove_spaces' => true,
            'encrypt_name' => true,
        ]);

        // Mensagens do upload em português: o idioma global é english, e a
        // biblioteca carrega o arquivo de idioma ao registrar cada erro (como
        // em validarFormulario()).
        $idioma = $this->config->item('language');
        $this->config->set_item('language', 'pt-br');
        try {
            $enviou = $this->upload->do_upload('userfile');
            $erro = $enviou ? null : (trim(strip_tags($this->upload->display_errors('', ''))) ?: 'Não foi possível enviar a imagem.');
        } finally {
            $this->config->set_item('language', $idioma);
        }

        if (! $enviou) {
            return [null, $erro];
        }

        // O conteúdo precisa ser mesmo uma imagem da extensão e ter um número
        // razoável de pixels (a logo vai para PDFs, que descompactam a imagem).
        if (($erroConteudo = armazenamentoValidarEnvio($this->upload->data())) !== null) {
            return [null, $erroConteudo];
        }

        return [$this->upload->data('file_name'), null];
    }

    /** Remove a logo e o arquivo dela. */
    public function removerLogo()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cEmitente')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar emitente.');
            redirect(base_url());
        }

        if ($this->input->method() !== 'post') {
            redirect(site_url('mapos/emitente'));
        }

        $id = (int) $this->input->post('id');
        if ($id < 1) {
            $this->session->set_flashdata('error', 'Emitente não informado.');
            redirect(site_url('mapos/emitente'));
        }

        $anterior = $this->mapos_model->getEmitente();
        if ($this->mapos_model->removerLogo($id)) {
            $this->apagarLogoAntiga($anterior, null);
            $this->session->set_flashdata('success', 'Logo removida.');
            log_info('Removeu a logomarca do emitente. ID: ' . $id);
        } else {
            $this->session->set_flashdata('error', 'Não foi possível remover a logo.');
        }

        redirect(site_url('mapos/emitente'));
    }

    /**
     * Apaga o arquivo da logo anterior, quando ele e desta instalacao (URL da
     * propria base) e nao coincide com o novo. Nunca apaga a pasta inteira.
     */
    private function apagarLogoAntiga($emitente, $novo = null)
    {
        $atual = trim((string) ($emitente->url_logo ?? ''));
        if ($atual === '' || $atual === (string) $novo) {
            return;
        }

        $base = base_url() . 'assets/uploads/';
        if (strpos($atual, $base) !== 0) {
            return; // logo externa: nao e nossa para apagar
        }

        $arquivo = FCPATH . 'assets/uploads' . DIRECTORY_SEPARATOR . basename($atual);
        if (is_file($arquivo)) {
            @unlink($arquivo);
        }
    }

    /**
     * Troca a foto da propria conta. O gate e o vinculo com a sessao; antes
     * exigia cUsuario (bloqueando tecnico) e gravava a chave de sessao
     * `url_image_user`, enquanto o topo le `url_image_user_admin` — a foto so
     * aparecia depois de sair e entrar.
     */
    public function uploadUserImage()
    {
        $id = (int) $this->session->userdata('id_admin');
        if ($id < 1) {
            $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar alterar sua foto.');
            redirect(site_url('mapos/minhaConta'));
        }

        $usuario = $this->mapos_model->getById($id);

        [$image, $erroUpload] = $this->enviarImagem(FCPATH . 'assets/userImage');
        if ($image === null) {
            $this->session->set_flashdata('error', $erroUpload);
            redirect(site_url('mapos/minhaConta'));
        }

        // A foto antiga sai só depois que a nova foi gravada.
        $antiga = FCPATH . 'assets/userImage/' . basename((string) $usuario->url_image_user);
        if ((string) $usuario->url_image_user !== '' && is_file($antiga)) {
            unlink($antiga);
        }
        $imageUserPath = $image;
        $retorno = $this->mapos_model->editImageUser($id, $imageUserPath);

        if ($retorno) {
            // A chave que o layout lê (a mesma do login): sem ela o avatar da topbar
            // só mudava no login seguinte.
            $this->session->set_userdata('url_image_user_admin', $imageUserPath);
            $this->session->set_flashdata('success', 'Foto alterada com sucesso.');
            log_info('Alterou a Imagem do Usuario.');
        } else {
            $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar alterar sua foto.');
        }

        redirect(site_url('mapos/minhaConta'));
    }

    /**
     * Teste de envio de e-mail COM ANEXO (simula NF/Boleto). Envia na hora
     * (fora da fila) um e-mail com um PDF de exemplo, usando o SMTP salvo.
     * Retorna JSON. Usado pelo botão na aba E-mail de Configurar Sistema.
     */
    public function testarEmailAnexo()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'mensagem' => 'Sem permissão.']));
        }

        $dest = trim((string) $this->input->post('email'));
        if (! filter_var($dest, FILTER_VALIDATE_EMAIL)) {
            return $this->output->set_content_type('application/json')->set_status_header(400)
                ->set_output(json_encode(['result' => false, 'mensagem' => 'Informe um e-mail de destino válido.']));
        }

        $emitente = $this->mapos_model->getEmitente();
        $emailEmitente = ($emitente && ! empty($emitente->email)) ? $emitente->email : '';
        $smtpUser = isset($_ENV['EMAIL_SMTP_USER']) ? trim($_ENV['EMAIL_SMTP_USER']) : '';
        // From deve bater com a conta SMTP autenticada (senão o SPF do destino
        // reprova e o e-mail é aceito mas não chega). O emitente vira Reply-To.
        $from = (strpos($smtpUser, '@') !== false) ? $smtpUser : ($emailEmitente ?: 'no-reply@localhost');
        $replyTo = $emailEmitente ?: $from;
        $nomeFrom = ($emitente && ! empty($emitente->nome)) ? $emitente->nome : 'Map-OS';

        // PDF de exemplo em arquivo temporário.
        $tmp = tempnam(sys_get_temp_dir(), 'mapteste_');
        file_put_contents($tmp, $this->gerarPdfTeste());

        $this->load->library('email');
        $this->email->clear(true);
        $this->email->from($from, $nomeFrom);
        if ($replyTo && strcasecmp($replyTo, $from) !== 0) {
            $this->email->reply_to($replyTo, $nomeFrom);
        }
        $this->email->to($dest);
        $this->email->subject('Teste de envio (NF + Boleto) - ' . $nomeFrom);
        $this->email->message(
            '<p>Este é um <strong>e-mail de teste</strong> do Map-OS.</p>'
            . '<p>Se você recebeu esta mensagem com o arquivo <strong>boleto_teste.pdf</strong> anexado, '
            . 'o envio de e-mails com anexos (NF-e/NFS-e e Boleto) está funcionando corretamente.</p>'
        );
        $this->email->attach($tmp, '', 'boleto_teste.pdf');

        $ok = $this->email->send(true); // true = envia imediatamente (não enfileira)
        $debug = $ok ? '' : $this->email->print_debugger(['headers', 'subject']);
        $this->email->registrarEnvioLog($dest, 'Teste de envio (NF + Boleto)', 'teste', $ok ? 'enviado' : 'falha', $ok ? null : $debug);
        if (is_file($tmp)) {
            unlink($tmp);
        }

        if ($ok) {
            log_info('Enviou e-mail de teste com anexo para ' . $dest);

            return $this->output->set_content_type('application/json')
                ->set_output(json_encode(['result' => true, 'mensagem' => 'E-mail de teste enviado para ' . $dest . ' com o PDF anexado. Confira a caixa de entrada (e o spam).']));
        }

        return $this->output->set_content_type('application/json')->set_status_header(400)
            ->set_output(json_encode(['result' => false, 'mensagem' => 'Falha no envio. ' . trim(strip_tags((string) $debug))]));
    }

    /**
     * Gera um PDF mínimo válido (uma página) para usar como anexo de teste.
     */
    private function gerarPdfTeste()
    {
        $stream = 'BT /F1 14 Tf 20 60 Td (Map-OS - Teste de anexo NF/Boleto) Tj ET';
        $objs = [
            1 => '<</Type/Catalog/Pages 2 0 R>>',
            2 => '<</Type/Pages/Count 1/Kids[3 0 R]>>',
            3 => '<</Type/Page/Parent 2 0 R/Resources<</Font<</F1 4 0 R>>>>/MediaBox[0 0 320 120]/Contents 5 0 R>>',
            4 => '<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>',
            5 => '<</Length ' . strlen($stream) . ">>stream\n" . $stream . "\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        for ($i = 1; $i <= 5; $i++) {
            $offsets[$i] = strlen($pdf);
            $pdf .= $i . ' 0 obj' . $objs[$i] . "endobj\n";
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        for ($i = 1; $i <= 5; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer<</Size 6/Root 1 0 R>>\nstartxref\n" . $xrefPos . "\n%%EOF";

        return $pdf;
    }

    /**
     * Log de e-mails enviados (fila e testes), com status e motivo da falha.
     */
    public function emailsLog()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cEmail')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar o log de e-mails');
            redirect(base_url());
        }

        // O historico unificado (e-mail + WhatsApp) vive na Central de Notificacoes.
        redirect(site_url('notificacoes?aba=historico'));
    }

    /**
     * Reenvia um e-mail do histórico: reenfileira a MESMA linha de email_queue
     * (com os mesmos anexos) voltando o status para "pending". O disparo
     * automático da fila (~2 min) reenvia. Requer o vínculo queue_id no log.
     */
    public function reenviarEmail($id = null)
    {
        // Ação que altera dados: só por POST (formulário com o token CSRF).
        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Ação inválida: use o botão da tela.');
            redirect(site_url('notificacoes?aba=historico'));
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cEmail')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para reenviar e-mails');
            redirect(base_url());
        }

        $this->load->model('email_envios_model');
        $log = $id ? $this->email_envios_model->getById($id) : null;
        if (! $log) {
            $this->session->set_flashdata('error', 'Registro de e-mail não encontrado.');
            redirect(site_url('notificacoes?aba=historico'));
        }

        $queueId = isset($log->queue_id) ? (int) $log->queue_id : 0;
        if ($queueId <= 0) {
            $this->session->set_flashdata('error', 'Não é possível reenviar: este envio não tem o e-mail original guardado na fila (sem anexos para reaproveitar). Gere o e-mail novamente pela origem (OS/cobrança).');
            redirect(site_url('notificacoes?aba=historico'));
        }

        $fila = $this->db->where('id', $queueId)->limit(1)->get('email_queue')->row();
        if (! $fila) {
            $this->session->set_flashdata('error', 'O e-mail original não está mais na fila; não é possível reenviar com os anexos.');
            redirect(site_url('notificacoes?aba=historico'));
        }

        // Reenfileira a mesma mensagem/anexos para novo disparo.
        $this->db->where('id', $queueId)->update('email_queue', [
            'status' => 'pending',
            'date' => date('Y-m-d H:i:s'),
        ]);

        log_info('Reenvio de e-mail solicitado (fila #' . $queueId . ' -> ' . $log->destino . ')');
        $this->session->set_flashdata('success', 'E-mail reenfileirado para ' . $log->destino . '. Será reenviado com os mesmos anexos no próximo disparo (em até ~2 min).');
        redirect(site_url('notificacoes?aba=historico'));
    }

    /**
     * Fila de e-mails (#2846), no padrão das listagens (#2852): filtro de
     * situação na URL e exclusão em modal-confirm.
     */
    public function emails()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cEmail')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar fila de e-mails');
            redirect(base_url());
        }

        $this->load->helper('configuracoes');
        $this->load->model('email_model');

        $filtros = listagemFiltros(['status' => ['pending', 'sending', 'sent', 'failed']], $this->input->get());
        $offset = (int) $this->uri->segment(3);
        $total = $this->email_model->contar($filtros);

        $this->data['menuConfiguracoes'] = 'Email';
        $this->data['filtros'] = $filtros;
        $this->data['total'] = $total;
        $this->data['results'] = $this->email_model->listar($filtros, (int) $this->data['configuration']['per_page'], $offset);
        $this->data['paginacao'] = $this->paginacao(site_url('mapos/emails'), $total, $offset, null, $filtros);
        $this->data['view'] = 'emails/emails';

        return $this->layout();
    }

    public function excluirEmail()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cEmail')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir e-mail da fila.');
            redirect(base_url());
        }

        $id = (int) $this->input->post('id');
        $voltar = site_url('mapos/emails') . listagemQuery(listagemFiltros(['status' => ['pending', 'sending', 'sent', 'failed']], $this->input->get()));

        $this->load->model('email_model');
        if ($id <= 0 || !$this->email_model->getById($id)) {
            $this->session->set_flashdata('error', 'E-mail não encontrado na fila.');
            redirect($voltar);
        }

        $this->email_model->delete('email_queue', 'id', $id);
        log_info('Removeu um e-mail da fila de envio. ID: ' . $id);

        $this->session->set_flashdata('success', 'E-mail removido da fila.');
        redirect($voltar);
    }

    /**
     * Configurações do sistema (#2846), em abas por link (?aba=). Cada aba é
     * um formulário que grava só os campos dela, na tabela configuracoes ou
     * no .env (configuracaoCampos()). Segredos do .env não voltam para a tela
     * e, em branco, ficam como estão.
     */
    /**
     * Aba MCP: situação, chaves de API e, num POST, criar ou revogar uma chave.
     * A chave nova vai direto para esta resposta e não é guardada em lugar
     * nenhum. Quem não é administrador só cria e revoga as próprias.
     */
    private function dadosDaAbaMcp(): array
    {
        $this->load->model('api_chaves_model');
        $this->load->model('usuarios_model');
        $this->load->helper('usuarios');

        $eu = (int) $this->session->userdata('id_admin');
        $admin = $eu === USUARIO_SUPER_ADMIN || (int) $this->session->userdata('permissao') === PERMISSAO_ADMIN;
        $dono = $admin ? null : $eu;
        $disponivel = $this->api_chaves_model->disponivel();
        $nova = null;
        $erro = null;

        $porModulo = $disponivel && $this->api_chaves_model->porModulo();

        if ($disponivel && $this->input->method() === 'post') {
            if ($this->input->post('acao') === 'revogar') {
                if ($this->api_chaves_model->revogar((int) $this->input->post('id'), $dono)) {
                    log_info('Revogou uma chave de API. ID: ' . (int) $this->input->post('id'));
                    $this->session->set_flashdata('success', 'Chave revogada.');
                } else {
                    $this->session->set_flashdata('error', 'Chave não encontrada ou já revogada.');
                }
                redirect(site_url('mapos/configurar') . '?aba=mcp');
            }

            if ($this->input->post('acao') === 'permissoes' && $porModulo) {
                $id = (int) $this->input->post('id');
                $modulos = apiChaveModulosValidos($this->input->post('modulos'));
                if ($this->api_chaves_model->definirModulos($id, $modulos, $dono)) {
                    log_info('Alterou as permissões de uma chave de API. ID: ' . $id);
                    $this->session->set_flashdata('success', 'Permissões da chave salvas.');
                } else {
                    $this->session->set_flashdata('error', 'Chave não encontrada ou já revogada.');
                }
                redirect(site_url('mapos/configurar') . '?aba=mcp');
            }

            $nome = trim((string) $this->input->post('nome'));
            $modulos = apiChaveModulosValidos($this->input->post('modulos'));
            $alvo = $admin ? (int) $this->input->post('usuarios_id') : $eu;
            $usuario = $alvo > 0 ? $this->usuarios_model->getById($alvo) : null;

            if ($nome === '' || mb_strlen($nome) > 80) {
                $erro = 'Dê um nome de até 80 caracteres para a chave.';
            } elseif (! $porModulo) {
                $erro = 'Atualize o banco de dados (aba Atualizações) para criar chaves.';
            } elseif ($modulos === []) {
                $erro = 'Libere pelo menos um módulo para a chave.';
            } elseif (! $usuario || (int) $usuario->situacao !== 1) {
                $erro = 'Escolha um usuário ativo.';
            } elseif (usuarioPodeSerEditadoPor($alvo, $eu) !== null) {
                $erro = 'Só o próprio administrador principal cria chaves para a conta dele.';
            } else {
                $nova = $this->api_chaves_model->criar($alvo, $nome, 'modulos', $modulos);
                log_info('Criou uma chave de API para o usuário ' . $alvo . '.');
                $this->output->set_header('Cache-Control: no-store');
            }
        }

        $usuarios = [];
        if ($admin) {
            foreach ($this->db->select('idUsuarios, nome')->where('situacao', 1)->order_by('nome')->get('usuarios')->result() as $u) {
                $usuarios[(string) $u->idUsuarios] = $u->nome;
            }
        }

        return configuracaoMcp(base_url(), $_ENV, $nova) + [
            'disponivel' => $disponivel,
            'por_modulo' => $porModulo,
            'chaves' => $disponivel ? $this->api_chaves_model->listar($dono) : [],
            'usuarios' => $usuarios,
            'eu' => (string) $eu,
            'nova' => $nova,
            'erro' => $erro,
            'csrf_nome' => $this->security->get_csrf_token_name(),
            'csrf' => $this->security->get_csrf_hash(),
        ];
    }

    public function configurar()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar o sistema');
            redirect(base_url());
        }

        $this->load->helper(['configuracoes', 'os']);
        $aba = listagemFiltros(['aba' => array_keys(CONFIG_ABAS)], $this->input->get())['aba'] ?? 'geral';
        $erros = [];

        if ($this->input->method() === 'post' && ! in_array($aba, ['sistema', 'mcp'], true)) {
            [$config, $env, $erros] = configuracaoDadosDoFormulario($aba, $this->input->post());

            if ($erros === [] && $env !== [] && !$this->gravarEnv($env)) {
                $erros['_geral'] = 'Não foi possível gravar o arquivo application/.env. Confira a permissão de escrita.';
            }

            if ($erros === [] && ($config === [] || $this->mapos_model->saveConfiguracao($config))) {
                log_info('Alterou as configurações do sistema (' . CONFIG_ABAS[$aba] . ').');
                $this->session->set_flashdata('success', 'Configurações salvas.');

                return redirect('mapos/configurar' . ($aba === 'geral' ? '' : listagemQuery(['aba' => $aba])));
            }

            $erros['_geral'] ??= 'Não foi possível salvar. Tente de novo.';
        }

        $this->data['menuConfiguracoes'] = 'Sistema';
        $this->data['aba'] = $aba;
        $this->data['campos'] = configuracaoCampos($aba);
        $this->data['valores'] = configuracaoValores($aba, $this->input->method() === 'post' ? $this->input->post() : null, $this->data['configuration'], $_ENV);
        $this->data['erros'] = $erros;
        $this->data['pode_backup'] = $this->permite('cBackup');
        $this->data['tema_pessoal'] = configuracaoTemaPessoal($this->data['configuration']);
        $this->data['mcp'] = $aba === 'mcp' ? $this->dadosDaAbaMcp() : null;
        $this->data['view'] = 'mapos/configurar';

        return $this->layout();
    }

    /** Grava as chaves no application/.env (configuracaoEnvAtualizado()). */
    private function gravarEnv(array $valores): bool
    {
        $arquivo = dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . '.env';
        $conteudo = is_readable($arquivo) ? (string) file_get_contents($arquivo) : '';

        return is_writable($arquivo) && file_put_contents($arquivo, configuracaoEnvAtualizado($conteudo, $valores)) !== false;
    }

    public function atualizarBanco()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar o sistema');
            redirect(base_url());
        }

        // Só por POST (com o token CSRF): na v4 bastava abrir o link.
        if ($this->input->method() !== 'post') {
            return redirect(site_url('mapos/configurar?aba=sistema'));
        }

        $this->load->library('migration');

        try {
            $resultado = $this->migration->latest();
        } catch (Throwable $erro) {
            // Uma migration que não consegue terminar (p. ex. STORAGE_PATH sem permissão) para aqui
            // com a causa; a versão do banco fica na última que concluiu e a próxima tentativa continua dela.
            log_message('error', 'Atualizar banco: ' . $erro->getMessage());
            $this->session->set_flashdata('error', 'A atualização do banco parou: ' . $erro->getMessage());

            return redirect(site_url('mapos/configurar?aba=sistema'));
        }

        if ($resultado === false) {
            $this->session->set_flashdata('error', $this->migration->error_string());
        } else {
            $this->session->set_flashdata('success', 'Banco de dados atualizado com sucesso!');

            return redirect(base_url());
        }

        return redirect(site_url('mapos/configurar?aba=sistema'));
    }

    /**
     * Tela da atualização do Map-OS (#2871): consulta a última release do
     * GitHub e mostra a versão, o changelog e o botão de aplicar. Nada é
     * baixado aqui.
     */
    public function atualizacao()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar o sistema');

            return redirect(base_url());
        }

        $this->load->library('github_updater');

        $release = null;
        $erro = null;
        try {
            $release = $this->github_updater->ultimaRelease();
        } catch (Throwable $e) {
            log_message('error', 'Atualização do Map-OS: ' . $e->getMessage());
            $erro = 'Não foi possível consultar as releases no GitHub agora. Tente de novo em alguns minutos.';
        }

        $this->data['versao_atual'] = $this->github_updater->versaoAtual();
        $this->data['release'] = $release;
        $this->data['tem_atualizacao'] = $this->github_updater->temAtualizacao($release);
        $this->data['versao_principal'] = $this->github_updater->mudaVersaoPrincipal($release);
        $this->data['guia_versao_principal'] = $this->data['versao_principal'] ? $this->github_updater->guiaDaVersaoPrincipal($release) : null;
        $this->data['problemas'] = $this->github_updater->problemasDoAmbiente();
        $this->data['erro'] = $erro;
        $this->data['view'] = 'mapos/atualizacao';

        return $this->layout();
    }

    /**
     * Aplica a atualização escolhida na tela (POST com CSRF e a tag). O
     * download só vem da release com tag e é conferido pelo SHA256; ver
     * Github_updater::atualizar().
     */
    public function atualizarMapos()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar o sistema');

            return redirect(base_url());
        }

        if ($this->input->method() !== 'post') {
            return redirect(site_url('mapos/atualizacao'));
        }

        $this->load->library('github_updater');

        try {
            $resultado = $this->github_updater->atualizar((string) $this->input->post('versao'), $this->input->post('confirmar_versao_principal') === '1');
            log_info('Atualizou o Map-OS para a versão ' . $resultado['versao'] . '.');
            $this->session->set_flashdata('success', 'Map-OS atualizado para a versão ' . $resultado['versao'] . '. Agora clique em "Atualizar banco de dados" para aplicar as mudanças das tabelas.');

            return redirect(site_url('mapos/configurar?aba=sistema'));
        } catch (Throwable $e) {
            log_message('error', 'Atualização do Map-OS: ' . $e->getMessage());
            $this->session->set_flashdata('error', $e instanceof RuntimeException ? $e->getMessage() : 'Erro ao atualizar o Map-OS. Veja o log da aplicação.');

            return redirect(site_url('mapos/atualizacao'));
        }
    }

    public function calendario()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }
        $this->load->model('os_model');
        // Status fora da lista é ignorado (mostra todos).
        $status = listagemFiltros(['status' => array_keys(OS_STATUS_VARIANTES)], $this->input->get())['status'] ?? null;
        // O FullCalendar manda start/end em ISO 8601; sem eles (ou com lixo) a
        // consulta virava `dataFinal >= NULL` e quebrava com erro 500 (#2901).
        $start = dataIsoParaYmd($this->input->get('start'));
        $end = dataIsoParaYmd($this->input->get('end'));

        if ($start === null || $end === null || $start > $end) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['error' => 'Informe start e end válidos (AAAA-MM-DD).']));
        }

        $allOs = $this->mapos_model->calendario(
            $start,
            $end,
            $status
        );
        // Só texto e URLs (painelEventoDaOs()); o painel monta o modal.
        $this->load->helper(['os', 'painel']);
        $podeEditar = $this->permite('eOs');
        $events = array_map(fn ($os) => painelEventoDaOs(
            $os,
            site_url('os/visualizar/' . (int) $os->idOs),
            $podeEditar && $this->os_model->isEditable($os->idOs) ? site_url('os/editar/' . (int) $os->idOs) : null
        ), $allOs);

        return $this->output
            ->set_content_type('application/json')
            ->set_status_header(200)
            ->set_output(json_encode($events));
    }
}
