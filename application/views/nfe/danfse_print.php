<?php
// DANFSe no estilo da impressão da OS, com os campos do Anexo I da NT 008/2026.
// Dados prontos de danfse_oficial(). CSS só em arquivo: a CSP descarta o embutido.
$qr = danfse_qrcode($d['chave']);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <title>DANFSe - NFS-e <?= e($d['numero']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= e(base_url('assets/dist/imprimir.css') . '?v=' . @filemtime(FCPATH . 'assets/dist/imprimir.css')) ?>">
</head>

<body>
    <div class="doc-folha text-[9px] leading-tight print:p-0 print:[zoom:0.86]">
        <header class="doc-cabecalho">
            <?php $this->load->view('comum/_emitente_cabecalho', ['emitente' => $emitente]); ?>
        </header>

        <section class="w-full pt-1">
            <div class="doc-titulo">
                <span class="absolute left-1 text-[11px]">DANFSe v2.1</span>
                NFS-e Nº <?= e($d['numero']) ?>
                <span class="absolute right-1 text-[11px]"><?= e($d['municipio']) ?></span>
            </div>
            <?php if ($d['homologacao']) : ?>
                <div class="w-full bg-danger-soft p-1 text-center font-bold text-danger-ink">NFS-e SEM VALIDADE JURÍDICA (HOMOLOGAÇÃO)</div>
            <?php endif; ?>

            <div class="flex w-full items-stretch gap-2">
                <table class="doc-tabela mt-1 grow table-fixed">
                    <?php foreach ($d['identificacao'] as $linha) : ?>
                        <tr>
                            <?php foreach ($linha as [$titulo, $valor, $colunas, $classe]) : ?>
                                <td colspan="<?= (int) $colunas ?>" class="align-top break-words"><span class="block text-[8px] font-bold"><?= e($titulo) ?></span><?= e($valor) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </table>
                <div class="mt-1 w-32 shrink-0 border border-hairline-cool p-1 text-center text-[8px]">
                    <?php if ($qr !== '') : ?><img class="mx-auto mb-1 size-20" src="<?= e($qr) ?>" alt="QR Code"><?php endif; ?>
                    Consulte a autenticidade pelo QR Code ou pela chave no portal nacional da NFS-e.
                </div>
            </div>

            <?php foreach ($d['blocos'] as $bloco) : ?>
                <?php if (isset($bloco['faixa'])) : ?>
                    <div class="doc-subtitulo mt-1! text-center"><?= e($bloco['faixa']) ?></div>
                <?php else : ?>
                    <div class="doc-subtitulo mt-1!"><?= e($bloco['linhas'][0][0][1]) ?></div>
                    <table class="w-full table-fixed border-collapse break-inside-avoid">
                        <?php foreach ($bloco['linhas'] as $linha) : ?>
                            <tr>
                                <?php foreach ($linha as [$titulo, $valor, $colunas, $classe]) : ?>
                                    <?php if ($classe !== 'titulo') : ?>
                                        <td colspan="<?= (int) $colunas ?>" class="border border-hairline-cool px-2 py-px align-top break-words<?= $classe === 'descricao' ? ' whitespace-pre-line' : '' ?>"><span class="block text-[8px] font-bold"><?= e($titulo) ?></span><?= e($valor) ?></td>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <?php if ($linha[0][3] === 'titulo') : ?>
                                    <td class="border border-hairline-cool"></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            <?php endforeach; ?>

            <div class="doc-subtitulo mt-1!">INFORMAÇÕES COMPLEMENTARES</div>
            <div class="doc-dados font-normal">
                <div><?= e($d['complementares']) ?><br><?= e($d['ambienteGerador']) ?> · <?= e($d['tipoAmbiente']) ?></div>
            </div>

            <div class="flex w-full justify-between">
                <div class="doc-assinatura mt-7!">Data de cientificação</div>
                <div class="doc-assinatura mt-7!">Identificação e assinatura</div>
            </div>
        </section>
    </div>
    <script src="<?= e(base_url('assets/js/imprimir.js')) ?>"></script>
</body>

</html>
