<?php

defined('BASEPATH') or exit('No direct script access allowed');
/**
 * CodeIgniter Email Queue
 *
 * A CodeIgniter library to queue e-mails.
 *
 * @category    Libraries
 *
 * @author      Thaynã Bruno Moretti
 *
 * @link    http://www.meau.com.br/
 *
 * @license http://www.opensource.org/licenses/mit-license.html
 *
 * Updated by @RamonSilva for Map-OS
 */
class MY_Email extends CI_Email
{
    /** @var object Instância do CodeIgniter, injetada por get_instance() no construtor */
    protected $CI;

    // DB table
    private $table_email_queue = 'email_queue';

    // Main controller
    private $main_controller = 'email/process';

    // PHP Nohup command line
    private $phpcli = 'nohup php';

    private $expiration = null;

    // Status (pending, sending, sent, failed)
    private $status;

    /**
     * Constructor
     */
    public function __construct($config = [])
    {
        parent::__construct($config);

        log_message('debug', 'Email Queue Class Initialized');

        $this->expiration = 60 * 5;
        $this->CI = &get_instance();

        $this->CI->load->database('default');
    }

    public function set_status($status)
    {
        $this->status = $status;

        return $this;
    }

    /**
     * Permite fixar o Message-ID de um envio (âncora de conversa/thread). O
     * chamador coloca o valor desejado no header temporário 'X-Mapos-Message-Id'
     * (persistido na fila junto dos demais headers); aqui só interceptamos a
     * geração padrão do CI, que sempre sobrescreveria o Message-ID.
     */
    protected function _get_message_id()
    {
        if (! empty($this->_headers['X-Mapos-Message-Id'])) {
            return $this->_headers['X-Mapos-Message-Id'];
        }

        return parent::_get_message_id();
    }

    protected function _build_headers()
    {
        parent::_build_headers();
        unset($this->_headers['X-Mapos-Message-Id']);
    }

    /**
     * Get
     *
     * Get queue emails.
     *
     * @return mixed
     */
    public function get($limit = null, $offset = null)
    {
        if ($this->status != false) {
            $this->CI->db->where('status', $this->status);
        }

        $query = $this->CI->db->get("{$this->table_email_queue}", $limit, $offset);

        return $query->result();
    }

    /**
     * Save
     *
     * Add queue email to database.
     *
     * @return mixed
     */
    public function send($skip_job = false)
    {
        if ($skip_job === true) {
            return parent::send();
        }

        $date = date('Y-m-d H:i:s');

        $to = is_array($this->_recipients) ? implode(', ', $this->_recipients) : $this->_recipients;
        $cc = implode(', ', $this->_cc_array);
        $bcc = implode(', ', $this->_bcc_array);

        $dbdata = [
            'to' => $to,
            'cc' => $cc,
            'bcc' => $bcc,
            'message' => $this->_body,
            'headers' => json_encode($this->_headers),
            'status' => 'pending',
            'date' => $date,
        ];

        return $this->CI->db->insert($this->table_email_queue, $dbdata);
    }

    /**
     * Start process
     *
     * Start php process to send emails
     *
     * @return mixed
     */
    public function start_process()
    {
        $filename = FCPATH . 'index.php';
        $exec = shell_exec("{$this->phpcli} {$filename} {$this->main_controller} > /dev/null &");

        return $exec;
    }

    /**
     * Send queue
     *
     * Send queue emails.
     *
     * @return void
     */
    public function send_queue()
    {
        $this->set_status('pending');
        $emails = $this->get();

        $this->CI->db->where('status', 'pending');
        $this->CI->db->set('status', 'sending');
        $this->CI->db->set('date', date('Y-m-d H:i:s'));
        $this->CI->db->update($this->table_email_queue);

        foreach ($emails as $email) {
            $recipients = explode(', ', $email->to);

            $cc = ! empty($email->cc) ? explode(', ', $email->cc) : [];
            $bcc = ! empty($email->bcc) ? explode(', ', $email->bcc) : [];

            $this->_headers = json_decode_legacy($email->headers);
            $this->alinharRemetente();

            $this->to($recipients);
            $this->cc($cc);
            $this->bcc($bcc);

            $this->message($email->message);

            // Anexos: baixa URLs para arquivos temporários ou usa caminhos locais.
            $tempFiles = [];
            if (isset($email->attachments) && ! empty($email->attachments)) {
                $lista = json_decode($email->attachments, true);
                if (is_array($lista)) {
                    foreach ($lista as $item) {
                        $anexo = $this->resolverAnexo($item, $tempFiles);
                        if ($anexo) {
                            $this->attach($anexo['path'], '', $anexo['nome']);
                        }
                    }
                }
            }

            if ($this->send(true)) {
                $status = 'sent';
                $this->registrarEnvioLog($email->to, $this->_headers['Subject'] ?? '', 'fila', 'enviado', null, $email->id);
            } else {
                $debug = $this->print_debugger();
                log_message('error', $debug);
                $status = 'failed';
                $this->registrarEnvioLog($email->to, $this->_headers['Subject'] ?? '', 'fila', 'falha', $debug, $email->id);
            }

            // Remove os arquivos temporários baixados para os anexos.
            foreach ($tempFiles as $tf) {
                if (is_file($tf)) {
                    unlink($tf);
                }
            }

            $this->CI->db->where('id', $email->id);

            $this->CI->db->set('status', $status);
            $this->CI->db->set('date', date('Y-m-d H:i:s'));
            $this->CI->db->update($this->table_email_queue);
        }
    }

    /**
     * Retry failed emails
     *
     * Resend failed or expired emails
     *
     * @return void
     */
    public function retry_queue()
    {
        $expire = (time() - $this->expiration);
        $date_expire = date('Y-m-d H:i:s', $expire);

        $this->CI->db->set('status', 'pending');
        $this->CI->db->where("(date < '{$date_expire}' AND status = 'sending')");
        $this->CI->db->or_where("status = 'failed'");

        $this->CI->db->update($this->table_email_queue);

        log_message('debug', 'Email queue retrying...');
    }

    /**
     * Alinha o remetente (From/Return-Path = MAIL FROM do SMTP) à conta SMTP
     * autenticada (EMAIL_SMTP_USER). Sem isso, um From de domínio diferente do
     * usuário SMTP reprova no SPF do destino e o e-mail é aceito mas não entregue
     * ("enviado" no log, mas não chega). O e-mail original do emitente vira
     * Reply-To para não perder o endereço de resposta.
     */
    private function alinharRemetente()
    {
        $smtpUser = isset($_ENV['EMAIL_SMTP_USER']) ? trim($_ENV['EMAIL_SMTP_USER']) : '';
        if (strpos($smtpUser, '@') === false) {
            return; // usuário SMTP não é um e-mail completo (ex.: só login) — não mexe
        }

        $fromOriginal = isset($this->_headers['From']) ? (string) $this->_headers['From'] : '';
        $emailOrig = '';
        if (preg_match('/<([^>]+)>/', $fromOriginal, $m)) {
            $emailOrig = trim($m[1]);
        } else {
            $emailOrig = trim($fromOriginal);
        }

        // Já alinhado: nada a fazer.
        if ($emailOrig !== '' && strcasecmp($emailOrig, $smtpUser) === 0) {
            return;
        }

        // Preserva o nome de exibição (ex.: nome da empresa).
        $nome = trim(preg_replace('/<[^>]*>/', '', $fromOriginal));
        $nome = trim($nome, " \"'");

        $this->_headers['From'] = ($nome !== '' ? '"' . $nome . '" ' : '') . '<' . $smtpUser . '>';
        $this->_headers['Return-Path'] = '<' . $smtpUser . '>';

        // Respostas vão para o e-mail original do emitente (se houver e for diferente).
        if ($emailOrig !== '' && strcasecmp($emailOrig, $smtpUser) !== 0) {
            $this->_headers['Reply-To'] = ($nome !== '' ? '"' . $nome . '" ' : '') . '<' . $emailOrig . '>';
        }
    }

    /**
     * Registra o envio no log (email_envios). Nunca lança — falha de log não
     * pode afetar o processamento da fila.
     */
    public function registrarEnvioLog($destino, $assunto, $tipo, $status, $erro, $queueId = null)
    {
        try {
            $this->CI->load->model('email_envios_model');
            if (! $this->CI->email_envios_model->suportado()) {
                return;
            }
            $data = [
                'destino' => mb_substr((string) $destino, 0, 255),
                'assunto' => mb_substr((string) $assunto, 0, 255),
                'tipo' => mb_substr((string) $tipo, 0, 30),
                'status' => $status,
                'erro' => $erro !== null ? mb_substr((string) $erro, 0, 4000) : null,
            ];
            // Vincula à linha da fila (quando a coluna existir) para permitir o
            // "Reenviar" com os mesmos anexos direto do histórico.
            if ($queueId !== null && $this->CI->db->field_exists('queue_id', 'email_envios')) {
                $data['queue_id'] = (int) $queueId;
            }
            $this->CI->email_envios_model->registrar($data);
        } catch (\Exception $e) {
            // silencioso
        }
    }

    /**
     * Resolve um item de anexo (string ou array) num arquivo local.
     *
     * Aceita:
     *   - 'https://...pdf'                          (URL pública, baixada)
     *   - '/caminho/local/arquivo.pdf'              (arquivo local)
     *   - ['url' => '...', 'nome' => 'boleto.pdf']  (URL com nome amigável)
     *   - ['path' => '...', 'nome' => 'nota.pdf']   (caminho com nome)
     *
     * Devolve ['path' => ..., 'nome' => ...] ou null. Arquivos temporários
     * baixados são acrescentados em $tempFiles para remoção posterior.
     */
    private function resolverAnexo($item, &$tempFiles)
    {
        $origem = '';
        $nome = null;
        if (is_array($item)) {
            $origem = $item['url'] ?? ($item['path'] ?? '');
            $nome = $item['nome'] ?? null;
        } else {
            $origem = (string) $item;
        }
        $origem = trim($origem);
        if ($origem === '') {
            return null;
        }

        // URL pública: baixa para um arquivo temporário.
        if (preg_match('#^https?://#i', $origem)) {
            $conteudo = $this->baixarUrl($origem);
            if ($conteudo === null || $conteudo === '') {
                log_message('error', 'Falha ao baixar anexo de e-mail: ' . $origem);

                return null;
            }
            $ext = pathinfo(parse_url($origem, PHP_URL_PATH), PATHINFO_EXTENSION);
            $ext = $ext ?: 'pdf';
            $dest = tempnam(sys_get_temp_dir(), 'mapatt_');
            if ($dest === false) {
                return null;
            }
            if (file_put_contents($dest, $conteudo) === false) {
                if (is_file($dest)) {
                    unlink($dest);
                }

                return null;
            }
            $tempFiles[] = $dest;

            return ['path' => $dest, 'nome' => $nome ?: ('anexo.' . $ext)];
        }

        // Caminho local existente.
        if (is_file($origem)) {
            if (strpos($origem, sys_get_temp_dir()) === 0) {
                $tempFiles[] = $origem;
            }

            return ['path' => $origem, 'nome' => $nome ?: basename($origem)];
        }

        return null;
    }

    /**
     * Baixa o conteúdo de uma URL. Retorna o corpo ou null em caso de falha.
     */
    private function baixarUrl($url)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $data = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return ($data !== false && $code >= 200 && $code < 300) ? $data : null;
        }

        $ctx = stream_context_create(['http' => ['timeout' => 30]]);
        // @: falha de rede (timeout, 404) vira null e o anexo e ignorado
        $data = @file_get_contents($url, false, $ctx);

        return $data === false ? null : $data;
    }
}
