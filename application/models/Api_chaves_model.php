<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Api_chaves_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        require_once APPPATH . 'helpers/api_chave_helper.php';
    }

    public function disponivel(): bool
    {
        return $this->db->table_exists('api_chaves');
    }

    /** Devolve a chave em texto: é a única vez que ela existe fora do cliente. */
    public function criar(int $idUsuario, string $nome, string $escopo, ?array $modulos = null): string
    {
        $chave = apiChaveGerar();
        $porModulo = $modulos === null ? [] : ['modulos' => json_encode(apiChaveModulosValidos($modulos))];
        $this->db->insert('api_chaves', $porModulo + [
            'usuarios_id' => $idUsuario,
            'nome' => $nome,
            'hash' => apiChaveHash($chave),
            'prefixo' => substr($chave, 0, 12),
            'escopo' => $modulos === null ? $escopo : 'modulos',
            'criada_em' => date('Y-m-d H:i:s'),
        ]);

        return $chave;
    }

    /** A chave ativa (não revogada) com esse id, ou null. */
    public function ativa(int $id): ?object
    {
        return $this->disponivel() ? ($this->db->where('id', $id)->where('revogada_em', null)->get('api_chaves', 1)->row() ?: null) : null;
    }

    /** A coluna dos níveis por módulo já foi criada (migration)? */
    public function porModulo(): bool
    {
        return $this->db->field_exists('modulos', 'api_chaves');
    }

    /** Troca os níveis de uma chave ativa; com $idUsuario, só se for dele. */
    public function definirModulos(int $id, array $modulos, ?int $idUsuario = null): bool
    {
        $this->db->where('id', $id)->where('revogada_em', null);
        if ($idUsuario !== null) {
            $this->db->where('usuarios_id', $idUsuario);
        }
        if ($this->db->count_all_results('api_chaves', false) !== 1) {
            $this->db->reset_query();

            return false;
        }

        return $this->db->update('api_chaves', ['modulos' => json_encode(apiChaveModulosValidos($modulos)), 'escopo' => 'modulos']);
    }

    /** A chave ativa (não revogada) com esse valor, ou null. */
    public function autenticar(string $chave): ?object
    {
        if (! apiChaveFormato($chave) || ! $this->disponivel()) {
            return null;
        }

        $linha = $this->db->where('hash', apiChaveHash($chave))->where('revogada_em', null)->get('api_chaves', 1)->row();
        if (! $linha) {
            return null;
        }

        $this->db->where('id', $linha->id)->update('api_chaves', ['ultimo_uso_em' => date('Y-m-d H:i:s')]);

        return $linha;
    }

    /** @return list<object> com o nome do usuário; $idUsuario limita às dele. */
    public function listar(?int $idUsuario = null): array
    {
        if ($this->porModulo()) {
            $this->db->select('api_chaves.modulos');
        }
        $this->db->select('api_chaves.id, api_chaves.nome, api_chaves.prefixo, api_chaves.escopo, api_chaves.criada_em, api_chaves.ultimo_uso_em, api_chaves.revogada_em, usuarios.nome AS usuario')
            ->from('api_chaves')
            ->join('usuarios', 'usuarios.idUsuarios = api_chaves.usuarios_id', 'left')
            ->order_by('api_chaves.id', 'desc');
        if ($idUsuario !== null) {
            $this->db->where('api_chaves.usuarios_id', $idUsuario);
        }

        return $this->db->get()->result();
    }

    /** Revoga; com $idUsuario, só se a chave for dele. */
    public function revogar(int $id, ?int $idUsuario = null): bool
    {
        $this->db->where('id', $id)->where('revogada_em', null);
        if ($idUsuario !== null) {
            $this->db->where('usuarios_id', $idUsuario);
        }
        $this->db->update('api_chaves', ['revogada_em' => date('Y-m-d H:i:s')]);

        return $this->db->affected_rows() === 1;
    }
}
