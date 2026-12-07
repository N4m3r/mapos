<?php

defined('BASEPATH') or exit('No direct script access allowed');

use Libraries\Cftv\CftvCripto;

/**
 * Rede de CFTV do projeto, acesso aos gravadores e histórico de provisionamentos (ADR-016).
 * Resiliente: sem a migração aplicada, disponivel() = false e as leituras voltam vazias.
 * Senhas só saem daqui decifradas para o Provisionador (nunca para a tela).
 */
class Cftv_model extends CI_Model
{
    public function disponivel()
    {
        return $this->db->table_exists('obra_rede_cftv') && $this->db->table_exists('obra_provisionamentos');
    }

    /* ---------------------------------------------------------- rede */

    public function getRede($obra_id)
    {
        if (! $this->disponivel()) {
            return null;
        }

        return $this->db->where('obra_id', (int) $obra_id)->get('obra_rede_cftv')->row();
    }

    /** Dados da rede para a tela (sem a senha; só se ela existe). */
    public function getRedeTela($obra_id)
    {
        $r = $this->getRede($obra_id);
        if (! $r) {
            return null;
        }
        $r->tem_senha = ! empty($r->cam_senha);
        unset($r->cam_senha);

        return $r;
    }

    public function salvarRede($obra_id, array $d, $novaSenha, $usuario_id)
    {
        $d['atualizado_por'] = (int) $usuario_id;
        $d['atualizado_em'] = date('Y-m-d H:i:s');
        if ($novaSenha !== null && $novaSenha !== '') {
            $d['cam_senha'] = CftvCripto::cifrar($novaSenha);
        }
        if ($this->getRede($obra_id)) {
            return $this->db->where('obra_id', (int) $obra_id)->update('obra_rede_cftv', $d);
        }
        $d['obra_id'] = (int) $obra_id;

        return $this->db->insert('obra_rede_cftv', $d);
    }

    /* ---------------------------------------------------------- gravadores */

    /** Pontos tipo NVR do projeto com o acesso cadastrado (sem senha). */
    public function getNvrs($obra_id)
    {
        if (! $this->db->table_exists('obra_pontos')) {
            return [];
        }
        $this->db->select('p.idPonto, p.identificacao, p.ip, p.local, p.modelo')
            ->from('obra_pontos p')
            ->where('p.obra_id', (int) $obra_id)
            ->where('p.tipo', 'nvr')
            ->order_by('p.identificacao', 'asc');
        $nvrs = $this->db->get()->result();
        $acessos = [];
        if ($nvrs && $this->db->table_exists('obra_nvr_acesso')) {
            foreach ($this->db->where('obra_id', (int) $obra_id)->get('obra_nvr_acesso')->result() as $a) {
                $acessos[(int) $a->ponto_id] = $a;
            }
        }
        foreach ($nvrs as $n) {
            $a = $acessos[(int) $n->idPonto] ?? null;
            $n->usuario = $a->usuario ?? 'admin';
            $n->porta_http = (int) ($a->porta_http ?? 80);
            $n->https = (int) ($a->https ?? 0);
            $n->tem_senha = $a && ! empty($a->senha);
            $n->testado_em = $a->testado_em ?? null;
            $n->modelo_lido = $a->modelo ?? null;
            $n->pronto = $n->tem_senha && ! empty($n->ip);
        }

        return $nvrs;
    }

    public function salvarNvrAcesso($ponto_id, $obra_id, array $d, $novaSenha)
    {
        $d['atualizado_em'] = date('Y-m-d H:i:s');
        if ($novaSenha !== null && $novaSenha !== '') {
            $d['senha'] = CftvCripto::cifrar($novaSenha);
        }
        $existe = $this->db->where('ponto_id', (int) $ponto_id)->count_all_results('obra_nvr_acesso') > 0;
        if ($existe) {
            return $this->db->where('ponto_id', (int) $ponto_id)->update('obra_nvr_acesso', $d);
        }
        $d['ponto_id'] = (int) $ponto_id;
        $d['obra_id'] = (int) $obra_id;

        return $this->db->insert('obra_nvr_acesso', $d);
    }

    public function marcarNvrTestado($ponto_id, $modelo)
    {
        $this->db->where('ponto_id', (int) $ponto_id)->update('obra_nvr_acesso', ['testado_em' => date('Y-m-d H:i:s'), 'modelo' => mb_substr((string) $modelo, 0, 80)]);
    }

    /** Credencial completa do NVR (com senha decifrada) — só para o Provisionador. */
    public function credencialNvr($ponto_id, $obra_id)
    {
        $p = $this->db->select('p.idPonto, p.ip, p.identificacao, a.usuario, a.senha, a.porta_http, a.https')
            ->from('obra_pontos p')
            ->join('obra_nvr_acesso a', 'a.ponto_id = p.idPonto', 'left')
            ->where('p.idPonto', (int) $ponto_id)->where('p.obra_id', (int) $obra_id)->where('p.tipo', 'nvr')
            ->get()->row();
        if (! $p || empty($p->senha) || empty($p->ip)) {
            return null;
        }

        return ['ip' => trim($p->ip), 'porta' => (int) ($p->porta_http ?: 80), 'https' => (bool) $p->https, 'usuario' => $p->usuario ?: 'admin', 'senha' => CftvCripto::decifrar($p->senha), 'identificacao' => $p->identificacao];
    }

    /* ---------------------------------------------------------- provisionamentos */

    public function ipsUsados($obra_id)
    {
        $rows = $this->db->select('ip')->from('obra_pontos')->where('obra_id', (int) $obra_id)->where('ip IS NOT NULL', null, false)->where('ip !=', '')->get()->result();

        return array_values(array_filter(array_map(fn ($r) => trim((string) $r->ip), $rows)));
    }

    /** Há outro provisionamento mexendo na câmera de fábrica deste projeto agora? */
    public function emAndamentoNoProjeto($obra_id, $excetoId = 0)
    {
        return $this->db->where('obra_id', (int) $obra_id)
            ->where('situacao', 'andamento')
            ->where_in('etapa', ['localizar', 'ativar', 'conferir', 'ip'])
            ->where('id !=', (int) $excetoId)
            ->where('atualizado_em >=', date('Y-m-d H:i:s', time() - 300))
            ->get('obra_provisionamentos')->row();
    }

    public function criar(array $d)
    {
        $agora = date('Y-m-d H:i:s');
        $d['criado_em'] = $agora;
        $d['atualizado_em'] = $agora;
        $this->db->insert('obra_provisionamentos', $d);

        return (int) $this->db->insert_id();
    }

    public function get($id)
    {
        return $this->db->where('id', (int) $id)->get('obra_provisionamentos')->row();
    }

    public function atualizar($id, array $d)
    {
        $d['atualizado_em'] = date('Y-m-d H:i:s');

        return $this->db->where('id', (int) $id)->update('obra_provisionamentos', $d);
    }

    public function historico($obra_id, $limite = 30)
    {
        if (! $this->disponivel()) {
            return [];
        }

        return $this->db->select('pr.*, p.identificacao AS ponto, n.identificacao AS nvr, u.nome AS usuario')
            ->from('obra_provisionamentos pr')
            ->join('obra_pontos p', 'p.idPonto = pr.ponto_id', 'left')
            ->join('obra_pontos n', 'n.idPonto = pr.nvr_ponto_id', 'left')
            ->join('usuarios u', 'u.idUsuarios = pr.usuario_id', 'left')
            ->where('pr.obra_id', (int) $obra_id)
            ->order_by('pr.id', 'desc')->limit((int) $limite)
            ->get()->result();
    }
}
