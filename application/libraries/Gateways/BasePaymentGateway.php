<?php

namespace Libraries\Gateways;

use Libraries\Gateways\Contracts\PaymentGateway;

abstract class BasePaymentGateway implements PaymentGateway
{
    /** @var object Instância do CodeIgniter, injetada por get_instance() no construtor dos gateways */
    protected $ci;

    /**
     * Existe só para satisfazer o PHPStan.
     *
     * As subclasses chamam parent::__construct(), mas esta classe não tem
     * construtor próprio, e o PHPStan resolve a chamada contra CI_Model/_
     * Controller e acusa "undefined static method __construct()".
     */
    public function __construct()
    {
    }

    /** Itens escolhidos ('p:<id>' / 's:<id>'); null = documento inteiro. */
    protected $selecao = null;

    /** Fração do desconto em R$ que cabe aos itens escolhidos (1 = tudo). Usado pelo Cora. */
    protected $fatorDescontoReal = 1.0;

    /** Complemento da descrição da cobrança (ex.: " - Serviços"). */
    protected $rotuloSelecao = '';

    /**
     * Restringe a próxima cobrança a alguns itens do documento. Sem chamar
     * (ou com null), cobra o documento inteiro como sempre.
     */
    public function definirSelecao(?array $chaves, string $rotulo = '')
    {
        $this->selecao = $chaves;
        $this->rotuloSelecao = $rotulo;
        $this->fatorDescontoReal = 1.0;
    }

    public function gerarCobranca($id, $tipo, $metodoPagamento, $data = [])
    {
        switch ($metodoPagamento) {
            case PaymentGateway::PAYMENT_METHOD_BILLET:
                return $this->gerarCobrancaBoleto($id, $tipo);
                break;
            case PaymentGateway::PAYMENT_METHOD_LINK:
                return $this->gerarCobrancaLink($id, $tipo);
                break;
            default:
                throw new \Exception('Método de pagamento inválido!');
        }
    }

    public function findEntity($id, $tipo)
    {
        switch ($tipo) {
            case PaymentGateway::PAYMENT_TYPE_OS:
                return $this->ci->Os_model->getById($id);
                break;
            case PaymentGateway::PAYMENT_TYPE_VENDAS:
                return $this->ci->vendas_model->getById($id);
                break;
            default:
                throw new \Exception('Tipo de entidade a ser gerado a cobrança inválido!');
                break;
        }
    }

    /**
     * Valor da cobrança: o mesmo total que a tela da OS ou da venda mostra
     * (Os_model::totais() / Vendas_model::totais()), com o preço do cadastro
     * para serviço sem preço, quantidade fracionada, desconto por item e
     * desconto geral (#3014). Os gateways não recalculam os itens.
     *
     * @param object $entity Resultado de findEntity()
     */
    /**
     * Filtra produtos/serviços pela seleção e calcula a parte do desconto em
     * R$ proporcional ao valor escolhido (gateways que montam os itens, como o Cora).
     */
    protected function aplicarSelecao(array $produtos, array $servicos): array
    {
        if ($this->selecao === null) {
            return [$produtos, $servicos];
        }

        $bruto = static function (array $itens) {
            return array_reduce($itens, static function ($t, $i) {
                return $t + floatval($i->preco) * floatval($i->quantidade);
            }, 0.0);
        };
        $totalGeral = $bruto($produtos) + $bruto($servicos);

        $sel = array_flip($this->selecao);
        $produtos = array_values(array_filter($produtos, static function ($p) use ($sel) {
            return isset($sel['p:' . (int) ($p->idProdutos_os ?? $p->idItens ?? 0)]);
        }));
        $servicos = array_values(array_filter($servicos, static function ($s) use ($sel) {
            return isset($sel['s:' . (int) ($s->idServicos_os ?? 0)]);
        }));

        if (! $produtos && ! $servicos) {
            throw new \Exception('Nenhum item escolhido para cobrar.');
        }

        $this->fatorDescontoReal = $totalGeral > 0 ? ($bruto($produtos) + $bruto($servicos)) / $totalGeral : 1.0;

        return [$produtos, $servicos];
    }

    /**
     * Fração do documento que a seleção de itens representa (1 = documento
     * inteiro). Desconto em % e em R$ valem proporcionalmente ao bruto dos
     * itens escolhidos, como a cobrança parcial do fork sempre fez.
     */
    protected function fatorSelecao(object $entity, string $tipo): float
    {
        if ($this->selecao === null) {
            return 1.0;
        }

        if ($tipo === PaymentGateway::PAYMENT_TYPE_OS) {
            $produtos = $this->ci->Os_model->getProdutos($entity->idOs);
            $servicos = $this->ci->Os_model->getServicos($entity->idOs);
        } else {
            $produtos = $this->ci->vendas_model->getProdutos($entity->idVendas);
            $servicos = [];
        }

        $bruto = static function (array $itens) {
            return array_reduce($itens, static function ($t, $i) {
                return $t + floatval($i->preco) * floatval($i->quantidade);
            }, 0.0);
        };
        $totalGeral = $bruto($produtos) + $bruto($servicos);

        $sel = array_flip($this->selecao);
        $produtos = array_filter($produtos, static function ($p) use ($sel) {
            return isset($sel['p:' . (int) ($p->idProdutos_os ?? $p->idItens ?? 0)]);
        });
        $servicos = array_filter($servicos, static function ($s) use ($sel) {
            return isset($sel['s:' . (int) ($s->idServicos_os ?? 0)]);
        });

        if (! $produtos && ! $servicos) {
            throw new \Exception('Nenhum item escolhido para cobrar.');
        }

        return $totalGeral > 0 ? ($bruto($produtos) + $bruto($servicos)) / $totalGeral : 1.0;
    }

    /**
     * Valor da cobrança: o mesmo total que a tela da OS ou da venda mostra
     * (Os_model::totais() / Vendas_model::totais()), com o preço do cadastro
     * para serviço sem preço, quantidade fracionada, desconto por item e
     * desconto geral (#3014). Os gateways não recalculam os itens. Com
     * definirSelecao(), vale a parte proporcional aos itens escolhidos.
     *
     * @param object $entity Resultado de findEntity()
     */
    protected function valorDaCobranca(object $entity, string $tipo): float
    {
        $total = 0.0;
        switch ($tipo) {
            case PaymentGateway::PAYMENT_TYPE_OS:
                $total = (float) $this->ci->Os_model->totais($entity)['total'];
                break;
            case PaymentGateway::PAYMENT_TYPE_VENDAS:
                $total = (float) $this->ci->vendas_model->totais($entity)['total'];
                break;
            default:
                throw new \Exception('Tipo de entidade a ser gerado a cobrança inválido!');
        }

        return round($total * $this->fatorSelecao($entity, $tipo), 2);
    }

    public function errosCadastro($entity = null)
    {
        if ($entity == null) {
            return null;
        }
        $error_list = "Por favor preencher os seguintes dados do(a) seu(ua) cliente!\n\n";
        $check = false;
        $list = ['rua', 'numero', 'bairro', 'cep', 'cidade', 'estado', 'documento', 'telefone', 'nomeCliente', 'email'];
        foreach ($entity as $key => $value) {
            if (in_array($key, $list)) {
                if ((empty($value) || strlen($value) < 2) && ! is_numeric($value)) {
                    $error_list .= '-' . $key . "\n";
                    $check = true;
                }
            }
        }
        if (! $check) {
            return null;
        }

        return $error_list;
    }

    public function enviarPorEmail($id)
    {
        throw new \Exception('Não implementado');
    }

    public function atualizarDados($id)
    {
        throw new \Exception('Não implementado');
    }

    public function cancelar($id)
    {
        throw new \Exception('Não implementado');
    }

    public function confirmarPagamento($id)
    {
        throw new \Exception('Não implementado');
    }

    abstract protected function gerarCobrancaBoleto($id, $tipo);

    abstract protected function gerarCobrancaLink($id, $tipo);
}
