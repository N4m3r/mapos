<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once APPPATH . 'models/Naorealizada_model.php';

/**
 * Naorealizada_model::reagendar com data inválida: não pode resolver a
 * ocorrência nem gravar 1970-01-01 (strtotime() false vira epoch em date()).
 */
final class NaorealizadaReagendarTest extends TestCase
{
    private object $db;

    private \Naorealizada_model $model;

    protected function setUp(): void
    {
        $this->db = maposTestDatabase();
        $this->db->query('CREATE TABLE os_nao_realizada (idOcorrencia INTEGER PRIMARY KEY, os_id INTEGER, resolvido INTEGER DEFAULT 0, resolucao TEXT, nova_data TEXT, resolvido_por INTEGER, data_resolucao TEXT, status_anterior TEXT)');
        $this->db->query('INSERT INTO os_nao_realizada (idOcorrencia, os_id, resolvido) VALUES (1, 10, 0), (2, 11, 1)');

        $ref = new \ReflectionClass(\Naorealizada_model::class);
        $this->model = $ref->newInstanceWithoutConstructor();
        $this->model->db = $this->db;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function datasInvalidas(): array
    {
        return ['texto' => ['isto não é data'], 'vazio' => [''], 'mes 13' => ['2026-13-45 99:99']];
    }

    #[DataProvider('datasInvalidas')]
    public function testDataInvalidaNaoResolveAOcorrencia(string $data): void
    {
        $this->assertFalse($this->model->reagendar(1, $data, 5));

        $linha = $this->db->where('idOcorrencia', 1)->get('os_nao_realizada')->row();
        $this->assertSame(0, (int) $linha->resolvido);
        $this->assertNull($linha->nova_data);
        $this->assertNull($linha->resolucao);
    }

    public function testOcorrenciaJaResolvidaOuInexistenteNaoReagenda(): void
    {
        $this->assertFalse($this->model->reagendar(2, '2026-12-20', 5));
        $this->assertFalse($this->model->reagendar(999, '2026-12-20', 5));

        $linha = $this->db->where('idOcorrencia', 2)->get('os_nao_realizada')->row();
        $this->assertNull($linha->nova_data);
    }
}
