<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Anexos, fatura e nota fiscal na conversa, e os downloads assinados. Cada
 * download confere de novo a chave, o módulo e a permissão do usuário.
 */
trait Mcp_documentos
{
    /** Imagem maior que isto vai como link: o Claude não aceita blocos grandes. */
    private const IMAGEM_MAXIMA = 3_500_000;

    private function chamarDocumentos(string $nome, array $a): bool
    {
        switch ($nome) {
            case 'listar_documentos':
                $this->listarDocumentos($a);
                // no break
            case 'abrir_anexo_os':
                $this->abrirAnexo($a['os_id'], $a['anexo_id']);
                // no break
            case 'abrir_nota_fiscal':
                $this->abrirNota($a['nota_id']);
        }

        return false;
    }

    /** @return array{link: string, valido_ate: string} */
    private function linkAssinado(string $tipo, int $id): array
    {
        $expira = time() + 600;

        return [
            'link' => site_url('api/v1/mcp/arquivo/' . mcpPasseAssinar($tipo, $id, $this->idDaChave, $expira, (string) config_item('encryption_key'))),
            'valido_ate' => date('d/m/Y H:i', $expira),
        ];
    }

    private function podeVer(string $modulo, string $permissao): bool
    {
        return apiChaveAlcanca($this->modulos, $modulo, 'get') && $this->permission->checkPermission($this->user->level, $permissao);
    }

    private function listarDocumentos(array $a): void
    {
        $idOs = $a['os_id'] ?? null;
        $idVenda = $a['venda_id'] ?? null;
        if (($idOs === null) === ($idVenda === null)) {
            $this->falhar('Informe os_id ou venda_id (um dos dois).');
        }
        $saida = [];
        $valores = ! $this->respostaSemValores();

        if ($idOs !== null) {
            $this->exigir('vOs');
            $os = $this->os_model->getById($idOs) ?: $this->falhar('OS não encontrada.', 404);
            $saida['anexos'] = array_map(static fn ($x): array => ['anexo_id' => (int) $x->idAnexos, 'tipo' => strtolower(pathinfo((string) $x->anexo, PATHINFO_EXTENSION))], $this->os_model->getAnexos($idOs));
            $idLancamento = (int) ($os->lancamento ?? 0);
        } else {
            $this->exigir('vVenda');
            if (! apiChaveAlcanca($this->modulos, 'vendas', 'get')) {
                $this->falhar('Esta chave não tem acesso a vendas.', 403);
            }
            $this->load->model('vendas_model');
            $venda = $this->vendas_model->getById($idVenda) ?: $this->falhar('Venda não encontrada.', 404);
            $idLancamento = (int) ($venda->lancamentos_id ?? 0);
        }

        if ($valores && $idLancamento && $this->podeVer('financeiro', 'vLancamento')) {
            $saida['fatura'] = $this->db->select('idLancamentos, descricao, valor, valor_desconto, data_vencimento, data_pagamento, baixado, forma_pgto')
                ->where('idLancamentos', $idLancamento)->get('lancamentos', 1)->row();
        }
        if ($valores && $this->podeVer('cobrancas', 'vCobranca')) {
            $saida['cobrancas'] = $this->db->select('idCobranca, status, total, expire_at, payment_gateway, payment_method, barcode, link, payment_url, pdf')
                ->where($idOs !== null ? 'os_id' : 'vendas_id', $idOs ?? $idVenda)->get('cobrancas')->result();
        }
        if ($valores && $this->permission->checkPermission($this->user->level, 'vNfe') && $this->db->table_exists('notas_fiscais')) {
            $this->load->model('nfe_model');
            $saida['notas_fiscais'] = array_map(static fn ($n): array => [
                'nota_id' => (int) $n->idNota, 'tipo' => $n->tipo, 'numero' => $n->numero, 'status' => $n->status, 'chave' => $n->chave ?? null,
            ], $this->nfe_model->getNotasByOrigem($idOs !== null ? 'os_id' : 'vendas_id', $idOs ?? $idVenda));
        }
        $this->devolver($saida);
    }

    private function anexoDaOs(int $idOs, int $idAnexo): array
    {
        $this->exigir('vOs');
        $anexo = $this->os_model->getAnexoDaOs($idOs, $idAnexo) ?: $this->falhar('Anexo não encontrado nesta OS.', 404);
        $arquivo = armazenamentoArquivoDoAnexo($anexo) ?? $this->falhar('O arquivo deste anexo não está no servidor.', 404);

        return [$anexo, $arquivo, strtolower(pathinfo($arquivo, PATHINFO_EXTENSION))];
    }

    private function abrirAnexo(int $idOs, int $idAnexo): void
    {
        [, $arquivo, $ext] = $this->anexoDaOs($idOs, $idAnexo);
        $link = $this->linkAssinado('anexo', $idAnexo);
        $info = "Anexo {$idAnexo} da OS {$idOs} ({$ext}, " . round(filesize($arquivo) / 1024) . " KB).\nDownload até {$link['valido_ate']}: {$link['link']}";
        $blocos = [['type' => 'text', 'text' => $info]];

        $mimes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'];
        if (isset($mimes[$ext]) && filesize($arquivo) <= self::IMAGEM_MAXIMA) {
            $blocos[] = ['type' => 'image', 'data' => base64_encode((string) file_get_contents($arquivo)), 'mimeType' => $mimes[$ext]];
        } elseif ($ext === 'txt') {
            $blocos[] = ['type' => 'text', 'text' => mb_substr((string) file_get_contents($arquivo, false, null, 0, 100_000), 0, 50_000)];
        }
        $this->devolver(new McpConteudo($blocos));
    }

    private function notaPermitida(int $idNota): object
    {
        $this->exigir('vNfe');
        if ($this->respostaSemValores()) {
            $this->falhar('Seu perfil não vê valores, então não abre notas fiscais.', 403);
        }
        $this->load->model('nfe_model');

        $nota = $this->nfe_model->getNotaById($idNota) ?: $this->falhar('Nota fiscal não encontrada.', 404);
        // A nota segue o acesso da origem: venda pede o módulo vendas, OS pede o de OS.
        $origem = ! empty($nota->vendas_id) ? ['vendas', 'vVenda'] : (! empty($nota->os_id) ? ['os', 'vOs'] : null);
        if ($origem === null || ! $this->podeVer(...$origem)) {
            $this->falhar('Nota fiscal não encontrada.', 404);
        }

        return $nota;
    }

    private function abrirNota(int $idNota): void
    {
        $nota = $this->notaPermitida($idNota);
        $saida = [
            'nota_id' => $idNota, 'tipo' => $nota->tipo, 'numero' => $nota->numero, 'status' => $nota->status,
            'chave' => $nota->chave ?? null, 'os_id' => $nota->os_id ?? null, 'venda_id' => $nota->vendas_id ?? null,
        ];
        if ($this->nfe_model->obterXmlConteudo($nota) !== null) {
            $this->load->helper('danfe');
            try {
                $saida['dados'] = $nota->tipo === 'nfse' ? danfe_nfse_data($nota) : danfe_nfe_data($nota);
            } catch (Throwable $e) {
                $saida['aviso'] = 'Não foi possível ler os dados do XML.';
            }
            $saida['xml'] = $this->linkAssinado('notaxml', $idNota);
        }
        if ($nota->status === 'autorizada') {
            $saida['pdf'] = $this->linkAssinado('notapdf', $idNota);
        }
        $this->devolver($saida);
    }

    /** GET /api/v1/mcp/arquivo/<passe>: anexo, PDF ou XML de nota, ou o formulário de envio. */
    private function arquivo(string $passe): never
    {
        [$dados, $modulos] = $this->passeValido($passe);
        if ($dados['tipo'] === 'envio') {
            $this->formularioDeEnvio($dados['id']);
        }

        $this->executando = true;
        try {
            if ($dados['tipo'] === 'anexo') {
                $anexo = $this->db->where('idAnexos', $dados['id'])->get('anexos', 1)->row() ?: $this->falhar('Anexo não encontrado.', 404);
                [, $caminho, $ext] = $this->anexoDaOs((int) $anexo->os_id, $dados['id']);
                $this->executando = false;
                armazenamentoEnviar($caminho, 'anexo-' . $dados['id'] . '.' . $ext, true);
                exit;
            }

            $nota = $this->notaPermitida($dados['id']);
            if ($dados['tipo'] === 'notaxml') {
                $conteudo = $this->nfe_model->obterXmlConteudo($nota) ?? $this->falhar('XML não encontrado.', 404);
                $this->entregar($conteudo, 'application/xml', 'nota-' . $dados['id'] . '.xml');
            }
            if ($nota->status !== 'autorizada') {
                $this->falhar('Nota não autorizada.', 404);
            }
            $this->entregar($this->pdfDaNota($nota), 'application/pdf', 'nota-' . $dados['id'] . '.pdf');
        } catch (McpResposta $r) {
            $this->executando = false;
            $this->enviar($r->status >= 400 ? $r->status : 404, ['error' => (string) ($r->dados['message'] ?? 'Arquivo indisponível.')]);
        } catch (Throwable $e) {
            $this->executando = false;
            log_message('error', 'MCP arquivo: ' . $e->getMessage());
            $this->enviar(404, ['error' => 'Não foi possível gerar o arquivo. Veja o log do sistema.']);
        }
    }

    private function pdfDaNota(object $nota): string
    {
        $this->load->model('mapos_model');
        $emitente = $this->mapos_model->getEmitente();
        if ($nota->tipo === 'nfse') {
            return (new \Libraries\Fiscal\NfseService($this->nfe_model->getConfig(), $emitente))->danfse($nota->chave);
        }
        $xml = $this->nfe_model->obterXmlConteudo($nota) ?? $this->falhar('XML não encontrado.', 404);
        if ($nota->tipo === 'nfce') {
            return (new \Libraries\Fiscal\NfeService($this->nfe_model->getConfig(), $emitente))->comoNfce()->danfe($xml);
        }

        return (new \NFePHP\DA\NFe\Danfe($xml))->render('');
    }

    private function entregar(string $conteudo, string $mime, string $nome): never
    {
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $nome . '"');
        header('Content-Length: ' . strlen($conteudo));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $conteudo;
        exit;
    }

    /**
     * O passe só vale com a chave ativa e o usuário dela em dia.
     *
     * @return array{0: array, 1: array}
     */
    private function passeValido(string $passe): array
    {
        $dados = mcpPasseLer($passe, time(), (string) config_item('encryption_key'));
        $this->load->model('api_chaves_model');
        $linha = $dados ? $this->api_chaves_model->ativa($dados['chave']) : null;
        $modulos = $dados ? $this->sessaoDaChave($linha) : null;
        $metodo = ($dados['tipo'] ?? '') === 'envio' ? 'post' : 'get';
        if ($modulos === null || ! apiChaveAlcanca($modulos, 'os', $metodo)) {
            $this->enviar(403, ['error' => 'Link inválido, vencido ou sem acesso. Peça de novo.']);
        }
        $this->modulos = $modulos;
        $this->idDaChave = $dados['chave'];
        $this->load->helper(['usuarios', 'armazenamento', 'os']);

        return [$dados, $modulos];
    }

    private function formularioDeEnvio(int $idOs, ?string $mensagem = null): never
    {
        $aviso = $mensagem === null ? '' : '<p><b>' . htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') . '</b></p>';
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        header("Content-Security-Policy: default-src 'none'; form-action 'self'; frame-ancestors 'none'");
        header('Referrer-Policy: no-referrer');
        echo '<!doctype html><meta name="viewport" content="width=device-width, initial-scale=1"><title>Anexar à OS</title>'
            . "<h1>Anexar à OS {$idOs}</h1>{$aviso}"
            . '<form method="post" enctype="multipart/form-data"><p><input type="file" name="arquivo" required '
            . 'accept=".' . implode(',.', armazenamentoExtensoesAnexo()) . '"></p><p><button>Enviar</button></p></form>';
        exit;
    }

    /** POST do formulário de envio. */
    private function receberArquivo(string $passe): never
    {
        [$dados] = $this->passeValido($passe);
        if ($dados['tipo'] !== 'envio') {
            $this->enviar(403, ['error' => 'Este link não é de envio.']);
        }
        $arquivo = $_FILES['arquivo'] ?? null;
        // Cada link grava um arquivo só.
        $this->load->model('api_envios_model');
        $unico = $this->api_envios_model->disponivel() ? hash('sha256', 'mcp-envio|' . $passe) : null;
        if ($unico !== null && $this->api_envios_model->reservar($this->idDoUsuario(), $unico)['estado'] !== 'novo') {
            $this->formularioDeEnvio($dados['id'], 'Este link já foi usado. Peça outro.');
        }
        $this->executando = true;
        $codigo = 400;
        try {
            if (! is_array($arquivo) || ($arquivo['error'] ?? 1) !== UPLOAD_ERR_OK || ! is_uploaded_file($arquivo['tmp_name'])) {
                $this->falhar('O arquivo não chegou. Confira o tamanho e tente de novo.');
            }
            $this->gravarAnexo($dados['id'], (string) $arquivo['name'], (string) file_get_contents($arquivo['tmp_name']));
            $mensagem = 'Arquivo anexado. Pode fechar esta página.';
            $codigo = 200;
        } catch (McpResposta $r) {
            $mensagem = (string) ($r->dados['message'] ?? 'Não foi possível anexar.');
        }
        $this->executando = false;
        if ($unico !== null) {
            // Só o envio que gravou consome o link; recusa pode ser tentada de novo.
            $this->api_envios_model->concluir($this->idDoUsuario(), $unico, $codigo, ['status' => $codigo === 200]);
        }
        $this->formularioDeEnvio($dados['id'], $mensagem);
    }

    /** Mesmas conferências da tela: OS aberta, extensão, tamanho e conteúdo. */
    private function gravarAnexo(int $idOs, string $nome, string $conteudo): int
    {
        $this->exigir('eOs');
        $this->load->helper(['armazenamento', 'os']);
        $this->os_model->getById($idOs) ?: $this->falhar('OS não encontrada.', 404);
        if (! $this->isEditable($idOs)) {
            $this->falhar('OS Faturada/Cancelada não pode ser alterada.', 403);
        }
        $ext = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        if (! in_array($ext, armazenamentoExtensoesAnexo(), true)) {
            $this->falhar('Formato não aceito. Use: ' . implode(', ', armazenamentoExtensoesAnexo()) . '.');
        }
        if ($conteudo === '' || strlen($conteudo) > armazenamentoLimiteKb() * 1024) {
            $this->falhar('Arquivo vazio ou maior que o limite do sistema.');
        }
        $relativo = 'anexos/' . date('m-Y') . '/OS-' . $idOs;
        $pasta = armazenamentoPasta($relativo) ?? $this->falhar('Não foi possível criar a pasta dos anexos.', 500);
        $novo = bin2hex(random_bytes(16)) . '.' . $ext;
        $caminho = $pasta . DIRECTORY_SEPARATOR . $novo;
        if (file_put_contents($caminho, $conteudo) === false) {
            $this->falhar('Não foi possível gravar o arquivo.', 500);
        }
        if (($erro = armazenamentoValidarEnvio(['file_ext' => $ext, 'full_path' => $caminho])) !== null) {
            $this->falhar($erro);
        }
        if (! $this->os_model->anexar($idOs, $novo, '', '', $relativo)) {
            @unlink($caminho);
            $this->falhar('Não foi possível gravar no banco.', 500);
        }
        $id = (int) $this->db->insert_id();
        $this->log_app('Anexou um arquivo a uma OS pelo MCP. ID (OS): ' . $idOs);

        return $id;
    }
}
