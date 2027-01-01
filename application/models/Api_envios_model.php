<?php

defined('BASEPATH') or exit('No direct script access allowed');

/** Registro dos envios do app, para o mesmo envio nunca ser gravado duas vezes. */
class Api_envios_model extends CI_Model
{
    /** Uma reserva sem resposta depois disso é de um pedido que morreu no meio. */
    private const ABANDONADA_APOS = 120;

    private const GUARDAR_DIAS = 7;

    public function disponivel(): bool
    {
        return $this->db->table_exists('api_envios');
    }

    /**
     * Reserva o envio. 'novo': pode gravar. 'repetido': já foi feito, com a
     * resposta guardada. 'processando': o primeiro pedido ainda não terminou.
     *
     * @return array{estado: string, codigo?: int, resposta?: mixed}
     */
    public function reservar(int $idUsuario, string $envioId, ?int $agora = null, ?int $validade = null): array
    {
        $agora ??= time();
        $verbo = str_starts_with((string) $this->db->platform(), 'sqlite') ? 'INSERT OR IGNORE' : 'INSERT IGNORE';
        $this->db->query(
            $verbo . ' INTO api_envios (usuarios_id, envio_id, criado_em) VALUES (?, ?, ?)',
            [$idUsuario, $envioId, date('Y-m-d H:i:s', $agora)]
        );
        if ($this->db->affected_rows() === 1) {
            if (random_int(1, 50) === 1) {
                $this->db->where('criado_em <', date('Y-m-d H:i:s', $agora - self::GUARDAR_DIAS * 86400))->delete('api_envios');
            }

            return ['estado' => 'novo'];
        }

        $linha = $this->db->where('usuarios_id', $idUsuario)->where('envio_id', $envioId)->get('api_envios', 1)->row();
        // Com validade, uma resposta antiga não vale mais: o pedido é novo.
        if ($linha && $validade !== null && $linha->codigo !== null && strtotime($linha->criado_em) < $agora - $validade) {
            return $this->retomar($idUsuario, $envioId, $linha->criado_em, $agora);
        }
        if ($linha && $linha->codigo !== null) {
            return ['estado' => 'repetido', 'codigo' => (int) $linha->codigo, 'resposta' => json_decode((string) $linha->resposta, true)];
        }
        if ($linha && strtotime($linha->criado_em) < $agora - self::ABANDONADA_APOS) {
            return $this->retomar($idUsuario, $envioId, $linha->criado_em, $agora);
        }

        return ['estado' => 'processando'];
    }

    /** Só um de dois pedidos simultâneos retoma a reserva antiga. */
    private function retomar(int $idUsuario, string $envioId, string $lida, int $agora): array
    {
        $this->db->where('usuarios_id', $idUsuario)->where('envio_id', $envioId)->where('criado_em', $lida)
            ->update('api_envios', ['criado_em' => date('Y-m-d H:i:s', $agora), 'codigo' => null, 'resposta' => null]);

        return ['estado' => $this->db->affected_rows() === 1 ? 'novo' : 'processando'];
    }

    /**
     * Guarda a resposta de um envio que gravou. Recusa ou erro liberam a
     * reserva: a próxima tentativa é processada de novo.
     */
    public function concluir(int $idUsuario, string $envioId, int $codigo, mixed $resposta): void
    {
        $gravou = $codigo >= 200 && $codigo < 300 && ! (is_array($resposta) && ($resposta['status'] ?? null) === false);
        $this->db->where('usuarios_id', $idUsuario)->where('envio_id', $envioId);
        if ($gravou) {
            $this->db->update('api_envios', ['codigo' => $codigo, 'resposta' => json_encode($resposta)]);
        } else {
            $this->db->delete('api_envios');
        }
    }
}
