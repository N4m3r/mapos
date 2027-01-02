<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Cobrança a prazo de uma nota fiscal emitida pela OS: confere antes de
 * transmitir e, depois de autorizada, cria uma conta a receber por parcela.
 */
class Cobranca_nota_model extends CI_Model
{
    /** Mínimo por boleto na Cora, em centavos. */
    private const MINIMO = 500;

    /** Motivo para não cobrar a prazo, ou null. $total é o total da OS. */
    public function impedimento(object $os, float $total, float $valorNota, float $iss, array $pedido): ?string
    {
        if ((int) ($os->faturado ?? 0) === 1 || ($os->status ?? '') === 'Cancelado') {
            return 'Esta OS já foi faturada ou está cancelada: a cobrança dela está no financeiro. Desmarque "Cobrar a prazo" para emitir só a nota.';
        }
        if ($valorNota > round($total - $this->os_model->lancado($os), 2) + 0.01) {
            return 'O valor da nota é maior que o saldo da OS (confira o desconto). Desmarque "Cobrar a prazo" para emitir só a nota.';
        }
        $plano = cobranca_plano((int) round(($valorNota - $iss) * 100), $pedido['parcelas'], $pedido['metade'], date('Y-m-d'));
        if (min(array_column($plano, 'cents')) < self::MINIMO) {
            return 'Cada parcela ficaria abaixo de R$ 5,00. Reduza o número de parcelas.';
        }

        return null;
    }

    /**
     * Cria as contas a receber (uma por parcela, em aberto) e, se a OS ficou
     * toda lançada, marca como faturada.
     *
     * @param  list<array{cents: int, vencimento: string, iss?: int}>  $parcelas  valor bruto e ISS retido (centavos) de cada uma
     */
    public function lancar(object $os, float $total, array $parcelas, string $nota, ?int $usuario): bool
    {
        $idOs = (int) $os->idOs;
        $this->db->trans_begin();

        $primeiro = null;
        foreach ($parcelas as $i => $p) {
            $valor = round($p['cents'] / 100, 2);
            $this->db->insert('lancamentos', [
                'descricao' => "Fatura de OS Nº: {$idOs}",
                'valor' => $valor,
                'desconto' => 0,
                'valor_desconto' => $valor,
                'tipo_desconto' => 'real',
                'data_vencimento' => $p['vencimento'],
                'baixado' => 0,
                'cliente_fornecedor' => (string) $os->nomeCliente,
                'clientes_id' => (int) $os->clientes_id,
                'tipo' => 'receita',
                'forma_pgto' => 'Boleto',
                'observacoes' => $nota . ', parcela ' . ($i + 1) . '/' . count($parcelas)
                    . (empty($p['iss']) ? '' : ', ISS retido ' . number_format($p['iss'] / 100, 2, '.', '')),
                'usuarios_id' => $usuario,
            ]);
            $primeiro ??= (int) $this->db->insert_id();
        }

        $faturou = $this->os_model->lancado($os) + 0.01 >= $total;
        if ($faturou) {
            $this->db->where('idOs', $idOs)->update('os', ['faturado' => 1, 'status' => 'Faturado', 'lancamento' => $primeiro]);
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();

            return false;
        }
        $this->db->trans_commit();

        return true;
    }

    /**
     * Próxima parcela da nota que ainda não tem boleto: as parcelas são as
     * contas a receber dela e os boletos ativos cobrem as primeiras.
     *
     * @return array{cents: int, iss: float, parcela: int, de: int, idLancamentos: int}|null
     */
    public function proximaParcela(object $nota, int $boletosAtivos): ?array
    {
        if (empty($nota->os_id)) {
            return null;
        }
        require_once APPPATH . 'helpers/os_helper.php';
        require_once APPPATH . 'helpers/cobranca_helper.php';

        $rotulo = cobranca_rotulo_nota((string) $nota->tipo, $nota->numero);
        $contas = $this->db->select('idLancamentos, valor, baixado, observacoes')->from('lancamentos')
            ->where('tipo', 'receita')
            ->where_in('descricao', osDescricoesDaFatura((int) $nota->os_id))
            ->like('observacoes', $rotulo . ', parcela ', 'after')
            ->order_by('idLancamentos')->get()->result();

        $conta = $contas[$boletosAtivos] ?? null;
        if (! $conta || (int) $conta->baixado === 1) {
            return null;
        }
        $iss = preg_match('/ISS retido ([\d.]+)/', (string) $conta->observacoes, $m) ? (float) $m[1] : 0.0;

        return [
            'cents' => (int) round(((float) $conta->valor - $iss) * 100),
            'iss' => $iss,
            'parcela' => $boletosAtivos + 1,
            'de' => count($contas),
            'idLancamentos' => (int) $conta->idLancamentos,
        ];
    }
}
