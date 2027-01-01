<?php

/**
 * Move as assinaturas de assets/assinaturas (pasta pública) para STORAGE_PATH e
 * bloqueia o acesso web à pasta antiga. Só toca em registro cujo arquivo existe;
 * se algum não puder ser movido a migration falha e pode ser rodada de novo.
 *
 * Rollback (down): devolve os arquivos para assets/assinaturas.
 */
class Migration_move_signatures_to_storage extends CI_Migration
{
    public function up()
    {
        $this->load->helper('armazenamento');
        $this->bloquearPastaAntiga();

        if (! $this->db->table_exists('os_assinaturas')) {
            return;
        }

        $falhas = 0;
        foreach ($this->db->like('assinatura', 'assets/assinaturas/', 'after')->get('os_assinaturas')->result() as $linha) {
            $origem = FCPATH . $linha->assinatura;
            $destino = substr($linha->assinatura, strlen('assets/'));
            $pasta = armazenamentoPasta(dirname($destino));

            if (! $this->mover($origem, $pasta === null ? null : $pasta . DIRECTORY_SEPARATOR . basename($destino))) {
                log_message('error', 'move_signatures_to_storage: não foi possível mover ' . $origem);
                $falhas += is_file($origem) ? 1 : 0;

                continue;
            }

            $this->db->where('idAssinatura', $linha->idAssinatura)->update('os_assinaturas', ['assinatura' => $destino]);
        }

        if ($falhas > 0) {
            throw new RuntimeException($falhas . ' assinatura(s) não puderam ser movidas para ' . armazenamentoRaiz() . '. Confira a permissão de escrita e rode a atualização do banco de novo.');
        }
    }

    public function down()
    {
        $this->load->helper('armazenamento');

        if (! $this->db->table_exists('os_assinaturas')) {
            return;
        }

        foreach ($this->db->like('assinatura', 'assinaturas/', 'after')->get('os_assinaturas')->result() as $linha) {
            $destino = 'assets/' . $linha->assinatura;
            $pasta = FCPATH . dirname($destino);
            if (! is_dir($pasta) && ! @mkdir($pasta, 0755, true)) {
                continue;
            }

            if ($this->mover(armazenamentoRaiz() . DIRECTORY_SEPARATOR . $linha->assinatura, FCPATH . $destino)) {
                $this->db->where('idAssinatura', $linha->idAssinatura)->update('os_assinaturas', ['assinatura' => $destino]);
            }
        }
    }

    /** Copia e apaga (funciona entre volumes); verdadeiro se o arquivo está no destino. */
    private function mover(string $origem, ?string $destino): bool
    {
        if ($destino === null) {
            return false;
        }
        if (! is_file($origem)) {
            return is_file($destino);
        }
        if (! @copy($origem, $destino)) {
            return false;
        }
        @unlink($origem);

        return true;
    }

    private function bloquearPastaAntiga(): void
    {
        $pasta = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'assinaturas';
        if (is_dir($pasta)) {
            @file_put_contents($pasta . DIRECTORY_SEPARATOR . '.htaccess', "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
        }
    }
}
