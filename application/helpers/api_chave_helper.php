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
        if (! isset(API_CHAVE_ESCOPOS[$escopo])) {
            return false;
        }

        return match (strtolower($metodo)) {
            'get' => in_array($recurso, ['os', 'clientes', 'produtos', 'servicos', 'conta'], true),
            'post', 'put' => $recurso === 'os' && $escopo !== 'leitura',
            'delete' => $recurso === 'os' && $escopo === 'exclusao',
            default => false,
        };
    }
}
