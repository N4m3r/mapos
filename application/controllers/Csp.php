<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Recebe os relatórios da Content-Security-Policy em report-only (#2867).
 *
 * Não estende MY_Controller: o navegador envia o relatório sem a sessão de
 * login, inclusive da tela de login e da área do cliente. Por isso a rota
 * aceita só POST com o content-type de relatório, limita o tamanho e nunca
 * devolve o que recebeu. A rota está em csrf_exclude_uris.
 *
 * As violações ficam agregadas em logs/csp-violacoes.json dentro de STORAGE_PATH
 * (fora da pasta pública; #2879), e cada violação nova também vai para o log
 * do CodeIgniter.
 */
class Csp extends CI_Controller
{
    private const LIMITE_LOG = 2 * 1024 * 1024;

    public function __construct()
    {
        parent::__construct();
        $this->load->helper(['seguranca_cabecalhos', 'armazenamento']);
    }

    /**
     * Rota legada do fork (antigo hooks/csp.php, removido): grava uma linha JSON por violacao
     * em application/logs/csp-violacoes.log. Mantida por compatibilidade.
     */
    public function relatorio()
    {
        $corpo = (string) file_get_contents('php://input', false, null, 0, 16384);
        $dados = json_decode($corpo, true);
        $r = $dados['csp-report'] ?? null;

        // O jQuery 1.12 (area do tecnico) testa no inicio se o navegador aceita handler em atributo;
        // com a CSP o teste so da "nao" e nada quebra. Nao vale registrar.
        if (is_array($r) && strpos((string) ($r['violated-directive'] ?? ''), 'script-src-attr') === 0
            && preg_match('#/jquery-1\.12\.4\.min\.js$#', (string) ($r['source-file'] ?? ''))) {
            $r = null;
        }

        if (is_array($r)) {
            $arquivo = APPPATH . 'logs/csp-violacoes.log';
            if (! is_file($arquivo) || filesize($arquivo) < self::LIMITE_LOG) {
                $linha = [
                    'em' => date('Y-m-d H:i:s'),
                    'pagina' => mb_substr((string) ($r['document-uri'] ?? ''), 0, 300),
                    'diretiva' => mb_substr((string) ($r['violated-directive'] ?? $r['effective-directive'] ?? ''), 0, 60),
                    'bloqueado' => mb_substr((string) ($r['blocked-uri'] ?? ''), 0, 300),
                    'linha' => isset($r['line-number']) ? (int) $r['line-number'] : null,
                    'trecho' => mb_substr((string) ($r['script-sample'] ?? ''), 0, 120),
                ];
                file_put_contents($arquivo, json_encode($linha, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
            }
        }

        $this->output->set_status_header(204);
    }

    public function report()
    {
        // Lê um byte a mais que o limite só para saber se passou dele.
        $corpo = (string) file_get_contents('php://input', false, null, 0, SEGURANCA_CSP_RELATORIO_MAX + 1);

        $recusa = segurancaCspRecusa(
            (string) $this->input->method(),
            (string) $this->input->server('CONTENT_TYPE'),
            $corpo
        );

        if ($recusa !== 0) {
            $this->output->set_status_header($recusa)->set_output('');

            return;
        }

        $arquivo = $this->arquivoDeViolacoes();

        $novas = $arquivo === null ? [] : segurancaCspRegistrar(
            segurancaCspLerRelatorio($corpo),
            $arquivo,
            time()
        );

        foreach ($novas as $chave) {
            log_message('error', 'CSP report-only, violação nova: ' . $chave);
        }

        $this->output->set_status_header(204)->set_output('');
    }

    /**
     * Arquivo agregado em STORAGE_PATH/logs. Até a 5.0 ele ficava em
     * application/logs, dentro da pasta pública: se existir, é movido.
     */
    private function arquivoDeViolacoes(): ?string
    {
        $pasta = armazenamentoPasta('logs');
        if ($pasta === null) {
            return null;
        }

        $arquivo = $pasta . DIRECTORY_SEPARATOR . 'csp-violacoes.json';
        $antigo = APPPATH . 'logs' . DIRECTORY_SEPARATOR . 'csp-violacoes.json';

        if (is_file($antigo)) {
            if (! file_exists($arquivo)) {
                @rename($antigo, $arquivo);
            } else {
                @unlink($antigo);
            }
        }

        return $arquivo;
    }
}
