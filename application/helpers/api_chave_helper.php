<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Chaves de API (Configurações > MCP). Valem como o usuário delas, mas só nos
 * recursos e métodos abaixo: uma chave nunca mexe em usuários, conta,
 * configurações ou na área do técnico, mesmo que o usuário possa.
 */
if (! defined('API_CHAVE_ESCOPOS')) {
    define('API_CHAVE_ESCOPOS', [
        'leitura' => 'Somente leitura',
        'alteracao' => 'Ler, criar, alterar e faturar',
        'exclusao' => 'Ler, criar, alterar, faturar e excluir',
    ]);
    define('API_CHAVE_PREFIXO', 'mapos_');
    // Níveis do MCP, do menor para o maior. Cada módulo vai até o seu máximo.
    define('API_CHAVE_NIVEIS', ['ler' => 'Ler', 'alterar' => 'Ler, criar e alterar', 'excluir' => 'Ler, criar, alterar e excluir']);
    define('API_CHAVE_MODULOS', [
        'os' => ['nome' => 'Ordens de serviço e agenda', 'maximo' => 'excluir'],
        'clientes' => ['nome' => 'Clientes e fornecedores', 'maximo' => 'alterar'],
        'produtos' => ['nome' => 'Produtos', 'maximo' => 'alterar'],
        'servicos' => ['nome' => 'Serviços', 'maximo' => 'alterar'],
        'financeiro' => ['nome' => 'Financeiro', 'maximo' => 'excluir'],
        'cobrancas' => ['nome' => 'Cobranças', 'maximo' => 'alterar'],
        'vendas' => ['nome' => 'Vendas', 'maximo' => 'excluir'],
        'garantias' => ['nome' => 'Garantias', 'maximo' => 'excluir'],
        'obras' => ['nome' => 'Projetos (obras)', 'maximo' => 'alterar'],
        'contratos' => ['nome' => 'Contratos', 'maximo' => 'excluir'],
        'administracao' => ['nome' => 'Usuários, permissões, configurações e auditoria', 'maximo' => 'ler'],
    ]);
}

if (! function_exists('apiChaveModulosValidos')) {
    /**
     * Só módulos e níveis conhecidos, cada um limitado ao máximo do módulo.
     *
     * @param  mixed  $entrada
     * @return array<string, string>
     */
    function apiChaveModulosValidos($entrada): array
    {
        $ordem = array_keys(API_CHAVE_NIVEIS);
        $validos = [];
        foreach (API_CHAVE_MODULOS as $modulo => $m) {
            $nivel = is_array($entrada) ? ($entrada[$modulo] ?? null) : null;
            if (in_array($nivel, $ordem, true)) {
                $validos[$modulo] = $ordem[min(array_search($nivel, $ordem, true), array_search($m['maximo'], $ordem, true))];
            }
        }

        return $validos;
    }
}

if (! function_exists('apiChaveModulosDoEscopo')) {
    /** O que as chaves antigas (um nível só) alcançam. */
    function apiChaveModulosDoEscopo(string $escopo): array
    {
        if (! isset(API_CHAVE_ESCOPOS[$escopo])) {
            return [];
        }
        $cadastro = $escopo === 'leitura' ? 'ler' : 'alterar';

        return ['os' => ['leitura' => 'ler', 'alteracao' => 'alterar', 'exclusao' => 'excluir'][$escopo], 'clientes' => $cadastro, 'produtos' => $cadastro, 'servicos' => $cadastro];
    }
}

if (! function_exists('apiChaveModulos')) {
    /** Níveis por módulo de uma linha de api_chaves. */
    function apiChaveModulos(object $linha): array
    {
        $gravado = $linha->modulos ?? null;

        return $gravado === null ? apiChaveModulosDoEscopo((string) $linha->escopo) : apiChaveModulosValidos(json_decode((string) $gravado, true));
    }
}

if (! function_exists('apiChaveAlcanca')) {
    /** O nível do módulo permite este método (get, post, put ou delete)? */
    function apiChaveAlcanca(array $modulos, string $modulo, string $metodo): bool
    {
        $ordem = array_keys(API_CHAVE_NIVEIS);
        $pede = ['get' => 0, 'post' => 1, 'put' => 1, 'delete' => 2][strtolower($metodo)] ?? null;

        return $pede !== null && isset($modulos[$modulo]) && array_search($modulos[$modulo], $ordem, true) >= $pede;
    }
}

if (! function_exists('apiChavePermiteModulos')) {
    /**
     * API REST (api/v1/<recurso>): lê os, clientes, produtos, servicos e a
     * própria conta, e só altera ou exclui OS. O resto é só do MCP.
     */
    function apiChavePermiteModulos(array $modulos, string $metodo, string $recurso): bool
    {
        $metodo = strtolower($metodo);
        if ($metodo === 'get' && $recurso === 'conta') {
            return $modulos !== [];
        }
        $recursos = $metodo === 'get' ? ['os', 'clientes', 'produtos', 'servicos'] : ['os'];

        return in_array($recurso, $recursos, true) && apiChaveAlcanca($modulos, $recurso, $metodo);
    }
}

if (! function_exists('apiChaveGerar')) {
    function apiChaveGerar(): string
    {
        return API_CHAVE_PREFIXO . bin2hex(random_bytes(24));
    }
}

if (! function_exists('apiChaveHash')) {
    /** A chave tem 192 bits aleatórios: SHA-256 basta e permite buscar pelo hash. */
    function apiChaveHash(string $chave): string
    {
        return hash('sha256', $chave);
    }
}

if (! function_exists('apiChaveFormato')) {
    function apiChaveFormato(string $token): bool
    {
        return preg_match('/^' . API_CHAVE_PREFIXO . '[0-9a-f]{48}$/', $token) === 1;
    }
}

if (! function_exists('apiChavePermite')) {
    /**
     * O nível da chave permite este método neste recurso (api/v1/<recurso>)?
     * Lista do que pode: o que não está aqui é negado.
     */
    function apiChavePermite(string $escopo, string $metodo, string $recurso): bool
    {
        return apiChavePermiteModulos(apiChaveModulosDoEscopo($escopo), $metodo, $recurso);
    }
}
