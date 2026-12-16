<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Preenche o EAN de produtos ja cadastrados, pesquisado em varios lojistas
 * (so entram os EANs em que as fontes concordaram e o digito verificador e valido).
 * Preenche SOMENTE campos vazios, nunca sobrescreve. Cada linha: [idProdutos, inicio da descricao, ean].
 * Confirme na embalagem antes de depender do numero. Os demais produtos ficam sem EAN.
 */
class Migration_preencher_produtos_ean extends CI_Migration
{
    private function dados()
    {
        return [
        [6, 'POWER BARRLUN 1', '7896637688192'],
        [15, 'GRAVADOR IMHDX ', '7899298646907'],
        [37, 'GRAVADOR DIG.DE', '7899298671343'],
        [41, 'CENTRAL ALARME ', '7899298652793'],
        [42, 'BATERIA VRLA 12', '7896637665278'],
        [44, 'SENSOR PASSIVO ', '7896637681292'],
        [45, 'CONTROLADOR DE ', '7899298656678'],
        [47, 'FONTE DE ALIMEN', '7896637669382'],
        [48, 'ACIONADOR ABERT', '7896637659994'],
        [53, 'GRAVADOR DIG. D', '7899298604181'],
        [56, 'GRAVADOR DIGITA', '7899298680178'],
        [96, 'ACIONADOR ABERT', '7896637659994'],
        [133, 'Power Balun 08 ', '7896637688185'],
        [163, 'CONTROLADOR DE ', '7899298656654'],
        [214, 'CERCA ELETRICA ', '7899298641681'],
        [215, 'BATERIA VRLA CH', '7896637665278'],
        [218, 'SIRENE 105 DB S', '7896637694513'],
        [222, 'CONVERSOR AUTOM', '7899298645139'],
        [227, 'POWER CONV. EST', '7896637688185'],
        [234, 'C', '7899298653790'],
        [235, 'LE 130 Leitor d', '7896637674386'],
        [236, 'C', '7896637625388'],
        [237, 'Gravador Digita', '7899298651550'],
        [238, 'Disco r', '0718037856087'],
        [239, 'Switch N', '7899298680895'],
        [242, 'SENSOR ATIVO IV', '7896637600835'],
        [243, 'SENSOR PASSIVO ', '7896637675277'],
        [247, 'GRAVADOR DIG. V', '7899298665632'],
        [249, 'UNIDADE DE DISC', '0763649097953'],
        [252, 'CAMERA TV PROF.', '7899298673484'],
        [253, 'IVA 5080 AT', '7896637684552'],
        [327, 'GRAVADOR DIG.DE', '7899298679813'],
        [330, 'CAMERA TV P/SIS', '7899298672173'],
        [355, 'NVD 1516-P', '7899298705635'],
        [358, 'Controlador De ', '7899298656654'],
        [359, 'Botoeira Bt 300', '7896637659994'],
        [389, 'Controle de Ace', '6931847137120'],
        [426, 'C', '7898646196651'],
        [460, 'CAMERA IP DE TV', '7899298689522'],
        [461, 'GRAVADOR DIGDE ', '7899298680178'],
        [462, 'DISCO RIGIDO 6T', '0718037898339'],
        [480, 'CAMERA IP DE TV', '7899298689522'],
        [481, 'GRAVADOR DIGDE ', '7899298680178'],
        [482, 'DISCO RIGIDO 6T', '0718037898339'],
        [512, 'C', '7899298661306'],
        [515, 'C', '7899298646983'],
        [530, 'CAMERA TV IP D ', '7896637625364'],
        [532, 'DISCO RIGIDO 6T', '0718037898339'],
        [536, 'DISCO RIGIDO 6T', '0718037898339'],
        ];
    }

    public function up()
    {
        if (! $this->db->table_exists('produtos')) {
            return;
        }

        if (! $this->db->field_exists('ean', 'produtos')) {
            $this->db->query("ALTER TABLE `produtos` ADD COLUMN `ean` VARCHAR(14) NULL DEFAULT NULL AFTER `codDeBarra`");
        }

        foreach ($this->dados() as [$id, $prefixo, $ean]) {
            $p = $this->db->select('descricao, ean')->where('idProdutos', $id)->get('produtos')->row();
            if (! $p || trim((string) $p->ean) !== '') {
                continue;
            }
            if ($prefixo !== '' && strncasecmp((string) $p->descricao, $prefixo, strlen($prefixo)) !== 0) {
                continue;
            }
            $this->db->where('idProdutos', $id)->update('produtos', ['ean' => $ean]);
        }
    }

    public function down()
    {
        // Dados preenchidos nao sao revertidos para nao apagar edicoes manuais.
    }
}
