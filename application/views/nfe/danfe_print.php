<?php
// DANFE (NF-e / produtos) — layout completo, a partir do XML autorizado.
$fmt = fn ($v) => number_format((float) $v, 2, ',', '.');
$dt = function ($iso) {
    $t = strtotime((string) $iso);
    return $t ? date('d/m/Y', $t) : '';
};
$hr = function ($iso) {
    $t = strtotime((string) $iso);
    return $t ? date('H:i:s', $t) : '';
};
$homolog = (string) ($d['ambiente'] ?? '') === '2';
$e = $d['emitEnd'];
$dst = $d['destEnd'];
$modFrete = match ((string) $d['modFrete']) {
    '0' => '0 - Por conta do emitente',
    '1' => '1 - Por conta do destinatário',
    '2' => '2 - Por conta de terceiros',
    '9' => '9 - Sem frete',
    default => (string) $d['modFrete'],
};
$chaveFmt = trim(chunk_split($d['chave'], 4, ' '));
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <title>DANFE - NF-e <?= html_escape($d['numero']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?= e(base_url('assets/dist/imprimir.css') . '?v=' . @filemtime(FCPATH . 'assets/dist/imprimir.css')) ?>">
</head>

<body>
    <div class="doc-folha text-[9px] leading-tight print:p-0 print:[zoom:0.86]">
    <!-- Canhoto -->
    <table class="doc-campos">
        <tr>
            <td colspan="2" class="w-4/5">Recebemos de <b><?= html_escape($d['emitNome']) ?></b> os produtos e/ou serviços constantes da nota fiscal eletrônica indicada ao lado. Emissão: <?= html_escape($dt($d['dhEmi'])) ?> - Valor total: R$ <?= e($fmt($d['vNF'])) ?> - Destinatário: <?= html_escape($d['destNome']) ?></td>
            <td rowspan="2" class="text-center"><b class="text-[13px]">NF-e</b><br><b>Nº <?= html_escape($d['numero']) ?></b><br>Série <?= html_escape($d['serie']) ?></td>
        </tr>
        <tr>
            <td class="h-8 w-1/5"><span class="block text-[8px] font-bold">Data de Recebimento</span></td>
            <td><span class="block text-[8px] font-bold">Identificação e Assinatura do Recebedor</span></td>
        </tr>
    </table>
    <hr class="my-2 border-t border-dashed border-ink">

    <?php if ($homolog) : ?>
        <div class="mb-1 w-full bg-danger-soft p-1 text-center font-bold text-danger-ink">NF-e EMITIDA EM AMBIENTE DE HOMOLOGAÇÃO — SEM VALOR FISCAL</div>
    <?php endif; ?>

    <!-- Emitente | DANFE | chave -->
    <table class="doc-campos table-fixed">
        <tr>
            <td class="w-2/5 align-middle!">
                <div class="flex items-center gap-2">
                <?php if (!empty($emitente->url_logo)) : ?>
                    <img class="size-[150px] shrink-0 object-contain" width="150" height="150" src="<?= e($emitente->url_logo) ?>" alt="">
                <?php endif; ?>
                <div>
                <b class="block text-[13px]"><?= html_escape($d['emitNome']) ?></b>
                <?= html_escape(trim($e['lgr'] . ', ' . $e['nro'] . ($e['cpl'] ? ' ' . $e['cpl'] : ''))) ?><br>
                <?= html_escape($e['bairro']) ?> - <?= html_escape($e['mun']) ?>/<?= html_escape($e['uf']) ?><br>
                CEP <?= html_escape($e['cep']) ?> - Fone <?= html_escape($e['fone']) ?>
                </div>
                </div>
            </td>
            <td class="w-1/5 bg-surface-subtle text-center">
                <b class="block text-lg">DANFE</b>
                <span class="block text-[8px]">Documento Auxiliar da Nota Fiscal Eletrônica</span>
                <div class="my-1 flex items-center justify-center gap-2 text-left">
                    <div>0 - Entrada<br>1 - Saída</div>
                    <div class="border border-ink px-2 py-1 text-base font-bold"><?= html_escape($d['tpNF']) ?></div>
                </div>
                <b>Nº <?= html_escape($d['numero']) ?><br>Série <?= html_escape($d['serie']) ?></b><br>Folha 1/1
            </td>
            <td class="w-2/5 text-center">
                <?php if (!empty($d['barcodeSvg'])) : ?>
                    <div class="my-1 h-[50px]"><?= danfe_barcode_svg($d['chave']) ?></div>
                <?php endif; ?>
                <span class="block text-[8px] font-bold">Chave de Acesso</span>
                <div class="font-mono font-bold"><?= html_escape($chaveFmt) ?></div>
                <div class="mt-1">Consulta de autenticidade no portal nacional da NF-e www.nfe.fazenda.gov.br/portal ou no site da Sefaz Autorizadora</div>
            </td>
        </tr>
    </table>
    <table class="doc-campos table-fixed">
        <tr>
            <td colspan="2"><span class="block text-[8px] font-bold">Natureza da Operação</span><?= html_escape($d['natOp']) ?></td>
            <td><span class="block text-[8px] font-bold">Protocolo de Autorização de Uso</span><?= html_escape($d['protocolo']) ?> - <?= html_escape($dt($d['dhProt']) . ' ' . $hr($d['dhProt'])) ?></td>
        </tr>
        <tr>
            <td><span class="block text-[8px] font-bold">Inscrição Estadual</span><?= html_escape($d['emitIE']) ?></td>
            <td><span class="block text-[8px] font-bold">Inscrição Estadual do Subst. Tribut.</span><?= html_escape($d['emitIEST']) ?></td>
            <td><span class="block text-[8px] font-bold">CNPJ</span><?= html_escape(danfe_documento($d['emitCnpj'])) ?></td>
        </tr>
    </table>

    <!-- Destinatário -->
    <div class="doc-subtitulo mt-1!">Destinatário / Remetente</div>
    <table class="doc-campos">
        <tr>
            <td><span class="block text-[8px] font-bold">Nome / Razão Social</span><?= html_escape($d['destNome']) ?></td>
            <td><span class="block text-[8px] font-bold">CNPJ / CPF</span><?= html_escape(danfe_documento($d['destDoc'])) ?></td>
            <td><span class="block text-[8px] font-bold">Data de Emissão</span><?= html_escape($dt($d['dhEmi'])) ?></td>
        </tr>
        <tr>
            <td><span class="block text-[8px] font-bold">Endereço</span><?= html_escape(trim($dst['lgr'] . ', ' . $dst['nro'])) ?></td>
            <td><span class="block text-[8px] font-bold">Bairro / Município</span><?= html_escape(trim($dst['bairro'] . ' - ' . $dst['mun'])) ?></td>
            <td><span class="block text-[8px] font-bold">Data de Saída/Entrada</span><?= html_escape($dt($d['dhSaiEnt'])) ?></td>
        </tr>
        <tr>
            <td><span class="block text-[8px] font-bold">CEP</span><?= html_escape($dst['cep']) ?></td>
            <td><span class="block text-[8px] font-bold">UF / Inscrição Estadual</span><?= html_escape($dst['uf']) ?> - <?= html_escape($d['destIE'] ?: 'ISENTO') ?></td>
            <td><span class="block text-[8px] font-bold">Hora de Saída</span><?= html_escape($hr($d['dhSaiEnt'])) ?></td>
        </tr>
    </table>

    <!-- Fatura -->
    <div class="doc-subtitulo mt-1!">Fatura / Duplicata</div>
    <table class="doc-campos">
        <tr>
            <?php if (empty($d['duplicatas'])) : ?>
                <td>-</td>
            <?php else : ?>
                <td>
                    <div class="flex flex-wrap gap-x-4">
                        <?php foreach ($d['duplicatas'] as $dup) : ?>
                            <span><b><?= html_escape($dup['numero']) ?></b> · <?= html_escape($dt($dup['vencimento'])) ?> · R$ <?= e($fmt($dup['valor'])) ?></span>
                        <?php endforeach; ?>
                    </div>
                </td>
            <?php endif; ?>
        </tr>
    </table>

    <!-- Cálculo do imposto -->
    <div class="doc-subtitulo mt-1!">Cálculo do Imposto</div>
    <table class="doc-campos">
        <tr>
            <td class="text-center"><span class="block text-[8px] font-bold">BC do ICMS</span><?= e($fmt($d['vBC'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">Valor do ICMS</span><?= e($fmt($d['vICMS'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">BC ICMS ST</span><?= e($fmt($d['vBCST'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">Valor ICMS ST</span><?= e($fmt($d['vST'])) ?></td>
            <td colspan="2" class="text-center"><span class="block text-[8px] font-bold">V. Total Produtos</span><b><?= e($fmt($d['vProd'])) ?></b></td>
        </tr>
        <tr>
            <td class="text-center"><span class="block text-[8px] font-bold">V. Frete</span><?= e($fmt($d['vFrete'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">V. Seguro</span><?= e($fmt($d['vSeg'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">Desconto</span><?= e($fmt($d['vDesc'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">Outras Despesas</span><?= e($fmt($d['vOutro'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">V. IPI</span><?= e($fmt($d['vIPI'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">V. Total da Nota</span><b><?= e($fmt($d['vNF'])) ?></b></td>
        </tr>
    </table>

    <!-- Transportador -->
    <div class="doc-subtitulo mt-1!">Transportador / Volumes Transportados</div>
    <table class="doc-campos">
        <tr>
            <td><span class="block text-[8px] font-bold">Razão Social</span><?= html_escape($d['transpNome']) ?>&nbsp;</td>
            <td><span class="block text-[8px] font-bold">Frete por Conta</span><?= html_escape($modFrete) ?></td>
            <td><span class="block text-[8px] font-bold">Código ANTT</span><?= html_escape($d['veicAntt']) ?>&nbsp;</td>
            <td><span class="block text-[8px] font-bold">Placa do Veículo</span><?= html_escape($d['veicPlaca']) ?>&nbsp;</td>
            <td><span class="block text-[8px] font-bold">UF</span><?= html_escape($d['veicUF']) ?>&nbsp;</td>
            <td><span class="block text-[8px] font-bold">CNPJ / CPF</span><?= html_escape($d['transpDoc']) ?>&nbsp;</td>
        </tr>
        <tr>
            <td colspan="3"><span class="block text-[8px] font-bold">Endereço</span><?= html_escape($d['transpEnd']) ?>&nbsp;</td>
            <td><span class="block text-[8px] font-bold">Município</span><?= html_escape($d['transpMun']) ?>&nbsp;</td>
            <td colspan="2"><span class="block text-[8px] font-bold">UF / Inscrição Estadual</span><?= html_escape(trim($d['transpUF'] . ' ' . $d['transpIE'])) ?>&nbsp;</td>
        </tr>
        <tr>
            <td><span class="block text-[8px] font-bold">Quantidade</span><?= html_escape($d['volQtd']) ?>&nbsp;</td>
            <td><span class="block text-[8px] font-bold">Espécie</span><?= html_escape($d['volEsp']) ?>&nbsp;</td>
            <td><span class="block text-[8px] font-bold">Marca</span><?= html_escape($d['volMarca']) ?>&nbsp;</td>
            <td><span class="block text-[8px] font-bold">Numeração</span><?= html_escape($d['volNum']) ?>&nbsp;</td>
            <td><span class="block text-[8px] font-bold">Peso Bruto</span><?= html_escape($d['volPesoB']) ?>&nbsp;</td>
            <td><span class="block text-[8px] font-bold">Peso Líquido</span><?= html_escape($d['volPesoL']) ?>&nbsp;</td>
        </tr>
    </table>

    <!-- Produtos -->
    <div class="doc-subtitulo mt-1!">Dados dos Produtos / Serviços</div>
    <table class="doc-campos">
        <thead>
            <tr class="bg-surface-subtle">
                <th>Código</th>
                <th>Descrição</th>
                <th class="text-center">NCM/SH</th>
                <th class="text-center">CST</th>
                <th class="text-center">CFOP</th>
                <th class="text-center">Un</th>
                <th class="text-right">Qtd</th>
                <th class="text-right">V. Unit</th>
                <th class="text-right">V. Total</th>
                <th class="text-right">BC ICMS</th>
                <th class="text-right">V. ICMS</th>
                <th class="text-right">V. IPI</th>
                <th class="text-right">Alíq ICMS</th>
                <th class="text-right">Alíq IPI</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($d['itens'] as $it) : ?>
                <tr>
                    <td><?= html_escape($it['codigo']) ?></td>
                    <td><?= html_escape($it['descricao']) ?></td>
                    <td class="text-center"><?= html_escape($it['ncm']) ?></td>
                    <td class="text-center"><?= html_escape($it['cst']) ?></td>
                    <td class="text-center"><?= html_escape($it['cfop']) ?></td>
                    <td class="text-center"><?= html_escape($it['unidade']) ?></td>
                    <td class="text-right"><?= e($fmt($it['quantidade'])) ?></td>
                    <td class="text-right"><?= e($fmt($it['vUnit'])) ?></td>
                    <td class="text-right"><?= e($fmt($it['vTotal'])) ?></td>
                    <td class="text-right"><?= e($fmt($it['vBcIcms'] ?: 0)) ?></td>
                    <td class="text-right"><?= e($fmt($it['vIcms'] ?: 0)) ?></td>
                    <td class="text-right"><?= e($fmt($it['vIpi'] ?: 0)) ?></td>
                    <td class="text-right"><?= e($it['pIcms'] !== '' ? $fmt($it['pIcms']) . '%' : '-') ?></td>
                    <td class="text-right"><?= e($it['pIpi'] !== '' ? $fmt($it['pIpi']) . '%' : '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Cálculo do ISSQN -->
    <div class="doc-subtitulo mt-1!">Cálculo do ISSQN</div>
    <table class="doc-campos">
        <tr>
            <td><span class="block text-[8px] font-bold">Inscrição Municipal</span><?= html_escape($d['issInscMun'] ?: (isset($emitente->inscricao_municipal) ? $emitente->inscricao_municipal : (isset($emitente->im) ? $emitente->im : ''))) ?>&nbsp;</td>
            <td class="text-right"><span class="block text-[8px] font-bold">Valor Total dos Serviços</span><?= e($fmt($d['issVServ'] ?: 0)) ?></td>
            <td class="text-right"><span class="block text-[8px] font-bold">Base de Cálculo do ISSQN</span><?= e($fmt($d['issVBC'] ?: 0)) ?></td>
            <td class="text-right"><span class="block text-[8px] font-bold">Valor do ISSQN</span><?= e($fmt($d['issVISS'] ?: 0)) ?></td>
        </tr>
    </table>

    <!-- Dados adicionais -->
    <div class="doc-subtitulo mt-1!">Dados Adicionais</div>
    <table class="doc-campos">
        <tr>
            <td class="h-16"><span class="block text-[8px] font-bold">Informações Complementares</span><?= nl2br(html_escape($d['infCpl'])) ?></td>
            <td><span class="block text-[8px] font-bold">Reservado ao Fisco</span>&nbsp;</td>
        </tr>
    </table>

    <div class="mt-1 text-center text-[8px]">
        <?= html_escape($d['xMotivo']) ?> — Documento impresso pelo MapOS. Consulte a autenticidade no portal da NF-e.
    </div>
    </div><!-- /doc-folha -->

    <script src="<?= e(base_url('assets/js/imprimir.js')) ?>"></script>
</body>

</html>
