<!DOCTYPE html>
<html lang="pt-br">

<head>
    <title><?= e($this->config->item('app_name')) ?> - <?= e($result->idOs) ?> - <?= e($result->nomeCliente) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="<?= base_url() ?>assets/dist/imprimir.css">
</head>
<body>
    <div class="doc-folha">
        <div>
            <?php $this->load->view('os/partes/impressao-via', ['rotuloVia' => 'Via cliente', 'mostrarObservacoesTecnico' => true]); ?>
        </div>

        <?php if ($configuration['control_2vias']) : ?>
            <div class="doc-so-impressao break-before-page">
                <?php $this->load->view('os/partes/impressao-via', ['rotuloVia' => 'Via Empresa', 'mostrarObservacoesTecnico' => false]); ?>
            </div>
        <?php endif; ?>

        <?php if ($anexos && $imprimirAnexo) : ?>
            <div class="doc-so-impressao break-before-page" id="anexos">
                <header class="doc-cabecalho">
                    <?php $this->load->view('comum/_emitente_cabecalho', ['emitente' => $emitente, 'quem' => $result->nome ?? '', 'rotulo_quem' => 'Responsável']); ?>
                </header>
                <section class="w-full py-2.5">
                    <div class="doc-titulo">
                        ORDEM DE SERVIÇO #<?= e(str_pad($result->idOs, 4, 0, STR_PAD_LEFT)) ?>
                        <span class="absolute right-1 text-[13px]">Emissão: <?= date('d/m/Y') ?></span>
                    </div>
                    <div class="doc-subtitulo">ANEXO(S)</div>
                    <div class="doc-dados">
                        <div class="flex w-full flex-wrap items-center justify-around">
                            <?php
                                $contaAnexos = 0;
            foreach ($anexos as $a) :
                if ($a->thumb) :
                    $link  = site_url('os/anexo/'.(int) $a->idAnexos);
                    ?>
                                        <img class="m-1 h-auto max-w-[150px] flex-[1_0_30%] object-cover" src="<?= e($link) ?>" alt="">
                            <?php
                endif;
            endforeach;
            ?>
                        </div>
                    </div>
            </section>
            </div>
        <?php endif; ?>
    </div>
<script src="<?= e(base_url('assets/js/imprimir.js')) ?>"></script>
</body>
</html>
