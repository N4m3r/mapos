<?php

namespace Libraries\Cftv;

/**
 * Cliente HTTP mínimo para ISAPI (Hikvision): Digest auth, timeouts curtos e
 * nunca segue redirecionamento. Só fala com IPs privados (ver CftvRegras::ipPrivado).
 */
class IsapiCliente
{
    private string $base;
    private string $usuario;
    private string $senha;
    private int $timeout;

    public function __construct(string $ip, int $porta = 80, bool $https = false, string $usuario = '', string $senha = '', int $timeout = 8)
    {
        if (! CftvRegras::ipPrivado($ip)) {
            throw new \InvalidArgumentException('IP fora da rede privada: ' . $ip);
        }
        $this->base = ($https ? 'https' : 'http') . '://' . $ip . ($porta && $porta !== ($https ? 443 : 80) ? ':' . $porta : '');
        $this->usuario = $usuario;
        $this->senha = $senha;
        $this->timeout = max(2, $timeout);
    }

    public function comCredenciais(string $usuario, string $senha): self
    {
        $c = clone $this;
        $c->usuario = $usuario;
        $c->senha = $senha;

        return $c;
    }

    /**
     * @return array{0:int,1:string,2:string} [http (0 = sem resposta), corpo, erro curl]
     */
    public function req(string $metodo, string $caminho, ?string $corpo = null, bool $autenticar = true): array
    {
        $ch = curl_init($this->base . $caminho);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => false, // certificado autoassinado do equipamento, rede privada
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_HTTPHEADER => ['Content-Type: application/xml; charset="UTF-8"'],
            CURLOPT_PROXY => '',
            CURLOPT_NOPROXY => '*',
        ];
        if ($corpo !== null) {
            $opts[CURLOPT_POSTFIELDS] = $corpo;
        }
        if ($autenticar && $this->usuario !== '') {
            $opts[CURLOPT_HTTPAUTH] = CURLAUTH_DIGEST;
            $opts[CURLOPT_USERPWD] = $this->usuario . ':' . $this->senha;
        }
        curl_setopt_array($ch, $opts);
        $resp = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $erro = $resp === false ? curl_error($ch) : '';
        curl_close($ch);

        return [$resp === false ? 0 : $http, $resp === false ? '' : (string) $resp, $erro];
    }

    /**
     * O IP parece estar em uso? (TCP 80: conectou ou recusou = tem alguém ali.)
     * Sem resposta/sem rota = livre. Só para evitar colisão; não substitui o cadastro.
     */
    public static function ipEmUso(string $ip, int $porta = 80, float $timeout = 1.2): bool
    {
        $errno = 0;
        $errstr = '';
        $s = @fsockopen($ip, $porta, $errno, $errstr, $timeout);
        if ($s) {
            fclose($s);

            return true;
        }

        return $errno === 111 /* ECONNREFUSED (Linux) */ || $errno === 10061 /* WSAECONNREFUSED */;
    }
}
