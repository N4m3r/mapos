<?php

use Piggly\Pix\Parser;

if (! function_exists('emails_cobranca')) {
    /**
     * Destinatários de e-mail de cobrança/boleto de uma cobrança.
     *
     * Retorna o e-mail principal do cliente somado ao e-mail secundário
     * (financeiro), quando cadastrado, sem duplicar e apenas os válidos.
     *
     * @param object $cobranca Registro de cobrança já com os dados do cliente
     *                         (campos `email` e `email_secundario`), como o
     *                         retornado por Cobrancas_model::getById().
     * @return array Lista de e-mails válidos e únicos.
     */
    function emails_cobranca($cobranca)
    {
        $destinatarios = [];
        foreach (['email', 'email_secundario'] as $campo) {
            $valor = isset($cobranca->$campo) ? trim((string) $cobranca->$campo) : '';
            if ($valor !== '' && filter_var($valor, FILTER_VALIDATE_EMAIL)) {
                $destinatarios[] = $valor;
            }
        }

        return array_values(array_unique($destinatarios));
    }
}

if (! function_exists('convertUrlToUploadsPath')) {
    function convertUrlToUploadsPath($url)
    {
        if (! $url) {
            return;
        }

        return FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . basename($url);
    }
}

if (! function_exists('apiHabilitada')) {
    /**
     * A API só existe quando API_ENABLED está ligada: as rotas (routes.php) e a
     * classe base dos controllers de api/, que cobre o acesso direto por URL.
     */
    function apiHabilitada(): bool
    {
        return filter_var($_ENV['API_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }
}

if (! function_exists('senhaConfere')) {
    /**
     * Confere a senha em tempo parecido com e sem conta: sem hash (e-mail
     * inexistente) ela é verificada contra um hash fictício e fixo, de custo 12
     * (o PASSWORD_DEFAULT do PHP 8.4+), e o tempo de resposta deixa de revelar
     * quais e-mails têm cadastro (#2879). Sempre falso quando não há hash. O
     * hash é fixo porque gerar um a cada requisição dobraria o tempo do caminho
     * sem conta. Contas antigas, com hash de custo 10, ainda respondem mais
     * rápido que as demais.
     */
    function senhaConfere(string $senha, ?string $hash): bool
    {
        if ($hash === null || $hash === '') {
            password_verify($senha, '$2y$12$as5wptyRExe36.CMu5o7vODVOzM1KVZ.PLep3qTOd6G.AFhrLAu5u');

            return false;
        }

        return password_verify($senha, $hash);
    }
}

if (! function_exists('contaExpirada')) {
    /**
     * Diz se a conta está expirada pela data de usuarios.dataExpiracao.
     * Sem data cadastrada (nulo ou só espaços) a conta não expira.
     */
    function contaExpirada(?string $dataExpiracao): bool
    {
        if (trim((string) $dataExpiracao) === '') {
            return false;
        }

        return new DateTime($dataExpiracao) < new DateTime('now');
    }
}

if (! function_exists('chaveInsegura')) {
    /**
     * Chave vazia, igual ao marcador do .env.example ou mais curta que o
     * mínimo: quem copiou o exemplo sem trocar o valor tem uma chave pública.
     */
    function chaveInsegura(?string $valor, string $marcador, int $minimo = 0): bool
    {
        $valor = trim((string) $valor);

        return $valor === '' || $valor === $marcador || strlen($valor) < $minimo;
    }
}

if (! function_exists('apiChaveJwtInsegura')) {
    /** API_JWT_KEY precisa ter pelo menos 32 caracteres e não ser o marcador do .env.example. */
    function apiChaveJwtInsegura(): bool
    {
        return chaveInsegura($_ENV['API_JWT_KEY'] ?? '', 'enter_jwt_key', 32);
    }
}

if (! function_exists('limitarTexto')) {
    function limitarTexto($texto, $limite)
    {
        $contador = strlen($texto);

        if ($contador >= $limite) {
            $texto = substr($texto, 0, strrpos(substr($texto, 0, $limite), ' ')) . '...';

            return $texto;
        } else {
            return $texto;
        }
    }
}

if (! function_exists('getMoneyAsCents')) {
    function getMoneyAsCents($value)
    {
        // make sure we are dealing with a proper number now, no +.4393 or 3...304 or 76.5895,94
        if (! is_numeric($value)) {
            throw new \InvalidArgumentException('A entrada deve ser numérica!');
        }

        // Arredonda depois de multiplicar: intval(1.15 * 100) dava 114 (#3014).
        return (int) round(floatval($value) * 100);
    }
}

if (! function_exists('boletoValoresNota')) {
    /**
     * Valores do boleto de uma nota fiscal, espelhando a lógica do gateway Cora:
     * NFS-e com ISS retido pelo tomador (configuracoes_nfe.tp_ret_issqn = 2) sai
     * líquido do ISS; NF-e (produtos) não tem retenção. Retorna
     * ['bruto', 'iss', 'liquido'] em reais.
     */
    function boletoValoresNota($nota, $configNfe)
    {
        $bruto = (float) ($nota->valor_total ?? 0);
        $iss = 0.0;
        if (isset($nota->tipo) && $nota->tipo === 'nfse'
            && $configNfe && (int) ($configNfe->tp_ret_issqn ?? 0) === 2) {
            $iss = round($bruto * ((float) ($configNfe->aliquota_iss ?? 0)) / 100, 2);
        }

        return [
            'bruto' => $bruto,
            'iss' => $iss,
            'liquido' => round($bruto - $iss, 2),
        ];
    }
}

if (! function_exists('getCobrancaTransactionStatus')) {
    function getCobrancaTransactionStatus($paymentGatewaysConfig, $paymentGateway, $status)
    {
        return $paymentGatewaysConfig[$paymentGateway]['transaction_status'][$status];
    }
}

if (! function_exists('getPixKeyType')) {
    function getPixKeyType($value)
    {
        if (Parser::validateDocument($value)) {
            return Parser::KEY_TYPE_DOCUMENT;
        }

        if (Parser::validateEmail($value)) {
            return Parser::KEY_TYPE_EMAIL;
        }

        if (Parser::validatePhone($value)) {
            return Parser::KEY_TYPE_PHONE;
        }

        if (Parser::validateRandom($value)) {
            return Parser::KEY_TYPE_RANDOM;
        }

        return null;
    }
}

if (! function_exists('getAmount')) {
    function getAmount($money)
    {
        $cleanString = preg_replace('/([^0-9\.,])/i', '', $money);
        $onlyNumbersString = preg_replace('/([^0-9])/i', '', $money);

        $separatorsCountToBeErased = strlen($cleanString) - strlen($onlyNumbersString) - 1;

        $stringWithCommaOrDot = preg_replace('/([,\.])/', '', $cleanString, $separatorsCountToBeErased);
        $removedThousandSeparator = preg_replace('/(\.|,)(?=[0-9]{3,}$)/', '', $stringWithCommaOrDot);

        return floatval(str_replace(',', '.', $removedThousandSeparator));
    }
}

if (! function_exists('formatar_garantia')) {
    /**
     * Garantia da OS e texto livre: "90" vira "90 dias"; "30 dias" ou "1 ano" ficam
     * como estao (antes saia "30 dias dias"); vazio devolve $vazio.
     */
    function formatar_garantia($garantia, $vazio = '')
    {
        $garantia = trim((string) $garantia);
        if ($garantia === '') {
            return $vazio;
        }

        return ctype_digit($garantia) ? $garantia . ' dias' : $garantia;
    }
}

if (! function_exists('asset_versao')) {
    /**
     * Versao de um arquivo de assets para usar no ?v= (data de modificacao),
     * para o navegador buscar de novo quando o arquivo mudar.
     *
     * @param string $caminho Caminho relativo a raiz do site (ex.: 'assets/js/csrf.js')
     * @param string $padrao  Valor usado se o arquivo nao existir
     */
    function asset_versao($caminho, $padrao = '1')
    {
        $arquivo = FCPATH . $caminho;

        return is_file($arquivo) ? (string) filemtime($arquivo) : $padrao;
    }
}

if (! function_exists('arquivo_e_imagem')) {
    /**
     * Indica se o caminho aponta para um arquivo de imagem existente (pelo conteudo, nao pela extensao).
     */
    function arquivo_e_imagem($caminho)
    {
        if (empty($caminho) || ! is_file($caminho)) {
            return false;
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($caminho);

        return is_string($mime) && strpos($mime, 'image/') === 0;
    }
}

if (! function_exists('cpf_valido')) {
    /**
     * Valida os digitos de um CPF (aceita com ou sem mascara).
     */
    function cpf_valido($cpf)
    {
        $cpf = preg_replace('/[^0-9]/', '', (string) $cpf);
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1+$/', $cpf)) {
            return false;
        }
        for ($t = 9; $t < 11; $t++) {
            $soma = 0;
            for ($i = 0; $i < $t; $i++) {
                $soma += $cpf[$i] * (($t + 1) - $i);
            }
            $resto = $soma % 11;
            if ((int) $cpf[$t] !== ($resto < 2 ? 0 : 11 - $resto)) {
                return false;
            }
        }

        return true;
    }
}

if (! function_exists('cnpj_valido')) {
    /**
     * Valida os digitos de um CNPJ (aceita com ou sem mascara).
     */
    function cnpj_valido($cnpj)
    {
        $cnpj = preg_replace('/[^0-9]/', '', (string) $cnpj);
        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1+$/', $cnpj)) {
            return false;
        }
        foreach ([12 => 5, 13 => 6] as $tamanho => $peso) {
            $soma = 0;
            for ($i = 0; $i < $tamanho; $i++) {
                $soma += $cnpj[$i] * $peso;
                $peso = $peso === 2 ? 9 : $peso - 1;
            }
            $resto = $soma % 11;
            if ((int) $cnpj[$tamanho] !== ($resto < 2 ? 0 : 11 - $resto)) {
                return false;
            }
        }

        return true;
    }
}

if (! function_exists('formatar_chave_pix')) {
    /**
     * Chave PIX para exibicao: CPF e CNPJ com mascara, celular (11 digitos) como (00) 00000-0000;
     * e-mail e chave aleatoria ficam como estao.
     */
    function formatar_chave_pix($chave)
    {
        $chave = (string) $chave;
        $digitos = preg_replace('/[^0-9]/', '', $chave);
        if (cpf_valido($chave)) {
            return substr($digitos, 0, 3) . '.' . substr($digitos, 3, 3) . '.' . substr($digitos, 6, 3) . '-' . substr($digitos, 9);
        }
        if (cnpj_valido($chave)) {
            return substr($digitos, 0, 2) . '.' . substr($digitos, 2, 3) . '.' . substr($digitos, 5, 3) . '/' . substr($digitos, 8, 4) . '-' . substr($digitos, 12);
        }
        if (strlen($chave) === 11) {
            return '(' . substr($chave, 0, 2) . ') ' . substr($chave, 2, 5) . '-' . substr($chave, 7);
        }

        return $chave;
    }
}

if (! function_exists('csp_nonce')) {
    /**
     * Nonce da Content-Security-Policy desta requisicao (hooks/csp.php).
     * Todo <script> das views leva nonce="<?= csp_nonce() ?>"; script injetado (XSS) nao tem e e bloqueado.
     */
    function csp_nonce()
    {
        static $nonce = null;
        if ($nonce === null) {
            $nonce = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        }

        return $nonce;
    }
}

if (! function_exists('jquery_tags')) {
    /**
     * Tags <script> do jQuery: 3.7.1 + Migrate (padrao) ou 1.12.4 com APP_JQUERY3=false no .env.
     * Uma regra so para painel, area do tecnico, colaborador, area do cliente e paginas publicas.
     */
    function jquery_tags()
    {
        $base = base_url('assets/js/');
        $nonce = csp_nonce();
        $arquivos = filter_var($_ENV['APP_JQUERY3'] ?? true, FILTER_VALIDATE_BOOLEAN)
            ? ['jquery-3.7.1.min.js', 'jquery-migrate-3.4.1.min.js']
            : ['jquery-1.12.4.min.js'];
        $tags = '';
        foreach ($arquivos as $arquivo) {
            $tags .= '<script nonce="' . $nonce . '" src="' . $base . $arquivo . '"></script>' . "\n";
        }

        return $tags;
    }
}

if (! function_exists('dataurl_imagem')) {
    /**
     * Valida uma imagem em data URL (assinatura/foto do canvas) e devolve a string limpa,
     * ou null. Campos assim precisam ser lidos com $this->input->post($campo, false): o
     * filtro global de XSS troca "data:image/...;base64," por "[removed]" e corrompe a
     * imagem. Como o filtro fica desligado nesse campo, o formato é conferido aqui antes
     * de gravar ou exibir em <img src>.
     */
    function dataurl_imagem($valor)
    {
        $valor = preg_replace('/\s+/', '', (string) $valor);
        // Limite de tamanho: tambem recebe fotos do check-out (alinhado aos 8MB do Fotosatendimento_model).
        if ($valor === '' || strlen($valor) > 8 * 1024 * 1024) {
            return null;
        }
        if (! preg_match('#^data:image/(png|jpeg|webp);base64,[A-Za-z0-9+/]+={0,2}$#', $valor, $m)) {
            return null;
        }

        // Confere se o conteudo decodificado realmente e uma imagem do tipo declarado.
        $bin = base64_decode(substr($valor, strpos($valor, ',') + 1), true);
        if ($bin === false || strlen($bin) < 60) {
            return null;
        }
        $assinaturas = [
            'png'  => strncmp($bin, "\x89PNG\r\n\x1a\n", 8) === 0,
            'jpeg' => strncmp($bin, "\xFF\xD8\xFF", 3) === 0,
            'webp' => strncmp($bin, 'RIFF', 4) === 0 && substr($bin, 8, 4) === 'WEBP',
        ];
        if (empty($assinaturas[$m[1]])) {
            return null;
        }

        return $valor;
    }
}

if (! function_exists('tema_e_escuro')) {
    /**
     * Temas do painel com fundo escuro (os que carregam variaveis escuras do Bootstrap).
     */
    function tema_e_escuro($tema)
    {
        return in_array((string) $tema, ['puredark', 'darkviolet', 'darkorange'], true);
    }
}

if (! function_exists('tema_par_claro_escuro')) {
    /**
     * Par claro/escuro usado pelo botao de modo rapido do topo, a partir do tema
     * escolhido em Configuracoes > Sistema: o configurado fica de um lado e o outro
     * lado e o padrao do sistema (white ou puredark).
     *
     * @return array{claro: string, escuro: string}
     */
    function tema_par_claro_escuro($temaSistema)
    {
        $temaSistema = (string) ($temaSistema ?: 'white');

        if (tema_e_escuro($temaSistema)) {
            return ['claro' => 'white', 'escuro' => $temaSistema];
        }
        // 'default' (Matrix original, rotulado "Escuro" nas Configuracoes) nao tem folha
        // de tema nem variaveis escuras: o botao alterna entre white e puredark.
        if (! tema_arquivo_css($temaSistema)) {
            return ['claro' => 'white', 'escuro' => 'puredark'];
        }

        return ['claro' => $temaSistema, 'escuro' => 'puredark'];
    }
}

if (! function_exists('tema_por_modo')) {
    /**
     * Tema a aplicar conforme o modo escolhido pelo usuario no botao do topo
     * ('claro' ou 'escuro'). Sem escolha (ou valor invalido), vale o tema do sistema.
     */
    function tema_por_modo($temaSistema, $modo)
    {
        $par = tema_par_claro_escuro($temaSistema);
        if ($modo === 'escuro' || $modo === 'claro') {
            return $par[$modo];
        }

        return (string) ($temaSistema ?: 'white');
    }
}

if (! function_exists('tema_arquivo_css')) {
    /**
     * Folha de estilo de cada tema do painel ('' para o tema default, que nao tem arquivo).
     */
    function tema_arquivo_css($tema)
    {
        $arquivos = [
            'white' => 'tema-white.css',
            'puredark' => 'tema-pure-dark.css',
            'darkviolet' => 'tema-dark-violet.css',
            'darkorange' => 'tema-dark-orange.css',
            'whitegreen' => 'tema-white-green.css',
            'whiteblack' => 'tema-white-black.css',
        ];

        return isset($arquivos[$tema]) ? 'assets/css/' . $arquivos[$tema] : '';
    }
}

if (! function_exists('senha_nova_erro')) {
    /**
     * Valida a nova senha da tela Minha Conta (mesmo minimo de 6 caracteres do
     * cadastro de usuarios). Retorna a mensagem de erro ou null quando esta ok.
     */
    function senha_nova_erro($nova, $confirmacao)
    {
        $nova = (string) $nova;
        if ($nova === '') {
            return 'Informe a nova senha.';
        }
        if (mb_strlen($nova) < 6) {
            return 'A nova senha precisa ter pelo menos 6 caracteres.';
        }
        if ($nova !== (string) $confirmacao) {
            return 'A confirmação não é igual à nova senha.';
        }

        return null;
    }
}

if (! function_exists('senha_forca')) {
    /**
     * Nivel de seguranca de uma senha, de 1 (fraca) a 4 (forte); 0 para vazia.
     *
     * Mesma pontuacao do medidor de Minha Conta (assets/js/minha-conta.js):
     * comprimento (6 e 10 caracteres) e variedade (maiusculas com minusculas,
     * numeros, simbolos). Senhas obvias (123456, senha, mapos...) e de um
     * caractere so repetido ficam sempre como fracas.
     *
     * Calculado so no momento em que a senha e definida: o banco guarda o
     * hash, entao nao da para avaliar uma senha ja salva.
     */
    function senha_forca($senha)
    {
        $senha = (string) $senha;
        if ($senha === '') {
            return 0;
        }

        $tamanho = mb_strlen($senha);
        $obvias = ['123456', '1234567', '12345678', '123456789', '1234567890', '654321', '111111', '000000',
            'senha', 'senha123', 'senha1234', 'password', 'qwerty', 'abc123', 'admin', 'admin123', 'mapos', 'mapos123'];
        if (in_array(mb_strtolower($senha), $obvias, true) || preg_match('/^(.)\1*$/u', $senha)) {
            return 1;
        }

        $pontos = 0;
        if ($tamanho >= 6) {
            $pontos++;
        }
        if ($tamanho >= 10) {
            $pontos++;
        }
        if (preg_match('/[a-z]/', $senha) && preg_match('/[A-Z]/', $senha)) {
            $pontos++;
        }
        if (preg_match('/\d/', $senha)) {
            $pontos++;
        }
        if (preg_match('/[^A-Za-z0-9]/', $senha)) {
            $pontos++;
        }

        if ($tamanho < 6) {
            return 1;
        }

        return max(1, min($pontos, 4));
    }
}

if (! function_exists('senha_forca_rotulo')) {
    /**
     * Rotulo e classe de selo (ui-selo) do nivel guardado em usuarios.senha_forca.
     * Nulo = senha definida antes de existir a avaliacao.
     *
     * @return array{0: string, 1: string}
     */
    function senha_forca_rotulo($nivel)
    {
        if ($nivel === null || $nivel === '') {
            return ['não avaliada', 'neutro'];
        }
        $mapa = [
            1 => ['Fraca', 'perigo'],
            2 => ['Razoável', 'alerta'],
            3 => ['Boa', 'info'],
            4 => ['Forte', 'sucesso'],
        ];

        return $mapa[(int) $nivel] ?? ['não avaliada', 'neutro'];
    }
}

if (! function_exists('json_decode_legacy')) {
    function json_decode_legacy(string $raw): mixed
    {
        $decoded = json_decode($raw, true);
        if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            $decoded = unserialize($raw, ['allowed_classes' => false]);
        }

        return $decoded;
    }
}

if (! function_exists('printSafeHtml')) {
    /**
     * HTML confiável filtrado por HTMLPurifier. Só http, https, mailto e tel
     * ficam nos links. Com $semRecursosExternos (relatórios em PDF), imagens e
     * outros recursos de outro host também saem, para o mPDF no servidor não
     * buscar URL escolhida por quem digitou a descrição (#2879).
     */
    function printSafeHtml(?string $html, bool $semRecursosExternos = false): string
    {
        static $purifiers = [];

        // Colunas de texto opcionais (ex. os.defeito) chegam como null.
        if ($html === null || $html === '') {
            return '';
        }

        $chave = $semRecursosExternos ? 'pdf' : 'padrao';

        if (! isset($purifiers[$chave])) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
            if ($semRecursosExternos) {
                $config->set('URI.DisableExternalResources', true);
            }
            $purifiers[$chave] = new HTMLPurifier($config);
        }

        return $purifiers[$chave]->purify($html);
    }
}

if (! function_exists('protegerDiretorioUpload')) {
    /**
     * Cria um index.html nos diretórios de upload informados para impedir a
     * listagem do conteúdo quando o servidor web permite indexação.
     */
    function protegerDiretorioUpload(array $diretorios)
    {
        foreach ($diretorios as $diretorio) {
            $index = rtrim($diretorio, '/\\') . DIRECTORY_SEPARATOR . 'index.html';

            if (is_dir($diretorio) && ! file_exists($index)) {
                @file_put_contents($index, "<html>\n<head>\n\t<title>403 Forbidden</title>\n</head>\n<body>\n\n<p>Directory access is forbidden.</p>\n\n</body>\n</html>\n");
            }
        }
    }
}

if (! function_exists('dataIsoParaYmd')) {
    /**
     * Data em AAAA-MM-DD a partir de um parâmetro de requisição, ou null se
     * faltar ou for inválida. Aceita a data pura ou um ISO 8601 com hora e fuso
     * (2026-10-01T00:00:00-03:00, como o FullCalendar envia), do qual só a
     * data interessa.
     */
    function dataIsoParaYmd($valor): ?string
    {
        if (! is_string($valor) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:$|T)/', $valor, $partes)) {
            return null;
        }

        if (! checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
            return null;
        }

        return "{$partes[1]}-{$partes[2]}-{$partes[3]}";
    }
}

if (! function_exists('tamanhoDeArquivo')) {
    /**
     * Tamanho de arquivo para a tela, a partir dos KB que o upload guarda
     * (file_size): "0,08 KB" abaixo de 10 KB, "512 KB" acima, "1,5 MB" a
     * partir de 1024 KB.
     */
    function tamanhoDeArquivo($kb): string
    {
        $kb = max(0.0, (float) $kb);

        if ($kb >= 1024) {
            return number_format($kb / 1024, 1, ',', '.') . ' MB';
        }

        return number_format($kb, $kb < 10 ? 2 : 0, ',', '.') . ' KB';
    }
}

if (! function_exists('backupNomeArquivo')) {
    /**
     * Nome do arquivo de download do backup: backup-AAAA-MM-DD-HHhMM.zip.
     * Sem ":" (inválido em nomes de arquivo no Windows) e com minutos, e não o
     * mês, depois da hora.
     */
    function backupNomeArquivo(int $instante): string
    {
        return 'backup-' . date('Y-m-d-H\\hi', $instante) . '.zip';
    }
}

if (! function_exists('tokenRecuperacaoGerar')) {
    /**
     * Token de recuperação de senha da área do cliente (#2875): 32 bytes
     * aleatórios em hexadecimal. Devolve [token em claro, hash para o banco];
     * o token em claro só vai no e-mail.
     *
     * @return array{0: string, 1: string}
     */
    function tokenRecuperacaoGerar(): array
    {
        $token = bin2hex(random_bytes(32));

        return [$token, tokenRecuperacaoHash($token)];
    }
}

if (! function_exists('tokenRecuperacaoHash')) {
    /**
     * SHA-256 do token de recuperação, como guardado em resets_de_senha.token,
     * ou null se o valor não tiver o formato de um token (64 hex). Recusar o
     * formato antes evita consultar o banco com qualquer coisa vinda da URL.
     */
    function tokenRecuperacaoHash($token): ?string
    {
        if (! is_string($token) || ! preg_match('/^[0-9a-f]{64}$/', $token)) {
            return null;
        }

        return hash('sha256', $token);
    }
}

if (! function_exists('ufsDoBrasil')) {
    /**
     * Unidades federativas, sigla => nome, para selects de endereço.
     *
     * @return array<string, string>
     */
    function ufsDoBrasil(): array
    {
        return [
            'AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas', 'BA' => 'Bahia',
            'CE' => 'Ceará', 'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo', 'GO' => 'Goiás',
            'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul', 'MG' => 'Minas Gerais',
            'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná', 'PE' => 'Pernambuco', 'PI' => 'Piauí',
            'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte', 'RS' => 'Rio Grande do Sul',
            'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina', 'SP' => 'São Paulo',
            'SE' => 'Sergipe', 'TO' => 'Tocantins',
        ];
    }
}
