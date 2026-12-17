<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migra o 2FA do fork (usuarios.totp_segredo, totp_ativo, totp_recuperacao) para
 * o esquema da v5 (usuarios.totp_secreto, totp_ativado_em, totp_ultimo_passo).
 *
 * - O segredo do fork era cifrado com sha256('mapos-2fa|' . APP_ENCRYPTION_KEY);
 *   a v5 usa HKDF da encryption_key. Aqui o segredo é decifrado com a chave do
 *   fork e cifrado de novo no formato da v5 (a pessoa continua com o mesmo
 *   aplicativo autenticador, sem recadastrar).
 * - totp_ativo = 1 vira totp_ativado_em = agora.
 * - Códigos de recuperação do fork (JSON de hashes bcrypt de 8 letras) NÃO têm
 *   como virar os da v5 (sha256 de códigos de 12 letras): hash não se reverte.
 *   Quem migrou fica sem códigos de recuperação até gerar novos em Minha Conta
 *   (ou o administrador redefinir o 2FA no cadastro do usuário).
 * - As colunas antigas ficam como estão; nenhum código as lê mais.
 *
 * Idempotente: só toca em quem tem 2FA do fork e ainda não tem o da v5.
 */
class Migration_migra_2fa_fork_para_v5 extends CI_Migration
{
    public function up()
    {
        if (! $this->db->table_exists('usuarios')
            || ! $this->db->field_exists('totp_segredo', 'usuarios')
            || ! $this->db->field_exists('totp_ativo', 'usuarios')
            || ! $this->db->field_exists('totp_secreto', 'usuarios')
            || ! $this->db->field_exists('totp_ativado_em', 'usuarios')) {
            return;
        }

        $linhas = $this->db->select('idUsuarios, totp_segredo')
            ->where('totp_ativo', 1)
            ->where('totp_segredo IS NOT NULL', null, false)
            ->group_start()->where('totp_secreto IS NULL', null, false)->or_where('totp_ativado_em IS NULL', null, false)->group_end()
            ->get('usuarios')->result();

        if ($linhas === []) {
            return;
        }

        require_once APPPATH . 'libraries/Totp.php';
        $totp = new Totp();

        foreach ($linhas as $linha) {
            $segredo = $this->decifrarDoFork((string) $linha->totp_segredo);
            if ($segredo === null) {
                log_message('error', '2FA do fork não migrado (segredo ilegível, chave diferente?). Usuário ' . (int) $linha->idUsuarios);

                continue;
            }

            $dados = ['totp_secreto' => $totp->cifrar($segredo), 'totp_ativado_em' => date('Y-m-d H:i:s')];
            if ($this->db->field_exists('totp_ultimo_passo', 'usuarios')) {
                // totp_ultimo_passo já é compartilhado entre os dois esquemas: não muda.
            }
            $this->db->where('idUsuarios', (int) $linha->idUsuarios)->update('usuarios', $dados);
        }
    }

    public function down()
    {
        // Migração de dados: as colunas do fork não foram apagadas, nada a desfazer.
    }

    private function decifrarDoFork(string $valor): ?string
    {
        $base = (string) ($_ENV['APP_ENCRYPTION_KEY'] ?? '');
        $bruto = base64_decode($valor, true);
        if ($base === '' || $bruto === false || strlen($bruto) < 29) {
            return null;
        }

        $chave = hash('sha256', 'mapos-2fa|' . $base, true);
        $texto = openssl_decrypt(substr($bruto, 28), 'aes-256-gcm', $chave, OPENSSL_RAW_DATA, substr($bruto, 0, 12), substr($bruto, 12, 16));

        return $texto === false ? null : $texto;
    }
}
