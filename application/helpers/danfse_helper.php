<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * DANFSe no leiaute oficial da NT SE/CGNFS-e nº 008/2026 (Anexo I), a partir do XML autorizado.
 *
 * Mapa de campos e rótulos adaptado de github.com/claysllanxavier/danfse-nacional
 * (MIT, Copyright 2026 André R. Vabo). Campo sem dado no XML sai como "-".
 */

if (! function_exists('danfse_municipio')) {
    /** @return array{0:string,1:string} nome e UF do código IBGE */
    function danfse_municipio(string $codigo): array
    {
        static $mapa = null;
        $mapa ??= require __DIR__ . '/data/municipios_ibge.php';

        return isset($mapa[$codigo]) ? explode('|', $mapa[$codigo]) : ['', ''];
    }
}

if (! function_exists('danfse_qrcode')) {
    /** QR Code da consulta pública (NT 008, item 2.4.3) em data URI. */
    function danfse_qrcode(string $chave): string
    {
        if ($chave === '' || ! class_exists(\Mpdf\QrCode\QrCode::class)) {
            return '';
        }
        $qr = new \Mpdf\QrCode\QrCode('https://www.nfse.gov.br/ConsultaPublica/?tpc=1&chave=' . $chave, 'M');
        $qr->disableBorder();

        return 'data:image/svg+xml;base64,' . base64_encode((new \Mpdf\QrCode\Output\Svg())->output($qr, 100));
    }
}

if (! function_exists('danfse_oficial')) {
    /**
     * @return array{chave:string,numero:string,municipio:string,ambienteGerador:string,tipoAmbiente:string,homologacao:bool,identificacao:array,blocos:array,complementares:string}
     *
     * @throws Exception se o XML não existir ou for inválido
     */
    function danfse_oficial(?string $xml): array
    {
        if ($xml === null || $xml === '') {
            throw new Exception('XML da NFS-e não encontrado para gerar o DANFSe localmente.');
        }
        $dom = new \DOMDocument();
        if (! $dom->loadXML($xml)) {
            throw new Exception('XML da NFS-e inválido.');
        }
        $xp = new \DOMXPath($dom);

        // Caminho por nome local: "DPS//toma/xNome". Devolve '' quando não existe.
        $v = static function (string $caminho) use ($xp): string {
            $partes = preg_split('#(//|/)#', $caminho, -1, PREG_SPLIT_DELIM_CAPTURE);
            $q = "//*[local-name()='infNFSe']";
            $eixo = '/';
            foreach ($partes as $parte) {
                if ($parte === '/' || $parte === '//') {
                    $eixo = $parte;

                    continue;
                }
                $q .= $eixo . "*[local-name()='" . $parte . "']";
                $eixo = '/';
            }
            $no = $xp->query($q)->item(0);

            return $no ? trim($no->textContent) : '';
        };
        $ou = static fn (string ...$c) => array_values(array_filter(array_map($v, $c), static fn ($x) => $x !== ''))[0] ?? '';

        $traco = static fn (string $s) => $s === '' ? '-' : $s;
        $moeda = static fn (string $s) => $s === '' ? '-' : 'R$ ' . number_format((float) $s, 2, ',', '.');
        $pct = static fn (string $s) => $s === '' ? '-' : number_format((float) $s, 2, ',', '.') . '%';
        $data = static fn (string $s, string $f = 'd/m/Y') => $s === '' ? '-' : (new \DateTimeImmutable($s))->format($f);
        $corta = static fn (string $s, int $max) => mb_strlen($s) <= $max ? $s : mb_substr($s, 0, $max - 3) . '...';
        $rotulo = static fn (array $mapa, string $c) => $mapa[$c] ?? '-';
        $junta = static function (array $p): string {
            $p = array_filter($p, static fn ($x) => $x !== '' && $x !== '-');

            return $p === [] ? '-' : implode(' / ', $p);
        };
        $soma = static function (string ...$c): string {
            $c = array_filter($c, static fn ($x) => $x !== '');

            return $c === [] ? '' : (string) array_sum(array_map('floatval', $c));
        };
        $fone = static function (string $s) use ($traco): string {
            $n = preg_replace('/\D/', '', $s);

            return match (strlen($n)) {
                11 => preg_replace('/^(..)(.....)(....)$/', '($1) $2-$3', $n),
                10 => preg_replace('/^(..)(....)(....)$/', '($1) $2-$3', $n),
                default => $traco($s),
            };
        };
        $cel = static fn (string $titulo, string $valor, int $col = 1, string $classe = '') => [$titulo, $valor, $col, $classe];
        $titulo = static fn (string $t) => ['', $t, 1, 'titulo'];

        // Prestador, tomador, destinatário e intermediário têm o mesmo bloco.
        $pessoa = static function (string $nomeBloco, string $base, string $end, array $extra = []) use ($v, $ou, $cel, $titulo, $traco, $corta, $junta, $fone): array {
            $cMun = $ou("$end/endNac/cMun", "$end/cMun");
            $cep = preg_replace('/^(..)(...)(...)$/', '$1.$2-$3', preg_replace('/\D/', '', $ou("$end/endNac/CEP", "$end/CEP")));
            [$mun, $uf] = danfse_municipio($cMun);
            $logradouro = trim($v("$end/xLgr") . ', ' . $v("$end/nro"), ', ');
            $endereco = implode(', ', array_filter([$logradouro, $v("$end/xCpl"), $v("$end/xBairro")]));
            $doc = $ou("$base/CNPJ", "$base/CPF", "$base/NIF");

            return ['linhas' => array_merge([
                [$titulo($nomeBloco), $cel('CNPJ / CPF / NIF', $traco(danfe_documento($doc))), $cel('Indicador Municipal (Inscrição)', $traco($v("$base/IM"))), $cel('Telefone', $fone($v("$base/fone")))],
                [$cel('Nome / Nome Empresarial', $traco($corta($v("$base/xNome"), 80)), 2), $cel('Município / Sigla UF', $junta([$mun, $uf])), $cel('Código IBGE / CEP', $junta([$cMun, $cep]))],
                [$cel('Endereço', $traco($corta($endereco, 80)), 2), $cel('E-mail', $traco(mb_strtolower($v("$base/email"))), 2)],
            ], $extra)];
        };
        $faixa = static fn (string $t) => ['faixa' => $t];
        $existe = static fn (string $base) => $ou("$base/CNPJ", "$base/CPF", "$base/NIF", "$base/xNome") !== '';

        $chave = preg_replace('/^NFS/', '', (string) $xp->evaluate("string(//*[local-name()='infNFSe']/@Id)"));
        $dps = 'DPS/infDPS';
        $cTribNac = $v("$dps/serv/cServ/cTribNac");
        $cLocPrest = $v("$dps/serv/locPrest/cLocPrestacao");
        $cLocIncid = $v('cLocIncid');
        $tpRet = ['1' => 'Não Retido', '2' => 'Retido pelo Tomador', '3' => 'Retido pelo Intermediário'];
        $simples = $v("$dps/prest/regTrib/opSimpNac");
        $trib = "$dps/valores/trib";
        $competencia = $v("$dps/dCompet");

        $blocos = [];
        $blocos[] = $pessoa('PRESTADOR / FORNECEDOR', 'emit', $v('emit/enderNac/xLgr') !== '' ? 'emit/enderNac' : "$dps/prest/end", [[
            $cel('Simples Nacional na Data de Competência', $rotulo(['1' => 'Não Optante', '2' => 'Optante - Microempreendedor Individual (MEI)', '3' => 'Optante - Microempresa ou Empresa de Pequeno Porte (ME/EPP)'], $simples)),
            $cel('Regime de Apuração Tributária pelo SN', $rotulo(['1' => 'Regime de apuração dos tributos federais e municipal pelo Simples Nacional', '2' => 'Regime de apuração dos tributos federais pelo SN e o ISSQN pela NFS-e', '3' => 'Regime de apuração dos tributos federais e municipal pela NFS-e'], $v("$dps/prest/regTrib/regApTribSN")), 3),
        ]]);
        $blocos[] = $existe("$dps/toma")
            ? $pessoa('TOMADOR / ADQUIRENTE', "$dps/toma", "$dps/toma/end")
            : $faixa('TOMADOR/ADQUIRENTE DA OPERAÇÃO NÃO IDENTIFICADO NA NFS-e');
        $blocos[] = match (true) {
            $existe("$dps/IBSCBS/dest") => $pessoa('DESTINATÁRIO DA OPERAÇÃO', "$dps/IBSCBS/dest", "$dps/IBSCBS/dest/end"),
            $v("$dps/IBSCBS/indDest") === '0' => $faixa('O DESTINATÁRIO É O PRÓPRIO TOMADOR/ADQUIRENTE DA OPERAÇÃO'),
            default => $faixa('DESTINATÁRIO DA OPERAÇÃO NÃO IDENTIFICADO NA NFS-e'),
        };
        $blocos[] = $existe("$dps/interm")
            ? $pessoa('INTERMEDIÁRIO DA OPERAÇÃO', "$dps/interm", "$dps/interm/end")
            : $faixa('INTERMEDIÁRIO DA OPERAÇÃO NÃO IDENTIFICADO NA NFS-e');

        $nbs = preg_replace('/^(.)(....)(..)(..)$/', '$1.$2.$3.$4', $v("$dps/serv/cServ/cNBS"));
        $blocos[] = ['linhas' => [
            [
                $titulo('SERVIÇO PRESTADO'),
                $cel('Código de Tributação Nacional / Municipal', $traco(preg_replace('/^(..)(..)(..)$/', '$1.$2.$3', $cTribNac)) . ' / ' . $traco($v("$dps/serv/cServ/cTribMun"))),
                $cel('Código da NBS', $traco($nbs)),
                $cel('Local da Prestação / Sigla UF / País', $junta([$v('xLocPrestacao') ?: danfse_municipio($cLocPrest)[0], danfse_municipio($cLocPrest)[1], $cLocPrest === '' ? '' : 'BR'])),
            ],
            [$cel('', $corta($ou('xTribMun', 'xTribNac'), 170), 4)],
            [$cel('Descrição do Serviço', $traco(danfse_discriminacao($v("$dps/serv/cServ/xDescServ"))), 4, 'descricao')],
        ]];

        $blocos[] = ['linhas' => [
            [
                $titulo('TRIBUTAÇÃO MUNICIPAL (ISSQN)'),
                $cel('Tipo de Tributação do ISSQN', $rotulo(['1' => 'Operação Tributável', '2' => 'Imunidade', '3' => 'Exportação de Serviço', '4' => 'Não Incidência'], $v("$trib/tribMun/tribISSQN"))),
                $cel('Município / Sigla UF / País de Incidência do ISSQN', $junta([$v('xLocIncid'), danfse_municipio($cLocIncid)[1], $cLocIncid === '' ? '' : 'BR']), 2),
            ],
            [
                $cel('Regime Especial de Tributação do ISSQN', $rotulo(['0' => 'Nenhum', '1' => 'Ato Cooperado (Cooperativa)', '2' => 'Estimativa', '3' => 'Microempresa Municipal', '4' => 'Notário ou Registrador', '5' => 'Profissional Autônomo', '6' => 'Sociedade de Profissionais'], $v("$dps/prest/regTrib/regEspTrib"))),
                $cel('Suspensão da Exigibilidade do ISSQN', $rotulo(['1' => 'Suspensa por Decisão Judicial', '2' => 'Suspensa por Processo Administrativo'], $v("$trib/tribMun/exigSusp/tpSusp"))),
                $cel('Total Deduções/Reduções', $moeda($ou('valores/vCalcDR', "$dps/valores/vDedRed/vDR"))),
                $cel('Desconto Incondicionado', $moeda($v("$dps/valores/vDescCondIncond/vDescIncond"))),
            ],
            [
                $cel('BC ISSQN', $moeda($ou('valores/vBC', "$trib/tribMun/vBC"))),
                $cel('Alíquota Aplicada', $pct($ou('valores/pAliqAplic', "$trib/tribMun/pAliq"))),
                $cel('Retenção do ISSQN', $rotulo($tpRet, $v("$trib/tribMun/tpRetISSQN"))),
                $cel('ISSQN Apurado', $moeda($v('valores/vISSQN'))),
            ],
        ]];

        $federal = [[
            $titulo('TRIBUTAÇÃO FEDERAL (EXCETO CBS)'),
            $cel('IRRF', $moeda($v("$trib/tribFed/vRetIRRF"))),
            $cel('Contribuição Previdenciária - Retida', $moeda($v("$trib/tribFed/vRetCP"))),
            $cel('Contribuições Sociais - Retidas', $moeda($v("$trib/tribFed/vRetCSLL"))),
        ]];
        if ((int) substr($competencia, 0, 4) <= 2026) {
            $federal[] = [
                $cel('PIS - Débito Apuração Própria', $moeda($v("$trib/tribFed/piscofins/vPis"))),
                $cel('COFINS - Débito Apuração Própria', $moeda($v("$trib/tribFed/piscofins/vCofins"))),
                $cel('', '', 2),
            ];
        }
        $blocos[] = ['linhas' => $federal];

        $ibs = 'IBSCBS/valores';
        $temIbs = $v('IBSCBS/valores/vBC') !== '';
        $blocos[] = ['linhas' => [
            [
                $titulo('TRIBUTAÇÃO IBS / CBS'),
                $cel('CST / cClassTrib', $junta([$v("$dps/IBSCBS//CST"), $v("$dps/IBSCBS//cClassTrib")])),
                $cel('Indicador de Operação / Código IBGE Incidência / Município Incidência / Sigla UF', $junta([$v("$dps/IBSCBS/cIndOp"), $v('IBSCBS/cLocalidadeIncid'), $v('IBSCBS/xLocalidadeIncid')]), 2),
            ],
            [
                $cel('Exclusões e Reduções da Base de Cálculo', $temIbs ? $moeda($soma($v("$dps/valores/vDescCondIncond/vDescIncond"), $v("$ibs/vCalcReeRepRes"), $v('valores/vISSQN'), $v("$trib/tribFed/piscofins/vPis"), $v("$trib/tribFed/piscofins/vCofins")) ?: '0') : '-'),
                $cel('Base de Cálculo Após Exclusões e Reduções', $moeda($v("$ibs/vBC"))),
                $cel('Red. Alíquota IBS UF / Mun / CBS', $junta([$v("$ibs/uf/pRedAliqUF"), $v("$ibs/mun/pRedAliqMun"), $v("$ibs/fed/pRedAliqCBS")])),
                $cel('Alíquota - IBS UF / IBS Mun', $temIbs ? $pct($v("$ibs/uf/pIBSUF")) . ' / ' . $pct($v("$ibs/mun/pIBSMun")) : '-'),
            ],
            [
                $cel('Alíq. Efetiva Municipal - IBS', $pct($v("$ibs/mun/pAliqEfetMun"))),
                $cel('Valor Apurado Municipal - IBS', $moeda($v('IBSCBS/totCIBS//vIBSMun'))),
                $cel('Alíq. Efetiva Estadual - IBS', $pct($v("$ibs/uf/pAliqEfetUF"))),
                $cel('Valor Apurado Estadual - IBS', $moeda($v('IBSCBS/totCIBS//vIBSUF'))),
            ],
            [
                $cel('Valor Total Apurado - IBS', $moeda($v('IBSCBS/totCIBS/gIBS/vIBSTot'))),
                $cel('Alíquota - CBS', $pct($v("$ibs/fed/pCBS"))),
                $cel('Alíquota Efetiva - CBS', $pct($v("$ibs/fed/pAliqEfetCBS"))),
                $cel('Valor Total Apurado - CBS', $moeda($v('IBSCBS/totCIBS/gCBS/vCBS'))),
            ],
        ]];

        $blocos[] = ['linhas' => [
            [
                $titulo('VALOR TOTAL DA NFS-e'),
                $cel('Valor da Operação / Serviço', $moeda($v("$dps/valores/vServPrest/vServ"))),
                $cel('Desconto Incondicionado', $moeda($v("$dps/valores/vDescCondIncond/vDescIncond"))),
                $cel('Desconto Condicionado', $moeda($v("$dps/valores/vDescCondIncond/vDescCond"))),
            ],
            [
                $cel('Total das Retenções (ISSQN / Federais)', $moeda($v('valores/vTotalRet'))),
                $cel('VALOR LÍQUIDO DA NFS-e', $moeda($v('valores/vLiq'))),
                $cel('Total do IBS/CBS', $moeda($soma($v('IBSCBS/totCIBS/gIBS/vIBSTot'), $v('IBSCBS/totCIBS/gCBS/vCBS')))),
                $cel('VALOR LÍQUIDO DA NFS-e + IBS/CBS', $moeda($v('IBSCBS/totCIBS/vTotNF')), 1, 'cinza'),
            ],
        ]];

        // Totais da Lei 12.741: o optante do Simples informa um percentual único.
        $sn = $v("$trib/totTrib/pTotTribSN");
        $porEnte = [];
        foreach (['Federais' => 'Fed', 'Estaduais' => 'Est', 'Municipais' => 'Mun'] as $ente => $sufixo) {
            $valor = $v("$trib/totTrib/vTotTrib/vTotTrib$sufixo");
            $porEnte[] = "$ente: " . ($valor !== '' ? $moeda($valor) : $pct($v("$trib/totTrib/pTotTrib/pTotTrib$sufixo"))) . ';';
        }
        $complementares = [];
        foreach (['Inf. Cont.' => "$dps/serv/infoCompl/xInfComp", 'NFS-e Subst.' => "$dps/subst/chSubstda", 'Núm. Ped.' => "$dps/serv/infoCompl/xPed", 'Inf. A.T.M.' => 'xOutInf'] as $nome => $caminho) {
            if ($v($caminho) !== '') {
                $complementares[] = "$nome: " . $v($caminho);
            }
        }
        $complementares[] = 'Totais Aproximados dos Tributos cfe. Lei nº 12.741/2012: '
            . ($sn !== '' ? 'Simples Nacional: ' . $pct($sn) . ';' : implode(' ', $porEnte));

        $tpAmb = $v("$dps/tpAmb");
        $numero = $traco($v('nNFSe'));

        return [
            'chave' => $chave,
            'numero' => $numero,
            'municipio' => $v('xLocEmi') === '' || str_starts_with($cTribNac, '99') ? '' : 'Município: ' . $v('xLocEmi') . ' / ' . ($v('emit/enderNac/UF') ?: danfse_municipio($v("$dps/cLocEmi"))[1]),
            'ambienteGerador' => 'Ambiente Gerador: ' . $rotulo(['1' => 'Prefeitura', '2' => 'Sistema Nacional NFS-e'], $v('ambGer')),
            'tipoAmbiente' => 'Tipo de Ambiente: ' . $rotulo(['1' => 'Produção', '2' => 'Homologação'], $tpAmb),
            'homologacao' => $tpAmb === '2',
            'identificacao' => [
                [$cel('CHAVE DE ACESSO DA NFS-e', $traco($chave), 3)],
                [$cel('NÚMERO DA NFS-e', $numero), $cel('COMPETÊNCIA DA NFS-e', $data($competencia)), $cel('DATA E HORA DA EMISSÃO DA NFS-e', $data($v('dhProc'), 'd/m/Y H:i:s'))],
                [$cel('NÚMERO DA DPS', $traco($v("$dps/nDPS"))), $cel('SÉRIE DA DPS', $traco($v("$dps/serie"))), $cel('DATA E HORA DA EMISSÃO DA DPS', $data($v("$dps/dhEmi"), 'd/m/Y H:i:s'))],
                [
                    $cel('EMITENTE DA NFS-e', $rotulo(['1' => 'Prestador', '2' => 'Tomador', '3' => 'Intermediário'], $v("$dps/tpEmit")), 1, 'cinza'),
                    $cel('SITUAÇÃO DA NFS-e', $rotulo(['100' => 'NFS-e Gerada', '101' => 'NFS-e de Substituição Gerada', '102' => 'NFS-e de Decisão Judicial', '103' => 'NFS-e Avulsa', '107' => 'NFS-e MEI'], $v('cStat'))),
                    $cel('FINALIDADE', in_array($v("$dps/IBSCBS/finNFSe"), ['', '0'], true) ? 'NFS-e regular' : $v("$dps/IBSCBS/finNFSe")),
                ],
            ],
            'blocos' => $blocos,
            'complementares' => implode(' | ', $complementares),
        ];
    }
}
