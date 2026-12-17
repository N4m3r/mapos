<?php

use Libraries\Gateways\BasePaymentGateway;
use Libraries\Gateways\Contracts\PaymentGateway;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;
use MercadoPago\Exceptions\MPException;
use MercadoPago\MercadoPagoConfig;

class MercadoPago extends BasePaymentGateway
{
    /** @var PaymentClient */
    private $mercadoPagoApi;

    private $mercadoPagoConfig;

    public function __construct()
    {
        $this->ci = &get_instance();
        $this->ci->load->config('payment_gateways');
        $this->ci->load->model('Os_model');
        $this->ci->load->model('vendas_model');
        $this->ci->load->model('cobrancas_model');
        $this->ci->load->model('mapos_model');
        $this->ci->load->model('email_model');

        $this->mercadoPagoConfig = $this->ci->config->item('payment_gateways')['MercadoPago'];

        // SDK v3: so o access token autentica; public key, client id e client secret
        // nao sao usados pela API de pagamentos.
        $credentials = $this->mercadoPagoConfig['credentials'];
        MercadoPagoConfig::setAccessToken((string) $credentials['access_token']);
        if (! empty($credentials['integrator_id'])) {
            MercadoPagoConfig::setIntegratorId((string) $credentials['integrator_id']);
        }
        if (! empty($credentials['platform_id'])) {
            MercadoPagoConfig::setPlatformId((string) $credentials['platform_id']);
        }
        if (! empty($credentials['corporation_id'])) {
            MercadoPagoConfig::setCorporationId((string) $credentials['corporation_id']);
        }

        $this->mercadoPagoApi = new PaymentClient();
    }

    /**
     * Executa uma chamada do SDK convertendo erros da API em Exception com a mensagem do Mercado Pago.
     */
    private function chamarApi(callable $chamada)
    {
        try {
            return $chamada($this->mercadoPagoApi);
        } catch (MPApiException | MPException $e) {
            throw new \Exception($this->mpErrorMessage($e));
        }
    }

    public function cancelar($id)
    {
        $cobranca = $this->ci->cobrancas_model->getById($id);
        if (!$cobranca) {
            throw new \Exception('Cobrança não existe!');
        }

        $this->chamarApi(fn (PaymentClient $api) => $api->cancel((int) $cobranca->charge_id));

        return $this->atualizarDados($id);
    }

    public function enviarPorEmail($id)
    {
        $cobranca = $this->ci->cobrancas_model->getById($id);
        if (!$cobranca) {
            throw new \Exception('Cobrança não existe!');
        }

        $emitente = $this->ci->mapos_model->getEmitente();
        if (!$emitente) {
            throw new \Exception('Emitente não configurado!');
        }

        $html = $this->ci->load->view(
            'cobrancas/emails/cobranca',
            [
                'cobranca' => $cobranca,
                'emitente' => $emitente,
                'paymentGatewaysConfig' => $this->ci->config->item('payment_gateways'),
            ],
            true
        );

        $assunto = 'Cobrança - ' . $emitente->nome;
        if ($cobranca->os_id) {
            $assunto .= ' - OS #' . $cobranca->os_id;
        } else {
            $assunto .= ' - Venda #' . $cobranca->vendas_id;
        }

        // Modelo configurável de e-mail (fallback para a view/assunto acima).
        $this->ci->load->library('emailtemplate');
        $render = $this->ci->emailtemplate->render('cobranca', [
            'emitente' => $emitente,
            'cobranca' => $cobranca,
        ]);
        if ($render !== null && ! $render['ativo']) {
            return;
        }
        if ($render !== null) {
            $html = $render['corpo'];
            $assunto = $render['assunto'];
        }

        $remetentes = emails_cobranca($cobranca);
        foreach ($remetentes as $remetente) {
            $headers = [
                'From' => $emitente->email,
                'Subject' => $assunto,
                'Return-Path' => '',
            ];
            $email = [
                'to' => $remetente,
                'message' => $html,
                'status' => 'pending',
                'date' => date('Y-m-d H:i:s'),
                'headers' => json_encode($headers),
            ];
            $this->ci->email_model->add('email_queue', $email);
        }
    }

    public function atualizarDados($id)
    {
        $cobranca = $this->ci->cobrancas_model->getById($id);
        if (!$cobranca) {
            throw new \Exception('Cobrança não existe!');
        }

        $payment = $this->chamarApi(fn (PaymentClient $api) => $api->get((int) $cobranca->charge_id));

        $this->ci->cobrancas_model->edit(
            'cobrancas',
            ['status' => $payment->status ?? null],
            'idCobranca',
            $id
        );

        $this->ci->session->set_flashdata('success', 'Cobrança atualizada com sucesso!');
        log_info('Atualizou cobrança Mercado Pago. ID: ' . $id);
    }

    private function mpErrorMessage(\Exception $e): string
    {
        if ($e instanceof \MercadoPago\Exceptions\MPApiException) {
            $content = $e->getApiResponse()->getContent();

            $msg = $content['message'] ?? $content['error'] ?? $content['cause'][0]['description'] ?? null;
            if (!$msg) {
                $msg = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            return "Erro API Mercado Pago: " . $msg;
        }

        return $e->getMessage();
    }

    public function confirmarPagamento($id)
    {
        $cobranca = $this->ci->cobrancas_model->getById($id);
        if (!$cobranca) {
            throw new \Exception('Cobrança não existe!');
        }

        try {
            $client = new PaymentClient();
            $payment = $client->get((int) $cobranca->charge_id);

            if ($payment->status === 'approved' || $payment->payment_method_id === 'bolbradesco') {
                $this->atualizarDados($id);
                return $payment;
            }

            if ($payment->status === 'authorized') {
                $valor = isset($cobranca->total) ? (float) $cobranca->total : 0;
                if ($valor > 1000) {
                    $valor /= 100;
                }

                $payment = $client->capture(
                    (int) $cobranca->charge_id,
                    (float) $valor
                );
            } else {
                throw new \Exception('O pagamento não está em um estado que permite captura (' . $payment->status . ').');
            }

            $this->atualizarDados($id);
            return $payment;
        } catch (MPApiException $e) {
            throw new \Exception($this->mpErrorMessage($e));
        } catch (MPException $e) {
            throw new \Exception('Erro Mercado Pago: ' . $e->getMessage());
        } catch (\Exception $e) {
            throw new \Exception('Erro ao confirmar pagamento: ' . $e->getMessage());
        }
    }


    protected function gerarCobrancaBoleto($id, $tipo)
    {
        $entity = $this->findEntity($id, $tipo);

        if (empty($entity)) {
            throw new \Exception('OS ou venda não existe!');
        }

        $valor = $this->valorDaCobranca($entity, $tipo);

        if ($valor <= 0) {
            throw new \Exception('Valor inválido!');
        }

        if ($err = $this->errosCadastro($entity)) {
            throw new \Exception($err);
        }

        $clientNameParts = explode(' ', $entity->nomeCliente);
        $documento = preg_replace('/[^0-9]/', '', $entity->documento);
        $expirationDate = (new DateTime())->add(new DateInterval($this->mercadoPagoConfig['boleto_expiration']))->format(DateTime::RFC3339_EXTENDED);

        $request = [
            'transaction_amount' => $valor,
            'description' => ($tipo === PaymentGateway::PAYMENT_TYPE_OS ? "OS #$id" : "Venda #$id") . $this->rotuloSelecao,
            'payment_method_id' => 'bolbradesco',
            'date_of_expiration' => $expirationDate,
            'payer' => [
                'email' => $entity->email,
                'first_name' => $clientNameParts[0],
                'last_name' => end($clientNameParts),
                'identification' => [
                    'type' => strlen($documento) == 11 ? 'CPF' : 'CNPJ',
                    'number' => $documento,
                ],
                'address' => [
                    'zip_code' => preg_replace('/[^0-9]/', '', $entity->cep),
                    'street_name' => $entity->rua,
                    'street_number' => $entity->numero,
                    'neighborhood' => $entity->bairro,
                    'city' => $entity->cidade,
                    'federal_unit' => $entity->estado,
                ],
            ],
        ];

        $payment = $this->chamarApi(fn (PaymentClient $api) => $api->create($request));
        $detalhes = (object) ($payment->transaction_details ?? []);
        $codigoBarras = isset($detalhes->barcode) ? ((object) $detalhes->barcode)->content ?? null : null;

        $data = [
            'barcode' => $codigoBarras ?? ($detalhes->digitable_line ?? ''),
            'link' => $detalhes->external_resource_url ?? '',
            'pdf' => $detalhes->external_resource_url ?? '',
            'expire_at' => $payment->date_of_expiration ?? $expirationDate,
            'charge_id' => $payment->id,
            'status' => $payment->status ?? null,
            'total' => getMoneyAsCents($valor),
            'clientes_id' => $entity->idClientes,
            'payment_method' => 'boleto',
            'payment_gateway' => 'MercadoPago',
        ];

        if ($tipo === PaymentGateway::PAYMENT_TYPE_OS) {
            $data['os_id'] = $id;
        } else {
            $data['vendas_id'] = $id;
        }

        if ($id = $this->ci->cobrancas_model->add('cobrancas', $data, true)) {
            $data['idCobranca'] = $id;
            log_info('Cobrança criada com sucesso. ID: ' . $payment->id);
        } else {
            throw new \Exception('Erro ao salvar cobrança!');
        }

        return $data;
    }

    protected function gerarCobrancaLink($id, $tipo)
    {
        throw new \Exception('Mercado Pago não suporta gerar link pela API, apenas pelo painel!');
    }

}
