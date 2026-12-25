<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Produtos extends MY_Controller
{
    /** Filtros da listagem, na query string (listagemFiltros()). */
    public const FILTROS = [
        'pesquisa' => 'texto',
        'estoque' => ['baixo'],
    ];

    public function __construct()
    {
        parent::__construct();

        $this->load->helper('form');
        $this->load->helper('classificacao_fiscal');
        $this->load->model('produtos_model');
        $this->load->helper('produtos');
        $this->data['menuProdutos'] = 'Produtos';
    }

    public function index()
    {
        $this->gerenciar();
    }

    /**
     * Listagem de produtos (#2841), no padrão das listagens (#2852), com o
     * filtro de estoque baixo e as etiquetas em modal.
     */
    public function gerenciar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar produtos.');
            redirect(base_url());
        }

        $filtros = listagemFiltros(self::FILTROS, $this->input->get());
        $offset = (int) $this->uri->segment(3);
        $this->load->helper('cadastros_tabela');
        // Registros por página escolhidos na barra da tabela; a paginação lê o tamanho da configuração.
        $porPagina = listagemPorPagina($this->input->get(), (int) $this->data['configuration']['per_page']);
        $this->data['configuration']['per_page'] = $porPagina;
        $this->data['por_pagina'] = $porPagina;
        $total = $this->produtos_model->contar($filtros);

        $this->data['filtros'] = $filtros;
        $this->data['total'] = $total;
        $this->data['results'] = $this->produtos_model->listar($filtros, $porPagina, $offset);
        $this->data['paginacao'] = $this->paginacao(site_url('produtos/gerenciar'), $total, $offset, null, $filtros + listagemPorPaginaNaUrl($this->input->get()));
        $this->data['pode'] = [
            'adicionar' => $this->permite('aProduto'),
            'editar' => $this->permite('eProduto'),
            'excluir' => $this->permite('dProduto'),
            'etiquetas' => $this->permite('rProduto'),
        ];

        if ($this->data['pode']['adicionar']) {
        }

        $this->data['view'] = 'produtos/produtos';

        return $this->layout();
    }

    public function adicionar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar produtos.');
            redirect(base_url());
        }

        return $this->formulario(null);
    }

    public function editar()
    {
        $produto = $this->produtoDaUrl();

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar produtos.');
            redirect(base_url());
        }

        return $this->formulario($produto);
    }

    /**
     * Formulário de produto (#2841), no padrão dos formulários (#2851). O id
     * editado é o da URL; os preços aceitam "1.234,56" ou "1234.56".
     */
    private function formulario(?object $produto)
    {
        $erros = [];

        if ($this->input->method() === 'post') {
            $erros = $this->validarFormulario('produtos');
            $precos = [];
            foreach (['precoCompra', 'precoVenda'] as $campo) {
                $precos[$campo] = valorDecimal($this->input->post($campo));
                if (! isset($erros[$campo]) && $precos[$campo] === null) {
                    $erros[$campo] = 'Informe o valor em reais, como 150,00 (até 99.999.999,99).';
                }
            }

            // Código fiscal incompleto só apareceria na emissão da nota.
            foreach (['ncm' => ['O NCM', 8], 'cest' => ['O CEST', 7], 'cfop' => ['O CFOP', 4]] as $campo => [$nome, $digitos]) {
                $informado = trim((string) $this->input->post($campo));
                if (! isset($erros[$campo]) && $informado !== '' && strlen((string) preg_replace('/\D/', '', $informado)) !== $digitos) {
                    $erros[$campo] = $nome . ' tem ' . $digitos . ' dígitos, ou deixe em branco.';
                }
            }

            $ean = (string) preg_replace('/\D/', '', (string) $this->input->post('ean'));
            if (! isset($erros['ean']) && $ean !== '' && ! produtoEanValido($ean)) {
                $erros['ean'] = 'EAN/GTIN inválido: informe 8, 12, 13 ou 14 dígitos com o dígito verificador correto, ou deixe em branco.';
            }

            if ($erros === []) {
                $dados = produtoDadosDoFormulario($this->input->post(), $precos['precoCompra'], $precos['precoVenda']);
                $estoqueNovo = $dados['estoque'];
                if ($produto !== null) {
                    // Na edição o estoque é gravado por ajustarEstoque(), que registra a diferença no histórico.
                    unset($dados['estoque']);
                }
                $dados = classificacao_aplicar_post($dados, 'produto', 'produtos');

                $salvou = $produto === null
                    ? $this->produtos_model->add('produtos', $dados)
                    : $this->produtos_model->edit('produtos', $dados, 'idProdutos', (int) $produto->idProdutos);

                if ($salvou) {
                    if ($produto === null && $estoqueNovo != 0) {
                        $this->produtos_model->registrarMovimentacao($this->db->insert_id(), $estoqueNovo, 0, $estoqueNovo, ['tipo' => 'cadastro', 'observacao' => 'Estoque inicial']);
                    } elseif ($produto !== null && trim((string) $this->input->post('estoque')) !== '') {
                        $this->produtos_model->ajustarEstoque((int) $produto->idProdutos, $estoqueNovo, ['observacao' => 'Alterado na edição do produto']);
                    }
                    log_info($produto === null ? 'Adicionou um produto' : 'Alterou um produto. ID: ' . (int) $produto->idProdutos);
                    $this->session->set_flashdata('success', $produto === null ? 'Produto cadastrado com sucesso!' : 'Alterações salvas.');

                    return redirect($produto === null ? 'produtos' : 'produtos/visualizar/' . (int) $produto->idProdutos);
                }

                $erros['_geral'] = 'Não foi possível salvar. Tente de novo.';
            }
        }

        $post = $this->input->method() === 'post' ? $this->input->post() : null;
        $valores = [];
        foreach (['codDeBarra', 'descricao', 'unidade', 'cod_fabricante', 'ean', 'ncm', 'cest', 'cfop', 'precoCompra', 'precoVenda', 'estoque', 'estoqueMinimo'] as $campo) {
            $valores[$campo] = is_array($post) ? (is_string($post[$campo] ?? null) ? $post[$campo] : '') : (string) ($produto->{$campo} ?? '');
        }
        // Novo produto: entra e sai do estoque, como na v4.
        foreach (['entrada', 'saida'] as $campo) {
            $valores[$campo] = is_array($post) ? ! empty($post[$campo]) : ($produto === null || (bool) $produto->{$campo});
        }

        $this->data['produto'] = $produto;
        $this->data['valores'] = $valores;
        $this->data['classificacao'] = classificacao_valores($produto, $post, 'produto');
        $this->data['erros'] = $erros;
        $this->data['view'] = 'produtos/formulario';

        return $this->layout();
    }

    /**
     * Ficha do produto (#2841): dados, preços com o lucro e a entrada de
     * estoque.
     */
    public function visualizar()
    {
        $produto = $this->produtoDaUrl();

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar produtos.');
            redirect(base_url());
        }

        $this->data['produto'] = $produto;
        $this->data['pode'] = [
            'editar' => $this->permite('eProduto'),
            'excluir' => $this->permite('dProduto'),
        ];

        $this->data['movimentacoes'] = $this->produtos_model->getMovimentacoes(['produto' => (int) $produto->idProdutos], 15);
        $this->data['view'] = 'produtos/visualizar';

        return $this->layout();
    }

    public function excluir()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir produtos.');
            redirect(base_url());
        }

        $id = (int) $this->input->post('id');
        if ($id <= 0) {
            $this->session->set_flashdata('error', 'Erro ao tentar excluir produto.');
            redirect(site_url('produtos'));
        }

        $this->produtos_model->delete('produtos_os', 'produtos_id', $id);
        $this->produtos_model->delete('itens_de_vendas', 'produtos_id', $id);
        $this->produtos_model->delete('produtos', 'idProdutos', $id);

        log_info('Removeu um produto. ID: ' . $id);

        $this->session->set_flashdata('success', 'Produto excluído com sucesso!');
        redirect(site_url('produtos') . listagemQuery(listagemFiltros(self::FILTROS, $this->input->get())));
    }

    /**
     * Historico de movimentacao de estoque (todos os produtos ou ?produto=ID).
     */
    public function movimentacoes()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar produtos.');
            redirect(base_url());
        }

        $data = function ($valor) {
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $valor) ? $valor : '';
        };
        $tipo = (string) $this->input->get('tipo');
        $filtros = [
            'tipo' => in_array($tipo, ['os', 'venda', 'tecnico', 'projeto', 'api', 'ajuste', 'cadastro', 'inventario'], true) ? $tipo : '',
            'de' => $data($this->input->get('de')),
            'ate' => $data($this->input->get('ate')),
        ];
        $produto = $this->input->get('produto') ? $this->produtos_model->getById((int) $this->input->get('produto')) : null;
        $consulta = $filtros + ['produto' => $produto ? $produto->idProdutos : null];

        // O segmento 3 da URL não existe aqui: o início da página vai na query string (?inicio=).
        $porPagina = (int) $this->data['configuration']['per_page'];
        $offset = max(0, (int) $this->input->get('inicio'));
        $total = $this->produtos_model->contarMovimentacoes($consulta);

        $this->data['filtros'] = $filtros;
        $this->data['produto'] = $produto;
        $this->data['total'] = $total;
        $this->data['movimentacoes'] = $this->produtos_model->getMovimentacoes($consulta, $porPagina, $offset);
        $this->data['paginacao'] = $this->paginacao(site_url('produtos/movimentacoes'), $total, $offset, 'inicio', array_filter($filtros + ['produto' => $produto ? (string) $produto->idProdutos : '']));
        $this->data['pode'] = ['inventarios' => $this->permite('vProduto')];
        $this->data['view'] = 'produtos/movimentacoes';

        return $this->layout();
    }

    /**
     * Soma (ou, com número negativo, retira) uma quantidade do estoque. A
     * conta é feita no banco (estoque = estoque + ?): o valor atual não vem
     * mais do navegador.
     */
    public function atualizar_estoque()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para atualizar estoque de produtos.');
            redirect(base_url());
        }

        $produto = $this->produtos_model->getById((int) $this->input->post('id'));
        if (! $produto) {
            $this->session->set_flashdata('error', 'Produto não encontrado.');
            redirect(site_url('produtos'));
        }

        $quantidade = filter_var($this->input->post('quantidade'), FILTER_VALIDATE_INT);
        // Da listagem, volta para ela com os mesmos filtros (vêm na query string).
        $destino = $this->input->post('voltar') === 'lista'
            ? site_url('produtos') . listagemQuery(listagemFiltros(self::FILTROS, $this->input->get()))
            : site_url('produtos/visualizar/' . (int) $produto->idProdutos);

        if ($quantidade === false || $quantidade === 0 || abs($quantidade) > 1000000) {
            $this->session->set_flashdata('error', 'Informe uma quantidade inteira diferente de zero (negativa para retirar).');
            redirect($destino);
        }

        if ((int) $produto->estoque + $quantidade < 0) {
            $this->session->set_flashdata('error', 'O estoque não pode ficar negativo: há ' . (int) $produto->estoque . ' em estoque.');
            redirect($destino);
        }

        $this->produtos_model->updateEstoque((int) $produto->idProdutos, abs($quantidade), $quantidade > 0 ? '+' : '-', ['tipo' => 'ajuste', 'observacao' => 'Entrada/saída manual de estoque']);
        log_info('Atualizou estoque de um produto. ID: ' . (int) $produto->idProdutos . ' (' . sprintf('%+d', $quantidade) . ')');

        $this->session->set_flashdata('success', 'Estoque atualizado: ' . sprintf('%+d', $quantidade) . ' (agora ' . ((int) $produto->estoque + $quantidade) . ').');
        redirect($destino);
    }

    /** Produto do segmento 3 da URL, ou redireciona para a listagem. */
    private function produtoDaUrl(): object
    {
        $produto = is_numeric($this->uri->segment(3)) ? $this->produtos_model->getById((int) $this->uri->segment(3)) : null;
        if (! $produto) {
            $this->session->set_flashdata('error', 'Produto não encontrado ou parâmetro inválido.');
            redirect('produtos/gerenciar');
        }

        return $produto;
    }
}
