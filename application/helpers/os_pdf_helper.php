<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * PDF da OS para download (API e MCP), com o mesmo conteúdo e ordem da
 * impressão A4 (views/os/imprimirOs). O mPDF não faz requisições, então logo,
 * Pix e assinaturas entram como arquivo local ou data URI.
 */
if (! function_exists('osPdfChavePix')) {
    /** A chave Pix como a impressão mostra: CPF, CNPJ ou telefone formatados. */
    function osPdfChavePix(string $chave): string
    {
        require_once APPPATH . 'helpers/validation_helper.php';
        if (preg_match('/^\d{11}$/', $chave)) {
            return verific_cpf_cnpj($chave)
                ? substr($chave, 0, 3) . '.' . substr($chave, 3, 3) . '.' . substr($chave, 6, 3) . '-' . substr($chave, 9)
                : '(' . substr($chave, 0, 2) . ') ' . substr($chave, 2, 5) . '-' . substr($chave, 7);
        }
        if (preg_match('/^\d{14}$/', $chave)) {
            return substr($chave, 0, 2) . '.' . substr($chave, 2, 3) . '.' . substr($chave, 5, 3) . '/' . substr($chave, 8, 4) . '-' . substr($chave, 12);
        }

        return $chave;
    }
}

if (! function_exists('osPdfImagem')) {
    /** Assinatura gravada como BASE64:... ou caminho dentro do sistema; null se não der para ler. */
    function osPdfImagem(string $gravado): ?string
    {
        if (str_starts_with($gravado, 'BASE64:')) {
            $dados = substr($gravado, 7);

            return str_starts_with($dados, 'data:') ? $dados : 'data:image/png;base64,' . $dados;
        }
        if (str_starts_with($gravado, 'assinaturas/') || str_starts_with($gravado, 'assets/assinaturas/')) {
            return armazenamentoArquivoDaAssinatura($gravado);
        }
        $raiz = realpath(FCPATH . 'assets');
        $arquivo = $gravado !== '' ? realpath(FCPATH . ltrim($gravado, '/')) : false;

        return $raiz !== false && $arquivo !== false && str_starts_with($arquivo, $raiz . DIRECTORY_SEPARATOR) ? $arquivo : null;
    }
}

if (! function_exists('osPdfHtml')) {
    /** HTML do PDF da OS, ou null se ela não existe. */
    function osPdfHtml(int $osId, bool $semValores): ?string
    {
        $ci = &get_instance();
        $ci->load->helper(['os', 'escape', 'emitente']);
        $ci->load->model('os_model');
        $ci->load->model('mapos_model');
        $ci->load->model('assinaturas_model');
        $ci->load->model('os_observacoes_tecnico_model');

        $os = $osId > 0 ? $ci->os_model->getById($osId) : null;
        if (! $os) {
            return null;
        }

        $configuracao = [];
        foreach ($ci->db->where_in('config', ['control_2vias', 'pix_key'])->get('configuracoes')->result() as $linha) {
            $configuracao[$linha->config] = (string) $linha->valor;
        }
        $emitente = $ci->mapos_model->getEmitente();
        $chave = $configuracao['pix_key'] ?? '';
        $comPix = $chave !== '' && ! $semValores;

        return $ci->load->view('api/relatorio_os_pdf', [
            'result' => $os,
            'produtos' => $ci->os_model->getProdutos($osId, true),
            'servicos' => $ci->os_model->getServicos($osId),
            'emitente' => $emitente,
            'semValores' => $semValores,
            'duasVias' => (bool) ($configuracao['control_2vias'] ?? false),
            'assinaturas' => $ci->assinaturas_model->getByOs($osId),
            'observacoesTecnico' => $ci->os_observacoes_tecnico_model->listarPorOs($osId),
            'qrCode' => $comPix ? $ci->os_model->getQrCode($osId, $chave, $emitente) : null,
            'chavePix' => $comPix ? osPdfChavePix($chave) : null,
        ], true);
    }
}

if (! function_exists('osPdfBytes')) {
    /** Gera o PDF do HTML e devolve o conteúdo, sem deixar arquivo no disco; null se falhar. */
    function osPdfBytes(string $html, string $nome, bool $paisagem = false): ?string
    {
        get_instance()->load->helper('mpdf');
        $caminho = pdf_create($html, preg_replace('/[^A-Za-z0-9_-]/', '', $nome) . '-' . bin2hex(random_bytes(4)), false, $paisagem);
        if (! is_string($caminho) || ! is_file($caminho)) {
            return null;
        }
        $bytes = file_get_contents($caminho);
        unlink($caminho);

        return $bytes === false ? null : $bytes;
    }
}
