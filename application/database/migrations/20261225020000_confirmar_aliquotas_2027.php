<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Aliquotas de 2027: CBS 10,4% (referencia de 10,5% da Resolucao do Senado 61/2026 menos
 * 0,1 p.p. do art. 347 da LC 214/2025) e IBS 0,05% UF + 0,05% municipio (art. 344).
 * Nao sobrescreve uma linha de 2027 ja marcada como confirmada.
 */
class Migration_confirmar_aliquotas_2027 extends CI_Migration
{
    public function up()
    {
        if (! $this->db->table_exists('tributos_parametros')) {
            return;
        }
        $dados = [
            'cbs' => 10.4,
            'ibs_uf' => 0.05,
            'ibs_mun' => 0.05,
            'confirmado' => 1,
            'fonte' => 'Res. Senado 61/2026 e LC 214/2025, arts. 344 e 347',
            'atualizado_em' => date('Y-m-d H:i:s'),
        ];
        $linha = $this->db->get_where('tributos_parametros', ['ano' => 2027])->row();
        if ($linha === null) {
            $this->db->insert('tributos_parametros', $dados + ['ano' => 2027]);
        } elseif (! $linha->confirmado) {
            $this->db->where('ano', 2027)->update('tributos_parametros', $dados);
        }
    }

    public function down()
    {
        // Mantem a aliquota legal: voltar ao valor estimado geraria notas rejeitadas.
    }
}
