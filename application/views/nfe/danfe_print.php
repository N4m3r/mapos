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
    <link rel="stylesheet" href="<?= e(base_url('assets/dist/imprimir.css')) ?>">
</head>

<body>
    <div class="doc-folha text-[10px] leading-tight">
        <header class="doc-cabecalho">
            <?php $this->load->view('comum/_emitente_cabecalho', ['emitente' => $emitente]); ?>
        </header>

    <div class="mt-2.5 doc-titulo">
        <span class="absolute left-1 text-[11px]">DANFE · <?= (string) $d['tpNF'] === '0' ? 'Entrada' : 'Saída' ?></span>
        NF-e Nº <?= html_escape($d['numero']) ?> · Série <?= html_escape($d['serie']) ?>
        <span class="absolute right-1 text-[11px]">Emissão: <?= html_escape($dt($d['dhEmi'])) ?></span>
    </div>

    <?php if ($homolog) : ?>
        <div class="w-full bg-danger-soft p-1 text-center font-bold text-danger-ink">NF-e EMITIDA EM AMBIENTE DE HOMOLOGAÇÃO — SEM VALOR FISCAL</div>
    <?php endif; ?>

    <table class="doc-tabela">
        <tr>
            <td class="text-center">
                <?php if (!empty($d['barcodeSvg'])) : ?>
                    <div class="my-1 h-[50px]"><?= danfe_barcode_svg($d['chave']) ?></div>
                <?php endif; ?>
                <span class="block text-[8px] font-bold">Chave de Acesso</span>
                <div class="font-mono font-bold"><?= html_escape($chaveFmt) ?></div>
                <span>Consulte pela chave de acesso em www.nfe.fazenda.gov.br/portal ou no site da SEFAZ</span>
            </td>
        </tr>
    </table>

    <div class="doc-subtitulo">Emitente</div>
    <table class="doc-campos">
        <tr>
            <td colspan="2"><span class="block text-[8px] font-bold">Nome / Razão Social</span><?= html_escape($d['emitNome']) ?></td>
        </tr>
        <tr>
            <td colspan="2"><span class="block text-[8px] font-bold">Endereço</span><?= html_escape(trim($e['lgr'] . ', ' . $e['nro'] . ($e['cpl'] ? ' ' . $e['cpl'] : ''))) ?> - <?= html_escape($e['bairro']) ?> - <?= html_escape($e['mun']) ?>/<?= html_escape($e['uf']) ?> - CEP <?= html_escape($e['cep']) ?> - Fone <?= html_escape($e['fone']) ?></td>
        </tr>
        <tr>
            <td><span class="block text-[8px] font-bold">Natureza da Operação</span><?= html_escape($d['natOp']) ?></td>
            <td><span class="block text-[8px] font-bold">Protocolo de Autorização de Uso</span><?= html_escape($d['protocolo']) ?> - <?= html_escape($dt($d['dhProt']) . ' ' . $hr($d['dhProt'])) ?></td>
        </tr>
        <tr>
            <td><span class="block text-[8px] font-bold">Inscrição Estadual</span><?= html_escape($d['emitIE']) ?></td>
            <td><span class="block text-[8px] font-bold">CNPJ</span><?= html_escape(danfe_documento($d['emitCnpj'])) ?></td>
        </tr>
    </table>

    <!-- Destinatário -->
    <div class="doc-subtitulo">Destinatário / Remetente</div>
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

    <!-- Cálculo do imposto -->
    <div class="doc-subtitulo">Cálculo do Imposto</div>
    <table class="doc-campos">
        <tr>
            <td class="text-center"><span class="block text-[8px] font-bold">BC do ICMS</span><?= e($fmt($d['vBC'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">Valor do ICMS</span><?= e($fmt($d['vICMS'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">BC ICMS ST</span><?= e($fmt($d['vBCST'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">Valor ICMS ST</span><?= e($fmt($d['vST'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">V. Total Produtos</span><b><?= e($fmt($d['vProd'])) ?></b></td>
        </tr>
        <tr>
            <td class="text-center"><span class="block text-[8px] font-bold">V. Frete</span><?= e($fmt($d['vFrete'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">V. Seguro</span><?= e($fmt($d['vSeg'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">Desconto</span><?= e($fmt($d['vDesc'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">Outras Desp. / IPI</span><?= e($fmt($d['vOutro'])) ?> / <?= e($fmt($d['vIPI'])) ?></td>
            <td class="text-center"><span class="block text-[8px] font-bold">V. Total da Nota</span><b><?= e($fmt($d['vNF'])) ?></b></td>
        </tr>
    </table>

    <!-- Transportador -->
    <div class="doc-subtitulo">Transportador / Volumes Transportados</div>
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
    <div class="doc-subtitulo">Dados dos Produtos / Serviços</div>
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
                <th class="text-right">Alíq</th>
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
                    <td class="text-right"><?= e($it['pIcms'] !== '' ? $fmt($it['pIcms']) . '%' : '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Cálculo do ISSQN -->
    <div class="doc-subtitulo">Cálculo do ISSQN</div>
    <table class="doc-campos">
        <tr>
            <td><span class="block text-[8px] font-bold">Inscrição Municipal</span><?= html_escape($d['issInscMun'] ?: (isset($emitente->inscricao_municipal) ? $emitente->inscricao_municipal : (isset($emitente->im) ? $emitente->im : ''))) ?>&nbsp;</td>
            <td class="text-right"><span class="block text-[8px] font-bold">Valor Total dos Serviços</span><?= e($fmt($d['issVServ'] ?: 0)) ?></td>
            <td class="text-right"><span class="block text-[8px] font-bold">Base de Cálculo do ISSQN</span><?= e($fmt($d['issVBC'] ?: 0)) ?></td>
            <td class="text-right"><span class="block text-[8px] font-bold">Valor do ISSQN</span><?= e($fmt($d['issVISS'] ?: 0)) ?></td>
        </tr>
    </table>

    <!-- Dados adicionais -->
    <div class="doc-subtitulo">Dados Adicionais</div>
    <table class="doc-campos">
        <tr>
            <td class="h-16"><span class="block text-[8px] font-bold">Informações Complementares</span><?= nl2br(html_escape($d['infCpl'])) ?></td>
            <td><span class="block text-[8px] font-bold">Reservado ao Fisco</span>&nbsp;</td>
        </tr>
    </table>

    <div class="mt-1 text-center text-[8px]">
        <?= html_escape($d['xMotivo']) ?> — Documento impresso pelo MapOS. Consulte a autenticidade no portal da NF-e.
    </div>
    <table class="doc-tabela break-inside-avoid">
        <tr>
            <td colspan="2">RECEBEMOS DE <b><?= html_escape($d['emitNome']) ?></b> OS PRODUTOS/SERVIÇOS CONSTANTES DA NOTA FISCAL ELETRÔNICA Nº <?= html_escape($d['numero']) ?></td>
        </tr>
        <tr>
            <td class="h-10"><span class="block text-[8px] font-bold">Data de Recebimento</span></td>
            <td><span class="block text-[8px] font-bold">Identificação e Assinatura do Recebedor</span></td>
        </tr>
    </table>
    </div><!-- /doc-folha -->

    <script src="<?= e(base_url('assets/js/imprimir.js')) ?>"></script>
</body>

</html>
