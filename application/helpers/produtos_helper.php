<?php

/**
 * Regras do cadastro de produtos (#2841), fora do controller para serem
 * testadas.
 */
if (! function_exists('unidadesDeMedida')) {
    /**
     * Unidades de medida, sigla => "SIGLA — descrição", da tabela que a v4
     * carregava por AJAX (assets/json/tabela_medidas.json).
     *
     * @return array<string, string>
     */
    function unidadesDeMedida(): array
    {
        static $unidades = null;

        if ($unidades === null) {
            $raiz = defined('FCPATH') ? FCPATH : dirname(APPPATH) . DIRECTORY_SEPARATOR;
            $dados = json_decode((string) @file_get_contents($raiz . 'assets/json/tabela_medidas.json'), true);
            $unidades = [];
            foreach ((array) ($dados['medidas'] ?? []) as $medida) {
                $sigla = trim((string) ($medida['sigla'] ?? ''));
                if ($sigla !== '') {
                    $descricao = trim((string) ($medida['descricao'] ?? ''));
                    $unidades[$sigla] = $descricao !== '' && strcasecmp($descricao, $sigla) !== 0 ? $sigla . ' — ' . mb_convert_case($descricao, MB_CASE_TITLE, 'UTF-8') : $sigla;
                }
            }
        }

        return $unidades;
    }
}

if (! function_exists('produtoDadosDoFormulario')) {
    /**
     * Dados da tabela produtos a partir do POST já validado. Os preços já vêm
     * convertidos por valorDecimal(); estoques são inteiros não negativos.
     *
     * @param  mixed  $post  $this->input->post()
     */
    function produtoDadosDoFormulario($post, string $precoCompra, string $precoVenda): array
    {
        $post = is_array($post) ? $post : [];
        $texto = static fn (string $campo): string => is_string($post[$campo] ?? null) ? trim($post[$campo]) : '';
        $inteiro = static fn (string $campo): int => max(0, (int) $texto($campo));
        $digitos = static fn (string $campo): string => (string) preg_replace('/\D/', '', $texto($campo));

        return [
            'codDeBarra' => $texto('codDeBarra'),
            'descricao' => $texto('descricao'),
            'unidade' => $texto('unidade'),
            // Identificação do item (a cliente exige na OS): código do fabricante e EAN/GTIN.
            'cod_fabricante' => mb_substr($texto('cod_fabricante'), 0, 60),
            'ean' => $digitos('ean'),
            // Dados fiscais do fork: só dígitos (NCM 8, CEST 7, CFOP 4).
            'ncm' => $digitos('ncm'),
            'cest' => $digitos('cest'),
            'cfop' => $digitos('cfop'),
            'precoCompra' => $precoCompra,
            'precoVenda' => $precoVenda,
            'estoque' => $inteiro('estoque'),
            'estoqueMinimo' => $texto('estoqueMinimo') === '' ? null : $inteiro('estoqueMinimo'),
            'entrada' => empty($post['entrada']) ? 0 : 1,
            'saida' => empty($post['saida']) ? 0 : 1,
        ];
    }
}

if (! function_exists('produtoEanValido')) {
    /**
     * EAN/GTIN válido: 8, 12, 13 ou 14 dígitos e o dígito verificador GS1
     * correto. Vazio não passa por aqui (o campo é opcional).
     */
    function produtoEanValido(string $ean): bool
    {
        if (! preg_match('/^\d+$/', $ean) || ! in_array(strlen($ean), [8, 12, 13, 14], true)) {
            return false;
        }

        $digitos = array_map('intval', str_split($ean));
        $verificador = array_pop($digitos);
        $soma = 0;
        // Pesos 3,1,3,1... da direita para a esquerda, sem contar o verificador.
        foreach (array_reverse($digitos) as $i => $d) {
            $soma += $d * ($i % 2 === 0 ? 3 : 1);
        }

        return (10 - $soma % 10) % 10 === $verificador;
    }
}

if (! function_exists('produtoItemDadosFiscais')) {
    /**
     * Código do fabricante, NCM e EAN de um item da OS, vindos do formulário de
     * edição do item. Campo vazio grava NULL (vale o do cadastro do produto).
     * NCM: 8 dígitos. EAN: 8, 12, 13 ou 14 dígitos com o dígito verificador GS1.
     *
     * @param  mixed  $post  $this->input->post()
     * @return array{0: array<string, string|null>, 1: array<string, string>}  dados e erros por campo
     */
    function produtoItemDadosFiscais($post): array
    {
        $post = is_array($post) ? $post : [];
        $texto = static fn (string $campo): string => is_string($post[$campo] ?? null) ? trim($post[$campo]) : '';
        $digitos = static fn (string $campo): string => (string) preg_replace('/\D/', '', $texto($campo));

        $erros = [];
        $cod = $texto('cod_fabricante');
        if (mb_strlen($cod) > 60) {
            $erros['cod_fabricante'] = 'O código do fabricante tem no máximo 60 caracteres.';
        }
        $ncm = $digitos('ncm');
        if ($ncm !== '' && strlen($ncm) !== 8) {
            $erros['ncm'] = 'O NCM tem 8 dígitos, ou deixe em branco para usar o do cadastro.';
        }
        $ean = $digitos('ean');
        if ($ean !== '' && ! produtoEanValido($ean)) {
            $erros['ean'] = 'EAN/GTIN inválido: confira os dígitos (8, 12, 13 ou 14), ou deixe em branco.';
        }

        return [
            [
                'cod_fabricante' => $cod === '' ? null : $cod,
                'ncm' => $ncm === '' ? null : $ncm,
                'ean' => $ean === '' ? null : $ean,
            ],
            $erros,
        ];
    }
}

if (! function_exists('produtoEstoqueBaixo')) {
    /** No mínimo ou abaixo dele, com mínimo definido. */
    function produtoEstoqueBaixo(object $produto): bool
    {
        $minimo = (int) ($produto->estoqueMinimo ?? 0);

        return $minimo > 0 && (int) $produto->estoque <= $minimo;
    }
}
