<?php

/*
 * Apoio das views do RH, do ponto e da área do colaborador (UI v5).
 *
 * Só reúne o que se repete entre as telas: rótulos, o pill de situação das
 * solicitações, formatação e a montagem de blocos de layout dentro dos
 * slots dos componentes (modal, card). Nada aqui imprime direto: as funções
 * devolvem texto, arrays de props ou HtmlSeguro feito só de partes seguras.
 */

if (! function_exists('rhTiposBatida')) {
    /** @return array<string, string> */
    function rhTiposBatida(): array
    {
        return [
            'entrada' => 'Entrada',
            'saida' => 'Saída',
            'inicio_intervalo' => 'Início do intervalo',
            'fim_intervalo' => 'Fim do intervalo',
        ];
    }
}

if (! function_exists('rhTiposBatidaCurtos')) {
    /** @return array<string, string> */
    function rhTiposBatidaCurtos(): array
    {
        return [
            'entrada' => 'Entrada',
            'saida' => 'Saída',
            'inicio_intervalo' => 'Início int.',
            'fim_intervalo' => 'Fim int.',
        ];
    }
}

if (! function_exists('rhTiposAusencia')) {
    /** @return array<string, string> */
    function rhTiposAusencia(): array
    {
        return ['ferias' => 'Férias', 'folga' => 'Folga', 'atestado' => 'Atestado', 'licenca' => 'Licença'];
    }
}

if (! function_exists('rhTiposLancamento')) {
    /** @return array<string, string> */
    function rhTiposLancamento(): array
    {
        return [
            'hora_extra' => 'Hora extra', 'adicional' => 'Adicional', 'comissao' => 'Comissão', 'bonus' => 'Bônus',
            'adiantamento' => 'Adiantamento', 'desconto' => 'Desconto', 'falta' => 'Falta', 'vale' => 'Vale',
        ];
    }
}

if (! function_exists('rhRotulosDemonstrativo')) {
    /** @return array<string, string> */
    function rhRotulosDemonstrativo(): array
    {
        return [
            'hora_extra' => 'Horas extras', 'adicional' => 'Adicional', 'comissao' => 'Comissão', 'bonus' => 'Bônus',
            'adiantamento' => 'Adiantamento', 'desconto' => 'Desconto', 'falta' => 'Falta', 'vale' => 'Vale',
            'inss' => 'INSS', 'irrf' => 'IRRF', 'vale_transporte' => 'Vale-transporte', 'salario' => 'Salário base',
        ];
    }
}

if (! function_exists('rhStatusPill')) {
    /**
     * Props do pill-status de uma solicitação ou batida.
     *
     * @return array{label: string, variant: string}
     */
    function rhStatusPill(?string $status): array
    {
        $mapa = [
            'pendente' => ['Pendente', 'warning'],
            'aprovado' => ['Aprovada', 'success'],
            'aprovada' => ['Aprovada', 'success'],
            'recusado' => ['Recusada', 'danger'],
            'recusada' => ['Recusada', 'danger'],
            'rejeitado' => ['Rejeitada', 'danger'],
            'ajustado' => ['Ajustada', 'warning'],
            'valido' => ['Válida', 'success'],
        ];
        $chave = strtolower((string) $status);

        return isset($mapa[$chave])
            ? ['label' => $mapa[$chave][0], 'variant' => $mapa[$chave][1]]
            : ['label' => ucfirst((string) $status), 'variant' => 'neutral'];
    }
}

if (! function_exists('rhBrl')) {
    function rhBrl($valor): string
    {
        return 'R$ ' . number_format((float) $valor, 2, ',', '.');
    }
}

if (! function_exists('rhDataBr')) {
    function rhDataBr($data, string $formato = 'd/m/Y'): string
    {
        $ts = $data ? strtotime((string) $data) : false;

        return $ts === false ? '-' : date($formato, $ts);
    }
}

if (! function_exists('rhIniciais')) {
    function rhIniciais($nome): string
    {
        $partes = preg_split('/\s+/', trim((string) $nome)) ?: [];
        $partes = array_values(array_filter($partes, static fn ($p) => $p !== ''));
        if ($partes === []) {
            return '?';
        }
        $primeira = mb_strtoupper(mb_substr($partes[0], 0, 1));
        $ultima = count($partes) > 1 ? mb_strtoupper(mb_substr($partes[count($partes) - 1], 0, 1)) : '';

        return $primeira . $ultima;
    }
}

if (! function_exists('rhMapaUrl')) {
    /** Link de mapa para uma coordenada (sem embutir mapa: a CSP não deixa). */
    function rhMapaUrl($latitude, $longitude): string
    {
        return 'https://www.google.com/maps?q=' . rawurlencode($latitude . ',' . $longitude);
    }
}

if (! function_exists('rhJson')) {
    /** JSON para data-* (o componente ou e() escapa o atributo). */
    function rhJson($dados): string
    {
        return (string) json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
}

if (! function_exists('rhBloco')) {
    /**
     * Elemento de layout para o slot de um componente: junta filhos que já são
     * HtmlSeguro (saída de component()) ou texto, que é escapado.
     *
     * @param list<HtmlSeguro|string> $filhos
     * @param array<string, string>   $atributos valores escapados aqui
     */
    function rhBloco(string $classe, array $filhos, string $tag = 'div', array $atributos = []): HtmlSeguro
    {
        if (! in_array($tag, ['div', 'fieldset', 'section', 'p', 'span', 'dl'], true)) {
            throw new InvalidArgumentException('Tag inválida para rhBloco.');
        }

        $attrs = ' class="' . e($classe) . '"';
        foreach ($atributos as $nome => $valor) {
            if (! preg_match('/^[a-z][a-z0-9-]*$/', (string) $nome) || str_starts_with((string) $nome, 'on')) {
                throw new InvalidArgumentException('Atributo inválido para rhBloco.');
            }
            $attrs .= ' ' . $nome . '="' . e((string) $valor) . '"';
        }

        $html = '';
        foreach ($filhos as $filho) {
            $html .= $filho instanceof HtmlSeguro ? (string) $filho : e((string) $filho);
        }

        return new HtmlSeguro('<' . $tag . $attrs . '>' . $html . '</' . $tag . '>');
    }
}

if (! function_exists('rhCsrf')) {
    /** Campo oculto do token CSRF, para formulários montados em slots. */
    function rhCsrf(object $ci): HtmlSeguro
    {
        return new HtmlSeguro('<input type="hidden" name="' . e($ci->security->get_csrf_token_name()) . '" value="' . e($ci->security->get_csrf_hash()) . '">');
    }
}

if (! function_exists('rhAvatar')) {
    /**
     * Foto do colaborador, ou as iniciais num círculo (DESIGN.md: avatar sem
     * foto mostra iniciais sobre accent-violet-mid).
     */
    function rhAvatar(string $nome, ?string $urlFoto = null, string $tamanho = 'size-9', string $texto = 'text-sm'): HtmlSeguro
    {
        $classe = $tamanho . ' shrink-0 rounded-full';
        if ($urlFoto !== null && $urlFoto !== '') {
            return new HtmlSeguro('<img src="' . e($urlFoto) . '" alt="" loading="lazy" class="' . e($classe) . ' border border-border object-cover" data-rh-foto-previa>');
        }

        return new HtmlSeguro('<span class="' . e($classe . ' inline-flex items-center justify-center bg-accent-violet-mid font-semibold text-on-dark ' . $texto) . '" aria-hidden="true" data-rh-foto-iniciais>' . e(rhIniciais($nome)) . '</span>');
    }
}
