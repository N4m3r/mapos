<?php

/*
 * Apoio às views de projetos/obras, RDO e contratos (UI v5).
 *
 * Os modelos devolvem a "classe" do antigo ui-selo (sucesso, alerta, perigo,
 * info, neutro); aqui ela vira a variante do componente pill-status. Nenhuma
 * função imprime: todas devolvem texto (a escapar com e()) ou HtmlSeguro.
 */

if (! function_exists('obraVariante')) {
    /**
     * Classe do antigo ui-selo → variante do pill-status.
     */
    function obraVariante(?string $classe): string
    {
        return [
            'sucesso' => 'success',
            'alerta' => 'warning',
            'perigo' => 'danger',
            'info' => 'info',
            'neutro' => 'neutral',
            'success' => 'success',
            'warning' => 'warning',
            'danger' => 'danger',
            'neutral' => 'neutral',
        ][(string) $classe] ?? 'neutral';
    }
}

if (! function_exists('obraSelo')) {
    /**
     * Pill de status (a palavra sempre vai junto) a partir da classe antiga.
     */
    function obraSelo(?string $rotulo, ?string $classe = null, array $extras = []): HtmlSeguro
    {
        return component('pill-status', ['label' => (string) $rotulo !== '' ? (string) $rotulo : '—', 'variant' => obraVariante($classe)] + $extras);
    }
}

if (! function_exists('obraDataBr')) {
    /**
     * Data do banco (Y-m-d ou datetime) em dd/mm/aaaa; vazia ou zerada vira "—".
     */
    function obraDataBr($data, string $vazio = '—'): string
    {
        $data = (string) $data;

        return ($data !== '' && strpos($data, '0000-00-00') !== 0 && ($ts = strtotime($data)) !== false) ? date('d/m/Y', $ts) : $vazio;
    }
}

if (! function_exists('obraDataHoraBr')) {
    function obraDataHoraBr($data, string $vazio = '—'): string
    {
        $data = (string) $data;

        return ($data !== '' && strpos($data, '0000-00-00') !== 0 && ($ts = strtotime($data)) !== false) ? date('d/m/Y H:i', $ts) : $vazio;
    }
}

if (! function_exists('obraDataIso')) {
    /**
     * Valor para <input type="date">: Y-m-d ou vazio.
     */
    function obraDataIso($data): string
    {
        $data = (string) $data;

        return ($data !== '' && strpos($data, '0000-00-00') !== 0 && ($ts = strtotime($data)) !== false) ? date('Y-m-d', $ts) : '';
    }
}

if (! function_exists('obraNumero')) {
    function obraNumero($valor, int $decimais = 2): string
    {
        return number_format((float) $valor, $decimais, ',', '.');
    }
}

if (! function_exists('obraQuantidade')) {
    /** Quantidade com até 3 casas, sem zeros sobrando. */
    function obraQuantidade($valor): string
    {
        return rtrim(rtrim(number_format((float) $valor, 3, ',', '.'), '0'), ',');
    }
}

if (! function_exists('obraIconeTipo')) {
    /**
     * Ícone (do sprite da v5) de um tipo de ponto. Os nomes do modelo são do
     * Boxicons, que saiu do projeto.
     */
    function obraIconeTipo(?string $tipo): string
    {
        return [
            'camera' => 'camera',
            'nvr' => 'monitor',
            'leitor_acesso' => 'id-card',
            'fechadura' => 'key-round',
            'botoeira' => 'fingerprint',
            'sensor' => 'shield-check',
        ][(string) $tipo] ?? 'package';
    }
}

if (! function_exists('obraCampoCsrf')) {
    /**
     * <input hidden> com o token CSRF, para os formulários POST das telas.
     */
    function obraCampoCsrf(): HtmlSeguro
    {
        $ci = &get_instance();

        return new HtmlSeguro('<input type="hidden" name="' . e($ci->security->get_csrf_token_name()) . '" value="' . e($ci->security->get_csrf_hash()) . '">');
    }
}

if (! function_exists('obraBarra')) {
    /**
     * Barra de progresso (role=progressbar) com a largura em porcentagem.
     */
    function obraBarra($percentual, string $rotulo = 'Progresso', string $classe = ''): HtmlSeguro
    {
        $pct = max(0, min(100, (float) $percentual));

        // <progress> em vez de uma barra com style="width:N%": a CSP da v5 não
        // aceita style= (style-src sem 'unsafe-inline').
        return new HtmlSeguro(
            '<progress value="' . e(number_format($pct, 1, '.', '')) . '" max="100" aria-label="' . e($rotulo) . '" class="h-2 w-full appearance-none overflow-hidden rounded-full border-0 bg-press-light [&::-moz-progress-bar]:bg-primary [&::-webkit-progress-bar]:bg-press-light [&::-webkit-progress-value]:bg-primary ' . e($classe) . '">'
            . e(number_format($pct, 0, ',', '.')) . '%</progress>'
        );
    }
}
